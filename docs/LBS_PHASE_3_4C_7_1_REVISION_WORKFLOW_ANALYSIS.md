# Phase 3.4C.7.1 — Revision Workflow Implementation Analysis

## 1. Ringkasan

Schema fondasi revisi Phase 3.4C.6.1 sudah aktif dan terverifikasi. Kolom yang dibutuhkan untuk actor, revision chain, serta target proposal sudah tersedia. Akan tetapi, source saat ini belum menggunakan kolom-kolom tersebut untuk submission manual, resubmission, self-approval prevention, atau proposal update.

Temuan paling berisiko:

1. Pengajuan manual membuat EER `pending_review`, tetapi tidak mengisi `submitted_by`, `revision_group_key`, `revision_number`, maupun `revision_of_record_id`. Admin pengaju dapat meninjau dan menyetujui kandidat yang sama.
2. `EvacuationPostManagementController::update()` mengubah langsung field identitas/lokasi, kapasitas, fasilitas, kontak, metadata sumber/wilayah, sekaligus status operasional. Perubahan itu tidak membuat EER proposal atau review history. Provenance terverifikasi yang sudah ada tetap terhubung sehingga data yang telah diubah tanpa review masih lolos public verification gate.
3. Tombol nonaktif menjalankan soft deactivation dengan menyetel `status=inactive`; ia tidak menghapus record. Namun aksi tersebut dan pilihan status pada form edit tidak menghasilkan audit history operasional.

Approval kandidat saat ini sudah memakai transaksi, row lock atas EER, pemeriksaan status final, dan untuk link existing juga lock atas post. Riwayat review append-only. Hal ini adalah fondasi yang baik untuk dipertahankan, tetapi tidak menyelesaikan self-review maupun stale target proposal.

## 2. Kondisi aktual

### Submission manual

`EvacuationPostManagementController::store()` memvalidasi sumber dan kecocokan koordinat/wilayah, membuat/memakai sumber manual, lalu membuat EER melalui `firstOrCreate()` di dalam transaksi. Kandidat berstatus `pending_review`; belum ada `EvacuationPost` publik. `submission_token` menjadi bagian `record_key`, dan fingerprint payload mencegah token yang sama dipakai untuk data berbeda. Tes `EvacuationManualProvenanceTest` membuktikan submission awal, idempotency token, penolakan token dengan payload berbeda, serta penolakan field server-controlled.

Kolom actor/revisi baru tidak diisi. Pencarian pemakai EER dalam `app/` menemukan controller submission/review ini saja; tidak ditemukan writer importer lain yang mengisi revision chain.

### Review dan approval

`EvacuationCandidateReviewController` menyediakan list, detail, approve, reject, dan `needs_revision`. Semua route kandidat ada dalam grup `auth` dan middleware `admin`. Middleware `EnsureAdmin` mensyaratkan akun aktif dan role `admin`; form Blade menggunakan CSRF.

`approve()` mengizinkan status `pending_review` **dan** `needs_revision`. Dalam transaksi, ia mengunci EER dan menolak keputusan ulang setelah status final. Target existing dikunci, lalu hanya ditautkan: data post existing tidak ditimpa. Target baru dibuat dengan status `inactive`; submission manual juga membuat metadata wilayah/sumber. Keputusan dan snapshot approval ditambahkan pada `evacuation_post_reviews`.

`decide()` mewajibkan alasan untuk `rejected`/`needs_revision`, mengunci EER, mengubah status kandidat, dan menambahkan review history. Status `rejected` dan `verified` terminal; status `needs_revision` dapat diputuskan lagi pada EER yang sama. Belum ada resubmission sebagai record versi baru atau pemeriksaan `submitted_by` terhadap reviewer.

### Edit, deactivation, dan public gate

Route `/dashboard-operasional/tempat-evakuasi` dan `/kandidat-evakuasi` hanya untuk admin aktif. Form edit saat ini memuat nama, kategori, alamat, koordinat, deskripsi, kapasitas, fasilitas, kontak, **dan status operasional**. Update langsung menyimpan nilai post dan `EvacuationPostMetadata` di transaksi. Route `DELETE` tidak menghapus post; ia mengubah status menjadi `inactive`.

