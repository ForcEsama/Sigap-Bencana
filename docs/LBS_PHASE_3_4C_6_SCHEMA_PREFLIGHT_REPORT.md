# Phase 3.4C.6 — Provenance Revision Schema & Actor Foundation Preflight

**Tanggal pemeriksaan:** 20 November 2026  
**Jenis pekerjaan:** preflight dan finalisasi desain; tidak mengaktifkan schema  
**Status koneksi live:** metadata diperiksa read-only melalui koneksi Laravel `mysql`

## 1. Ringkasan keputusan

Schema fondasi yang aktif kompatibel dengan empat penambahan yang diminta. Metadata read-only mengonfirmasi database `sigap_bencana` pada host `DESKTOP-QLVHABN`, port `3306`, versi MySQL `8.4.3`. Tabel `users`, `evacuation_posts`, `external_data_sources`, `external_evacuation_records`, dan `evacuation_post_reviews` semuanya InnoDB. Primary key `users.id` dan `evacuation_posts.id` adalah `BIGINT UNSIGNED`.

Rekomendasi final adalah migration additive yang menambahkan lima kolom nullable berikut pada `external_evacuation_records`:

| Kolom | Tipe rekomendasi | Nullability/default | Constraint/index |
|---|---|---|---|
| `submitted_by` | `BIGINT UNSIGNED` | nullable, tanpa default | FK ke `users.id`, `ON DELETE SET NULL`; index `eer_submitter_idx` |
| `revision_of_record_id` | `BIGINT UNSIGNED` | nullable, tanpa default | self-FK ke `external_evacuation_records.id`, `ON DELETE RESTRICT`; index `eer_revision_parent_idx` |
| `revision_group_key` | `CHAR(36)` UUID | nullable untuk kompatibilitas legacy | index bersama; tidak unik sendiri |
| `revision_number` | `SMALLINT UNSIGNED` | nullable untuk kompatibilitas legacy | unique gabungan dengan source, group key, nomor versi |
| `proposal_target_evacuation_post_id` | `BIGINT UNSIGNED` | nullable, tanpa default | FK ke `evacuation_posts.id`, `ON DELETE RESTRICT`; index `eer_proposal_target_idx` |

Unique yang direkomendasikan: `(external_data_source_id, revision_group_key, revision_number)` dengan nama eksplisit `eer_source_revision_uq`. Unique ini mencegah duplikasi nomor versi dalam satu kelompok untuk baris yang memiliki group key dan nomor versi. Ia **tidak** dapat sendirian menjamin hanya ada satu kandidat aktif/menunggu review per kelompok secara portable pada MySQL dan SQLite. Invarian tersebut tetap perlu transaksi aplikasi dengan lock pada root/group dan pemeriksaan versi terkini. Jika kebutuhan benar-benar meminta jaminan aktif tunggal di level database, perlu entitas/pointer group khusus; ini menambah scope schema.

`evacuation_post_id` tetap berarti provenance yang sudah disetujui/terhubung dan tetap menjadi kolom yang dipakai public verification gate. `proposal_target_evacuation_post_id` hanya menunjuk sasaran perubahan yang menunggu review; ia tidak boleh digunakan gate atau API publik. Pada approval update yang sukses, candidate ditautkan dengan menetapkan `evacuation_post_id` ke target yang sama dan status verifikasinya diperbarui dalam transaksi. Nilai `proposal_target_evacuation_post_id` dipertahankan untuk jejak sasaran proposal.

## 2. Bukti schema aktif

Pemeriksaan ini hanya membaca metadata catalog. Tidak ada SELECT data pengguna atau data operasional, dan tidak ada SQL tulis.

- Identitas query: `DATABASE() = sigap_bencana`, `@@hostname = DESKTOP-QLVHABN`, `@@port = 3306`, `VERSION() = 8.4.3`.
- Engine tabel yang dikonfirmasi melalui `information_schema.TABLES`: kelima tabel yang diperiksa memakai InnoDB.
- `users.id`: `bigint unsigned`, primary key auto-increment.
- `evacuation_posts.id`: `bigint unsigned`, primary key auto-increment.
- `external_evacuation_records.id`: `bigint unsigned`, primary key auto-increment.
- `external_evacuation_records.external_data_source_id`, `evacuation_post_id`, `reviewed_by`: `bigint unsigned`; `evacuation_post_id` dan `reviewed_by` nullable.
- `external_evacuation_records` sudah memiliki unique `(external_data_source_id, record_key)` (`eer_source_record_uq`), index status/import identity/post, FK source `RESTRICT`, FK post `SET NULL`, dan FK reviewer `SET NULL`.
- `evacuation_post_reviews` memiliki FK record dan reviewer dengan `RESTRICT`; index `(external_evacuation_record_id, reviewed_at)` serta reviewer tersedia.
- `external_data_sources.slug` memiliki unique `eds_slug_uq`.

