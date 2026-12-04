# Phase 3.4C.7.4 — Proposal Revision & Operational Status Audit Analysis

## Status dan batas pemeriksaan

**Status: ANALYSIS ONLY.** Source code, migration, konfigurasi, dan database tidak diubah. Tidak ada migration, DDL, SQL tulis, atau eksperimen terhadap database live. Temuan berasal dari source repository dan laporan Phase 3.4C.7.2–7.3; kondisi data live seperti jumlah occupancy yang saat ini melebihi capacity tidak diperiksa.

## 1. Kondisi implementasi saat ini

### Proposal perubahan existing post

Phase 3.4C.7.3 menyimpan perubahan nama/lokasi/metadata sebagai EER baru dengan penanda `operation=update_existing`, `proposal_target_evacuation_post_id`, `revision_group_key`, `revision_number=1`, `submitted_by`, snapshot dan fingerprint baseline/usulan. `evacuation_post_id` tetap NULL sampai approval. Submission tidak mengubah post.

Approval proposal berjalan dalam transaksi; mengunci root/EER/post/metadata, membandingkan fingerprint baseline, mencegah self-approval dan versi lama, lalu menerapkan allowlist. Status dan occupancy dikeluarkan dari allowlist. Review menyimpan snapshot before/after. Namun controller saat ini hanya mengizinkan keputusan `rejected` untuk proposal; `needs_revision` tidak tersedia dan tidak ada resubmission proposal.

### Revision manual create

Phase 3.4C.7.2 sudah mempunyai revision chain untuk submission manual `action=create`. Record revisi baru menjadi child immutable; group/version/submitter dicatat; root dan head dikunci; hanya submitter root dapat resubmit; self-approval dicegah; review setiap versi dipertahankan. Workflow ini tidak menganggap semua EER manual sebagai jenis operasi yang sama: proposal update memiliki penanda operasinya sendiri.

Public gate tetap berdasarkan EER verified yang terhubung lewat `evacuation_post_id` serta status post bukan `inactive`. Proposal pending memiliki `evacuation_post_id=NULL`; jangan mengubah gate tersebut.

## 2. Jalur perubahan status, occupancy, dan capacity

| Jalur | Perilaku yang ditemukan | Actor/authorization | Audit/transaksi saat ini |
|---|---|---|---|
| Admin dashboard `DELETE /dashboard-operasional/tempat-evakuasi/{post}` | `EvacuationPostManagementController::destroy()` mengubah `status` menjadi `inactive`; tidak menghapus post | Middleware `auth` + `admin`; `EnsureAdmin` mensyaratkan akun aktif dan role admin | Satu `update()` tanpa transaksi eksplisit dan tanpa history/event |
| Admin form proposal | `capacity` dapat diusulkan; `status` dan `current_occupancy` dilarang | Admin aktif | Tersimpan dalam EER; approval transaksional, tercatat di `EvacuationPostReview::changes_snapshot` |
| Approval manual create | Membuat post baru `inactive`, `current_occupancy=0`; capacity dapat diisi dari candidate | Admin aktif, reviewer melalui candidate workflow | Dalam transaksi yang sama dengan EER/review; ini inisialisasi post baru, bukan update post existing |
| Approval external candidate ke existing post | Menautkan EER ke post existing; tidak mengubah status, occupancy, atau detail post | Admin aktif | Dalam transaksi; EER/review dicatat, post tidak diperbarui |
| API evakuasi publik | `GET /api/v1/evacuation-posts`; `POST nearby` dan `POST directions` menerima koordinat pencarian/rute | Publik, rate limit pada nearby/directions | Read-only terhadap post; tidak menerima mutasi status/occupancy |
| Halaman publik web | Menampilkan post melalui query `publiclyAvailable()` | Publik | Read-only |

Tidak ditemukan jalur aplikasi yang menulis `current_occupancy` setelah post dibuat. Form manajemen tidak mempunyai input occupancy dan status sudah dikeluarkan dari form proposal. Route PATCH lama tetap ada tetapi `update()` mengembalikan HTTP 409 dan tidak menulis. Model `EvacuationPost::$fillable` masih memuat `status` dan `current_occupancy`; ini bukan jalur HTTP publik saat ini, tetapi semua kode baru tetap harus menghindari mass assignment request langsung.

