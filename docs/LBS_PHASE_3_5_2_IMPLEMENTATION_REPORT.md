# Phase 3.5.2 — Flutter Mobile Foundation & Authentication Integration

Tanggal: 21 November 2026  
Status: implemented; focused checks passed. Tidak ada perubahan backend, database, migration, atau kontrak API.

## 1. Ringkasan implementasi

- API root Flutter kini berasal dari `--dart-define=API_BASE_URL`; fallback development menggunakan Android Emulator host bridge `http://10.0.2.2:8000/api`.
- `ApiConfig.validate()` menolak URL tidak valid dan mewajibkan HTTPS pada release. Manifest utama tetap tanpa izin cleartext global; HTTP development tetap diizinkan hanya oleh manifest debug yang sudah ada.
- Login/register memakai satu `AuthService` yang mengirim JSON ke kontrak Laravel yang sudah ada. Login meminta email/password dan menyimpan token Sanctum di `flutter_secure_storage`; register tetap membuat akun lewat Laravel dan kembali ke halaman login tanpa membuat sesi otomatis.
- Pemulihan sesi mempertahankan token saat jaringan gagal; 401 menghapus sesi dan menampilkan alur signed-out. Respons 403 menghapus sesi dan menampilkan pesan akses ditolak. Logout selalu menghapus sesi lokal dan mencoba mencabut token server.
- Respons 401/403/422 dan kegagalan jaringan diberi pesan yang sesuai. Pesan/stack trace exception login dan register tidak lagi ditampilkan atau dicetak. Helper koneksi API memakai endpoint publik dan tidak lagi menganggap 401 dari endpoint user sebagai koneksi berhasil.
- Ditambahkan test API configuration dan authentication/session dengan HTTP mock serta in-memory storage. Tidak ada request ke server nyata selama test.

## 2. File yang dibuat/diubah

- Diubah: `mobile/lib/config/api_config.dart`
- Diubah: `mobile/lib/services/auth_service.dart`
- Diubah: `mobile/lib/login_page.dart`
- Diubah: `mobile/lib/register_page.dart`
- Diubah: `mobile/lib/main.dart`
- Diubah: `mobile/lib/api_test.dart`
- Diubah: `mobile/README.md`
- Dibuat: `mobile/test/api_config_test.dart`
- Dibuat: `mobile/test/auth_service_test.dart`
- Dibuat: `docs/LBS_PHASE_3_5_2_IMPLEMENTATION_REPORT.md`

## 3. Konfigurasi base URL

### Sebelum

`ApiConfig.baseUrl` mengarah permanen ke IP LAN `192.168.18.31:8000` di source.

### Sesudah

`ApiConfig.baseUrl` dibaca dari `String.fromEnvironment('API_BASE_URL')`, dengan fallback development `http://10.0.2.2:8000/api`. Semua endpoint Laravel mobile tetap dibentuk dari `ApiConfig`; tidak ditemukan alamat server Laravel lain yang ditulis permanen di source Flutter.

Contoh perintah emulator:

```powershell
cd mobile
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```

Contoh perangkat fisik memakai alamat LAN komputer yang sedang digunakan:

```powershell
cd mobile
flutter run --dart-define=API_BASE_URL=http://<HOST-LAN-IP>:8000/api
```

Contoh release memakai host API HTTPS:

```powershell
cd mobile
flutter build apk --release --dart-define=API_BASE_URL=https://<API-HOST>/api
```

Alamat IP perangkat fisik berbeda dari alamat emulator dan harus dapat dijangkau dari jaringan perangkat. Instruksi lengkap tersedia pada `mobile/README.md`.

## 4. Kebijakan Android HTTP/HTTPS

- `src/debug/AndroidManifest.xml` telah memiliki `usesCleartextTraffic="true"`; ini hanya berlaku untuk development/debug.
- `src/main/AndroidManifest.xml` tidak mengaktifkan cleartext global dan tidak diubah.
- `build.gradle.kts` memakai `flutter.targetSdkVersion`, tidak menetapkan target angka secara langsung.
- `ApiConfig.validate()` dipanggil pada startup dan menolak URL non-HTTPS saat `kReleaseMode` aktif. Release karena itu tidak dapat berjalan dengan fallback HTTP.
- Tidak ada perubahan konfigurasi keamanan Android lain. Perilaku koneksi nyata build release belum diuji pada perangkat.

## 5. Authentication dan session

- Backend tetap menggunakan `POST /api/login` dengan email/password dan memberikan personal access token Sanctum bertipe Bearer.
- UI login sekarang berlabel “Email”; form mengirim field `email` sesuai controller Laravel.
- Token tetap disimpan dengan `FlutterSecureStorage`; user tersimpan sebagai data sesi tanpa token tercetak ke log.
- Request restore dan logout mengirim `Authorization: Bearer <token>`. Service terautentikasi lain yang diperiksa (`profile`, laporan, notifikasi, SOS, task petugas, antrean admin) juga menyusun header Bearer dari token tersimpan.
- Restore 200 memperbarui user tersimpan. Restore 401 menghapus token/user. Restore 403 menghapus token/user lalu menampilkan halaman akses ditolak. Error jaringan mempertahankan token dan mode offline yang sudah ada.
- Logout mencoba `POST /api/logout`, lalu menghapus data sesi lokal dalam semua kondisi. Nilai return tetap membedakan apakah revokasi server terkonfirmasi.
- Register masih mengirim `name`, `email`, `phone`, `password`, dan `password_confirmation` ke Laravel. Setelah 201, pengguna diarahkan kembali ke login; register tidak menerbitkan atau menyimpan token.
- Login/register menampilkan pesan validasi 422 dan penolakan 403 dari API. Respons server 5xx memakai pesan fallback agar detail exception server tidak ditampilkan.

