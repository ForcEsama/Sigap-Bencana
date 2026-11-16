# Stabilisasi GIS InaRISK SIGAP BENCANA

Tanggal pemeriksaan dan implementasi: 14 November 2026

## Hasil implementasi

- `config/risk_map.php` menjadi katalog layer tunggal untuk web dan API mobile. Endpoint publik `GET /api/v1/map/risk-layers` hanya mengirim daftar field yang diperlukan untuk tampilan; data konfigurasi internal lain tidak ikut diekspos.
- Flutter meminta katalog melalui API Laravel. Native Android menerima konfigurasi terpilih dari Flutter, memvalidasi host layanan HTTPS BNPB dan tipe `ImageServer`, lalu merender raster melalui Esri Leaflet ImageServer adapter. Daftar layer tidak lagi ditulis ulang di Kotlin.
- Jika API konfigurasi gagal, peta dasar OpenStreetMap tetap tersedia, ada pesan dan tombol retry di Flutter, dan kontrol filter native dinonaktifkan. Basemap dan peta risiko eksternal tetap memerlukan internet.
- Web kini memiliki elemen legenda yang dipakai JavaScript, dan Flutter tidak lagi menumpuk legenda kategori buatan. Kedua platform meminta legenda dari operasi REST layer aktif dan menampilkan `Legenda resmi tidak tersedia untuk layer ini` ketika respons gagal atau tidak menyediakan entri.
- Peta mempertahankan klasifikasi sebagai peta risiko; peta bahaya, kerentanan, dan kejadian tidak dicampur ke katalog ini. Tanggal data tetap tidak dicantumkan karena tanggalnya tidak terverifikasi pada konfigurasi yang tersedia.

## Verifikasi layanan ArcGIS REST