### Capacity dan occupancy

Migration `evacuation_posts` mendefinisikan `capacity` sebagai nullable unsigned integer dan `current_occupancy` sebagai unsigned integer default 0. Form proposal menerima capacity >= 0. Tidak ditemukan validasi bahwa capacity usulan tidak boleh lebih kecil dari occupancy saat ini. Karena occupancy tidak masuk baseline fingerprint proposal, nilainya dapat berubah setelah proposal dibuat tanpa menyebabkan stale fingerprint; approval harus memeriksa ulang invariant capacity/occupancy saat post dikunci.

## 3. Kesenjangan proposal revision workflow

1. Candidate update proposal belum dapat diputuskan `needs_revision`; UI dan controller hanya mengizinkan `rejected`.
2. Route/form resubmission yang ada hanya menerima EER manual create dengan `manual_submission.action=create`; proposal update sengaja tidak memenuhi guard tersebut.
3. Belum ada pembentukan child EER proposal, versi baru, atau penghitungan fingerprint baseline baru.
4. Belum ada jaminan bahwa target proposal tetap sama di sepanjang chain revisi, karena chain proposal belum tersedia.
5. Record proposal lama memang immutable pada approval/rejection; sifat ini perlu dipertahankan untuk revisi.
6. Schema saat ini telah mempunyai `submitted_by`, `revision_of_record_id`, `revision_group_key`, `revision_number`, `proposal_target_evacuation_post_id`, FK self-reference, dan unique `(external_data_source_id, revision_group_key, revision_number)`. Berdasarkan kebutuhan alur saja, tidak tampak kolom tambahan wajib untuk revision chain proposal.

## 4. Rancangan proposal resubmission

### Versi dan ownership

- Keputusan `needs_revision` hanya berlaku untuk proposal `update_existing` yang masih `pending_review` dan merupakan head. Simpan reason/instruksi reviewer melalui `EvacuationPostReview`, lalu ubah status EER tersebut menjadi `needs_revision` dalam transaksi.
- Hanya submitter root yang boleh resubmit. Akun harus masih aktif dan admin karena route manajemen saat ini dibatasi `EnsureAdmin`. `submitted_by` pada child diisi dari authenticated actor; sebelum insert, pastikan actor sama dengan `submitted_by` root agar ownership satu chain tidak berpindah.
- Resubmit hanya diizinkan untuk head terbaru berstatus `needs_revision`. `rejected` dan `verified` final; versi lama yang sudah mempunyai child tidak dapat disubmit/approve.
- Child dibuat sebagai EER baru; jangan mutasi payload, fingerprint, status, atau review lama kecuali keputusan yang baru memang diproses terhadap head tersebut. `revision_of_record_id` menunjuk head yang meminta revisi, group tetap sama, revision number `head + 1`, parent/root/version chain divalidasi, dan unique constraint menjadi proteksi akhir.
- `proposal_target_evacuation_post_id` pada child wajib sama dengan target root dan seluruh parent. Ambil target dari chain terkunci, bukan request. `evacuation_post_id` tetap NULL sampai approval child berhasil.

### Snapshot, stale handling, dan idempotency

- Pada resubmission, ambil baseline terkini dari post dan metadata target setelah mengunci target. Hitung ulang `baseline_snapshot`, manifest dan baseline fingerprint; jangan menyalin fingerprint versi sebelumnya.
- Form revisi perlu menampilkan instruksi reviewer, usulan lama, nilai post/metadata terkini, dan perbedaan bila target berubah sejak proposal awal. Submitter harus dapat melihat bahwa proposal versi baru menggunakan baseline saat ini, agar perubahan pihak lain tidak tertimpa tanpa disadari.
- Simpan proposed payload/fingerprint canonical yang baru. Parent proposal dan seluruh `EvacuationPostReview` lama tetap dapat dibaca.
- Gunakan token UUID baru dan record key baru per resubmission. Di dalam transaksi, lock root/group, head, dan target dengan urutan yang konsisten. Cari token yang sudah ada sebelum menolak karena status head telah berubah, agar retry token + payload identik mengembalikan child yang sama. Token sama dengan target/parent/submitter/payload berbeda harus ditolak. Unique constraint revision tetap menangani perlombaan versi.
- Persetujuan tetap mensyaratkan reviewer berbeda dari submitter child, `pending_review`, head terbaru, target tetap, fingerprint baseline saat ini cocok, dan payload fingerprint valid. Proposal lama tidak dapat disetujui sesudah child terbentuk.
- Record legacy dengan submitter/group/version NULL tetap ditahan untuk rekonsiliasi manusia; jangan menebak actor atau target.

