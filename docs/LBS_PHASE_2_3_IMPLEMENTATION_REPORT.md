# SIGAP BENCANA — Phase 2.3 Implementation Report

**Tanggal:** 16 November 2026  
**Status:** Implementasi database-independent selesai; staging/database-dependent work tetap diblokir.

## 1. Ringkasan

Backend Laravel sekarang menyediakan validasi koordinat, jarak Haversine, pencarian kabupaten/kota dan provinsi dari polygon GeoJSON IRBI yang tersedia di repository, ringkasan nilai IRBI administratif, serta kontrak API tanpa menyimpan koordinat.

IRBI secara tegas diberi cakupan administratif. Endpoint tidak menyebut indeks IRBI sebagai tingkat bahaya pada titik GPS dan tidak menyatakan lokasi di luar polygon sebagai aman. Layer raster InaRISK belum dianalisis pada satu titik melalui endpoint ini. Peringatan belum dapat dicocokkan karena data aktif hanya menyediakan deskripsi wilayah teks, bukan kode wilayah terdampak terstruktur.

Database aktif tidak diubah. Tidak ada migration, SQL tulis, atau perubahan Flutter/UI.

## 2. File dibuat/diubah

### Source

- app/Services/LocationService.php — validasi koordinat numerik dan finite, rentang latitude/longitude, serta jarak Haversine dalam kilometer.
- app/Services/AdministrativeLocationResolver.php — point-in-polygon untuk GeoJSON Polygon/MultiPolygon, termasuk hole, batas polygon, area tidak ditemukan, dan hasil ambigu.
- app/Services/StructuredWarningMatcher.php — mencocokkan hanya affected_district_codes; teks affected_area tidak digunakan sebagai bukti lokasi.
- app/Services/LocationAnalysisService.php — menyusun hasil koordinat, wilayah, IRBI, status peringatan, dan status analisis raster.
- app/Http/Controllers/Api/LocationAnalysisController.php — validasi HTTP dan response API.
- routes/api.php — route POST ber-rate-limit.

### Test

- tests/Unit/LocationServiceTest.php
- tests/Unit/AdministrativeLocationResolverTest.php
- tests/Unit/StructuredWarningMatcherTest.php
- tests/Feature/LocationAnalysisApiTest.php

Laporan ini adalah satu-satunya file dokumentasi baru untuk Phase 2.3. File laporan Phase terdahulu yang sudah untracked tetap tidak diubah.

## 3. Dataset dan provenance

Resolver menggunakan file repository resources/data/irbi/irbi_2025_districts.geojson melalui IrbiDistrictMapService yang sudah ada. Pemeriksaan struktur menunjukkan FeatureCollection dengan 514 fitur Polygon/MultiPolygon. Metadata aset mencantumkan sumber indeks InaRISK/BNPB, URL snapshot batas kabupaten/kota, CRS sumber, CRS tampilan EPSG:4326, dan metadata publikasi IRBI 2025.

Metadata tersebut memberi jejak sumber yang dapat diperiksa di repository, tetapi tidak membuktikan sendiri autentisitas setiap geometri, validitas topologi, atau kecocokan resmi seluruh kode wilayah. Laporan Phase 2.2A juga menandai topology dan keselarasan kode batas administratif sebagai belum terverifikasi. Karena metadata aset tidak menetapkan vintage batas administratif, resolver mengembalikan boundary_vintage sebagai unverified_snapshot_vintage; jangan gunakan untuk keputusan keselamatan tanpa validasi GIS otoritatif lebih lanjut.

## 4. Service yang diimplementasikan

### LocationService

- Menerima nilai campuran dan menolak null/kosong, nonnumerik, NaN, infinity, serta nilai di luar rentang.
- Hasil valid memuat latitude dan longitude bertipe float.
- Jarak dihitung dengan Haversine memakai radius bumi 6371.0088 km.
- Perhitungan jarak juga memvalidasi kedua pasangan koordinat dan melempar InvalidArgumentException jika input di luar rentang.

### AdministrativeLocationResolver

- Menggunakan urutan koordinat GeoJSON [longitude, latitude].
- Mendukung Polygon, MultiPolygon, ring luar, dan lubang interior.
- Titik pada tepi satu area ditandai boundary; lebih dari satu fitur yang cocok menghasilkan ambiguous dan tidak memilih wilayah sembarang.
- Titik yang tidak ditemukan menghasilkan not_found; pesannya menegaskan bahwa itu bukan indikator aman.
- Jika data snapshot tidak dapat dimuat, status menjadi unavailable.
- Jika cocok, respons menyertakan kode/nama kabupaten-kota, provinsi, sumber batas, vintage batas, serta ringkasan IRBI.
- Nilai skor yang tidak tersedia tetap null, disertai status/reason; tidak dikonversi ke nol.
- Untuk indeks historis, service yang tersedia memasangkan skor per kabupaten/kota ke snapshot batas yang sama melalui nama wilayah. Vintage batas tidak dinyatakan dalam metadata sehingga respons menandainya belum terverifikasi; perubahan nama/batas antar tahun tetap menjadi keterbatasan.

### Warning matching

Matcher hanya mengembalikan peringatan bila daftar affected_district_codes terstruktur memuat kode kabupaten/kota secara tepat. Peringatan tanpa kode tidak akan cocok berdasarkan affected_area. Data warning produksi tidak dibaca atau diubah oleh endpoint baru, jadi endpoint menampilkan status unavailable, bukan klaim bahwa tidak ada peringatan aktif.

## 5. API dan response contract

Route yang terdaftar:

- POST /api/v1/location-analysis
- Nama: api.v1.location-analysis
- Rate limit: 30 request per menit
- Tidak menyimpan koordinat dan respons diberi Cache-Control: no-store, private.

