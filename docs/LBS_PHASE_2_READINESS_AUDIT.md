# Audit Kesiapan LBS SIGAP BENCANA — Phase 2

**Tanggal:** 16 November 2026 (Asia/Jakarta)  
**Cakupan:** repository Laravel, Flutter Android, routes/API, konfigurasi GIS, skema dan isi database runtime secara read-only.  
**Batas:** tidak ada perubahan kode aplikasi, database, migration, konfigurasi, atau dependency. Tidak ada migration dijalankan maupun operasi tulis database. Browser, perangkat Android, dan feed eksternal langsung tidak diuji.

## 1. Executive summary

| Area | Status | Temuan |
|---|---|---|
| Lokasi Flutter | **TERSEDIA DI KODE** | Android meminta izin lokasi, mengambil koordinat/akurasi/waktu, mencoba alamat, dan menyimpan lokasi terakhir secara lokal melalui `FlutterSecureStorage`. Belum diuji di perangkat pada audit ini. |
| Lokasi website | **TERSEDIA DI KODE** | Form laporan memakai Browser Geolocation, mencoba reverse geocoding, dan menyediakan fallback manual serta penanganan error. Belum diuji di browser. |
| Pengiriman koordinat | **TERSEDIA DI KODE** | Koordinat divalidasi dan disimpan untuk laporan/SOS. Lokasi profil Flutter lokal; tidak ada endpoint penyimpanan lokasi terkini/domisili lintas platform. |
| Risiko titik GPS | **BELUM TERSEDIA** | Tidak ditemukan endpoint atau point-in-polygon/identify yang mengembalikan risiko berdasarkan koordinat. InaRISK tampil sebagai layer; IRBI adalah indeks administratif kabupaten/kota. |
| Peringatan berdasarkan posisi | **TERSEDIA SEBAGIAN** | Flutter mencocokkan alamat teks dengan `affected_area`; backend belum melakukan matching geografis. Runtime memiliki 7 warning published, semuanya expired dan tanpa koordinat. |
| Evakuasi terdekat | **TERSEDIA SEBAGIAN** | Flutter menghitung jarak garis lurus lokal. Database runtime berisi 0 pos; tersedia 12 kandidat TEA Padang yang belum diverifikasi, bukan data operasional nasional. |
| Aturan web/mobile bersama | **BELUM TERCAPAI** | Matching warning dan jarak pos ada di klien Flutter; belum ada layanan LBS backend bersama. |
| Data geospasial | **TERBATAS** | Koordinat disimpan decimal, bukan tipe geometry; tidak ada geometri peringatan; `risk_zones` runtime kosong dan hanya punya kolom dasar. |
| Schema/migration | **PERLU REKONSILIASI** | Terdapat migration pending. `early_warning_sources` sudah ada di DB meskipun migration pembuat tabel tercatat pending. Jangan menjalankan migration sebelum rekonsiliasi. |

**Kesimpulan:** ada fondasi akuisisi dan pengiriman koordinat, namun belum ada LBS terpadu yang memberi hasil konsisten ke web dan Flutter. Sebelum implementasi, putuskan kebijakan lokasi/privasi, rekonsiliasi schema, dan sumber geospasial nasional.

## 2. Kondisi implementasi dan data aktual

### Sudah tersedia di kode

- Validasi latitude `-90..90`, longitude `-180..180` pada API laporan dan SOS serta controller laporan web.
- Flutter Android memakai MethodChannel `sigap/location`; permission coarse/fine, pemeriksaan provider, timeout, dan geocoder dikerjakan native `MainActivity.kt`.
- Flutter menyimpan lokasi terakhir dan lokasi tersimpan secara lokal di `FlutterSecureStorage`, bukan API user.
- Form laporan web menggunakan `navigator.geolocation`, meminta koordinat, mencoba alamat melalui Nominatim, dan memiliki error/fallback input manual.
- Koordinat disimpan pada laporan, SOS, dan tempat evakuasi. Warning dapat mempunyai koordinat nullable.
- Laravel menyediakan katalog 12 layer InaRISK dan endpoint GeoJSON IRBI kabupaten/kota yang dikonsumsi peta web/mobile.

