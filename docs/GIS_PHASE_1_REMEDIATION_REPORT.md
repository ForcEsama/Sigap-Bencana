# Laporan Remediasi GIS Tahap 1

**Waktu pemeriksaan:** 15 November 2026, sekitar 17:55 WIB  
**Cakupan:** route batas provinsi, snapshot IRBI kabupaten/kota 2025, 12 layer InaRISK, tes Flutter/Laravel, dan skema runtime `risk_zones`.  
**Batas perubahan:** tidak ada migration, penulisan database, perubahan `.env`, perubahan dependency, atau penambahan fitur GIS/LBS.

## Ringkasan status

| Pekerjaan | Status | Ringkasan |
|---|---|---|
| Route batas provinsi | **SELESAI** | Config diarahkan ke layer `Batas Provinsi` resmi (MapServer/1); route dipertahankan untuk kompatibilitas. |
| Label Belitung Timur | **SELESAI SEBAGIAN** | Label snapshot dan ranking dibetulkan berdasarkan tabel IRBI BNPB; polygon dan skor tidak berubah. Query fitur batas administrasi untuk kode 1906 tidak berhasil diambil dari lingkungan ini. |
| Verifikasi 12 layer InaRISK | **SELESAI SEBAGIAN** | Katalog mengidentifikasi semua 12 service sebagai ImageServer. Uji langsung REST metadata/legend/raster terhalang proxy; beberapa metadata hanya tersedia dari cache lama. |
| Pengujian Flutter | **SELESAI SEBAGIAN** | Tes GIS terarah lulus dan `flutter analyze` lulus. Suite seluruh Flutter berjalan tetapi memiliki 5 kegagalan pada tes non-GIS. |
| Regresi web dan mobile | **SELESAI SEBAGIAN** | Tes peta Laravel lulus; tes service peta Flutter lulus. Browser web dan perangkat Android fisik tidak diuji. |
| Database `risk_zones` | **SELESAI** | Pemeriksaan hanya baca; schema dan jumlah baris dicatat, tanpa migration atau perubahan data. |

## 1. Route batas provinsi

`GET /peta-risiko/batas-provinsi` sebelumnya merujuk ke `risk_map.irbi_2025.province_boundary_query_url` yang tidak ada. Penyebab 503 adalah config Laravel yang kosong, bukan query yang dijalankan halaman saat ini. Route ini tidak ditemukan sebagai pemanggil aktif di Blade, Flutter, atau kode aplikasi; hanya route, controller, dan tes yang mengenalnya. Route tetap dipertahankan agar tidak memutus pemanggil eksternal yang mungkin ada.

Metadata REST BNPB menyebut layer ID 1 sebagai **Batas Provinsi**, tipe polygon, dengan field `WADMPR`. Layer ID 2 adalah **Batas Kabupaten** dan tetap dipakai terpisah oleh konfigurasi batas kabupaten. Config baru menunjuk ke `MapServer/1/query`; controller tetap meminta GeoJSON dan mengembalikan pesan 503 yang jelas jika layanan gagal.

