# Phase 3.5.1 — Flutter Mobile Integration Readiness Audit

Tanggal audit: 21 November 2026  
Ruang lingkup: source audit read-only. Tidak ada source, dependency, konfigurasi, atau database yang diubah. Tidak ada migration, test suite, emulator, atau perangkat Android yang dijalankan.

## 1. Ringkasan eksekutif

Aplikasi Flutter sudah memakai Laravel API untuk autentikasi token, katalog peta, analisis lokasi, peringatan, serta pencarian dan rute tempat evakuasi. Mobile dan website memakai backend Laravel yang sama untuk alur-alur tersebut. Service utama mengirim JSON, memeriksa status HTTP, dan beberapa di antaranya mempunyai timeout serta tampilan loading/error/offline.

Integrasi belum lengkap untuk administrasi evakuasi. Laravel telah menyediakan tiga endpoint operasional khusus admin untuk mengubah status, memperbarui okupansi, dan melihat audit history; `ApiConfig` serta `AdminOperationsService` Flutter belum memuat atau memanggil ketiganya. Mobile juga belum menyediakan UI pengelolaan kandidat/provenance, wilayah peringatan, dan titik evakuasi. Dashboard admin mobile saat ini berfokus pada antrean laporan dan SOS.

Konektivitas runtime Android belum terverifikasi. Flutter mengunci base URL ke IP LAN melalui HTTP. Android manifest utama menyatakan izin internet dan lokasi, tetapi izin cleartext hanya tampak pada manifest debug; build release belum memiliki pengecualian HTTP yang eksplisit. Selain itu, Flutter SDK yang tersedia ditemukan pada `C:\flutter\bin`, tetapi perintah `flutter --version` tidak menghasilkan keluaran dalam 60 detik dan dihentikan. Versi SDK aktual karena itu belum dapat dipastikan; batas Dart yang dideklarasikan project adalah `^3.13.2`.

### Status kesiapan

**READY WITH CONDITIONS** untuk integrasi bertahap endpoint publik dan autentikasi. **BELUM SIAP** untuk menyebut integrasi admin evakuasi selesai atau menyatakan koneksi Android berhasil, sampai base URL/build mode dan pengujian perangkat dikonfirmasi.

## 2. Kondisi proyek Flutter

- Project berada di `mobile/`, menggunakan struktur fitur berbasis direktori (`risk_map`, `evacuation`, `warnings`, `admin`, `reports`, `sos`, `profile`, dan lainnya), bukan pemisahan domain/data/presentation yang ketat.
- `main.dart` menyediakan `MaterialApp`, `SessionGate`, rute bernama, serta pemulihan sesi. Role masyarakat, admin, dan petugas diarahkan ke `HomePage`; dashboard admin dibuka dari pintasan role.
- Peta Android memakai `PlatformView` Kotlin yang menampilkan WebView/JavaScript untuk peta risiko dan evakuasi. Akses ke Flutter memakai `MethodChannel`; ini bukan integrasi plugin peta Dart.
- `pubspec.yaml` mendeklarasikan Dart `^3.13.2`, Flutter SDK, `http ^1.6.0`, `flutter_secure_storage ^11.2.0`, `flutter_localizations`, `cupertino_icons ^2.0.0`; dev dependency `flutter_lints ^6.0.0`. Lockfile mematok `http 1.6.0`, `flutter_secure_storage 11.2.0`, dan `flutter_lints 6.0.0`.
- Ada 52 file Dart pada `mobile/lib/` dan 13 file test pada `mobile/test/`. Test meliputi widget/halaman, autentikasi berbasis role, peta, analisis lokasi, peringatan, dan evakuasi. Test tidak dijalankan dalam audit ini; keberadaan test bukan bukti test lulus.
- `mobile/README.md` masih berupa panduan template Flutter generik dan belum menerangkan alamat Laravel, emulator, perangkat fisik, atau alur admin mobile.

## 3. Fitur yang tersedia dan status integrasinya