`EvacuationPost::scopeVerifiedForPublic()` memakai relasi `externalRecords()` pada `evacuation_post_id` dan mewajibkan `verification_status=verified`. `scopePubliclyAvailable()` juga menolak status `inactive`. Controller web dan API publik serta layanan nearby memakai scope tersebut. Tidak ditemukan endpoint admin API Flutter untuk kandidat/revisi; API evacuation post yang ditemukan adalah API publik.

### Test yang tersedia

- `EvacuationManualProvenanceTest`: submission manual awal, idempotency, payload token berbeda, otorisasi dan field terlarang.
- `EvacuationCandidateReviewTest`: history `needs_revision`/reject, link existing tanpa overwrite, post baru inactive, validasi metadata manual, rollback transaksi.
- `EvacuationPostManagementTest`: mengharapkan admin dapat mengedit post secara langsung dan menonaktifkannya; tes ini perlu diubah ketika direct edit dilindungi.
- `EvacuationPublicVerificationGateTest`: list/detail/nearby/directions dan location-analysis tetap menolak post tanpa provenance terverifikasi.
- `EvacuationProvenanceModelsTest`: relasi dan field mass assignment.

Feature tests memakai `RefreshDatabase` dan `phpunit.xml` mengatur SQLite `:memory:`. Test yang ada belum membuktikan row-lock atau konkurensi MySQL/InnoDB.

## 3. Gap dan risiko

| Risiko | Dampak |
|---|---|
| `submitted_by` kosong untuk pengajuan baru | Reviewer tidak dapat membuktikan bahwa dirinya bukan pengaju; self-approval saat ini mungkin |
| Kolom revision belum dipakai | `needs_revision` tidak menghasilkan versi baru; tidak ada immutable version chain atau proteksi versi lama |
| Update post langsung | Perubahan lokasi terverifikasi tidak melalui review; review/provenance tidak merekam perubahan |
| Status operasional ada di form identitas | Editor dapat mengubah status dan data identitas dalam satu operasi; tidak ada pemisahan actor/audit |
| Approval tidak menguji submitter | Tidak ada larangan self-approval di controller/service atau test |
| Belum ada target snapshot/fingerprint | Approval proposal pada target yang berubah dapat menimpa data baru atau stale |
| Unique group/version tidak menegakkan rantai lengkap | FK hanya memastikan parent ada; kesamaan sumber/group dan nomor parent+1 perlu validasi aplikasi/transaksi |
| Kolom nullable untuk legacy | Record manual lama dengan `submitted_by=NULL` mempunyai pengaju tidak diketahui; self-approval tidak bisa dibuktikan hanya dari database |
| Audit status operasional belum ada | Perubahan active/available/almost_full/full/inactive tidak menyimpan actor dan before/after |

## 4. Desain workflow revisi manual

### A. Submission awal

Di dalam transaksi, backend membuat EER baru melalui mekanisme internal:

- `verification_status=pending_review`.
- `submitted_by` dari authenticated user, bukan dari request.
- `revision_group_key` UUID baru.
- `revision_number=1`.
- `revision_of_record_id=NULL`.
- `proposal_target_evacuation_post_id=NULL` untuk create baru.
- `evacuation_post_id=NULL` sampai kandidat disetujui.
- Payload allow-listed dan evidence disimpan pada `normalized_payload`; `record_key` unik dalam source dan tetap mengikat idempotency token/fingerprint.

Tidak ada row `evacuation_posts` sebelum approval.

### B. Request revision dan resubmission

Reviewer yang berbeda dari pengaju dapat meminta revisi dengan alasan wajib. EER lama tetap utuh dengan status `needs_revision`, dan satu baris baru dicatat di `evacuation_post_reviews`.

Pengaju memperbaiki data dengan membuat **EER baru**, bukan mengubah EER lama. Resubmission hanya diterima jika versi sebelumnya adalah versi terbaru, sumbernya manual, dan statusnya `needs_revision`. Dalam transaksi yang mengunci root EER/grup:

- Salin `revision_group_key`.
- Isi `revision_of_record_id` dengan ID versi tepat sebelumnya.
- Isi `revision_number` dengan nomor sebelumnya + 1.
- Isi `submitted_by` dengan aktor pengaju ulang.
- Beri `record_key` baru yang deterministik/unik untuk grup dan nomor versi, serta fingerprint payload untuk retry.
- Set status versi baru `pending_review` dan simpan bukti/payload versi baru.