### Snapshot database MySQL `sigap_bencana`

| Tabel | Jumlah | Catatan koordinat/data |
|---|---:|---|
| `disaster_reports` | 3 | Semua koordinat berada dalam rentang valid. |
| `sos_requests` | 0 | Tidak ada record untuk dinilai. |
| `evacuation_posts` | 0 | Tidak ada pos operasional tersimpan. |
| `early_warnings` | 7 | Semua `published`, 0 koordinat, 7 teks `affected_area`, 0 belum kedaluwarsa pada waktu query audit. |
| `early_warning_sources` | 7 | 7 terhubung ke warning dan mempunyai URL sumber. |
| `risk_zones` | 0 | Skema aktual hanya `id`, `created_at`, `updated_at`. |

Jumlah adalah snapshot ketika query dilakukan, bukan klaim keadaan permanen. Feed eksternal live tidak diminta dalam audit ini.

## 3. Inventarisasi tabel, model, relasi

| Model/tabel | Struktur penting runtime | Relasi/kondisi |
|---|---|---|
| `User` / `users` | Identitas, role, phone, status; tidak ada koordinat lokasi pengguna atau alamat domisili pada schema yang dibaca. | Lokasi tersimpan Flutter tidak terhubung ke user API. Migration repair profile pending. |
| `DisasterReport` / `disaster_reports` | `latitude`, `longitude` `DECIMAL(10,7)` wajib; indeks B-tree gabungan. | `user_id` FK cascade ke users; `verified_by` nullable, set-null. Runtime: 3 koordinat valid. |
| `SosRequest` / `sos_requests` | Koordinat `DECIMAL(10,7)` wajib; indeks B-tree gabungan; status, urgency, waktu permintaan. | `user_id` FK cascade; `assigned_to` nullable/set-null. Runtime: 0 record. |
| `EarlyWarning` / `early_warnings` | Koordinat `DECIMAL(10,7)` nullable; `affected_area` teks wajib; status, starts/expires, source, severity. | `created_by` nullable; `sourceMetadata()` has-one. Runtime: 7 published, semua expired, tanpa titik. |
| `EarlyWarningSource` / `early_warning_sources` | `early_warning_id` unik, `source_identifier` unik, source URL, published time, urgency. | One-to-one FK warning, cascade delete. Tabel runtime ada sementara create migration pending. |
| `EvacuationPost` / `evacuation_posts` | Koordinat `DECIMAL(10,7)` wajib; capacity nullable, occupancy, facilities, status string. | Tidak ada FK wilayah admin; tidak ada atribut verifikasi/freshness khusus. Runtime kosong. |
| `RiskZone` / `risk_zones` | Schema runtime hanya kolom dasar, tanpa atribut risiko/lokasi. | Tabel kosong; migration restore columns pending. |
| IRBI GeoJSON | `resources/data/irbi/irbi_2025_districts.geojson`, 514 polygon kabupaten/kota menurut QA Phase 1. | Snapshot file nasional, bukan tabel MySQL. Dipakai peta/popup; belum dicari dengan koordinat GPS backend. |

`DECIMAL(10,7)` menyimpan presisi angka; bukan ukuran akurasi GPS. Tidak ditemukan tipe `POINT`, spatial index, atau query spasial yang dipakai untuk alur LBS.

### Migration pending yang dibaca dengan `php artisan migrate:status --no-interaction`

- `2026_10_24_070712_restore_missing_columns_on_risk_zones_table`
- `2026_10_24_190235_create_early_warning_sources_table`
- `2026_10_25_084741_create_sos_request_idempotency_keys_table`
- `2026_10_25_171313_repair_missing_profile_fields_on_users_table`
- `2026_10_25_181318_repair_sos_auto_increment_counters`
- `2026_10_27_075433_add_is_simulation_to_news_table`

Daftar ini hanya observasi status, bukan anjuran menjalankan migration. Ketidaksesuaian tabel aktual dengan riwayat migration perlu ditangani lewat proses rekonsiliasi terpisah.