Metadata schema live saat preflight belum memiliki `submitted_by`, `revision_of_record_id`, `revision_group_key`, `revision_number`, atau `proposal_target_evacuation_post_id`. Ini sesuai dengan kondisi sebelum fondasi revisi diimplementasikan.

## 3. Desain kolom dan relasi final

### 3.1 Pengaju: `submitted_by`

- Definisi: nullable `BIGINT UNSIGNED` pada `external_evacuation_records`.
- Foreign key: `users(id)`, `ON DELETE SET NULL`.
- Index eksplisit: `eer_submitter_idx` untuk lookup/policy dan relasi.
- Relasi model: `submittedBy(): BelongsTo` menggunakan foreign key `submitted_by` ke `User`.
- Record yang dibuat sebelum migration tetap valid dengan nilai `NULL`; tidak ada actor historis yang boleh ditebak atau di-backfill dari `created_at`.
- Candidate manual baru mengisi ID admin yang mengajukan di server. Nilai ini tidak diterima dari request.
- Ketika user dihapus, FK menjadi NULL dan candidate/review tetap ada. Konsekuensinya, identitas akun pengaju hilang dari relasi; jika audit membutuhkan identitas historis setelah akun dihapus, kebijakan retensi actor snapshot perlu persetujuan privasi tersendiri.

Pencegahan self-approval dilakukan pada backend saat approve: bandingkan ID authenticated reviewer dengan `submitted_by`. Untuk candidate legacy dengan `submitted_by = NULL`, sistem tidak dapat membuktikan siapa submitternya. Rekomendasi: kandidat manual legacy dengan pengaju tak diketahui memerlukan reviewer kedua yang ditunjuk, atau mengikuti kebijakan transisi yang disetujui; jangan menganggap NULL berarti boleh self-approve.

### 3.2 Hubungan revisi: parent, group, dan nomor versi

- `revision_of_record_id`: nullable `BIGINT UNSIGNED`, self-FK ke `external_evacuation_records.id`, `ON DELETE RESTRICT`, index `eer_revision_parent_idx`.
- `revision_group_key`: nullable `CHAR(36)` berisi UUID yang sama untuk semua versi pada satu case.
- `revision_number`: nullable `SMALLINT UNSIGNED`; versi pertama bernilai 1, berikutnya bertambah satu.
- Unique: `(external_data_source_id, revision_group_key, revision_number)` bernama `eer_source_revision_uq`.

Semantik:

1. Candidate baru yang mendukung versioning menjadi root: `revision_of_record_id = NULL`, group UUID baru, revision number 1.
2. Candidate revisi menunjuk ke versi sebelumnya melalui `revision_of_record_id`, membawa group key yang sama, dan menggunakan nomor versi berikutnya.
3. Parent harus berasal dari source dan group yang sama. Karena FK tunggal tidak menegakkan kesamaan source/group maupun nomor parent+1, validasi dilakukan di service/transaction aplikasi.
4. Pembuatan versi berikutnya mengunci root record dengan `SELECT ... FOR UPDATE` di InnoDB, memeriksa tidak ada resubmission aktif yang bersaing, lalu menentukan nomor berikutnya. Unique gabungan menjadi penjaga tambahan terhadap nomor versi ganda.
5. Status versi lama dan review-nya tidak dihapus. Candidate terdahulu `needs_revision` menjadi bukti historis; versi terbaru adalah nomor tertinggi yang diizinkan oleh workflow.

Record lama tanpa group/version fields tetap menjadi root legacy yang valid. Tidak ada backfill migration. Jika candidate lama tersebut secara eksplisit direvisi setelah deployment, alur revisi dapat menetapkan UUID group dan nomor 1 pada root saat membuat child versi pertama dalam satu transaksi, lalu membuat child dengan nomor 2. Tindakan itu adalah perubahan aplikasi pada saat resubmission yang sah, bukan backfill massal.