Unique `eer_source_revision_uq` mencegah duplikat nomor versi jika seluruh komponennya non-null. Semua versi lama dan review history dipertahankan. Jika resubmission bersamaan, lock root menserialkan penentuan nomor; unique key menjadi lapisan proteksi terakhir. Retry dengan token dan fingerprint sama harus idempotent; payload berbeda pada token sama ditolak.

`rejected` bersifat terminal dan tidak dapat diresubmit. Pengaju harus memulai submission/group baru jika ingin mengajukan ulang setelah rejection. `needs_revision` berarti versi itu menunggu pengganti; keputusan/history lamanya tetap tersimpan. UI menampilkan versi terbaru sebagai kandidat kerja dan versi lama sebagai riwayat.

### C. Larangan self-approval dan versi lama

Di dalam transaksi, setelah row terkunci, bandingkan `submitted_by` dan ID reviewer. Tolak dengan 403/409 jika sama. Approval hanya boleh untuk versi terbaru yang berstatus `pending_review`; versi yang punya child/revisi lebih baru tidak dapat disetujui. Lakukan pengecekan kembali di dalam lock, bukan hanya sebelum transaksi.

Untuk EER lama yang `submitted_by=NULL`, identitas pengaju tidak dapat dipastikan. Jangan melakukan backfill dengan tebakan. Untuk kandidat manual legacy, pilihan aman adalah menahan approval sampai pengaju dapat direkonsiliasi/dibuktikan atau menggunakan prosedur dua-admin dengan review history yang eksplisit; jangan menganggap NULL otomatis membuktikan tidak ada self-review. EER eksternal yang dibuat sistem tanpa pengaju manusia dapat mengikuti kebijakan sumber terpisah yang terdokumentasi.

## 5. Desain proposal perubahan data operasional

Submission proposal membuat EER baru dengan `proposal_target_evacuation_post_id` sebagai target tetap, sementara `evacuation_post_id` tetap NULL. EER yang hanya menautkan sumber eksternal ke post terus memakai `evacuation_post_id` dan perilaku link-only saat ini; kedua makna ini tidak dicampur.

Saat proposal dibuat, backend mengunci post dan metadata target, lalu menyimpan payload usulan serta snapshot/fingerprint baseline kanonis dalam `normalized_payload`. Snapshot mencakup semua field yang dapat diusulkan: nama, kategori, deskripsi, alamat, koordinat, kapasitas, fasilitas, kontak, dan metadata administrasi/referensi sumber. Nilai null juga harus direpresentasikan agar penghapusan nilai dapat dideteksi. Hash dihitung dari daftar field tetap dan urutan/canonical encoding yang konsisten.

Saat approval:

1. Jalankan transaksi InnoDB; ambil lock dalam urutan konsisten (root/grup, EER versi, target post, lalu metadata).
2. Pastikan actor berbeda dari submitter, status masih `pending_review`, versi adalah head, dan `proposal_target_evacuation_post_id` tidak berubah.
3. Baca snapshot target terkini di bawah lock. Jika fingerprint tidak sama, batalkan dengan HTTP 409 dan minta proposal baru/rebase; jangan menimpa perubahan yang lebih baru.
4. Terapkan hanya allow-list field data dan metadata. Catat before/after, hash, target ID, dan reviewer dalam `EvacuationPostReview::changes_snapshot`.
5. Jangan ubah `status` atau `current_occupancy` lewat proposal. Setelah berhasil, set kandidat verified dan tautkan `evacuation_post_id` hanya ke post ID yang sama dengan `proposal_target_evacuation_post_id`.
6. Jika langkah mana pun gagal, rollback seluruh update post, metadata, EER, dan review.

Proposal pending tidak membuat post berubah dan tidak menambah provenance verified publik. Proposal tidak dapat dialihkan ke post lain. Public gate tetap tidak berubah dan tetap bergantung pada EER verified yang `evacuation_post_id`-nya menunjuk post target yang tepat.