| Fitur | Bukti pada Flutter | Status integrasi |
|---|---|---|
| Login/register/sesi | `AuthService`, halaman login/register, secure storage | API Laravel dipanggil; alur runtime tidak diuji |
| Home dan navigasi role | `SessionGate`, `HomePage`, `role_home_page.dart` | UI ada; berita dan peringatan memanggil service Laravel |
| Risk map | `RiskMapService`, `RiskMapPage`, Kotlin `RiskMapPlatformView` | Katalog layer dan IRBI dikonfigurasi dari API Laravel; konektivitas peta belum diuji pada perangkat |
| Analisis lokasi | `LocationService`, `LocationAnalysisService`, tombol pada peta/evakuasi | Koordinat dikirim dengan POST ke Laravel; parsing status `unavailable`/`not_found` dan skor nullable tersedia |
| Peringatan | `WarningService`, model, halaman daftar/detail | Terhubung ke `/api/v1/mobile/warnings`; termasuk feed warning/incident dan cache lokal |
| Pos evakuasi | `EvacuationService`, model, halaman peta/list | GET daftar, pencarian nearby, dan directions memanggil API Laravel; UI menampilkan data wilayah/sumber/status yang tersedia |
| Operasional admin evakuasi | Tidak ditemukan fungsi di service admin/halaman admin untuk status, okupansi, atau history post | **Belum terintegrasi** walaupun API Laravel tersedia |
| Kelola kandidat/review/wilayah peringatan | Tidak ditemukan halaman/service Flutter terkait workflow admin tersebut | **Belum tersedia di mobile** |

## 4. API base URL dan konektivitas Android

`mobile/lib/config/api_config.dart` mendefinisikan base URL tetap `http://192.168.18.31:8000/api`. Tidak terlihat pemilihan environment, konfigurasi build flavor, atau override runtime. Akibatnya:

- IP tersebut hanya dapat dipakai jika alamat itu milik host Laravel yang dapat dijangkau perangkat dan server mendengarkan pada antarmuka jaringan yang sesuai.
- `localhost` pada Android bukan otomatis komputer Windows. Base URL sekarang bukan `localhost`, tetapi alamat IP LAN hardcoded juga tidak menjamin emulator/perangkat lain berada di jaringan yang sama.
- Manifest utama mempunyai `INTERNET` dan permission lokasi coarse/fine. `android:usesCleartextTraffic="true"` ditemukan pada manifest debug saja. Base URL memakai HTTP; perilaku build release perlu diuji/ditetapkan secara sadar, bukan diasumsikan sama dengan debug.
- Tidak ada timeout/penanganan error tunggal bersama: service memakai rentang timeout sekitar 8–45 detik dan strategi retry/cache yang berbeda. Risiko UX adalah waktu tunggu dan pesan error berbeda antarfitur.
- API memakai validasi JSON Laravel. Kegagalan yang diperkirakan dari route adalah 401 untuk token tidak berlaku, 403 untuk role/akun yang ditolak, 404 untuk resource tidak ditemukan, 422 untuk input tidak valid, 429 untuk rate limit, serta error 5xx/koneksi. Tidak semua service Flutter memetakan seluruh kode tersebut menjadi pesan khusus.

**Belum terverifikasi:** DNS/jangkauan IP dari emulator dan perangkat fisik, binding Laragon, firewall, build release cleartext, tile/provider peta, serta request langsung ke server. Tidak ada klaim konektivitas manual pada audit ini.

## 5. GPS dan privasi lokasi

- Izin lokasi diminta melalui native Kotlin `MainActivity` ketika Flutter memanggil `getCurrentLocation()`; manifest memuat coarse dan fine location. Jalur peta/evakuasi memanggilnya setelah aksi pengguna, bukan saat aplikasi pertama dibuka. Kode memetakan izin ditolak/permanen, GPS mati, lokasi tidak tersedia, dan plugin tidak tersedia ke error yang bisa ditampilkan UI.
- `LocationAnalysisService` mengirim `latitude`, `longitude`, dan `year: 2025` melalui POST JSON ke `/api/v1/location-analysis`. Service tidak mengirim token dan controller memberi header `Cache-Control: no-store, private`. Respons parsed mencakup wilayah administratif, status IRBI, skor nullable, kategori, serta warning yang cocok.
- `EvacuationPage` menganalisis lokasi melalui service yang sama, lalu mengirim koordinat ke pencarian nearby backend. Directions juga memanggil backend; service backend mengembalikan `status=available` atau `unavailable`, dan pesan menyarankan navigasi eksternal bila provider tidak tersedia. Haversine ditandai sebagai jarak garis lurus, bukan jarak jalan.
- Catatan privasi aktual: `HomePage._detectCurrentLocation()` menyimpan lokasi terakhir di `FlutterSecureStorage`, dan home membaca kembali lokasi itu. Jadi koordinat tidak hanya berada di memori selama permintaan. Penyimpanan ini lokal pada perangkat dan dipicu alur deteksi lokasi; audit tidak menemukan penyimpanan lokasi oleh endpoint analisis. Ini perlu diputuskan eksplisit untuk kebijakan retensi Phase 3.5.
- Modul lokasi dipakai pula oleh laporan kejadian, SOS, dan alat profil. Scope audit ini tidak menguji alur GPS tiap modul tersebut secara runtime.