**Batas constraint aktif tunggal:** unique gabungan mencegah dua row untuk nomor versi sama ketika ketiga kolom memiliki nilai. Di MySQL dan SQLite, unique index mengizinkan beberapa kombinasi dengan kolom NULL, sehingga candidate legacy tanpa group/version tidak ikut dicover. Constraint tersebut juga tidak menyatakan “hanya satu status pending/current”. Karena portable partial unique index berbasis status tidak tersedia secara seragam, satu pending/current per case harus ditegakkan dengan transaksi aplikasi dan lock root. SQLite test tidak membuktikan behavior lock InnoDB. Jika jaminan database-level aktif tunggal diwajibkan, desain alternatif adalah tabel revision group dengan unique group key dan satu pointer `current_record_id`; itu bukan minimum dan memerlukan keputusan tambahan.

### 3.3 Target proposal: `proposal_target_evacuation_post_id`

- Definisi: nullable `BIGINT UNSIGNED`.
- Foreign key: `evacuation_posts(id)`, `ON DELETE RESTRICT`.
- Index: `eer_proposal_target_idx`.
- Relasi model: `proposalTargetEvacuationPost(): BelongsTo` menggunakan FK yang eksplisit.
- Kolom target diisi hanya untuk candidate action `update`; nilai tidak berasal dari ID bebas yang bisa diganti saat approval. Backend memvalidasi target, perubahan status candidate, dan baseline snapshot.
- Candidate create manual dan external candidate legacy membiarkan kolom ini NULL.
- Pada approval update yang sukses, `evacuation_post_id` diisi dengan target yang sama, sementara proposal target dipertahankan sebagai audit trail.
- Restrict mencegah hard delete target selama proposal/history merujuk padanya. Ini konsisten dengan kebutuhan preservasi audit; deactivate tetap dapat dilakukan melalui status operasional.

Pemisahan ini menghindari penggunaan ulang `evacuation_post_id` yang sudah memiliki semantik provenance post terhubung. Public gate hanya boleh memakai `evacuation_post_id` bersama `verification_status=verified`; ia tidak membaca `proposal_target_evacuation_post_id`.

## 4. Nullability dan constraint lama

| Kolom | Candidate legacy | Create manual baru | Revisi/update baru |
|---|---|---|---|
| `submitted_by` | NULL | ID admin dari session | ID pengaju dari session |
| `revision_of_record_id` | NULL | NULL (root) | ID parent versi |
| `revision_group_key` | NULL (legacy root implisit) | UUID baru | UUID root yang sama |
| `revision_number` | NULL (legacy root implisit) | 1 | parent + 1 |
| `proposal_target_evacuation_post_id` | NULL | NULL | target post untuk update proposal saja |

FK nullable hanya diperiksa saat nilainya tidak NULL. `SET NULL` untuk pengaju mempertahankan candidate saat akun dihapus; `RESTRICT` untuk parent/target melindungi rantai revisi dan sasaran proposal dari penghapusan. Tidak ada default yang akan mengubah klasifikasi record lama.

Tidak menambahkan index terpisah tambahan bila index gabungan sudah melayani query dengan prefix sama: unique `(external_data_source_id, revision_group_key, revision_number)` mendukung filter berdasarkan source lalu group, tetapi tidak efisien untuk query group key saja lintas source. Karena revision group unik secara konseptual dalam satu source, scope query sebaiknya selalu menyertakan `external_data_source_id`. Tambahkan index lain hanya jika query plan nyata memerlukannya.

## 5. Perubahan model dan workflow yang diperlukan

### `ExternalEvacuationRecord`

- Tambahkan fillable internal/server-controlled fields `submitted_by`, `revision_of_record_id`, `revision_group_key`, `revision_number`, `proposal_target_evacuation_post_id`; lebih aman identifier/status sensitif diisi via `forceFill()` pada service daripada request mass assignment.
- Tambahkan relasi `submittedBy(): BelongsTo`, `revisionOf(): BelongsTo`, `revisions(): HasMany`, dan `proposalTargetEvacuationPost(): BelongsTo`.
- Cast nomor revisi ke integer bila diperlukan; group key tetap string.
- Validasi bahwa parent dan child source/group cocok. Cegah cycle, revisi candidate final/rejected, target update tidak berubah, serta dua versi pending aktif untuk group yang sama.