## 4. Inventarisasi API

Semua endpoint menggunakan prefix Laravel `/api`.

| Endpoint | Auth | Perilaku sekarang / relevansi |
|---|---|---|
| `GET /api/v1/map/risk-layers` | Publik | Konfigurasi 12 layer; tidak menerima koordinat atau menghitung risiko titik. |
| `GET /api/v1/map/irbi-districts?year=2025` | Publik | Snapshot GeoJSON/nilai IRBI kabupaten-kota; bukan query posisi. Dipakai web dan Flutter. |
| `GET /api/v1/warnings`, `GET /api/v1/warnings/{id}` | Publik | Warning lokal aktif berdasarkan status/waktu/sumber; tidak menerima lokasi pengguna. |
| `GET /api/v1/mobile/warnings` | Publik | Warning aktif lokal, feed warning BMKG, dan informasi kejadian; area berupa teks, tidak melakukan matching geografis. |
| `GET /api/v1/evacuation-posts` | Publik | Pos database + `planning_candidates`; tidak menerima titik atau radius. |
| `POST /api/reports`, `GET /api/reports`, `GET /api/reports/{id}` | Sanctum | Membuat/membaca laporan; POST menerima koordinat valid. Bukan analisis lokasi. |
| `POST /api/v1/sos`, `GET /api/v1/me/sos[/...]` | Sanctum | Membuat SOS berkoordinat/idempotent dan membaca riwayat pemilik; bukan pencarian LBS. |
| `GET /api/user`, `PATCH /api/user` | Sanctum | Profil; tidak ada kontrak lokasi tersimpan yang terverifikasi. |

Belum ada endpoint untuk analisis risiko koordinat, warning relevan berdasarkan wilayah, tempat evakuasi terdekat, atau ringkasan LBS. Endpoint tersebut hanya kandidat kebutuhan; audit ini tidak membuatnya.

## 5. Kesiapan geospasial dan risiko berbasis koordinat

### InaRISK

- `config/risk_map.php` menyimpan konfigurasi 12 layanan ImageServer; implementasi menampilkan raster pada peta.
- Tidak ditemukan pemanggilan identify/pixel sampling atau layanan backend yang mengubah koordinat menjadi kelas risiko.
- Konfigurasi katalog saja tidak membuktikan semua service memiliki operasi identify, NoData, cakupan, legenda, satuan dan klasifikasi seragam. Masing-masing harus diverifikasi sebelum dipakai analitis.
- Gambar raster yang tampak di peta tidak boleh dianggap sebagai jawaban risiko titik tanpa operasi dan interpretasi resmi yang tervalidasi.

### IRBI

- IRBI 2025 tersedia pada tingkat kabupaten/kota (514 polygon dalam snapshot Phase 1).
- Secara teknis titik dapat dicari ke polygon untuk menemukan wilayah administratif, jika CRS dan geometri tervalidasi. Implementasi saat ini belum melakukan itu.
- Hasil harus diberi label sebagai indeks wilayah kabupaten/kota, bukan nilai risiko koordinat. Nilai ancaman `null` harus tetap tidak tersedia, bukan nol.

### Status

Pencarian risiko berdasarkan titik **BELUM TERSEDIA**. `risk_zones` tidak dapat menjadi fallback: tabel runtime kosong dan tidak memiliki kolom yang diharapkan.

## 6. Kesiapan pencocokan peringatan dini

- API warning aktif menerapkan status dan waktu mulai/kedaluwarsa; metadata sumber memberi URL/waktu terbit/urgency.
- `affected_area` adalah teks bebas. Titik warning nullable; tidak ada geometri dampak atau kode administrasi terdampak.
- Flutter `DisasterWarning.affectsAdministrativeAddress()` membandingkan token teks lokasi dengan teks affected area. Home/halaman warning memakai heuristik ini untuk relevansi/urutan; web tidak menggunakan aturan yang sama.
- Ini bukan pencocokan koordinat, rawan perbedaan alias/ejaan/tingkat wilayah, serta belum konsisten lintas platform.
- Snapshot DB: 7 warning published, semua expired, tanpa koordinat. Feed BMKG/BNPB eksternal tidak diuji langsung.