Perubahan metadata target juga harus masuk fingerprint dan snapshot. `EvacuationPostMetadata` yang tersedia sudah menyediakan kolom wilayah dan sumber yang diperlukan.

## 6. Proteksi CRUD dan matriks otorisasi

| Aktor | Mengirim create/revision/proposal | Memutuskan review | Mengubah status operasional |
|---|---|---|---|
| Guest/masyarakat | Ditolak | Ditolak | Ditolak |
| Petugas lapangan | Ditolak pada route admin yang ada | Ditolak | Ditolak pada route ini |
| Admin aktif yang mengajukan | Boleh | **Tidak boleh memutuskan EER miliknya** | Boleh melalui aksi operasional terpisah |
| Admin aktif reviewer berbeda | Boleh sebagai pengaju untuk record sendiri | Boleh untuk record bukan miliknya | Boleh sesuai otorisasi operasional |
| Admin nonaktif | Ditolak | Ditolak | Ditolak |

Role admin aktif sudah ditegakkan oleh `EnsureAdmin`. Self-review harus menjadi aturan domain di backend/service dan diuji; menyembunyikan tombol di Blade saja tidak cukup.

Ganti update langsung di `/dashboard-operasional/tempat-evakuasi/{id}` dengan pengajuan proposal untuk field identitas/lokasi/sumber. Jangan biarkan `PATCH` lama memperbarui field tersebut sebagai fallback. Status active/available/almost_full/full/inactive harus punya endpoint/form terpisah yang hanya menerima `status` (dan occupancy melalui aksi yang sesuai), tidak pernah mengubah `verification_status`. Hapus pilihan status dari form edit identitas.

Rute nonaktifkan saat ini tidak menghapus post, tetapi perlu dipindahkan ke aksi status eksplisit. Jika status operasional harus memiliki audit trail actor dan before/after, schema `evacuation_post_reviews` tidak tepat digunakan karena berisi keputusan provenance. Tambahkan event audit operasional terpisah secara additive atau gunakan audit/event system persisten yang memang telah tersedia; audit code ini tidak menemukan tabel khusus status operasional. Jangan mencampur event operasional dengan approval provenance.

## 7. Authorization, konsistensi, dan keamanan

- Pertahankan `auth` + `admin` aktif untuk halaman dan aksi admin, CSRF web, server-side validation, dan allow-list field.
- Jangan menerima `submitted_by`, group/revision IDs, verification status, reviewer, target post, atau `evacuation_post_id` dari request mentah. Target proposal hanya ditetapkan melalui alur internal yang memverifikasi izin/keadaan target.
- Catat alasan mandatory untuk `needs_revision` dan rejection; snapshot perubahan tidak boleh berasal dari request reviewer tanpa validasi.
- Keputusan `rejected` terminal; versi `needs_revision` tidak diedit in-place; `verified` tidak diputuskan ulang. Duplicate approval/decision memberikan 409 setelah pengecekan di dalam lock.
- Resubmission idempotency harus berbasis token per percobaan dan payload fingerprint; perlindungan unik database tetap dibutuhkan untuk race.
- Validasi rantai: satu group per sumber, root mempunyai parent NULL dan nomor 1, setiap child memiliki group/sumber sama dan nomor parent + 1. Karena FK self hanya memvalidasi ID dan unique mengizinkan banyak tuple yang mengandung NULL, validasi ini harus dilakukan di transaksi dan semua workflow baru wajib mengisi key non-null.
- MySQL/InnoDB row locking yang sudah digunakan cocok untuk serialisasi jika seluruh writer mengunci record root/target dengan urutan yang konsisten. SQLite test tidak membuktikan perilaku lock/concurrency MySQL.
- Public API dan Blade tetap memakai `publiclyAvailable()`. Jangan mengubah status operasional melalui approval proposal; tetap nonaktif untuk post baru sampai aktivasi operasional terpisah.

## 8. Kecukupan schema

### Core revision/proposal

**Tidak perlu migration tambahan untuk workflow inti.** Kolom `submitted_by`, `revision_of_record_id`, `revision_group_key`, `revision_number`, dan `proposal_target_evacuation_post_id` sudah aktif. `normalized_payload` JSON dapat menampung payload proposal dan snapshot baseline; `evacuation_post_reviews.changes_snapshot` dapat menampung before/after; `record_key` dan `eer_source_revision_uq` menyediakan dasar idempotency/uniqueness.