### `ExternalDataSource`

- Tidak perlu perubahan schema atau relasi untuk identitas pengaju/revisi/target. Source tetap FK dan lingkup unik `record_key`.
- Flow manual tetap memakai slug stabil yang ada. Pastikan action `create`/`update` diputuskan backend berdasarkan source dan payload yang dibentuk server; jangan mempercayai action dari request.

### `EvacuationPost`

- Tambahkan relasi balik `proposalRecords()` (`HasMany`) ke proposal-target FK untuk dashboard/audit admin.
- Jangan masukkan relation proposal target ke public resource atau scope availability.
- Public gate tidak berubah: verified link tetap berbasis `evacuation_post_id` dan status operasional.

### `EvacuationCandidateReviewController`

- Saat create manual, isi `submitted_by` dari authenticated user, group UUID, version 1; kolom tidak diambil dari request.
- Saat resubmission `needs_revision`, buat row baru yang parent/group/version-nya divalidasi dan `submitted_by` diisi aktor baru.
- Saat proposal update dibuat, isi `proposal_target_evacuation_post_id`, tetapi jangan mengubah post.
- Saat approval update, lock candidate dan target; bandingkan baseline; terapkan patch yang di-allowlist; isi `evacuation_post_id` hanya setelah approval berhasil; tulis review snapshot before/after dalam transaksi.
- Self-approval ditolak bila `submitted_by` sama dengan authenticated reviewer. Link-only approval external legacy tetap menghubungkan provenance saja dan tidak mengubah atribut post.
- `proposal_target_evacuation_post_id` tidak boleh menjadi jalan alternatif yang membuat post terlihat publik.

## 6. Kompatibilitas MySQL 8.4.3 dan SQLite

### MySQL 8.4.3

Semua tabel terkait saat ini InnoDB, dan tipe target FK sama-sama `BIGINT UNSIGNED`; tipe tersebut cocok untuk FK baru. Nama index/FK baru harus eksplisit dan unik per schema, serta tidak melebihi batas identifier MySQL. Kolom ditambahkan nullable agar baris lama tetap lolos constraint. FK `SET NULL` hanya berlaku pada nullable submitted_by; `RESTRICT` pada self-parent/proposal target mencegah penghapusan yang merusak audit.

Metadata aktual memperlihatkan nama index yang sudah ada (`eer_source_record_uq`, `eer_post_idx`, `eer_reviewer_fk`, `eer_status_idx`, `eer_import_identity_idx`) dan nama FK yang sudah ada. Usulan index di atas tidak memakai nama tersebut. Tidak teramati konflik nama pada metadata saat ini; final migration tetap harus memeriksa ulang nama sebelum aktivasi.

### SQLite test

SQLite mendukung FK nullable, self-FK, `RESTRICT`, dan composite unique, tetapi perilaku `ALTER TABLE` bergantung versi SQLite dan grammar Laravel. Foreign key enforcement harus aktif pada koneksi test. Foreign key/unique `NULL` tidak melindungi candidate legacy nullable; ini sejalan dengan semantik MySQL. `lockForUpdate()` tidak memberikan jaminan locking yang setara dengan InnoDB, jadi concurrency invariant hanya dapat diverifikasi dengan test/integration terarah pada MySQL staging terisolasi.

Tidak ada migration atau test yang dijalankan pada fase preflight ini. Tidak dilakukan tes kompatibilitas DDL.

## 7. Migration plan minimal

Setelah desain disetujui dan backup/staging layak:

1. Buat satu forward-only migration baru khusus penambahan lima kolom ke `external_evacuation_records`; gunakan nullable, tipe persis di atas, nama constraint/index eksplisit, dan tanpa backfill.
2. Definisikan `submitted_by` FK `users.id` `nullOnDelete`; `revision_of_record_id` self-FK `restrictOnDelete`; `proposal_target_evacuation_post_id` FK `evacuation_posts.id` `restrictOnDelete`.
3. Buat unique revision identity `(external_data_source_id, revision_group_key, revision_number)`; validasi sebelum eksekusi bahwa constraint tidak bertabrakan dengan struktur/engine yang sebenarnya. Karena data lama akan NULL pada group/version, migration tidak memerlukan backfill untuk unique index.
4. Jangan mengedit foundation migration atau migration ledger.
5. Deploy model yang toleran terhadap NULL sebelum mewajibkan kolom untuk record baru; baru setelah schema aktif ubah flow create/revision.
6. Verifikasi kolom, FK delete rule, index/unique, dan InnoDB di MySQL staging; jalankan migration/test pada SQLite secara terpisah; kemudian minta persetujuan eksplisit sebelum target database operasional.