Sumber metadata resmi: [service batas administrasi BNPB](https://gis.bnpb.go.id/server/rest/services/inarisk/batas_administrasi/MapServer?f=pjson) dan [metadata layer Batas Provinsi](https://gis.bnpb.go.id/server/rest/services/inarisk/batas_administrasi/MapServer/1?f=pjson).

## 2. Koreksi snapshot IRBI 2025

Fitur berkode `1906` bernama `BELITUNG TIMUR` memiliki label provinsi terpotong `KEPULAUAN BANGKA BELI-`. Nilai pada snapshot resmi ranking yang terhubung dengannya adalah `112.36`, kelas sedang, peringkat 362.

Nama lengkap `KEPULAUAN BANGKA BELITUNG` muncul pada publikasi resmi IRBI 2025, termasuk [halaman 220](https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page220.html). Halaman ranking multi-bahaya 2025 juga menampilkan Belitung Timur dan skor 112,36, tetapi teks yang diekstrak di [halaman 50](https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page50.html) memotong nama provinsinya. Karena itu kedua file data lokal diperbaiki ke nama lengkap berdasarkan publikasi resmi yang sama.

Yang diubah hanya field `province_name` pada satu fitur GeoJSON dan satu record ranking. Geometry, kode daerah, skor, kelas, serta peringkat dibiarkan. Validasi lokal setelah perubahan:

- 514 fitur GeoJSON.
- 514 skor multi-bahaya terisi.
- Tepat satu fitur Belitung Timur; geometry tetap ada.
- Skor tetap 112.36 dan ranking tetap 362.
- `province_name` pada fitur dan ranking sama-sama `KEPULAUAN BANGKA BELITUNG`.

**Batas bukti:** metadata layer batas BNPB mengonfirmasi sumber dan field `WADMPR`, tetapi permintaan query live untuk record kabupaten 1906 tidak dapat dijangkau dari proxy lingkungan ini. Ejaan koreksi didukung oleh tabel IRBI BNPB; nilai polygon dan skor tidak direkonstruksi.

## 3. Verifikasi layanan InaRISK

Katalog resmi mengidentifikasi 12 service di bawah ini sebagai layer yang digunakan aplikasi. Pada pemeriksaan saat ini, shell gagal terhubung ke `gis.bnpb.go.id` melalui proxy lokal `127.0.0.1` (`HTTP 000`). Browser tool juga tidak dapat mengambil operasi legend dan `exportImage` untuk semua 12 service. Karena itu kegagalan alat akses tidak ditafsirkan sebagai penghapusan service.

| Jenis | Service | Metadata terakhir yang dapat dibaca | Legend live | Raster `exportImage` |
|---|---|---|---|---|
| Banjir | `layer_risiko_banjir` | HTTP 521 pada pembacaan REST; belum membuktikan service dihapus | Belum terverifikasi | Belum terverifikasi |
| Banjir bandang | `layer_risiko_banjir_bandang` | Body metadata dari cache 4 hari; HTTP live tidak tersedia | Belum terverifikasi | Belum terverifikasi |
| Gempa bumi | `layer_risiko_gempabumi` | Body metadata dari cache sekitar 1 minggu; HTTP live tidak tersedia | Belum terverifikasi | Belum terverifikasi |
| Tsunami | `layer_risiko_tsunami` | Body metadata dari cache sekitar 2 bulan; HTTP live tidak tersedia | Belum terverifikasi | Belum terverifikasi |
| Tanah longsor | `layer_risiko_tanah_longsor` | Body metadata dari cache sekitar 2 minggu; HTTP live tidak tersedia | Belum terverifikasi | Belum terverifikasi |
| Letusan gunung api | `layer_risiko_letusan_gunungapi` | Body metadata dari cache sekitar 1 bulan; extent tampak lebih sempit; HTTP live tidak tersedia | Belum terverifikasi | Belum terverifikasi |
| Kekeringan | `layer_risiko_kekeringan` | Body metadata dari cache sekitar 1 minggu; HTTP live tidak tersedia | Belum terverifikasi | Belum terverifikasi |
| Cuaca ekstrem | `layer_risiko_cuaca_ekstrim` | Body metadata dari cache sekitar 1 minggu; HTTP live tidak tersedia | Belum terverifikasi | Belum terverifikasi |
| Kebakaran hutan dan lahan | `layer_risiko_kebakaran_hutan_dan_lahan` | URL tidak dapat diambil alat pemeriksaan; status HTTP tidak diketahui | Belum terverifikasi | Belum terverifikasi |
| Likuefaksi | `layer_risiko_likuefaksi` | Cache miss; status HTTP tidak diketahui | Belum terverifikasi | Belum terverifikasi |
| Gelombang ekstrem dan abrasi | `layer_risiko_gelombang_ekstrim_dan_abrasi` | URL tidak dapat diambil alat pemeriksaan; status HTTP tidak diketahui | Belum terverifikasi | Belum terverifikasi |
| Multi-bahaya | `layer_risiko_multi` | URL tidak dapat diambil alat pemeriksaan; status HTTP tidak diketahui | Belum terverifikasi | Belum terverifikasi |

Pada metadata cache yang berhasil dibaca, layanan menunjukkan ArcGIS 11.4, satu band F32, ukuran pixel 100 m, dan spatial reference WKID 3395. Metadata itu bukan hasil pemeriksaan live hari ini. Tidak ada tanggal pembaruan data yang bisa dipakai UI dari respons metadata tersebut.

Pemeriksaan operasi legend dan `exportImage` menghasilkan kendala transport yang sama untuk setiap service. Jadi status **katalog tercantum**, **metadata tersedia dari cache**, **legend**, dan **raster tampil** tetap dibedakan. Kode web tetap memakai basemap dan fallback/pesan saat layer gagal; tes halaman memastikan basemap tersedia. Perilaku visual di browser dan Android belum dibuktikan pada perangkat nyata.

## 4. Tes Flutter dan diagnosis runner

Tes yang sebelumnya diam bukan berhenti pada kode test. Flutter tidak dapat membuka `C:\flutter\bin\cache\lockfile` karena akses SDK berada di luar sandbox workspace. Setelah akses runner untuk tes yang diminta diberikan, pemeriksaan berjalan tanpa mengubah `.env`, dependency, atau konfigurasi SDK.

| Perintah | Hasil |
|---|---|
| `flutter test --no-pub --reporter expanded test/risk_map_service_test.dart` | Lulus, 3 tes: parsing katalog, validasi service/URL, dan pesan saat endpoint katalog gagal. |
| `flutter analyze --no-pub` | Lulus: `No issues found!` |
| `flutter test --no-pub --reporter expanded` | Gagal: 14 tes lulus dan 5 gagal. Kegagalan ada pada `news_page_test.dart` (dua tes: ID string vs integer; `pumpAndSettle` timeout), `notification_page_test.dart` (`pumpAndSettle` timeout), `profile_page_test.dart` (tidak menemukan teks `Provinsi`), dan `report_list_page_test.dart` (tidak menemukan teks `Laporan belum dapat dimuat.`). Tidak ada perubahan pada file-file fitur tersebut dalam sprint GIS ini. |

## 5. Tes Laravel dan regresi peta

Perintah yang dijalankan:

```text
php artisan test --compact tests/Feature/RiskMapTest.php tests/Feature/RiskMapLayerFilterTest.php tests/Feature/RiskMapConfigurationApiTest.php tests/Feature/ProvinceBoundaryTest.php tests/Feature/IrbiDistrictMapTest.php
```

Hasil: **9 tes lulus, 96 assertion lulus**. Cakupan termasuk fallback peta/basemap, katalog 12 layer, respons batas provinsi dan respons unavailable, serta validasi 514 fitur dan koreksi Belitung Timur.

`php artisan route:list --path=peta-risiko/batas-provinsi` mengonfirmasi route tetap terdaftar. `git diff --check` tidak menemukan whitespace error pada perubahan tracked. Browser web, integrasi API remote, dan perangkat Android tidak dijalankan.

## 6. Database `risk_zones` — hanya baca

Pemeriksaan Boost terhadap MySQL runtime menunjukkan tabel `risk_zones` hanya mempunyai `id`, `created_at`, dan `updated_at`, serta **0 baris**. Migration pembuat tabel mengharapkan `name`, `disaster_type`, `risk_level`, `description`, `region_name`, `latitude`, `longitude`, `radius_meters`, `source`, `data_date`, `is_active`, dan timestamp beserta index. Migration `2026_10_24_070712_restore_missing_columns_on_risk_zones_table` berstatus **Pending**.

Pencarian pemakaian aplikasi menemukan model `RiskZone`, tetapi tidak ada controller atau halaman peta aktif yang membaca tabel ini; peta saat ini memakai service InaRISK dan snapshot IRBI. Bila suatu kode lama mencoba membaca kolom yang hilang, query dapat gagal. Tidak ada migration dijalankan, dan tidak ada query tulis.

Rekonsiliasi aman berikutnya: pada pekerjaan database terpisah, pastikan backup dan environment target, periksa migration repair serta schema runtime, lalu jalankan hanya migration forward yang sudah disetujui. Hindari reset atau rollback yang dapat menghapus data.

## File yang diubah

- `config/risk_map.php` — menambahkan URL resmi layer batas provinsi ID 1.
- `resources/data/irbi/irbi_2025_districts.geojson` — membetulkan label provinsi satu fitur; geometry dan skor tetap.
- `resources/data/irbi/irbi_2025_rankings.json` — menyamakan label provinsi ranking Belitung Timur; skor dan peringkat tetap.
- `tests/Feature/ProvinceBoundaryTest.php` — memeriksa URL dan parameter layer resmi serta mempertahankan tes unavailable.
- `tests/Feature/IrbiDistrictMapTest.php` — memastikan cakupan 514 polygon/skor dan kecocokan data Belitung Timur.
- `docs/GIS_PHASE_1_REMEDIATION_REPORT.md` — laporan sprint ini.

## Tindak lanjut

1. Jalankan kembali tes metadata, legend, dan raster 12 layer dari jaringan yang dapat mengakses endpoint BNPB; catat HTTP dan waktu request live.
2. Ulangi query record batas kabupaten 1906 untuk mencocokkan nilai `WADMPR` langsung dengan snapshot.
3. Tinjau lima tes Flutter gagal pada sprint mobile terpisah; jangan menutupi kegagalan tersebut dengan mengubah ekspektasi tanpa memeriksa kontrak UI/API.
4. Lakukan smoke test halaman peta di browser dan perangkat Android setelah akses sumber BNPB tersedia.
5. Bahas migration repair `risk_zones` sebagai pekerjaan database tersendiri; belum ada perubahan database dari sprint ini.