Batasannya: snapshot JSON dan row lock tidak menggantikan constraint lintas baris untuk aturan chain. Aplikasi harus mengunci root dan memvalidasi source/group/sequence. Jika bukti harus berupa berkas unggahan, tidak hanya URL/nama dokumen/halaman yang sudah ada, perlu desain storage/provenance file terpisah sebelum implementasi unggahan.

### Audit status operasional

Tidak ada struktur actor/event permanen yang ditemukan untuk perubahan status operasional. Jika audit who/when/before-after adalah persyaratan, dibutuhkan event table/mekanisme audit persisten additive. Ini kebutuhan terpisah dari schema revision dan tidak boleh menunda penerapan protection bahwa field identitas tidak lagi diubah langsung.

## 9. File yang perlu diubah saat implementasi

- `app/Http/Controllers/Web/EvacuationPostManagementController.php` — initial `submitted_by`/revision root; alih-alih update langsung, buat proposal; pisahkan aksi status.
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php` — larangan self-review, review history/snapshot, status/head checks dan transaksi proposal approval.
- `app/Models/ExternalEvacuationRecord.php` — relasi sudah tersedia; pertahankan field server-controlled dari `$fillable`, mungkin tambah helper scope yang tervalidasi jika pola proyek membutuhkannya.
- `app/Models/EvacuationPost.php` — public gate dan `proposalRecords()` sudah ada; jangan longgarkan public gate.
- `app/Models/EvacuationPostReview.php` — gunakan `changes_snapshot` untuk history; jangan menerima snapshot tidak tervalidasi dari request.
- `routes/web.php` — tambah route resubmit/proposal/status terpisah; tetap dalam auth/admin aktif.
- `resources/views/operational-dashboard/evacuation-posts/form.blade.php` — form proposal identitas tanpa status/occupancy.
- `resources/views/operational-dashboard/evacuation-posts/index.blade.php` — aksi proposal dan status yang terpisah.
- `resources/views/operational-dashboard/evacuation-candidates/index.blade.php` dan `show.blade.php` — pengelompokan versi, actor, diff, riwayat, self-review UI hint; server tetap menegakkan aturan.
- `resources/views/operational-dashboard/evacuation-candidates/create.blade.php` — gunakan untuk create dan/atau form revisi dengan parent/group/version yang hanya disediakan server.
- `tests/Feature/EvacuationManualProvenanceTest.php` — actor dan initial revision root, idempotency.
- `tests/Feature/EvacuationCandidateReviewTest.php` — self-approval, resubmission, latest version, keputusan terminal, proposal approval/stale/rollback.
- `tests/Feature/EvacuationPostManagementTest.php` — ganti ekspektasi direct update dengan proposal dan uji perubahan status terpisah.
- `tests/Feature/EvacuationPublicVerificationGateTest.php` — pastikan proposal pending/rejected dan link ke target berbeda tidak mengubah public gate.
- Test baru untuk konkurensi MySQL/InnoDB, dengan konfigurasi DB pengujian terisolasi, jika fitur concurrency akan dirilis.

Tidak ditemukan route admin kandidat di `routes/api.php`; integrasi admin mobile/API, bila dibutuhkan kemudian, harus memakai service/backend yang sama dan tidak membuat algoritme review di Flutter.

## 10. Rencana implementasi bertahap dan test plan

### Tahap A — Manual revision chain

1. Isi field server-side pada submission awal.
2. Tambahkan form dan route resubmit yang membuat EER baru; jangan mutate versi lama.
3. Tampilkan parent/child, nomor versi, submitter, dan seluruh review history.
4. Tambahkan self-approval rule untuk manual candidate baru; tahan legacy manual candidate yang submitternya NULL sesuai rekonsiliasi eksplisit.

### Tahap B — Proposal update dan CRUD protection

1. Ubah edit post menjadi proposal-only; tidak ada direct write field identitas/lokasi.
2. Simpan target tetap serta baseline snapshot/fingerprint saat submit.
3. Tambah compare view dan approval transaksional dengan lock target, stale check, allow-list, dan before/after history.
4. Pisahkan status operasional dari verification/proposal; audit actor/status secara persisten jika diwajibkan.

### Tahap C — Automated SQLite tests

- Submission awal menghasilkan root revision #1 dengan submitter dan tidak membuat post.
- Request revision perlu alasan dan menambah review history tanpa mengubah payload lama.
- Resubmission menghasilkan child EER dengan group tetap, version+1, submitter benar, parent benar, dan payload versi lama tidak berubah.
- Retry token/payload sama idempotent; token sama/payload beda ditolak; duplicate version ditolak.
- Self-approval ditolak; reviewer lain dapat menyetujui.
- Rejected terminal; needs_revision tidak dapat diedit in-place; versi lama tidak dapat disetujui setelah child ada.
- Proposal create tidak mengubah post; approval mengubah hanya allow-list; target tidak dapat dialihkan.
- Snapshot stale menghasilkan 409 tanpa perubahan; duplicate approval ditolak; injected failure me-rollback post/metadata/EER/review.
- Direct update protected fields ditolak/diarahkan ke proposal; aksi status hanya mengubah status dan tidak menyentuh verification.
- API/web public gate tidak menampilkan pending, needs_revision, rejected, atau post inactive.

SQLite memberi coverage validation, HTTP, allow-list, transaksi dasar, dan history. Ia tidak membuktikan row-lock atau race condition MySQL.

### Tahap D — MySQL/InnoDB concurrency dan browser

- Pada database test MySQL terisolasi, jalankan dua resubmission bersamaan pada root yang sama; tepat satu versi nomor berikut terbentuk atau retry yang sama mendapat hasil idempotent.
- Jalankan dua approval bersamaan; hanya satu keputusan final tersimpan.
- Simulasikan update target dan proposal approval bersamaan; lock/fingerprint menghasilkan update serial atau HTTP 409, bukan lost update.
- Uji foreign key/unique constraint aktif dan deadlock/error retry policy tanpa menargetkan database live.
- Manual browser: pengaju submit → reviewer lain minta revisi → pengaju resubmit → reviewer melihat chain/diff → approval → post status tetap sama → aksi operasional terpisah → cek halaman/API publik.

Jangan klaim SQLite membuktikan concurrency MySQL, dan jangan uji dengan menargetkan database live operasional.

## 11. Risiko kompatibilitas

- Record legacy mempunyai semua kolom revisi baru `NULL`. Jangan backfill aktor/versi yang tidak diketahui dengan nilai rekaan.
- Untuk record manual legacy tanpa `submitted_by`, pencegahan self-approval tidak dapat dipastikan secara mekanis; perlu kebijakan tahan/rekonsiliasi.
- MySQL unique composite memperlakukan komponen `NULL` sehingga legacy tidak berbenturan, tetapi workflow baru wajib mengisi group dan nomor.
- SQLite `RefreshDatabase` menguji logika dasar tetapi tidak implementasi locking InnoDB dan isolation level MySQL 8.4.
- Menambahkan lock hanya di candidate tanpa mewajibkan post update juga lock post tidak mencegah stale write. Semua jalur operational status/proposal harus berbagi aturan lock/fingerprint yang konsisten.
- Public gate tetap bergantung pada existing `evacuation_post_id`; mengisi kolom itu sebelum approval dapat membuat proposal pending ikut berkontribusi ke gate. Karena itu kolom tersebut harus tetap NULL pada proposal pending.
- Perubahan status operasional merupakan data lain dari verification status; jangan menggunakan `verification_status` untuk menandai ketersediaan tempat.
- Workflow kandidat saat ini ada di website; tidak ada admin API untuk Flutter. Jangan menyatakan sinkronisasi workflow admin mobile selesai.

## Rekomendasi

Tahap berikut paling aman adalah implementasi bertahap: mulai dari submission actor + immutable revision/resubmission + self-approval guard, kemudian proteksi direct update dan proposal target dengan snapshot/stale check. Schema revisi yang sudah aktif cukup untuk core workflow; kebutuhan migration tambahan hanya muncul jika diputuskan menambah audit event status operasional persisten atau upload bukti berkas. Pertahankan public verification gate apa adanya.

Analisis ini tidak mengubah source code, migration, database, konfigurasi, atau data dan tidak menjalankan test/migration.