**Status:** matching area secara heuristik hanya di Flutter **TERSEDIA SEBAGIAN**; matching geografis backend **BELUM TERSEDIA**.

## 7. Kesiapan lokasi evakuasi

- Endpoint publik mengembalikan tabel `evacuation_posts` ditambah kandidat dari `EvacuationPlanningDestinationService`.
- Database runtime berisi 0 pos. CSV perencanaan berisi 12 kandidat TEA Padang yang ditandai digitasi/perencanaan belum diverifikasi; data ini bukan inventaris operasional nasional.
- Model memiliki capacity nullable, occupancy, facilities, status; database tidak membuktikan status/koordinat/kapasitas operasional karena kosong. Belum ada kontrak freshness/verifikasi yang terpisah.
- Flutter mengambil lokasi sekarang dan menghitung Haversine/jarak garis lurus di klien lalu mengurutkan daftar. Ini bukan jarak jalan/rute. Web belum memiliki hasil nearby dari backend.

**Status:** tampilan peta/katalog dan jarak lokal Flutter **TERSEDIA DI KODE**; pencarian terdekat berbasis data terverifikasi **BELUM SIAP**.

## 8. Kesiapan website

- `resources/views/reports/create.blade.php` memanggil Browser Geolocation, mengisi koordinat, mencoba reverse geocoding Nominatim, dan memiliki input manual.
- Kode menangani browser tanpa geolocation, callback error/izin, timeout, dan kegagalan geocoding. Browser Geolocation pada deployment publik memerlukan HTTPS/secure context serta izin pengguna.
- Controller web/API laporan memvalidasi batas koordinat dan menyimpan posisi laporan.
- Tidak ditemukan pengiriman posisi dari peta web ke layanan analisis risiko, warning, atau shelter terdekat.
- Temuan ini inspeksi kode, bukan bukti pengujian browser.

## 9. Kesiapan Flutter

- `LocationService` memakai MethodChannel `sigap/location`, secure storage, timestamp, accuracy, dan alamat opsional. Android Manifest menyatakan izin internet dan lokasi; `MainActivity.kt` mengurus izin/provider/timeout/geocoder.
- Penolakan izin/provider tidak tersedia ditangani melalui `PlatformException` yang diterjemahkan menjadi `LocationServiceException`. Geocoder/alamat tidak dijamin selalu berhasil.
- Timestamp disimpan, tetapi caller tetap perlu menilai apakah lokasi lama cukup baru untuk tindakan darurat.
- Lokasi terakhir/lokasi profil lokal tidak tersinkron ke `users` API atau website.
- Form laporan dan alur SOS mengirim koordinat ke API terkait. Peta risiko tidak mengirim GPS untuk analisis. Halaman evakuasi menghitung jarak di klien.
- Tes perangkat/emulator tidak dijalankan; kesiapan runtime Android **BELUM TERVERIFIKASI**.

## 10. Gap dan risiko teknis

1. Aturan matching dan distance tersebar di Flutter, tanpa hasil backend seragam.
2. Current/saved location tidak tersinkron; belum jelas apakah lokasi perlu disimpan, berapa lama, dan bagaimana consent/penghapusannya.
3. IRBI administratif dapat menyesatkan jika dilabeli sebagai risiko di titik GPS.
4. Operasi analisis InaRISK belum dibuktikan; service ImageServer berbeda dapat mempunyai operasi/coverage/NoData berbeda.
5. Warning tidak punya wilayah terdampak baku/geometri; free text tidak memadai untuk matching nasional.
6. Shelter operasional runtime kosong; kandidat Padang belum terverifikasi dan bukan sumber cakupan nasional.
7. Schema/migration drift pada risk zones, early warning sources dan profil meningkatkan risiko menjalankan migration tanpa rekonsiliasi.
8. Koordinat valid secara rentang belum tentu akurat; lokasi cache dapat kedaluwarsa.
9. Reverse geocoder eksternal dapat gagal/rate-limit; alamat sebaiknya label, bukan kunci matching geografis.
10. Lokasi sensitif memerlukan minimisasi, kontrol akses, retensi, HTTPS, dan pengurangan koordinat pada log. Data gagal/tidak tersedia tidak boleh berubah menjadi “risiko rendah”.

