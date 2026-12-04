# Re-audit Tahap 1 — Stabilisasi GIS SIGAP BENCANA

**Tanggal pemeriksaan:** 15 November 2026, sekitar 17:23 WIB  
**Cakupan:** Laravel web, REST API, konfigurasi InaRISK, Flutter/Android WebView, snapshot IRBI, tes terkait, dan skema MySQL runtime yang dapat dibaca.  
**Jenis pekerjaan:** read-only untuk kode dan database. Dokumen ini satu-satunya file yang dibuat dalam re-audit.

## Ringkasan eksekutif

Pekerjaan Tahap 1 sudah banyak diterapkan pada kode aktual. Laravel memiliki katalog 12 layer InaRISK di config/risk_map.php; website memakai katalog itu langsung, sedangkan Flutter mengambil katalog lewat API Laravel dan meneruskannya ke Android PlatformView. Legenda layer raster diminta dari operasi resmi layer aktif. IRBI administratif dipisahkan dari layer raster InaRISK dan memiliki endpoint API bersama untuk web dan mobile.

Tahap 1 **belum layak dinyatakan selesai**. Temuan yang terbukti:

- Tes route batas provinsi gagal karena ProvinceBoundaryController meminta risk_map.irbi_2025.province_boundary_query_url, tetapi kunci itu tidak ada di config/risk_map.php. Route tersebut membalas 503; tes mengharapkan 200.
- Snapshot IRBI berisi 514 fitur dan 514 skor multi-bahaya yang cocok, tetapi satu nama provinsi geometri salah/terpotong: KEPULAUAN BANGKA BELI- untuk Belitung Timur.
- Database runtime risk_zones hanya memiliki id, created_at, dan updated_at; migration pemulihan kolom masih Pending. Tabel kosong dan tidak digunakan peta raster/IRBI saat ini.
- Filter tahun IRBI hanya menyediakan 2024 dan 2025. Tidak ada dataset/opsi 2026 dalam kode yang diperiksa.
- Tes web peta inti lulus; tes Flutter tidak menghasilkan keluaran runner selama pemeriksaan dan dihentikan. Browser dan perangkat Android tidak diuji.
- Katalog REST resmi mencantumkan 12 nama service sebagai ImageServer. Metadata live, raster, dan operasi legend semua layer belum terverifikasi. Beberapa hasil metadata berasal dari cache lama dan lima URL tidak dapat diambil oleh alat pemeriksaan.

## Kondisi repository dan metode

Worktree sudah memiliki banyak perubahan lokal sebelum re-audit, termasuk pada config, Blade, Flutter, Kotlin, route, controller/service, tes, dan data IRBI. Semua perubahan tersebut dibiarkan utuh. Pemeriksaan membaca file, menjalankan query database read-only, menampilkan status migration, dan menjalankan tes dengan SQLite in-memory atau HTTP mock.

File utama yang diperiksa:

- config/risk_map.php, routes/api.php, routes/web.php
- RiskMapConfigurationController, IrbiDistrictMapController, ProvinceBoundaryController, IrbiDistrictMapService
- resources/views/risk-map/index.blade.php
- mobile/lib/risk_map/risk_map_service.dart, risk_map_page.dart
- mobile/android/app/src/main/kotlin/com/example/mobile/RiskMapPlatformView.kt
- resources/data/irbi/irbi_2025_districts.geojson
- resources/data/irbi/irbi_2025_rankings.json, irbi_2024_rankings.json

## Perbandingan dengan audit 14 November 2026

Audit awal melaporkan daftar layer diduplikasi di Kotlin, legenda statis generik dapat menimpa legenda resmi, dan IRBI kabupaten/kota belum tersedia. Kondisi terkini:

1. Daftar layer tidak lagi didefinisikan ulang sebagai katalog di Kotlin. Flutter mengambil 12 konfigurasi dari API dan meneruskannya ke PlatformView.
2. Website dan Android meminta legenda resmi dari URL layer aktif, dengan fallback netral jika respons gagal/kosong. Legenda generik tinggi/sedang/rendah untuk raster tidak terlihat pada implementasi terkini. IRBI memiliki ringkasan kelas terpisah.
3. IRBI kabupaten/kota 2025 telah diimplementasikan dengan snapshot lokal.
4. Mismatch MySQL risk_zones masih ada; migration repair masih Pending.
5. Peta offline, analisis risiko titik GPS, geofilter peringatan, dan rute evakuasi belum menjadi bagian dari pekerjaan ini atau belum terbukti tersedia.