## 6. Pemetaan endpoint Laravel untuk Flutter

Prefix `routes/api.php` ditambahkan Laravel sebagai `/api`. Endpoint di bawah diverifikasi dari route/controller/resource source, bukan request jaringan runtime.

| Kebutuhan | Method dan URL | Auth/role | Request | Respons dan error utama | Status Flutter |
|---|---|---|---|---|---|
| Register | `POST /api/register` | Publik | `name`, `email`, opsional `phone`, `password`, `password_confirmation` | 201 `{message,user}` tanpa token; 422 validasi | Terhubung dari register page; setelah daftar kembali ke login |
| Login | `POST /api/login` | Publik, throttle 5/menit | `email`, `password` | 200 `{message,token,token_type,user}`; 401 kredensial; 403 akun nonaktif/role tak dikenal; 422 validasi | Terhubung; token disimpan aman |
| Logout | `POST /api/logout` | Sanctum Bearer | Tidak ada body | 200 `{message}`; 401 tanpa token valid | Terhubung; token lokal dibersihkan meski revokasi server tak terkonfirmasi |
| User sesi | `GET /api/user` | Sanctum Bearer | Tidak ada | 200 object user; 401 | Terhubung untuk session restore |
| Analisis lokasi | `POST /api/v1/location-analysis` | Publik, throttle 30/menit | `latitude`, `longitude`, opsional `year` (tahun konfigurasi) | 200 `{data: administrative_area,irbi,warnings,...}`; 422 validasi; 429 throttle | Terhubung; mobile mengirim year 2025 tetap |
| Daftar peringatan mobile | `GET /api/v1/mobile/warnings` | Publik | Tidak ada | 200 `{data:[warnings/incidents],meta.sources}`; error feed dapat tercermin sebagai status metadata | Terhubung; service menggunakan cache dan melakukan merge feed |
| Peringatan aktif versi resource | `GET /api/v1/warnings` | Publik | Pagination Laravel | Resource collection `data`, `links`, `meta`; item warning menyertakan title, type, affected area, source, waktu/status | Tidak digunakan WarningService mobile |
| Detail peringatan | `GET /api/v1/warnings/{id}` | Publik | ID | EarlyWarning resource; 404 jika tidak ada/aktif | Mobile memakai detail dari endpoint `/mobile/warnings/{id}` melalui ApiConfig mobile route |
| Daftar pos evakuasi | `GET /api/v1/evacuation-posts` | Publik; hanya `publiclyAvailable()` | Tidak ada | 200 `{data:[EvacuationPostResource],planning_candidates:[]}` | Terhubung |
| Pos terdekat | `POST /api/v1/evacuation-posts/nearby` | Publik, throttle 30/menit | `latitude`, `longitude`, opsional `radius_km` 1–100 | 200 `{data:[...],meta:{radius_km,distance_type,count}}`; 422/429; hasil kosong berupa `data:[]` | Terhubung |
| Rute | `POST /api/v1/evacuation-posts/{id}/directions` | Publik, throttle 30/menit | `latitude`, `longitude` | 200 hasil routing dengan `status`; `unavailable` jika provider tidak tersedia; 422 koordinat; 404 pos tidak publik | Service dan UI terhubung, memakai fallback navigasi eksternal |
| Ubah status pos | `PATCH /api/v1/operations/evacuation-posts/{id}/status` | Sanctum + admin aktif | `status` (`active`, `available`, `almost_full`, `full`, `inactive`), `reason`, `request_uuid` UUID | 200 `{message,data:{post_id,status,event_id,occurred_at}}`; 401,403,404,422; konflik operasional dapat 409 | **Endpoint belum dipakai Flutter** |
| Ubah okupansi | `PATCH /api/v1/operations/evacuation-posts/{id}/occupancy` | Sanctum + admin aktif | `current_occupancy`, `reason`, `request_uuid` | 200 `{message,data:{post_id,current_occupancy,capacity,event_id,occurred_at}}`; 401,403,404,422/409 | **Endpoint belum dipakai Flutter** |
| Riwayat operasional | `GET /api/v1/operations/evacuation-posts/{id}/history` | Sanctum + admin aktif | ID dan pagination | `{data:[event],links,meta}`; event berisi before/after, actor, reason, waktu; 401,403,404,503 | **Endpoint belum dipakai Flutter** |