### Interaksi dengan approval dan stale snapshot

Fresh baseline pada resubmission berarti proposal child memulai pemeriksaan stale dari snapshot baru yang terlihat oleh pengaju. Perubahan target antara resubmission dan approval tetap memicu HTTP 409. Jika kapasitas diusulkan, selain fingerprint baseline, approval harus memeriksa kapasitas terhadap `current_occupancy` terkini di bawah lock; perubahan occupancy tidak otomatis menjadi alasan stale, tetapi usulan capacity yang membuat occupancy melewati capacity harus ditolak tanpa menulis post/EER verified/review approval.

## 5. Rancangan operational status dan occupancy audit

### Pemisahan command

- Proposal update tetap untuk identitas, lokasi, fasilitas, kontak, wilayah, sumber dan capacity. Tidak boleh mengubah `status` atau `current_occupancy`.
- Status operasional menggunakan aksi eksplisit (`PATCH status`), bukan semantik `DELETE`. Nonaktifkan menjadi transisi `status -> inactive` dengan alasan dan actor; post tidak dihapus.
- Occupancy menggunakan aksi terpisah (`PATCH occupancy`) yang menetapkan angka absolut tervalidasi, bukan increment/decrement tanpa proteksi retry. Catat alasan/jenis pencatatan sesuai kebijakan operasional.
- Tentukan daftar transisi status dan makna setiap nilai sebelum implementasi. Nilai yang ada di schema/source: `active`, `available`, `almost_full`, `full`, `inactive`. Jangan menganggap `active` identik dengan `available`; public gate saat ini hanya mengecualikan `inactive`.

### Transaction dan audit record

Gunakan service/domain operation bersama untuk web dan API. Dalam satu transaksi:

1. Otorisasi actor dan validasi request.
2. `lockForUpdate()` pada post.
3. Periksa expected/current state serta aturan capacity.
4. Simpan nilai status/occupancy yang diizinkan.
5. Tambahkan audit event immutable.

Jika salah satu langkah gagal, rollback perubahan post dan event. No-op tidak perlu membuat event baru; response tetap mengembalikan state aktual. Untuk permintaan mobile yang dapat diulang saat koneksi pulih, sediakan request UUID/idempotency key atau expected current value agar retry tidak menggandakan perubahan/history.

### Skema audit additive yang direkomendasikan

Buat tabel khusus, misalnya `evacuation_post_operational_events`, bukan memakai `incident_histories` secara langsung:

- `id` primary key.
- `evacuation_post_id` BIGINT UNSIGNED NOT NULL, FK `evacuation_posts`, ON DELETE RESTRICT agar audit tidak ikut terhapus.
- `actor_id` BIGINT UNSIGNED NULL, FK `users`, ON DELETE SET NULL agar actor deletion tidak menghapus event.
- `action_type` VARCHAR, misalnya `status_changed`, `occupancy_changed`, `capacity_changed`, atau `post_created`.
- `before_values` dan `after_values` JSON, hanya berisi field yang berubah.
- `reason` TEXT nullable; wajib untuk perubahan/pengecualian yang ditentukan kebijakan.
- `source_channel` VARCHAR nullable (`web`, `mobile`, atau proses admin lain).
- `source_proposal_record_id` nullable FK EER untuk perubahan capacity yang berasal dari approval proposal, dengan delete behavior RESTRICT.
- `occurred_at` timestamp dan `created_at`.
- Index `(evacuation_post_id, occurred_at)` dan `(actor_id, occurred_at)`; unique request UUID bila idempotency mobile dimasukkan ke scope.