## Ringkasan status lintas platform

| No | Item | Website | Flutter | Backend | Status keseluruhan | Bukti |
|---:|---|---|---|---|---|---|
| 1 | Katalog 12 layer | Membaca config Laravel | Mengambil API katalog | Whitelist katalog dari config | **SELESAI** untuk struktur kode | Endpoint katalog dan tes API lulus |
| 2 | Konsistensi katalog dan URL | Config yang sama | Menerima katalog API; Kotlin memvalidasi URL HTTPS BNPB dan ImageServer | Sumber konfigurasi terpusat | **SELESAI SEBAGIAN** | Belum diuji integrasi perangkat |
| 3 | Legenda InaRISK | Operasi legend service aktif | Operasi legend dari Android WebView | URL legend dari katalog | **SELESAI SEBAGIAN** | Error/empty ditangani; legend live belum diverifikasi |
| 4 | IRBI kabupaten/kota | API GeoJSON, polygon, ringkasan, popup | API yang sama melalui WebView | Snapshot lokal dan metadata | **SELESAI SEBAGIAN** | 514 batas cocok, satu nama provinsi salah, belum ada 2026 |
| 5 | Dua belas service InaRISK | ImageServer melalui Esri Leaflet | ImageServer melalui Esri Leaflet/WebView | Katalog terpusat | **SELESAI SEBAGIAN** | Katalog cocok; metadata/raster/legend live belum semua diuji |
| 6 | Database risk_zones | Tidak dipakai peta sekarang | Tidak dipakai peta sekarang | Hanya tiga kolom dasar; repair Pending | **BERMASALAH** untuk pemakaian tabel lokal | Skema Boost dan query read-only |
| 7 | Penanganan kegagalan | Status, basemap, fallback legend | Error, basemap, filter dinonaktifkan saat config gagal | API IRBI mengembalikan error terstruktur | **SELESAI SEBAGIAN** | Belum diuji browser/perangkat |
| 8 | Regresi peta | Tes request, bukan browser | Flutter test tidak selesai | Tes endpoint | **BELUM TERVERIFIKASI** | 6 tes web lulus; uji langsung belum ada |

## Audit konfigurasi layer InaRISK

config/risk_map.php memetakan 12 ID ke nama service, label, klasifikasi risk, tipe ImageServer, URL metadata, URL legend, sumber, dan tanggal data null. RiskMapConfigurationController@index hanya mengirim field yang dibutuhkan. Route katalog publik tersedia di GET /api/v1/map/risk-layers.

Website memakai konfigurasi PHP untuk filter dan layer awal. Mobile menggunakan RiskMapService.fetchCatalog() ke endpoint yang sama. Model Dart menolak tipe selain ImageServer, URL selain HTTPS, host selain gis.bnpb.go.id, serta katalog dengan ID kosong atau duplikat. Kotlin menerima konfigurasi Flutter dan tidak menyimpan daftar layer kedua.