### Kebijakan akun nonaktif

Source Laravel yang diperiksa sebelumnya menunjukkan `AuthController::login()` menolak akun nonaktif, dan middleware admin memeriksa `is_active`. Namun GET `/api/user` saat ini hanya mengembalikan user dari `auth:sanctum`; tidak terlihat middleware aktif global pada seluruh route Sanctum. Flutter sekarang menangani 403 bila endpoint restore mengembalikannya, tetapi **tidak dapat mendeteksi akun yang dinonaktifkan jika endpoint tersebut tetap merespons 200**. Perubahan middleware/route backend ditahan sebagai pekerjaan terpisah dan tidak dilakukan pada Phase 3.5.2.

## 6. Error dan timeout

- Login/register memakai timeout 15 detik dan mengubah timeout/socket/client failure menjadi pesan koneksi yang aman.
- 401 memberi pesan kredensial tidak sesuai; 403 memberi pesan akun tidak diizinkan; 422 menampilkan pesan validasi; respons lain memakai pesan HTTP/fallback yang tidak membocorkan detail server.
- Session restore memakai timeout 8 detik dan tetap menahan token saat request tidak dapat mencapai server.
- Logout tetap local-first: jika revokasi gagal, sesi lokal dibuang dan status return menyatakan revokasi belum terkonfirmasi.
- Cache/offline behavior peringatan, daftar evakuasi, dan mode offline home tidak diubah.

## 7. Lokasi pengguna

Perilaku Phase 3.5.1 dipertahankan. `HomePage._detectCurrentLocation()` masih menyimpan lokasi terakhir melalui `LocationService.saveLastDetectedLocation()` ke `FlutterSecureStorage`; `HomePage._restoreLastDetectedLocation()` membacanya kembali. Peta risiko, evakuasi, laporan, SOS, dan profil menggunakan deteksi lokasi saat fitur dijalankan. Tidak ada penyimpanan lokasi baru pada fase ini.

Retensi dan penghapusan lokasi tersimpan tetap memerlukan keputusan produk/privasi tersendiri; fase ini tidak menghapus perilaku lama.

## 8. Hasil verifikasi aktual

- `dart format` pada delapan file Dart yang disentuh: **lulus**, 4 file diformat.
- `flutter test test/auth_service_test.dart test/api_config_test.dart`: **11 tests passed**.
- `flutter test --dart-define=API_BASE_URL=https://api.example.test/api test/api_config_test.dart`: **3 tests passed**, memverifikasi override URL HTTPS dari compile-time define.
- `flutter analyze`: **No issues found**.
- Test meliputi konstruksi URL terpusat, aturan HTTPS release, login dan penyimpanan token, penanganan 401/403/422, register tanpa sesi otomatis, restore sukses, restore 401/403, jaringan gagal yang mempertahankan token, dan logout/revokasi.
- Auth tests memakai HTTP mock dan in-memory storage; tidak menguji plugin secure storage melalui Android OS.
- Flutter SDK cache awalnya tidak dapat membuka lockfile dari sandbox. Verifikasi kemudian dijalankan pada host Windows dengan akses filesystem normal. Tidak ada perubahan ACL, konfigurasi PHP, vendor, atau konfigurasi runtime.
- Tidak ada test yang mengakses database; tidak ada migration/DDL atau perubahan database.

## 9. Keterbatasan yang belum selesai

- Tidak dilakukan smoke test pada emulator atau perangkat Android; koneksi LAN/host Laragon belum terverifikasi secara runtime.
- Build APK release belum dibuat/dijalankan. HTTPS dipastikan lewat validasi startup dan unit test, bukan uji koneksi server produksi.
- Akun yang dinonaktifkan setelah token diterbitkan belum dapat terdeteksi oleh session restore selama `/api/user` masih mengembalikan 200. Perlu perubahan backend terpisah dengan persetujuan.
- Dasar API config adalah compile-time define; penggantian alamat memerlukan menjalankan/build ulang aplikasi.
- Test fokus Phase 3.5.2 yang dijalankan, bukan seluruh test Flutter.

## 10. Status akhir

**Phase 3.5.2 selesai untuk fondasi URL dan autentikasi/session Flutter.** Test fokus dan analisis statis lulus. Konektivitas Android nyata dan kebijakan penolakan akun nonaktif oleh backend masih membutuhkan verifikasi/keputusan terpisah. Tidak ada perubahan database, migration, API Laravel, atau fitur admin operasional evakuasi.
