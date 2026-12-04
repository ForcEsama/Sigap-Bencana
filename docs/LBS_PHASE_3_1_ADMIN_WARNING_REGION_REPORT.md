# SIGAP BENCANA — Phase 3.1 Admin Warning Regions

**Status:** Implemented  
**Dataset referensi:** IRBI 2025 kabupaten/kota

## Ringkasan

Admin sekarang dapat memilih peringatan, mencari dan memfilter kabupaten/kota, menambahkan beberapa wilayah, serta menghapus asosiasi yang keliru melalui menu **Wilayah Peringatan**. Seluruh operasi menggunakan backend Laravel dan tabel `early_warning_affected_districts` Phase 3.0.

Dataset lokal IRBI 2025 memiliki 514 fitur dengan 514 kode kabupaten/kota unik. Backend hanya menerima kode yang ada pada dataset tersebut. Nama kabupaten/kota dan provinsi diambil ulang dari dataset server saat penyimpanan; label dari browser tidak digunakan. Teks `affected_area` lama tidak dipetakan atau diubah.

## Perubahan

- `app/Http/Controllers/Web/EarlyWarningRegionController.php` menyediakan daftar/pemilihan peringatan, katalog wilayah, filter, validasi, penambahan transaksional, dan penghapusan asosiasi yang hanya berada di bawah peringatan terpilih.
- `routes/web.php` menambahkan halaman GET, aksi POST untuk menambah wilayah, dan aksi DELETE untuk menghapus tautan. Semua route dilindungi autentikasi dan middleware `admin`.
- `resources/views/operational-dashboard/warning-regions.blade.php` menyediakan UI admin responsif untuk memilih peringatan, melihat tautan saat ini, mencari wilayah, memfilter provinsi, dan menambah beberapa kode sekaligus.
- `resources/views/components/information-sidebar.blade.php` menampilkan menu **Wilayah Peringatan** hanya untuk admin.
- `tests/Feature/AdminEarlyWarningRegionsTest.php` mencakup authorization, validasi katalog dan duplikasi, operasi tambah/hapus, konsistensi label, serta integrasi langsung dengan `LocationBasedWarningService`.

## Aturan dan integrasi

- Kode wilayah adalah identitas asosiasi; unique constraint database Phase 3.0 tetap menjadi perlindungan terakhir dari duplikasi.
- Payload hanya memuat kode. Label disalin dari dataset IRBI 2025, sehingga nama/provinsi tidak dapat dibuat tidak konsisten lewat request.
- Penghapusan menghapus record asosiasi melalui relasi peringatan terpilih. Record peringatan, teks wilayah asli, dan metadata sumber tetap ada.
- `LocationBasedWarningService` membaca relasi yang sama. Tes memastikan asosiasi baru langsung menghasilkan `exact_district_code_match`; Flutter tetap menggunakan hasil backend yang sama melalui API analisis lokasi.
- Peringatan lama tanpa asosiasi kode tetap tidak dapat dicocokkan secara otomatis.

## Database

Tidak ada migration, perubahan skema, atau operasi langsung pada database aplikasi yang dilakukan. Implementasi memakai tabel dan constraint Phase 3.0 yang sudah tersedia. Tes Laravel memakai database pengujian melalui `RefreshDatabase`.

## Verifikasi

| Perintah | Hasil |
|---|---|
| `vendor/bin/pint --dirty --format agent` | LULUS; format PHP dirapikan. |
| `php artisan test --compact tests/Feature/AdminEarlyWarningRegionsTest.php` | LULUS — 5 tes, 33 assertion. |
| `php artisan test --compact tests/Feature/AdminEarlyWarningRegionsTest.php tests/Feature/LocationAnalysisApiTest.php tests/Feature/EarlyWarningApiTest.php` | LULUS — 14 tes, 94 assertion. |
| `php artisan route:list --path=dashboard-operasional/peringatan` | LULUS — tiga route admin terdaftar. |
| `git diff --check` | LULUS; tidak ada whitespace error. |

Browser Chrome dan perangkat Android tidak diuji manual pada pekerjaan ini. Tes integrasi memastikan data tersimpan dalam format yang dibaca service Phase 3.0; pengisian data peringatan nyata tetap memerlukan verifikasi admin terhadap wilayah yang benar.

## Cara mencoba

Login sebagai admin aktif, buka Dashboard Operasional, lalu pilih **Wilayah Peringatan** di sidebar. Pilih peringatan, cari kabupaten/kota atau filter provinsi, centang satu atau beberapa hasil, lalu tekan **Tambahkan wilayah terpilih**. Untuk koreksi, tekan **Hapus** pada asosiasi terkait. Peringatan lama yang tidak memiliki kode tidak akan diubah sampai admin menautkan kode yang sudah diverifikasi.