Log bersifat append-only: tidak ada endpoint update/delete untuk event. Perubahan `capacity` dari proposal tetap dicatat dalam snapshot `EvacuationPostReview`; bila satu timeline operasional diperlukan, tulis event `capacity_changed` dari transaksi approval yang sama dan hubungkan ke proposal/review. Jangan menulis event sebelum transaksi post berhasil.

### Audit infrastructure yang sudah ada

Project memiliki `IncidentHistory` dengan `actor_id`, `old_status`, `new_status`, `notes`, serta relasi ke `disaster_reports` atau `sos_requests`. `DisasterOperationsService` mengubah status, mengunci record, dan membuat history dalam transaksi. Ini memberi pola transaksi/audit yang dapat diikuti.

Namun tabel tersebut tidak memiliki relasi ke `evacuation_posts`, tidak menyimpan JSON before/after untuk occupancy/capacity, dan FK report/SOS saat ini cascade delete. Memaksanya menjadi audit evakuasi akan menggabungkan domain berbeda dan membuat retensi/semantik kurang jelas. Tidak ditemukan event observer atau generic append-only audit ledger yang bisa digunakan tanpa perubahan schema. Rekomendasi: tabel khusus additive untuk event operasional evakuasi.

## 6. Authorization dan integritas data

### Authorization aktual

- `EnsureAdmin` memerlukan user aktif dengan role `admin`. Semua route `/dashboard-operasional/tempat-evakuasi` dan `/dashboard-operasional/kandidat-evakuasi` berada dalam grup admin.
- Middleware `operational-dashboard` menerima user aktif dengan role operasional: admin dan `petugas_lapangan`. Namun middleware itu hanya membuka dashboard umum; ia tidak melindungi atau memberi petugas akses ke route pengelolaan evakuasi.
- `EnsureOfficer` juga menerima petugas lapangan/admin untuk operasi laporan/SOS, bukan evakuasi.
- Role masyarakat tidak dapat mengakses route dashboard admin.
- API evakuasi saat ini tidak memiliki route create/update/delete. Endpoint GET daftar dan POST nearby/directions hanya membaca/mencari/routing. Dengan demikian Flutter saat ini tidak dapat mengubah status atau occupancy lewat API evakuasi.

Belum ada dasar source code untuk menyatakan petugas lapangan berhak mengubah status/occupancy pos evakuasi. Keputusan paling aman untuk implementasi awal adalah admin aktif saja; jika kelak petugas diizinkan, tentukan scope lokasi/penugasan yang dapat dikelolanya dan uji authorization per post. Jangan memberi akses hanya karena petugas sudah dapat mengubah status laporan/SOS.

### Invariant yang perlu diterapkan

- `current_occupancy >= 0` (sudah didukung unsigned column), dan jika `capacity` tidak NULL maka occupancy tidak boleh melebihi capacity.
- Validasi capacity pada waktu submission saja tidak cukup. Check ulang di approval proposal di bawah row lock karena occupancy dapat berubah setelah usulan dibuat.
- Service occupancy dan proposal approval harus mengunci post yang sama sehingga update simultan tidak bisa membuat occupancy melewati capacity.
- Perubahan status harus mengikuti transisi yang didefinisikan dan menyimpan reason bila kebijakan mewajibkan.
- Field actor, old/new values, action, request id, dan target tidak boleh diterima sebagai nilai otoritatif dari request; backend mengambil actor dan baseline dari state terkunci.
- Sebelum menambah CHECK constraint database, lakukan preflight read-only untuk mengidentifikasi record yang melanggar invariant. Audit ini tidak memeriksa isi live DB dan tidak mengasumsikan seluruh record sudah valid.

## 7. Dampak schema dan kebutuhan migration

### Proposal revision

Tidak ada migration yang tampak diperlukan: kolom actor/group/version/parent/target serta unique index dan self-FK sudah ditambahkan dan aktif menurut laporan Phase 3.4C.6.4. Validasi tabel live tidak dilakukan pada Phase analisis ini. Implementasi nanti harus tetap memakai koneksi schema yang sudah ada dan tidak mengubah migration historis.