Katalog resmi InaRISK yang diperiksa mencantumkan 12 nama layanan risiko SIGAP berikut sebagai `ImageServer`. Referensi katalog: [InaRISK ArcGIS REST services](https://gis.bnpb.go.id/server/rest/services/inarisk?f=pjson).

| Jenis | Service di katalog | Metadata langsung |
|---|---|---|
| Banjir | `layer_risiko_banjir` — ImageServer | HTTP 521 pada pemeriksaan |
| Banjir bandang | `layer_risiko_banjir_bandang` — ImageServer | Terbaca; WKID 3395, F32, satu band, pixel 100 m, capability Image |
| Gempa bumi | `layer_risiko_gempabumi` — ImageServer | Terbaca; WKID 3395, F32, satu band, pixel 100 m, capability Image |
| Tsunami | `layer_risiko_tsunami` — ImageServer | Terbaca; WKID 3395, F32, satu band, pixel 100 m, capability Image |
| Tanah longsor | `layer_risiko_tanah_longsor` — ImageServer | Terbaca; WKID 3395, F32, satu band, pixel 100 m, capability Image |
| Letusan gunung api | `layer_risiko_letusan_gunungapi` — ImageServer | Terbaca; WKID 3395, F32, satu band, pixel 100 m, capability Image; extent metadata lebih kecil |
| Kekeringan | `layer_risiko_kekeringan` — ImageServer | Terbaca; WKID 3395, F32, satu band, pixel 100 m, capability Image |
| Cuaca ekstrem | `layer_risiko_cuaca_ekstrim` — ImageServer | Terbaca; WKID 3395, F32, satu band, pixel 100 m, capability Image |
| Kebakaran hutan dan lahan | `layer_risiko_kebakaran_hutan_dan_lahan` — ImageServer | Tidak dapat dibuka oleh alat browsing; status HTTP tidak diketahui |
| Likuefaksi | `layer_risiko_likuefaksi` — ImageServer | Cache miss alat browsing; status HTTP tidak diketahui |
| Gelombang ekstrem dan abrasi | `layer_risiko_gelombang_ekstrim_dan_abrasi` — ImageServer | Tidak dapat dibuka oleh alat browsing; status HTTP tidak diketahui |
| Multi-bahaya | `layer_risiko_multi` — ImageServer | Tidak dapat dibuka oleh alat browsing; status HTTP tidak diketahui |

Katalog memuat alternatif `MapServer` untuk sebagian tema yang merupakan indeks bahaya, tampilan wilayah/proyeksi tertentu, atau layanan dengan semantik berbeda. Alternatif tersebut tidak dipertukarkan otomatis dengan 12 layer risiko global. Metadata langsung yang dapat dibaca pada pemeriksaan terarah untuk banjir bandang dan gempa bumi menyatakan `ImageServer`, band raster tunggal F32, pixel 100 m, spatial reference WKID 3395, dan capability Image. Nilai pixel/rentang angka tidak dipetakan ke kelas risiko karena metadata yang diperiksa tidak menetapkan arti kelas yang dapat dipakai aplikasi. Contoh metadata: [banjir bandang](https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_banjir_bandang/ImageServer?f=pjson) dan [gempa bumi](https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_gempabumi/ImageServer?f=pjson).

Pemeriksaan langsung endpoint bukan jaminan ketersediaan permanen. Tujuh metadata terverifikasi langsung merespons, satu (banjir) mengembalikan HTTP 521, dan empat tidak dapat dipastikan statusnya karena keterbatasan akses alat browsing. Operasi `/legend?f=json` juga tidak dapat diuji live melalui alat browsing, sehingga status legenda masing-masing service belum terverifikasi. Katalog mengonfirmasi nama dan tipe layanan, bukan keberhasilan raster atau legenda untuk setiap layer. Aplikasi karena itu tetap menangani kegagalan per layer dan tidak mengarang legenda.

Layer tetap menggunakan `L.esri.imageMapLayer` karena sumbernya ImageServer, bukan dibuat seolah-olah layanan XYZ. Dokumentasi ArcGIS menerangkan operasi [Image Service Identify](https://developers.arcgis.com/rest/services-reference/enterprise/identify-image-service/) menghasilkan informasi pixel untuk geometri yang diminta; ini tidak otomatis memberi klasifikasi risiko tanpa interpretasi metadata kelas yang sah. Identify, GPS analytics, geofence, dan routing evakuasi tidak termasuk perubahan tahap ini.

## Pengujian

Tes yang ditambahkan/diperbarui:

- Laravel feature test memeriksa endpoint publik, 12 konfigurasi, tipe layanan, host, default layer, dan whitelist field respons.
- Laravel view test memeriksa filter seluruh layer, elemen legenda resmi, dan tidak adanya legenda kategori tinggi/sedang/rendah yang tidak bersumber dari InaRISK.
- Flutter unit test memeriksa parsing katalog, tipe/host layanan, dan respons endpoint gagal.

Hasil aktual:

- `vendor/bin/pint --dirty --format agent` — lulus.
- `php artisan test --compact tests/Feature/RiskMapConfigurationApiTest.php tests/Feature/RiskMapLayerFilterTest.php tests/Feature/RiskMapTest.php` — lulus, 6 tes dan 80 assertion.
- `flutter analyze --no-pub` — lulus, tidak ada temuan.
- `flutter test --no-pub test/risk_map_service_test.dart` dan pengulangan dengan reporter/timeout — tidak menghasilkan output atau hasil runner selama lebih dari 90 detik; proses dihentikan. Unit test Flutter belum terverifikasi.
- `.\gradlew.bat :app:compileDebugKotlin --no-daemon` — gagal sebelum kompilasi karena Gradle wrapper tidak dapat membuka lock di `C:\Users\Acer Nitro\.gradle\wrapper\dists\...` (Access denied). Kompilasi Kotlin native belum terverifikasi.

Pengujian perangkat Android nyata belum dilakukan.

## Database dan batasan

Tidak ada migration, query tulis, perubahan skema, ataupun perubahan data database. Tabel `risk_zones` tidak disentuh. Fungsi peta eksternal memerlukan koneksi internet; tidak ada tile offline atau analisis GIS/LBS per koordinat yang ditambahkan.
