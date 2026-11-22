# Phase 3.4C.7.5 — Implementation Report

## Ringkasan

**Status implementasi aplikasi: SELESAI. Status aktivasi schema: MENUNGGU PERSETUJUAN EKSPLISIT.** Workflow revisi proposal dan audit perubahan operasional telah diimplementasikan. Migration additive untuk audit operasional sudah dibuat, tetapi tidak dijalankan.

Preflight read-only ke MySQL menunjukkan database `sigap_bencana` pada `127.0.0.1:3306`, MySQL 8.4.3. Tabel prasyarat `users`, `evacuation_posts`, dan `external_evacuation_records` menggunakan InnoDB. Tidak ditemukan baris dengan `current_occupancy > capacity` ketika `capacity` terisi. Nama tabel dan index audit yang direncanakan belum digunakan.

## File yang dibuat atau diubah

- Dibuat `database/migrations/2026_11_21_120000_create_evacuation_post_operational_events_table.php`.
- Dibuat `app/Models/EvacuationPostOperationalEvent.php`.
- Dibuat `app/Services/EvacuationPostOperationalService.php`.
- Dibuat `app/Http/Controllers/Api/EvacuationPostOperationsController.php`.
- Dibuat `resources/views/operational-dashboard/evacuation-posts/history.blade.php`.
- Dibuat `tests/Feature/EvacuationPostOperationalAuditTest.php`.
- Diubah `app/Http/Controllers/Web/EvacuationPostManagementController.php`.
- Diubah `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`.
- Diubah `app/Models/EvacuationPost.php` dan `app/Models/User.php`.
- Diubah `routes/web.php` dan `routes/api.php`.
- Diubah form dan daftar admin pada `resources/views/operational-dashboard/evacuation-posts/` serta detail kandidat pada `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`.
- Diperbarui `tests/Feature/EvacuationPostProposalTest.php` dan `tests/Feature/EvacuationPostManagementTest.php`.

## Tahap A — Revisi proposal

- Reviewer dapat memberi keputusan `needs_revision` pada proposal `update_existing`, menyertakan instruksi wajib. Keputusan dan perubahan status tersimpan dalam transaksi.
- Pengaju root yang sama dapat mengirim revisi hanya ketika versi terbaru berstatus `needs_revision`. Pengaju lain ditolak; route tetap memerlukan admin aktif.
- Resubmission membuat EER baru sebagai child: `revision_of_record_id`, `revision_group_key`, `revision_number`, `submitted_by`, dan target post ditetapkan server-side. `evacuation_post_id` tetap `NULL` sebelum approval.
- Payload, fingerprint, status keputusan, dan review history parent tidak dimutasi. Target setiap versi dan urutan rantai diperiksa konsisten.
- Baseline post dan metadata dibaca ulang di bawah row lock saat pengajuan ulang. Proposed fingerprint dibuat dari payload kanonis yang tervalidasi.
- Token request menjadi `record_key`; retry token dan payload identik mengembalikan child yang sama. Penggunaan token yang sama untuk parent, target, pengaju, atau payload berbeda ditolak.
- Approval tetap menolak self-approval, hanya menerima head `pending_review`, mengunci root/group/EER/target/metadata dan menolak baseline stale dengan HTTP 409.
- Manual create revision Phase 3.4C.7.2 dan external candidate link-only approval tetap menggunakan alur sebelumnya.

## Tahap B — Migration audit operasional

Migration menambahkan tabel `evacuation_post_operational_events` dengan kolom post, actor nullable, action, JSON before/after, reason, channel, proposal source nullable, UUID request nullable, dan waktu kejadian. FK post dan proposal memakai `RESTRICT`; FK actor memakai `SET NULL`. Index timeline per post/actor serta unique nullable request UUID disediakan.

Model event menolak update/delete melalui Eloquent. Tidak ada endpoint untuk mengedit atau menghapus event. `down()` sengaja menolak rollback agar riwayat append-only tidak dapat hilang melalui rollback migration.

### Preflight database aktual

- Identitas: `sigap_bencana`, hostname `DESKTOP-QLVHABN`, `127.0.0.1:3306`, MySQL `8.4.3`.
- Engine prasyarat: `users`, `evacuation_posts`, `external_evacuation_records` = InnoDB.
- Tabel audit belum ada; migration audit belum tercatat pada ledger.
- Nama constraint/index yang diperiksa belum ditemukan.
- Query pelanggaran capacity/occupancy menghasilkan 0 baris.
- Database tidak berubah selama pemeriksaan.

