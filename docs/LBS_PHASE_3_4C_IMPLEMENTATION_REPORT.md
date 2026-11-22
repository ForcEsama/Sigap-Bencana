# Phase 3.4C — Admin Review & Verification Workflow

## Ringkasan

Workflow admin untuk meninjau kandidat lokasi evakuasi telah ditambahkan pada website Laravel. Admin dapat mencari dan memfilter kandidat, melihat metadata sumber serta riwayat review, menyetujui kandidat dengan menautkannya ke lokasi yang sudah ada atau membuat lokasi baru, serta menolak atau meminta revisi dengan alasan wajib. Perubahan status kandidat dan catatan review disimpan dalam satu transaksi.

Migration Phase 3.4B tetap belum dijalankan. Karena itu halaman workflow memeriksa keberadaan ketiga tabel fondasi dan mengembalikan HTTP 503 dengan pesan yang jelas sampai schema tersedia. Tidak ada migration, DDL, impor CSV, atau perubahan data operasional yang dilakukan.

## Desain status verifikasi lokasi operasional

Tidak ada kolom atau tabel baru untuk status verifikasi `evacuation_posts` pada fase ini. Relasi `external_evacuation_records.evacuation_post_id` sudah memungkinkan satu post ditautkan ke beberapa kandidat sumber, sedangkan satu kandidat hanya dapat menunjuk ke satu post. Status verifikasi operasional karenanya direncanakan sebagai status turunan: post memiliki dukungan verifikasi jika setidaknya satu kandidat tertaut berstatus `verified`. Status operasional `evacuation_posts.status` tetap menjadi dimensi terpisah.

Konsekuensinya, data lokasi lama tanpa kandidat tertaut belum mempunyai bukti verifikasi dari workflow ini. Fase ini tidak mengubah endpoint publik sesuai batasan; integrasi berikutnya harus menetapkan aturan publik berdasarkan status kandidat terverifikasi dan status operasional, serta menentukan migrasi/peninjauan untuk lokasi lama sebelum gating diberlakukan.

Lokasi baru yang dibuat melalui approval diberi status operasional `inactive`, sehingga tidak muncul sebagai tujuan yang tersedia sebelum admin mengaktifkannya. Menautkan ke post lama tidak mengubah nama, alamat, koordinat, kapasitas, fasilitas, kontak, atau statusnya.

## Implementasi

- Daftar kandidat: pencarian nama/alamat/sumber, filter status, jumlah review, dan pagination.
- Detail kandidat: sumber/atribusi/lisensi, ID dan identitas impor, checksum, kode lokasi, koordinat dan tautan peta, waktu first/last seen, kandidat serupa sebagai peringatan saja, serta riwayat reviewer/keputusan/alasan/waktu.
- Approval: memerlukan koordinat dalam rentang Indonesia dan hasil resolusi wilayah administratif; kandidat hanya dapat diproses dari status `pending_review` atau `needs_revision`; pilihan menautkan post lama atau membuat post nonaktif; kandidat yang sudah tertaut tidak dapat dialihkan ke post lain atau dibuatkan post baru.
- Reject dan request revision: alasan 3–2000 karakter wajib; keputusan masuk sebagai baris review baru dan status kandidat berubah secara atomik.
- Otorisasi memakai middleware `auth` dan `admin` yang sudah ada.
- Route menghindari implicit model binding untuk kandidat agar schema yang belum tersedia tidak menimbulkan query ke tabel yang belum ada sebelum pemeriksaan readiness.

## File dibuat/diubah

- Dibuat: `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- Dibuat: `resources/views/operational-dashboard/evacuation-candidates/index.blade.php`
- Dibuat: `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`
- Dibuat: `tests/Feature/EvacuationCandidateReviewTest.php`
- Diubah: `routes/web.php`
- Diubah: `resources/views/components/information-sidebar.blade.php`
- Diubah: `app/Models/EvacuationPostReview.php` (konstanta keputusan workflow)
- Diubah: `app/Models/ExternalEvacuationRecord.php` (menghapus override route key default yang tidak diperlukan)

## Titik integrasi publik berikutnya

Controller website publik `App\Http\Controllers\Web\EvacuationPostController`, controller API `App\Http\Controllers\Api\EvacuationPostController`, dan `App\Services\EvacuationNearbyService` saat ini memfilter berdasarkan status operasional, bukan bukti verifikasi dari kandidat. Ketiganya belum diubah. Sebelum workflow dipakai untuk menyajikan lokasi hasil sumber, fase berikutnya perlu menerapkan gating verified + status operasional pada kontrak publik yang sama untuk web dan Flutter. Kandidat pending/rejected sendiri tidak diekspos oleh endpoint publik; post baru dari approval juga nonaktif.

Flutter dan API publik tidak diubah pada fase ini.

## Verifikasi aktual

- `php -l` pada controller, kedua model, dan test baru: LULUS.
- `php artisan route:list --path=dashboard-operasional/kandidat-evakuasi --except-vendor`: LULUS; empat route review terdaftar.
- Pint pada empat file PHP terkait: LULUS.
- PHPUnit untuk `tests/Feature/EvacuationCandidateReviewTest.php`: BELUM TERVERIFIKASI. Perintah berhenti sebelum menjalankan test dengan pesan `Cannot open bootstrap script "C:\laragon\www\sigap-bencana\vendor/autoload.php"`. Pemeriksaan PHP menunjukkan file ada (748 byte) tetapi `is_readable()` mengembalikan false pada lingkungan ini. Tidak diubah ACL atau dependency.
- Browser/Android: BELUM TERVERIFIKASI.

Test mencakup akses admin/non-admin, alasan keputusan, append-only history, approval tanpa overwrite post lama, post baru nonaktif, larangan menautkan ulang kandidat, dan rollback saat insert review gagal. Test menggunakan `RefreshDatabase` dan konfigurasi PHPUnit SQLite `:memory:`; tidak diarahkan ke database aktif, tetapi belum dapat dieksekusi karena bootstrap di atas.

## Database dan migration

- Migration Phase 3.4B: tidak dijalankan.
- Migration baru: tidak dibuat.
- Database operasional, tabel `evacuation_posts`, `evacuation_post_metadata`, dan `risk_zones`: tidak diubah.
- Data CSV Padang: tidak dibaca atau diimpor pada fase ini.

## Status penyelesaian

Implementasi UI, route, validasi, otorisasi, serta transaksi sudah tersedia di source. Workflow belum dapat dipakai pada database operasional sampai fondasi Phase 3.4B dipasang melalui proses terpisah yang disetujui, dan belum lulus test otomatis karena PHP tidak dapat membaca bootstrap PHPUnit. Jangan anggap publikasi lokasi sudah menerapkan verified gating sebelum fase integrasi API berikutnya.