Katalog yang dibaca dari [ArcGIS REST InaRISK/BNPB](https://gis.bnpb.go.id/server/rest/services/inarisk?f=pjson) mencantumkan seluruh 12 service berikut sebagai ImageServer:

| Jenis | Service | Hasil katalog |
|---|---|---|
| Banjir | layer_risiko_banjir | Ada |
| Banjir bandang | layer_risiko_banjir_bandang | Ada |
| Gempa bumi | layer_risiko_gempabumi | Ada |
| Tsunami | layer_risiko_tsunami | Ada |
| Tanah longsor | layer_risiko_tanah_longsor | Ada |
| Letusan gunung api | layer_risiko_letusan_gunungapi | Ada |
| Kekeringan | layer_risiko_kekeringan | Ada |
| Cuaca ekstrem | layer_risiko_cuaca_ekstrim | Ada |
| Kebakaran hutan dan lahan | layer_risiko_kebakaran_hutan_dan_lahan | Ada |
| Likuefaksi | layer_risiko_likuefaksi | Ada |
| Gelombang ekstrem dan abrasi | layer_risiko_gelombang_ekstrim_dan_abrasi | Ada |
| Multi-bahaya | layer_risiko_multi | Ada |

### Status metadata eksternal

URL metadata diperiksa pada 15 November 2026 sekitar 17:23 WIB melalui alat browsing. Katalog berhasil diambil pada hari pemeriksaan. Metadata individual yang tersedia menunjukkan ArcGIS 11.4, satu band F32, pixel 100 m, WKID/latestWkid 3395 dan capability Image. Extent service gunung api tampak lebih sempit. Metadata yang dibaca tidak mencantumkan tanggal data yang dapat dipakai UI.

| Service | Hasil pembacaan metadata | Interpretasi |
|---|---|---|
| Banjir | HTTP 521 | Request ini gagal; bukan bukti service dihapus |
| Banjir bandang | Metadata terbaca, cache 4 hari | Bukan verifikasi live |
| Gempa bumi | Metadata terbaca, cache sekitar 1 minggu | Bukan verifikasi live |
| Tsunami | Metadata terbaca, cache sekitar 2 bulan | Bukan verifikasi live |
| Tanah longsor | Metadata terbaca, cache sekitar 2 minggu | Bukan verifikasi live |
| Letusan gunung api | Metadata terbaca, cache sekitar 1 bulan | Bukan verifikasi live; extent lebih sempit |
| Kekeringan | Metadata terbaca, cache sekitar 1 minggu | Bukan verifikasi live |
| Cuaca ekstrem | Metadata terbaca, cache sekitar 1 minggu | Bukan verifikasi live |
| Kebakaran hutan dan lahan | URL tidak dapat diambil alat | Status service tidak diketahui |
| Likuefaksi | Cache miss | Status service tidak diketahui |
| Gelombang ekstrem dan abrasi | URL tidak dapat diambil alat | Status service tidak diketahui |
| Multi-bahaya | URL tidak dapat diambil alat | Status service tidak diketahui |

Hasil ini **bukan** tes raster pada browser SIGAP. Operasi legend 12 layer juga belum berhasil diverifikasi langsung. URL yang gagal di alat ini tidak boleh dianggap telah dihapus atau tidak aktif.

## Audit legenda

### Website

resources/views/risk-map/index.blade.php memakai Leaflet dan L.esri.imageMapLayer() untuk ImageServer. Halaman mengambil metadata/extent, lalu meminta legenda resmi dari URL legend layer aktif. Request diberi nomor sehingga respons layer sebelumnya tidak menimpa pilihan terbaru. UI mengosongkan legend saat loading dan memakai fallback saat respons gagal atau kosong.

### Flutter/Android

risk_map_page.dart mengambil katalog lalu meneruskan konfigurasi ke AndroidView. Kotlin membangun WebView Leaflet, merender ImageServer, dan memanggil metadata/legend. Ringkasan kelas dan jumlah wilayah IRBI dipisahkan dari legenda raster InaRISK.

**Penilaian:** mekanisme kode kedua platform sudah searah dan tidak terlihat legenda raster statis generik yang menyaingi legenda REST. Akurasi respons REST dan pembaruan legend setelah pergantian layer belum dibuktikan di browser/perangkat untuk semua service.

## Audit IRBI 2025

Snapshot irbi_2025_districts.geojson memiliki 514 fitur polygon. Metadata file mencatat 522 rekaman batas sumber, 8 dilewati, 514 batas yang digunakan, 514 skor aggregate cocok, nol batas tanpa skor, dan nol skor tanpa batas. Peta menampilkan indeks tingkat kabupaten/kota, bukan nilai risiko untuk setiap titik GPS.

Snapshot 2025 memiliki 514 skor multi-bahaya serta tabel untuk 11 ancaman. Record tiap ancaman bervariasi dan nilai yang tidak ada disajikan null, bukan nol: banjir 510; gempa 514; tsunami 274; letusan gunung api 132; banjir bandang 420; gelombang/abrasi 322; karhutla 467; tanah longsor 455; kekeringan 514; likuefaksi 381; cuaca ekstrem 514. Kelas pada data dipakai dari record, bukan hasil ambang buatan aplikasi.

Sumber BNPB mendukung pemisahan data aggregate dan per ancaman: [IRBI 2025 multi-bahaya](https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page40.html), [indeks banjir 2025](https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page212.html), [indeks gempa bumi 2025](https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page230.html), dan [indeks cuaca ekstrem 2025](https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page358.html). Setiap tabel hazard pada snapshot memuat URL halaman sumbernya.

**Temuan kualitas data:** snapshot menghasilkan 39 label provinsi unik karena fitur Belitung Timur memakai KEPULAUAN BANGKA BELI-, bukan KEPULAUAN BANGKA BELITUNG. Polygon tetap tampil, tetapi popup akan menunjukkan provinsi salah. Kode memasangkan skor dengan nama kabupaten/kota yang dinormalisasi, bukan memakai kode wilayah sebagai join utama; variasi nama tetap merupakan risiko pencocokan.

Konfigurasi menyediakan tahun **2024 dan 2025**. Snapshot IRBI 2024 memiliki 514 skor multi-bahaya dan tidak menyimpan skor per ancaman. Kode yang diperiksa belum menyediakan 2026. Ketersediaan publikasi 2026 tidak diperiksa ulang pada audit ini.

## Audit database

Laravel Boost membaca MySQL secara read-only:

- risk_zones: kolom hanya id, created_at, dan updated_at; jumlah record 0.
- Migration 2026_10_21_092533_create_risk_zones_table.php mendefinisikan kolom zona; 2026_10_24_070712_restore_missing_columns_on_risk_zones_table.php masih Pending.
- Peta raster dan IRBI yang ditinjau mengambil data dari InaRISK/snapshot, bukan tabel risk_zones. Mismatch tidak menjelaskan kegagalan raster/IRBI, tetapi fitur yang mencoba membaca kolom zona akan gagal.
- Tidak ada migration, perubahan skema, atau penulisan data MySQL dalam audit ini.

Status migration Pending lain juga terlihat: early-warning source, idempotency SOS, repair profil, repair counter SOS, dan is_simulation. Tidak ada yang dijalankan.

## Error handling, integrasi, dan regresi

- Katalog mobile gagal: UI menampilkan error, basemap dipertahankan dan filter raster dinonaktifkan. Tidak ada fallback katalog lokal.
- Metadata atau legend InaRISK gagal: basemap tetap ada dan fallback netral ditampilkan.
- Web dan mobile memakai endpoint IRBI yang sama. Mobile tidak memiliki snapshot GeoJSON di perangkat, sehingga tetap memerlukan koneksi ke API Laravel.
- Website memakai OSM pada kedua peta yang diperiksa. Android menyediakan OSM dan citra satelit; pilihan basemap tidak identik antar platform.
- Tidak ada browser automation atau uji perangkat Android dalam sesi ini. Evakuasi, form laporan, dan fitur lokasi bukan bagian dari tes yang dijalankan.

### Bug route yang terbukti

GET /peta-risiko/batas-provinsi masih terdaftar. ProvinceBoundaryController::show() meminta config('risk_map.irbi_2025.province_boundary_query_url'), tetapi config/risk_map.php tidak punya kunci itu. Request menjadi Http::get(null, ...), controller membalas 503, dan ProvinceBoundaryTest::test_it_returns_cached_bnpb_province_boundaries_from_the_public_route gagal. Route ini tampaknya tidak dipakai halaman peta sekarang, yang memakai endpoint /api/v1/map/irbi-districts, tetapi tetap merupakan route rusak.

## Tes yang benar-benar dijalankan

phpunit.xml mengatur DB_CONNECTION=sqlite dan DB_DATABASE=:memory: sehingga tes berikut tidak menyentuh MySQL runtime.

| Perintah | Hasil aktual |
|---|---|
| php artisan test --compact tests/Feature/RiskMapTest.php tests/Feature/RiskMapLayerFilterTest.php tests/Feature/RiskMapConfigurationApiTest.php | **Lulus: 6 tes, 80 assertion.** |
| php artisan test --compact tests/Feature/RiskMapTest.php tests/Feature/RiskMapLayerFilterTest.php tests/Feature/RiskMapConfigurationApiTest.php tests/Feature/ProvinceBoundaryTest.php | **7/8 lulus; 1 gagal.** Tes batas provinsi gagal karena config URL null. |
| flutter test test/risk_map_service_test.dart | Tidak menghasilkan output runner selama lebih dari 30 detik, dihentikan; tidak ada hasil lulus/gagal. |
| flutter test --no-pub test/risk_map_service_test.dart | Kembali tidak menghasilkan output selama lebih dari 30 detik, dihentikan; belum terverifikasi. |
| php artisan migrate:status --no-interaction | Read-only berhasil; beberapa migration masih Pending. |

Tidak dijalankan: migration, tes MySQL, browser automation, flutter analyze pada sesi re-audit, build Android, atau tes perangkat. Laporan stabilisasi 14 November mencatat Flutter analyze lulus saat itu; hasil tersebut tidak diulang di sesi ini.

## Status pekerjaan Tahap 1

| No | Item | Status | Bukti/catatan |
|---:|---|---|---|
| 1 | Katalog layer utama Laravel | **SELESAI** | Config terpusat; endpoint dan tes konfigurasi lulus |
| 2 | Konsistensi backend/web/mobile | **SELESAI SEBAGIAN** | Mobile menerima katalog API; belum ada runtime device test |
| 3 | Legenda resmi website | **SELESAI SEBAGIAN** | Implementasi dinamis ada; live legend/browser belum diuji |
| 4 | Legenda resmi Flutter | **SELESAI SEBAGIAN** | Implementasi WebView ada; tes Flutter/device belum ada |
| 5 | Verifikasi 12 service | **BELUM TERVERIFIKASI** | Katalog terverifikasi, bukan uptime/metadata/legend live semuanya |
| 6 | IRBI 2025 nasional | **SELESAI SEBAGIAN** | 514 pasangan batas/skor; satu provinsi salah label |
| 7 | Tahun IRBI | **SELESAI SEBAGIAN** | 2024/2025 tersedia; 2024 aggregate saja; 2026 belum ada |
| 8 | Schema risk_zones | **BERMASALAH** | Runtime kolom kurang dan repair Pending |
| 9 | Tes peta Laravel | **SELESAI SEBAGIAN** | 6 tes inti lulus; satu tes route batas provinsi gagal |
| 10 | Browser dan perangkat Android | **BELUM TERVERIFIKASI** | Tidak diuji langsung |

## Kesimpulan dan keputusan

1. **Tahap 1 selesai?** Belum.
2. **Item belum selesai/bermasalah?** Sembilan dari sepuluh item pada tabel masih parsial, bermasalah, atau belum terverifikasi. Satu adalah kegagalan route yang terbukti; satu lagi mismatch skema runtime.
3. **Yang harus diperbaiki sebelum Tahap 1 ditutup:** perbaiki atau hapus route batas provinsi yang memakai konfigurasi kosong; koreksi provinsi Belitung Timur dari sumber resmi; verifikasi metadata, raster, dan legend 12 service secara live; tuntaskan tes Flutter dan QA browser/Android; putuskan status penggunaan tabel risk_zones.
4. **Konfigurasi layer web dan Flutter sama?** Ya pada struktur kode: keduanya mengonsumsi katalog yang berasal dari config/risk_map.php. Integrasi runtime belum dibuktikan.
5. **Legenda benar?** Implementasi mengambil legenda resmi aktif dan memisahkan IRBI, tetapi hasil dari semua REST legend belum diverifikasi.
6. **Seluruh 12 layer terverifikasi?** Nama dan tipe service sudah ditemukan pada katalog. Metadata live, gambar raster dan legend seluruh layer belum terverifikasi.
7. **IRBI 2025?** Sudah tersedia 514 kabupaten/kota dengan data aggregate dan data per ancaman yang cakupannya bervariasi. Satu label provinsi salah. Tahun 2026 belum masuk konfigurasi.
8. **Database menghambat GIS?** Tabel legacy risk_zones tidak cocok dengan migration dan kosong. Ini tidak menghambat raster InaRISK/IRBI saat ini, tetapi akan merusak fitur jika kode membaca kolom zona.
9. **Aman lanjut Tahap 2?** Belum disarankan untuk fitur analisis GIS/LBS berbasis GPS sebelum bug route, kualitas snapshot, verifikasi service dan tes mobile dibereskan. Tahap 2 boleh direncanakan, tetapi asumsi kelas atau hasil spasial belum tervalidasi.

### Urutan tindak lanjut

1. Putuskan apakah route /peta-risiko/batas-provinsi masih digunakan. Jika ya, sediakan URL resmi dan pastikan tes sukses serta fallback gagal.
2. Koreksi nama provinsi Belitung Timur berdasarkan batas/sumber BNPB yang tervalidasi.
3. Uji langsung metadata dan legend 12 layer dari browser/perangkat; catat waktu, HTTP, extent, hasil raster, dan respons legend.
4. Jalankan Flutter test setelah penyebab runner macet ditemukan, kemudian verifikasi build dan pilihan layer di Android.
5. Putuskan apakah tabel risk_zones masih dipakai; rekonsiliasi migration secara aman sebelum menjalankannya.
6. Tambahkan IRBI 2026 hanya setelah dataset, sumber, tahun, batas, dan cakupan ancaman diverifikasi. Pertahankan data historis 2024/2025.

## Batasan

Re-audit tidak mengubah kode, environment, migration, atau database. Tidak ada validasi visual browser/perangkat nyata. Hasil sumber eksternal adalah hasil alat pemeriksaan pada tanggal tersebut, bukan jaminan uptime atau freshness BNPB.