## 11. Rekomendasi arsitektur LBS

1. Laravel menjadi sumber aturan bisnis bersama. Web dan Flutter mengirim koordinat serta metadata kualitas (waktu akuisisi/akurasi) dan menerima satu kontrak hasil.
2. Pisahkan query sekali pakai dari penyimpanan lokasi profil. Jika lokasi disimpan, tentukan consent, retensi, penghapusan dan pembatasan akses terlebih dahulu.
3. Validasi koordinat di backend; ukur kesegaran/akurasi dan berikan status “tidak tersedia/tidak memadai” bila input tidak layak.
4. Gunakan boundary nasional dan kode administrasi stabil. Point-in-polygon dapat menyajikan konteks IRBI administratif dengan label tingkat kabupaten/kota dan provenance.
5. InaRISK hanya untuk analisis koordinat bila service terkait mendukung operasi identify yang tervalidasi; jika tidak, tetap peta visual dan jelaskan keterbatasannya.
6. Normalisasi warning dengan kode administrasi/geometri resmi; terapkan periode aktif dan sumber di server, bukan substring alamat.
7. Pisahkan shelter terverifikasi dari kandidat. Validasi koordinat, kapasitas, fasilitas, status operasi, dan waktu update. Hasil jarak garis lurus dibedakan dari rute jalan.
8. Resource backend mengembalikan sumber, tahun, tingkat spasial, waktu pemeriksaan, dan status per sumber; klien menangani UI, izin, retry, cache/offline tanpa membuat klasifikasi.
9. Terapkan timeout, cache/freshness, rate limits, TLS, observability tanpa membocorkan lokasi, serta tes batas nasional dan kegagalan parsial.

## 12. Roadmap implementasi bertahap

### 2.1 Keputusan dan rekonsiliasi

- Tinjau audit; putuskan lokasi sekali pakai vs tersimpan, consent, retensi, umur lokasi dan perilaku offline.
- Rekonsiliasi migration history dengan skema runtime sebelum perubahan database.
- Verifikasi sumber boundary/kode admin nasional, geometri warning, pos evakuasi resmi, serta operasi identify per layer InaRISK.

### 2.2 Fondasi API bersama

- Rancang Resource/kontrak analisis lokasi dengan validasi koordinat, accuracy/captured time, hasil parsial, sumber dan batas cakupan.
- Implementasikan resolusi wilayah point-in-polygon dan IRBI sebagai indeks administratif, bukan risiko titik.
- Uji boundary edge, luar cakupan, null, input stale/akurasi buruk, auth, dan sumber gagal.

### 2.3 Warning dan evakuasi

- Normalisasi affected areas ke kode/geometri resmi dan cocokkan warning yang masih aktif.
- Validasi dan siapkan data shelter nasional dari sumber tepercaya sebelum mengaktifkan pencarian terdekat.
- Sajikan jarak garis lurus terlebih dahulu; routing jalan menjadi pekerjaan terpisah.

### 2.4 InaRISK dan integrasi klien

- Verifikasi metadata, operasi identify, proyeksi, NoData, legenda, dan kelas pada service yang dipakai.
- Integrasikan hanya layanan yang mendukung interpretasi koordinat yang sah.
- Sambungkan web dan Flutter ke endpoint backend yang sama; lakukan browser/Android smoke tests termasuk denied permission, GPS off, offline, stale location, dan cakupan nasional.

## 13. Daftar file yang diperiksa

### Laravel/backend