### Operational audit

Perlu satu migration additive untuk tabel event khusus. Jangan mengubah `evacuation_posts` atau tabel `incident_histories` untuk memaksa penggabungan. Pertimbangkan request UUID unik jika API mobile perlu retry-safe. FK post RESTRICT dan actor SET NULL mempertahankan event sambil mengizinkan pemeliharaan akun sesuai kebijakan.

Aturan `capacity >= current_occupancy` dapat dijaga pertama-tama pada service transaksional dengan row lock. Constraint CHECK tambahan hanya diputuskan setelah kondisi data live dan kompatibilitas target MySQL/SQLite diverifikasi; migration belum dibuat.

## 8. File yang perlu diubah saat implementasi disetujui

### Proposal revision

- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `app/Http/Controllers/Web/EvacuationPostManagementController.php` atau controller/action proposal khusus
- `app/Services/EvacuationPostProposalService.php`
- `routes/web.php`
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/create.blade.php` (atau form revisi proposal khusus)
- `tests/Feature/EvacuationPostProposalTest.php`
- `tests/Feature/EvacuationCandidateReviewTest.php`

### Operational audit dan Flutter API

- Migration additive baru untuk `evacuation_post_operational_events`.
- Model baru `EvacuationPostOperationalEvent` dan relasi pada `EvacuationPost`/`User`.
- Service bersama untuk transition status, occupancy, capacity check, dan event write.
- Controller/Form Request web dan admin UI untuk status/occupancy.
- API admin/operasional dengan auth Sanctum dan middleware role yang disepakati; route publik evakuasi tetap read-only.
- `routes/web.php`, `routes/api.php`, view dashboard operasional.
- Flutter `mobile/lib/evacuation/evacuation_service.dart`, model dan UI yang relevan untuk petugas/admin sesuai keputusan role.
- Tests untuk authorization, state transition, audit event, idempotency, capacity invariant, and public gate.

`EvacuationPostController` publik dan `EvacuationPostResource` hanya perlu diubah jika response operasional yang sama memang diperlukan oleh UI. Public verification gate tidak diubah.

## 9. Rekomendasi urutan implementasi

1. Setujui aturan actor: admin-only atau cakupan petugas, status transition matrix, reason policy, dan kebijakan ketika capacity usulan di bawah occupancy.
2. Lakukan preflight read-only khusus data occupancy/capacity dan migration/schema yang aktif; tidak boleh mengasumsikan data live valid.
3. Implementasikan proposal `needs_revision`/resubmission lebih dulu dengan target tetap, group locking, baseline baru, token retry, actor ownership, serta approval head-only.
4. Tambahkan tabel audit event secara additive dan model/service audit immutable.
5. Ganti aksi `DELETE` nonaktifkan dengan aksi status eksplisit; pertahankan route lama hanya jika perlu compatibility, tetapi pastikan semua jalan menghasilkan audit event.
6. Tambahkan API mutasi terautentikasi untuk Flutter melalui service bisnis yang sama; pertahankan endpoint publik daftar/nearby/directions tetap baca saja.
7. Jalankan focused SQLite tests, Pint, dan seluruh test suite. Setelah tersedia MySQL terisolasi, uji konkurensi occupancy vs capacity dan approval proposal; SQLite tidak membuktikan InnoDB locking.
8. Smoke test browser dan Flutter dengan admin/petugas sesuai role final. Periksa bahwa tidak ada mutasi status/occupancy dari user masyarakat.

## 10. Risiko dan test cases

### Risiko

- Deactivation saat ini tidak menghasilkan audit trail; perubahan historis tidak dapat direkonstruksi dari implementasi ini.
- Occupancy belum mempunyai jalur update aplikasi, sehingga API/Flutter perlu desain backend sebelum tombol mobile dibuat.
- Capacity proposal dapat menurunkan capacity di bawah occupancy karena invariant belum diterapkan pada approval.
- Proposal stale snapshot saat ini tidak mencakup occupancy; validasi capacity perlu check terpisah di bawah lock.
- `IncidentHistory` punya cascading FK ke domain report/SOS dan tidak memuat before/after occupancy; tidak cocok sebagai solusi tanpa perubahan semantik.
- SQLite test tidak membuktikan lock/concurrency MySQL.
- Data legacy null actor/version atau data capacity/occupancy yang tidak konsisten harus ditangani dengan review, bukan backfill tebakan.

### Test proposal revision

- `needs_revision` membuat review reason dan status konsisten; status lain tidak dapat resubmit.
- Pengaju root aktif dapat membuat child; admin lain, petugas, masyarakat, dan akun nonaktif ditolak.
- Child baru memiliki parent=head, group/target tetap, version=head+1, actor yang benar, payload/fingerprint baru, baseline fresh, dan `evacuation_post_id=NULL`.
- Parent payload, fingerprint, dan review history tidak berubah.
- Retry token/payload identik tidak menggandakan EER; token sama dengan payload/target/parent berbeda ditolak.
- Approval hanya pada head terbaru; parent tidak bisa diapprove setelah child ada; target spoof/mismatch ditolak.
- Self-approval tetap 403; baseline berubah setelah resubmission menghasilkan 409 tanpa perubahan post/EER/review approval.
- `rejected`, `verified`, legacy tanpa actor, dan batas revision number tidak dapat resubmit.
- Manual create revision chain dan external link-only approval tetap lulus; post baru dari manual create tetap inactive; public gate tetap sama.

### Test operational status/occupancy

- Role admin diperbolehkan; petugas mengikuti kebijakan yang disetujui; masyarakat/nonaktif ditolak.
- Endpoint publik tidak menerima/menerapkan field `status`, `current_occupancy`, atau `capacity`.
- Transisi status yang diizinkan berhasil, transisi invalid ditolak, dan deactivation menulis audit.
- Occupancy update menyimpan nilai absolut dan event before/after serta actor, waktu, action, channel, reason.
- Occupancy di bawah nol, melebihi capacity, atau capacity di bawah occupancy ditolak; capacity NULL mengikuti kebijakan yang disepakati.
- Occupancy dan audit event commit/rollback atomik.
- Idempotent retry tidak mengubah occupancy atau menambah event ganda; expected value stale menghasilkan 409.
- Perubahan capacity proposal divalidasi lagi saat approval; current occupancy/status tidak tertimpa.
- Audit event append-only tetap tersedia walau actor dihapus; delete post ditahan oleh FK history.
- Riwayat external/manual/proposal, response API Flutter, dan public verification gate tetap kompatibel.

## File yang diperiksa

- `app/Http/Controllers/Web/EvacuationPostManagementController.php`
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `app/Http/Controllers/Web/EvacuationPostController.php`
- `app/Http/Controllers/Api/EvacuationPostController.php`
- `app/Http/Resources/EvacuationPostResource.php`
- `app/Services/EvacuationNearbyService.php`
- `app/Services/EvacuationPostProposalService.php`
- `app/Services/DisasterOperationsService.php`
- `app/Models/EvacuationPost.php`
- `app/Models/EvacuationPostMetadata.php`
- `app/Models/ExternalEvacuationRecord.php`
- `app/Models/EvacuationPostReview.php`
- `app/Models/IncidentHistory.php`
- `app/Models/User.php`
- `app/UserRole.php`
- `app/Http/Middleware/EnsureAdmin.php`
- `app/Http/Middleware/EnsureOfficer.php`
- `app/Http/Middleware/EnsureOperationalDashboardRole.php`
- `routes/web.php`
- `routes/api.php`
- `resources/views/operational-dashboard/evacuation-posts/index.blade.php`
- `resources/views/operational-dashboard/evacuation-posts/form.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`
- `database/migrations/*create_evacuation_posts_table.php`
- `database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php`
- `database/migrations/2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records.php`
- `database/migrations/*create_incident_histories_table.php`
- `docs/LBS_PHASE_3_4C_7_2_IMPLEMENTATION_REPORT.md`
- `docs/LBS_PHASE_3_4C_7_3_IMPLEMENTATION_REPORT.md`