**Migration hanya dibuat. Tidak ada migration, DDL, atau SQL tulis yang dijalankan pada MySQL live.** Aktivasi membutuhkan persetujuan eksplisit terpisah. Sebelum migration aktif, route mutasi operasional dan tampilan riwayat merespons 503 dengan pesan yang menjelaskan audit belum tersedia. Approval proposal yang mengubah kapasitas juga gagal aman dan rollback jika tabel audit belum tersedia.

## Tahap C–D — Operasional web dan API

- Service bersama memvalidasi admin aktif, mengunci post dengan `lockForUpdate()`, memeriksa nilai aktual, memperbarui post, lalu menulis event dalam transaksi yang sama.
- Status yang diterima: `active`, `available`, `almost_full`, `full`, `inactive`. Source tidak mendefinisikan matriks transisi lebih ketat, jadi setiap perpindahan di antara nilai yang dikenal diperbolehkan; status yang tidak dikenal ditolak. Nilai sama adalah no-op tanpa event.
- Aksi nonaktif sekarang berupa `PATCH` status dengan alasan, bukan `DELETE`. Route DELETE lama dihapus. Tidak ada post yang dihapus.
- Occupancy menggunakan nilai absolut, wajib nonnegatif, dan tidak dapat melampaui capacity terisi. Request UUID mencegah event ganda pada retry identik; token yang dipakai untuk aksi berbeda ditolak.
- Dashboard admin menyediakan kontrol status, occupancy, dan halaman riwayat event.
- API operasional: `PATCH /api/v1/operations/evacuation-posts/{id}/status`, `PATCH .../{id}/occupancy`, dan `GET .../{id}/history`. Route memakai `auth:sanctum` dan middleware admin aktif; petugas lapangan dan masyarakat ditolak.
- Endpoint publik daftar, nearby, dan directions tidak menerima mutasi.

## Tahap E — Perlindungan kapasitas proposal

Approval mengunci target post dan metadata, memeriksa fingerprint baseline terbaru, lalu membandingkan kapasitas usulan dengan `current_occupancy` saat itu. Jika kapasitas lebih kecil, HTTP 409 diberikan sebelum post, EER, atau review approval ditulis. Status operasional dan occupancy tidak pernah menjadi bagian payload yang diterapkan. Perubahan capacity yang berhasil ditulis sebagai event audit pada transaksi approval yang sama.

## Pengujian aktual

- Focused feature tests: **21 passed, 155 assertions**.
- Full PHPUnit suite: **277 passed, 1,622 assertions**.
- Database test sesuai `phpunit.xml`: SQLite in-memory. Suite menjalankan migration proyek hanya pada database SQLite in-memory; tidak ada akses tulis ke database MySQL live selama testing.
- PHP syntax lint: seluruh 13 file PHP terkait lulus.
- Laravel Pint: dijalankan terhadap file PHP yang berubah; formatter memperbaiki import/style pada tiga controller. Tidak dijalankan ke seluruh file dirty repository karena checkout memiliki banyak perubahan lain di luar scope.
- Pengujian mencakup proposal `needs_revision`, resubmission child/target/baseline, ownership dan retry idempotent, head-only approval, self-approval, capacity di bawah occupancy, status/occupancy audit, batas role API, append-only model, jalur web lama, dan endpoint publik baca saja.

## Batasan dan risiko tersisa

- SQLite membuktikan perilaku aplikasi dan transaksi dasar, tetapi tidak membuktikan konkurensi atau semantik row lock InnoDB. Uji concurrency masih diperlukan pada MySQL terisolasi setelah migration diaktifkan.
- Belum ada UI mobile Flutter untuk mengelola status/occupancy; API disediakan untuk integrasi Phase 3.5.
- Belum tersedia matriks transisi status/domain rule yang lebih ketat dari nilai status pada source.
- Keunikan `request_uuid` mencegah duplikasi penyimpanan; retry simultan lintas post yang menggunakan UUID sama masih bergantung pada unique constraint database untuk menjadi penjaga terakhir.
- Perlindungan append-only berlaku pada model dan tidak menyediakan route mutasi; akun database dengan hak DML langsung masih secara teknis dapat mengubah tabel.
- Migration audit belum aktif, sehingga aksi operasional baru sengaja belum dapat dilakukan sebelum schema diaktifkan.
- Riwayat operasional sebelumnya tidak dapat direkonstruksi; audit dimulai setelah schema dan workflow aktif.

## Keputusan eksekusi

**Migration status pada MySQL live: NOT RUN — menunggu persetujuan eksplisit.** Tidak ada migration, rollback, DDL, seeder, atau penulisan ke MySQL live. Migration berjalan otomatis hanya pada SQLite in-memory saat PHPUnit. Public verification gate tetap tidak berubah.