Request JSON:

    {
      "latitude": -0.9492,
      "longitude": 100.3543,
      "year": 2025
    }

Tahun opsional mengikuti tahun yang terdaftar dalam konfigurasi IRBI (saat ini 2024 dan 2025). Latitude/longitude wajib, numerik, dan dibatasi ke rentang bumi. Input salah memakai validasi API Laravel dengan HTTP 422; nilai tahun yang tidak tersedia juga ditolak.

Response sukses membungkus data dalam data dan memuat:

- status dan koordinat valid.
- administrative_area.status: matched, not_found, ambiguous, atau unavailable.
- Kabupaten/kota, provinsi, status posisi terhadap batas, sumber dan vintage batas bila cocok.
- irbi.status, tahun, scope district_administrative_index, skor multi-bahaya, skor per ancaman, kategori, dan sumber.
- warnings.status, items, jumlah yang tidak dapat dicocokkan, serta reason.
- hazard_at_coordinate.status=not_available untuk menjelaskan raster InaRISK belum dianalisis pada endpoint ini.

Contoh nilai yang tidak tersedia tetap berupa null. Response tidak berisi data risiko titik hasil inferensi.

Endpoint mengikuti pola API route publik yang sudah ada untuk konfigurasi peta/IRBI. Karena input koordinat bersifat sensitif, route menggunakan POST, throttling, dan respons non-cacheable. Endpoint tidak menyimpan atau mencatat koordinat secara eksplisit.

## 6. Hasil test aktual

Konfigurasi shell tidak menetapkan DB_CONNECTION, DB_DATABASE, atau DB_URL. PHPUnit memakai SQLite :memory:; test baru tidak memakai RefreshDatabase, model persistensi, atau query database. Database aktif sigap_bencana tidak digunakan.

| Perintah | Hasil |
|---|---|
| vendor/bin/phpunit tests/Unit/LocationServiceTest.php | LULUS — 8 test, 23 assertion |
| vendor/bin/phpunit tests/Unit/AdministrativeLocationResolverTest.php | LULUS — 7 test, 27 assertion |
| vendor/bin/phpunit tests/Unit/StructuredWarningMatcherTest.php | LULUS — 3 test, 9 assertion |
| vendor/bin/phpunit tests/Feature/LocationAnalysisApiTest.php | LULUS — 4 test, 24 assertion |
| vendor/bin/phpunit tests/Feature/IrbiDistrictMapTest.php | LULUS — 1 test, 9 assertion |
| vendor/bin/pint --dirty --format agent | LULUS |
| php artisan route:list --path=api/v1/location-analysis --no-ansi | LULUS — route POST ditemukan |

Total pengujian PHPUnit di atas: **23 test, 92 assertion, seluruhnya lulus**.

Tes mencakup koordinat valid/kosong/nonangka/NaN/infinity/di luar rentang, jarak nol dan jarak yang diketahui, Polygon, hole, MultiPolygon, tepi ambigu, titik luar polygon, area Jakarta dan Padang dari dataset lokal, skor IRBI null, warning tanpa kode, validasi endpoint, dan response yang menyatakan warning/raster belum tersedia.

Percobaan awal dengan beberapa nama test dalam satu argumen --filter gagal karena pemrosesan shell Windows terhadap |; test kemudian dijalankan satu per satu. Beberapa assertion awal memakai nama wilayah yang tidak sama dengan aset (JAKARTA SELATAN, KOTA PADANG); setelah nama diverifikasi dari hasil resolver dataset, test akhir lulus. Tidak ada kegagalan test yang tersisa.

## 7. Belum selesai dan blocker

- Tidak ada integrasi UI Flutter. Flutter perlu mengirim koordinat yang sudah diperoleh dengan izin pengguna dan menampilkan status backend apa adanya; business logic geometri tetap di Laravel.
- Belum ada integrasi UI website; service/controller dapat dipanggil dari halaman Laravel tanpa menyalin algoritme.
- Data peringatan belum menyediakan kode wilayah terdampak terstruktur yang bisa dipakai untuk matching. Tidak ada query atau perubahan pada tabel early_warnings.
- InaRISK ImageServer belum di-query untuk nilai raster di titik pengguna. IRBI administratif bukan pengganti raster.
- Kualitas topologi dan kesesuaian batas ke kode administratif resmi belum dibuktikan.
- Database aktif tetap UNKNOWN; tidak ada staging clone dan backup/restore terverifikasi. Semua perubahan schema, penyimpanan lokasi, dan akses data dinamis tetap ditunda.
- Tidak dibuat rute evakuasi, perhitungan jarak ke shelter, atau klaim cakupan warning nasional.

## 8. Cara melanjutkan integrasi website dan Flutter

1. Website dapat memanggil LocationAnalysisService dari controller web dengan koordinat yang dipilih pengguna; gunakan hasil yang sama tanpa menambah analisis sisi browser.
2. Flutter mengirim POST ke endpoint API yang sama setelah izin lokasi diperoleh. Flutter hanya memformat request dan merender response; jangan mengimplementasikan point-in-polygon atau klasifikasi risiko sendiri.
3. Tampilkan administrative_area.status dan irbi.status secara eksplisit. Jangan tampilkan not_found sebagai aman atau skor null sebagai 0.
4. Jangan tampilkan daftar warning seolah-olah kosong normal saat warnings.status=unavailable; tampilkan bahwa pencocokan lokasi belum tersedia.
5. Untuk menjadikan warning matching aktif, sumber harus memasok kode administrasi terdampak yang dapat divalidasi. Perubahan schema/ETL harus menunggu review staging.
6. Sebelum menggunakan polygon untuk alur operasional, verifikasi topologi, CRS, provenance, kode, dan batas daerah di seluruh Indonesia pada sumber administrasi resmi.