API operasional di atas memakai service Laravel yang sama untuk validasi admin, locking post, capacity invariant, dan pencatatan audit. Middleware `admin` mengecek akun aktif dan role `admin`; petugas lapangan serta masyarakat tidak diberi akses mutasi. Endpoint publik daftar/nearby/directions tetap read-only.

## 7. Authentication compatibility

- Backend memakai Laravel Sanctum personal access token, bukan session/cookie browser. Login memberi token Bearer; Flutter mengirim `Authorization: Bearer ...` dan `Accept: application/json` pada request yang terautentikasi.
- Token dan user disimpan melalui `flutter_secure_storage`. Restore sesi memanggil `/api/user`; 401 menghapus sesi, sementara kegagalan jaringan mempertahankan token dan menampilkan mode offline.
- Backend register membuat akun `masyarakat` aktif dan tidak menerbitkan token; Flutter mengikuti kontrak ini dengan mengembalikan user ke halaman login.
- Backend login hanya menerima email. UI login berlabel “Email atau Nomor Telepon” tetapi mengirim isi field sebagai `email`; autentikasi nomor telepon tidak didukung oleh controller sekarang.
- Role diperiksa saat login. Middleware admin kembali memeriksa `is_active` dan role untuk operasi admin. Route umum `auth:sanctum` tidak terlihat diberi middleware aktif global; bila akun dinonaktifkan setelah token diterbitkan, perlu validasi kebijakan pada endpoint autentikasi terproteksi selain middleware admin.
- Pemeriksaan source tidak menemukan pencetakan nilai token. Login mencatat status HTTP dan pesan bahwa token diterima, bukan tokennya. Namun ia mencetak exception/stack trace saat error; jangan tambahkan body/header auth ke log pada tahap integrasi.

## 8. Kesiapan admin mobile

`AdminOperationsService` Flutter saat ini menangani antrean laporan, verifikasi/assignment laporan, serta assignment/reject SOS. `AdminDashboardPage` menampilkan antrean tersebut. Belum ada model/service/UI untuk:

- daftar dan detail titik evakuasi operasional di area admin;
- perubahan status dan okupansi dengan `request_uuid` serta alasan;
- riwayat `evacuation_post_operational_events`;
- kelola peringatan dini atau asosiasi wilayah terdampak;
- review kandidat/provenance dan CRUD titik evakuasi.

Admin mobile bukan sekadar perlu menambah tombol: pemanggilan harus memakai Bearer token yang sudah ada, hanya ditampilkan untuk admin, menangani 401/403/409/422, dan menggunakan endpoint operasional Laravel tersebut. Jangan membuka aksi ini kepada petugas lapangan atau masyarakat.

## 9. Loading, error, empty state, serialization, tests

- Service risiko, analisis lokasi, berita/peringatan, dan evakuasi memiliki model JSON, validasi bentuk respons, timeout, dan exception terarah. Beberapa alur menyediakan cache offline; cache publik peringatan menyaring warning yang masih berlaku. Daftar evakuasi menampilkan cache bila request gagal, dengan flag `isOffline`.
- Map dan nearby memisahkan status no-data dari kegagalan request; nilai skor IRBI `null` tetap null. Test source untuk analisis lokasi secara eksplisit mencakup `unavailable` dan skor null.
- Peringatan menggunakan endpoint mobile gabungan berbeda dari resource EarlyWarning API standar. Karena itu, perubahan response mobile harus menjaga kompatibilitas service/model `DisasterWarning` yang mengharapkan item warning dan incident dengan field tertentu.
- `DisasterWarning.fromJson` mengharapkan beberapa field non-null bertipe langsung (`id`, `title`, `disaster_type`, dll.); perubahan kontrak/format server dapat menjadi runtime parse failure. Error JSON malformed ditangani di service, tetapi parsing satu item masih sensitif terhadap tipe.
- Test existing terdiri atas 13 file dan mencakup service/API mock serta halaman/widget. Tidak dijalankan dalam audit ini, jadi tidak ada status pass/fail yang diklaim.

## 10. Risiko dan gap utama

