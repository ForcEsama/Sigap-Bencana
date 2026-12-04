# SIGAP BENCANA — Phase 3.0 Location-Based Early Warning

**Tanggal:** 17 November 2026  
**Status implementasi:** Selesai untuk pencocokan peringatan terstruktur; pengisian wilayah terverifikasi pada data peringatan belum tersedia.

## 1. Ringkasan

Endpoint `POST /api/v1/location-analysis` sekarang mencocokkan hasil wilayah administratif pengguna dengan peringatan resmi yang aktif melalui kode kabupaten/kota IRBI. Website dan Flutter memakai response backend yang sama. Koordinat hanya dipakai dalam request dan tidak ditulis ke database atau log oleh implementasi ini.

Pencocokan teks `affected_area` tidak dilakukan. Tujuh peringatan lama dan tujuh metadata sumbernya tetap tersimpan. Saat pemeriksaan, tidak ada peringatan database yang aktif dan belum ada asosiasi kode wilayah terstruktur; karena itu belum ada alert lokasi nyata yang dapat dikembalikan sampai data wilayah bersumber resmi dimasukkan.

## 2. Perubahan implementasi

- Migration additive `2026_11_16_203017_create_early_warning_affected_districts_table` membuat relasi banyak wilayah per peringatan. Kode kabupaten/kota menjadi kunci pencocokan; nama kabupaten/kota dan provinsi hanya label tampilan. Unique constraint mencegah kode daerah yang sama ditautkan berulang pada peringatan yang sama.
- Model `EarlyWarningAffectedDistrict` dan relasi `EarlyWarning::affectedDistricts()` menyediakan representasi terstruktur tanpa mengubah teks area lama.
- Scope `EarlyWarning::active()` menyatukan aturan status publikasi, sumber metadata valid, masa berlaku, dan waktu mulai untuk feed web, feed mobile, serta analisis lokasi.
- `LocationBasedWarningService` memuat peringatan aktif, metadata sumber, dan wilayah terstruktur. `StructuredWarningMatcher` membandingkan kode secara tepat dan menambahkan alasan `exact_district_code_match`.
- Endpoint Phase 2.3 tetap digunakan. Response status membedakan `available`, `unavailable`, `location_unavailable`, dan `not_evaluated`; `reason` membedakan tidak ada peringatan aktif, tidak ada wilayah yang cocok, data wilayah lama yang belum terstruktur, dan sumber penyimpanan yang tidak tersedia.
- Website menampilkan judul, jenis, urgensi, wilayah terdampak, masa berlaku, sumber/waktu terbit, dan alasan cocok. Flutter membaca dan menampilkan daftar serta status yang sama.

## 3. Database dan migrasi

Target terverifikasi sebelum perubahan: `sigap_bencana` pada `127.0.0.1:3306`, hostname `DESKTOP-QLVHABN`, MySQL `8.4.3`.

Migration relasi sempat gagal pada upaya pertama karena nama unique index otomatis melebihi batas 64 karakter MySQL. MySQL sudah membuat tabel relasi kosong sebelum operasi indeks gagal. Migration diperbaiki memakai nama indeks pendek dan pemeriksaan schema yang melanjutkan tabel parsial tersebut. Upaya berikutnya menjalankan **hanya** migration relasi baru dengan `--database=mysql --path=...`; berhasil dan tercatat pada batch 10. Tidak ada tabel yang dihapus atau dibuat ulang.

Verifikasi setelah migration:

| Pemeriksaan | Hasil |
|---|---:|
| `early_warnings` | 7 record |
| `early_warning_sources` | 7 record |
| `early_warning_affected_districts` | 0 record |
| `users` | 5 record |
| Migration Phase 3.0 | Ran, batch 10 |
| Migration `risk_zones` yang sebelumnya pending | Tetap Pending |
| Migration lain dijalankan oleh Phase 3.0 | Tidak ada |

Kolom tabel relasi: `early_warning_id`, `district_code`, `district_name`, `province_name`, timestamps. Ada foreign key ke `early_warnings`, unique `(early_warning_id, district_code)`, dan index kode wilayah. Tidak ada perubahan ke data pengguna, peringatan lama, tabel `risk_zones`, atau migration ledger selain pencatatan migration Phase 3.0.

## 4. Data dan keterbatasan operasional

Pemeriksaan database menunjukkan tujuh peringatan tersimpan, nol yang sedang aktif, dan nol asosiasi wilayah terstruktur. Tidak ada kode wilayah yang ditebak dari `affected_area`; area lama tetap tersedia sebagai teks dan dianggap belum terstruktur.