- `routes/api.php`, `routes/web.php`
- `app/Models/User.php`, `DisasterReport.php`, `SosRequest.php`, `EarlyWarning.php`, `EarlyWarningSource.php`, `EvacuationPost.php`, `RiskZone.php`
- `app/Http/Controllers/Api/DisasterReportController.php`, `SosRequestController.php`, `EarlyWarningController.php`, `EvacuationPostController.php`, `MobileContentController.php`, `IrbiDistrictMapController.php`, `RiskMapConfigurationController.php`, `ProfileController.php`
- `app/Http/Controllers/Web/DisasterReportController.php`, `RiskMapController.php`, `EvacuationPostController.php`
- `app/Http/Resources/EarlyWarningResource.php`, `EvacuationPostResource.php`, `DisasterReportResource.php`, `SosRequestResource.php`
- `app/Services/IrbiDistrictMapService.php`, `EvacuationPlanningDestinationService.php`, `EvacuationPostDataValidator.php`
- `config/risk_map.php`
- Migrations: `2026_10_21_092235_create_disaster_reports_table.php`, `2026_10_21_092321_create_sos_requests_table.php`, `2026_10_21_092452_create_early_warnings_table.php`, `2026_10_21_092628_create_evacuation_posts_table.php`, `2026_10_24_070712_restore_missing_columns_on_risk_zones_table.php`, `2026_10_24_190235_create_early_warning_sources_table.php`, `2026_10_25_084741_create_sos_request_idempotency_keys_table.php`, `2026_10_25_171313_repair_missing_profile_fields_on_users_table.php`, `2026_10_27_075433_add_is_simulation_to_news_table.php`.

### Website/Flutter/Android

- `resources/views/reports/create.blade.php`, `resources/views/risk-map/index.blade.php`, `resources/views/evacuation-posts/index.blade.php`, `resources/views/evacuation-posts/show.blade.php`, `resources/views/sos/create.blade.php`
- `mobile/lib/config/api_config.dart`
- `mobile/lib/profile/location_service.dart`, `profile_local_data.dart`, `profile_tools_pages.dart`
- `mobile/lib/home_page.dart`
- `mobile/lib/reports/report_form_page.dart`, `report_service.dart`
- `mobile/lib/sos/sos_service.dart`, `sos_location_page.dart`, `sos_request.dart`
- `mobile/lib/warnings/disaster_warning.dart`, `warning_service.dart`, `warnings_page.dart`
- `mobile/lib/evacuation/evacuation_page.dart`, `evacuation_service.dart`, `evacuation_post.dart`
- `mobile/lib/risk_map/risk_map_page.dart`, `risk_map_service.dart`
- `mobile/android/app/src/main/AndroidManifest.xml`, `mobile/android/app/src/main/kotlin/com/example/mobile/MainActivity.kt`, `RiskMapPlatformView.kt`, `EvacuationMapPlatformView.kt`

### Data dan konteks Phase 1

- `resources/data/irbi/irbi_2025_districts.geojson`
- `docs/EVACUATION_PADANG_PDF_DRAFT.csv`, `docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv`
- `docs/GIS_PHASE_1_REAUDIT_REPORT.md`, `docs/GIS_PHASE_1_REMEDIATION_REPORT.md`, `docs/GIS_PHASE_1_FINAL_QA_REPORT.md`

## 14. Batas audit dan status penutupan

- Schema dan agregat database diperiksa melalui Laravel Boost read-only; `migrate:status` hanya membaca. Tidak ada INSERT/UPDATE/DELETE atau migration.
- Audit browser, perangkat Android, reverse geocoder, dan feed live tidak dilakukan. Temuan lokasi dari inspeksi kode **bukan** bukti fitur runtime lulus.
- Tidak ada tes aplikasi baru karena tidak ada kode yang diubah dan tugas ini adalah audit dokumentasi.
- Perubahan lokal yang telah ada di repository dipertahankan; tidak dibersihkan atau ditimpa selain penambahan dokumen ini.

**Rekomendasi:** jangan mulai implementasi LBS end-to-end sebelum keputusan privasi, rekonsiliasi skema/migration, dan sumber data nasional ditinjau. Urutan yang disarankan: keputusan/sumber → kontrak API backend → IRBI administratif → wilayah warning → data shelter terverifikasi → kemampuan identify InaRISK → integrasi kedua klien dan smoke test.