1. **Base URL terkunci**: IP LAN/port HTTP harus cocok dengan host jaringan; tidak ada konfigurasi per emulator/perangkat/build.
2. **HTTP release belum jelas**: manifest utama tidak memiliki konfigurasi cleartext, sementara base URL HTTP; build debug mengaktifkan cleartext.
3. **Admin operational mobile belum ada**: tiga API tersedia tetapi tidak memiliki client, model, screen, atau UI Flutter.
4. **Workflow admin lain tertinggal**: review warning, wilayah peringatan, dan titik evakuasi belum tersedia di mobile.
5. **Login nomor telepon tidak cocok kontrak**: label UI menjanjikan nomor telepon, controller backend mensyaratkan email.
6. **Kebijakan sesi akun nonaktif**: login memvalidasi akun aktif dan middleware admin memeriksanya, tetapi tidak ada pemeriksaan aktif global pada seluruh route Sanctum.
7. **Lokasi tersimpan lokal**: home menyimpan lokasi terakhir di secure storage; kebijakan retensi/penghapusan perlu dinyatakan.
8. **Versi Flutter aktual dan perangkat**: deklarasi Dart tersedia, tetapi perintah versi hang/tidak memberi output; emulator/perangkat tidak diuji.
9. **Keseragaman error/timeout**: tiap service punya batas waktu, retry, cache, dan pemetaan error berbeda.

## 11. File yang diperiksa

### Flutter

- `mobile/pubspec.yaml`, `mobile/pubspec.lock`, `mobile/analysis_options.yaml`, `mobile/README.md`
- `mobile/lib/main.dart`, `mobile/lib/config/api_config.dart`, `mobile/lib/home_page.dart`, `mobile/lib/login_page.dart`, `mobile/lib/register_page.dart`
- `mobile/lib/services/auth_service.dart`, `mobile/lib/services/role_home_page.dart`, `mobile/lib/services/offline_cache.dart`
- `mobile/lib/risk_map/risk_map_page.dart`, `mobile/lib/risk_map/risk_map_service.dart`, `mobile/lib/risk_map/location_analysis_service.dart`
- `mobile/lib/profile/location_service.dart`
- `mobile/lib/evacuation/evacuation_page.dart`, `mobile/lib/evacuation/evacuation_service.dart`, `mobile/lib/evacuation/evacuation_post.dart`
- `mobile/lib/warnings/warnings_page.dart`, `mobile/lib/warnings/warning_detail_page.dart`, `mobile/lib/warnings/warning_service.dart`, `mobile/lib/warnings/disaster_warning.dart`
- `mobile/lib/admin/admin_dashboard_page.dart`, `mobile/lib/admin/admin_operations_service.dart`
- `mobile/test/` (13 file test terinventarisasi)
- `mobile/android/app/src/main/AndroidManifest.xml`, `mobile/android/app/src/debug/AndroidManifest.xml`, `mobile/android/app/build.gradle.kts`, `mobile/android/app/src/main/kotlin/com/example/mobile/MainActivity.kt`, `RiskMapPlatformView.kt`, `EvacuationMapPlatformView.kt`

### Laravel API

- `routes/api.php`
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Controllers/Api/LocationAnalysisController.php`
- `app/Http/Controllers/Api/EarlyWarningController.php`, `MobileContentController.php`, `EvacuationPostController.php`, `EvacuationPostOperationsController.php`
- `app/Http/Resources/EarlyWarningResource.php`, `EvacuationPostResource.php`
- `app/Http/Middleware/EnsureAdmin.php`
- `app/Services/EvacuationRoutingService.php`

## 12. Rekomendasi Phase 3.5.2 dan selanjutnya

1. Selesaikan konfigurasi konektivitas per environment/build tanpa mengubah keamanan sebelum kebutuhan HTTP/HTTPS dan jaringan diputuskan; uji endpoint health/login dari emulator dan perangkat.
2. Tetapkan kebijakan lokasi lokal: apakah lokasi terakhir memang perlu disimpan, masa retensi, dan aksi hapus; dokumentasikan sebelum menambah penggunaan lokasi baru.
3. Tambahkan client/model Flutter untuk tiga endpoint operational evacuation dengan Bearer token, admin-only UI gate, UUID idempotency, alasan, penanganan konflik, dan tampilan audit. Otorisasi server tetap sumber kebenaran.
4. Lanjutkan UI admin Flutter untuk review peringatan/wilayah terdampak dan pengelolaan titik evakuasi memakai API Laravel yang sudah tersedia atau disepakati; jangan membuat business logic/database mobile.
5. Selaraskan label login dengan kontrak email, atau ubah backend pada fase yang disetujui bila login nomor telepon memang dibutuhkan.
6. Standarkan pembungkus API/error/timeout secukupnya sambil mempertahankan kontrak endpoint yang sudah dipakai website dan mobile.
7. Untuk tiap tahap, jalankan test Flutter terarah dan `flutter analyze`; kemudian smoke test Android debug dan release pada emulator/perangkat dengan bukti request, role admin/non-admin, dan peta. Audit ini tidak menjalankan pengujian tersebut.

**Tidak ada implementasi yang dimulai pada laporan ini. Tahap berikutnya memerlukan instruksi implementasi terpisah.**