Model dan relasi sekarang dapat menyimpan beberapa kode untuk sebuah peringatan. Belum ada layar admin atau proses sinkronisasi yang mengisi kode-kode tersebut. Untuk mengaktifkan hasil pencocokan produksi, sumber resmi harus menyediakan kode administrasi yang dapat dipetakan ke dataset IRBI 2025, lalu kode dan label wilayahnya perlu ditinjau sebelum disimpan. Feed BMKG yang hanya menyediakan teks area tidak otomatis dimasukkan ke wilayah tertentu.

Pencocokan hanya menghasilkan status untuk peringatan resmi yang published, sudah mulai, belum kedaluwarsa, memiliki source URL, dan memiliki kode kabupaten/kota yang sama. IRBI administratif tetap tidak diperlakukan sebagai risiko pada koordinat GPS. Endpoint tidak menyimpan koordinat dan penambahan Phase 3.0 tidak menambahkan kolom lokasi pengguna.

## 5. File yang diubah

- `database/migrations/2026_11_16_203017_create_early_warning_affected_districts_table.php`
- `app/Models/EarlyWarning.php`
- `app/Models/EarlyWarningAffectedDistrict.php`
- `app/Services/StructuredWarningMatcher.php`
- `app/Services/LocationBasedWarningService.php`
- `app/Services/LocationAnalysisService.php`
- `app/Http/Controllers/Api/EarlyWarningController.php`
- `app/Http/Controllers/Api/MobileContentController.php`
- `resources/views/risk-map/index.blade.php`
- `mobile/lib/risk_map/location_analysis_service.dart`
- `mobile/lib/risk_map/risk_map_page.dart`
- `tests/Feature/LocationAnalysisApiTest.php`
- `tests/Feature/LocationAnalysisWebIntegrationTest.php`
- `tests/Unit/StructuredWarningMatcherTest.php`
- `mobile/test/location_analysis_service_test.dart`
- `mobile/test/risk_map_location_analysis_test.dart`
- `docs/LBS_PHASE_3_0_LOCATION_BASED_WARNING_REPORT.md`

## 6. Hasil verifikasi

| Perintah | Hasil |
|---|---|
| `php artisan test --compact tests/Feature/LocationAnalysisApiTest.php tests/Feature/LocationAnalysisWebIntegrationTest.php tests/Feature/EarlyWarningApiTest.php tests/Feature/SyncBmkgWeatherAlertsTest.php tests/Unit/StructuredWarningMatcherTest.php` | LULUS — 20 tes, 115 assertion. Mencakup kode cocok tepat, kode daerah lain dikecualikan, expired/future/draft dikecualikan, banyak daerah per peringatan, legacy tanpa kode tidak cocok dari teks, status tanpa hasil, dan tidak ada query tulis koordinat. |
| `flutter test --no-pub test/location_analysis_service_test.dart test/risk_map_location_analysis_test.dart` | LULUS — 8 tes. Termasuk parse peringatan, urgensi/wilayah/sumber di UI, izin lokasi, unavailable, dan nilai IRBI null. |
| `flutter analyze --no-pub` | LULUS — No issues found. |
| `vendor/bin/pint --dirty --format agent` | LULUS. |
| `php artisan migrate --database=mysql --path=database/migrations/2026_11_16_203017_create_early_warning_affected_districts_table.php --no-interaction` | LULUS setelah memperbaiki nama indeks. Hanya migration baru yang dijalankan. |
| `php artisan migrate:status --database=mysql` | Migration Phase 3.0 berstatus Ran; migration `restore_missing_columns_on_risk_zones_table` tetap Pending. |

Tes web Laravel memeriksa view dan wiring JavaScript ke endpoint POST; browser Chrome sungguhan belum diuji. Tes Flutter memakai mock HTTP dan lokasi; perangkat/emulator Android belum diuji manual.

## 7. Pekerjaan berikutnya

1. Sediakan cara admin memasukkan kode wilayah berdasarkan kode resmi kabupaten/kota, dengan validasi terhadap snapshot batas IRBI 2025. Jangan mengonversi teks area lama otomatis.
2. Sinkronkan kode terdampak dari sumber resmi hanya jika sumber memberi kode administrasi yang dapat diverifikasi.
3. Jalankan smoke test Chrome dan Android pada backend yang sama setelah ada peringatan aktif terstruktur.
4. Selesaikan blocker migration `risk_zones` melalui jalur recovery database yang aman dan tervalidasi; Phase 3.0 tidak mencoba ulang migration itu.