DDL tambahan tetap memiliki risiko lingkungan sebelumnya berupa error MySQL 3958/SDI. Preflight metadata menunjukkan struktur dan tipe cocok, tetapi tidak membuktikan DDL akan berhasil tanpa masalah SDI. Bila error 3958 terjadi, hentikan operasi, jangan retry/drop/recreate atau manipulasi tablespace/SDI.

## 8. Keputusan yang memerlukan persetujuan sebelum implementasi

1. Setujui `revision_group_key CHAR(36)` UUID dan `revision_number SMALLINT UNSIGNED` sebagai strategi versi, serta aturan legacy root yang tetap NULL sampai revisi pertama.
2. Setujui unique identitas versi dan bahwa satu versi aktif/pending dijaga oleh transaksi/lock aplikasi; jika harus dijamin constraint database lintas driver, setujui tambahan revision-group table/pointer.
3. Setujui target proposal terpisah dari verified link; target proposal dipertahankan setelah approval dan `evacuation_post_id` menjadi verified association.
4. Tetapkan kebijakan self-approval. Rekomendasi: tolak self-approval untuk semua submission baru; candidate manual legacy dengan submitter NULL perlu reviewer berbeda/exception formal karena identitas lamanya tidak dapat dipulihkan dari bukti schema.
5. Setujui `ON DELETE SET NULL` untuk `submitted_by` walaupun actor ID relasional hilang saat user dihapus, atau tetapkan kebijakan retensi akun yang mencegah penghapusan actor bila audit wajib permanen.
6. Setujui bahwa proposal `update` baru dapat menjadi verified record yang tertaut pada post setelah approval tanpa perubahan kontrak API publik, dan gate tetap menggunakan hanya `evacuation_post_id`.

## 9. Penilaian risiko

| Risiko | Penilaian | Pengendalian |
|---|---|---|
| Legacy actor tidak diketahui | Sedang | Biarkan `submitted_by=NULL`; jangan backfill dengan tebakan; pakai review kedua untuk legacy manual |
| Dua versi pending pada satu group | Sedang | Lock root/group dalam transaksi dan validasi status/versi terkini; unique versi mencegah nomor duplikat |
| FK self-revision membuat siklus | Rendah-sedang | Backend menolak parent diri sendiri/cycle dan memastikan nomor parent+1 serta group/source sama |
| Proposal target tercampur dengan provenance verified | Rendah setelah pemisahan | Gunakan FK terpisah; public gate/API tidak membaca kolom proposal |
| DDL error SDI/MySQL 3958 | Sedang-tinggi | Backup verified, staging terisolasi, satu migration, stop tanpa retry/destructive action jika error |
| Perbedaan SQLite vs InnoDB locking | Sedang | SQLite untuk fungsi; MySQL staging untuk locking, FK/DDL dan unique behavior |

## 10. Pernyataan perubahan

Fase 3.4C.6 hanya membaca file migration/model/controller dan metadata schema melalui query read-only. **Tidak ada source code, migration, schema, data, migration ledger, konfigurasi runtime, atau database staging yang diubah.** Tidak ada backup baru, migration, DDL, SQL tulis, seeder, atau pengujian DDL yang dijalankan.

## File dan sumber yang diperiksa

- `database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php`
- `database/migrations/2026_10_21_092628_create_evacuation_posts_table.php`
- `app/Models/ExternalEvacuationRecord.php`
- `app/Models/ExternalDataSource.php`
- `app/Models/EvacuationPost.php`
- `app/Models/EvacuationPostReview.php`
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `routes/web.php`
- `config/database.php` (nama connection dan nilai default nonrahasia; secret tidak dibaca/dilaporkan)
- Metadata read-only Laravel Boost untuk `users`, `evacuation_posts`, `external_data_sources`, `external_evacuation_records`, `evacuation_post_reviews`, serta `information_schema.TABLES`
- `docs/LBS_PHASE_3_4C_5_REVISION_AND_EXISTING_DATA_PROTECTION_DESIGN.md`
