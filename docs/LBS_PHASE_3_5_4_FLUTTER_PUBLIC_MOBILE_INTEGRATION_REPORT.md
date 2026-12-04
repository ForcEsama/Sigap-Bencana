# Phase 3.5.4 — Flutter Public Mobile Integration

## 1. Ringkasan

Audit source aktual menunjukkan sebagian besar fitur publik Flutter telah terhubung ke Laravel dari Phase 3.5.1–3.5.3: authentication/session, berita-edukasi, peringatan, peta risiko/IRBI, analisis lokasi, tempat evakuasi, nearby/directions, dan direktori kontak darurat. URL API dipusatkan di `ApiConfig`; tidak ditemukan akses database langsung dari Flutter. Token Sanctum disimpan memakai `FlutterSecureStorage` dan ditambahkan sebagai Bearer token hanya untuk endpoint yang memerlukan autentikasi.

Parser daftar evakuasi sekarang hanya menggunakan response `data` dari API dan tidak menggabungkan `planning_candidates`. Smoke test service ini lulus. Tidak ada redesign atau perubahan kontrak API/backend pada pekerjaan ini.

**Status Phase 3.5.4: BELUM TERVERIFIKASI SELESAI.** `flutter analyze`, format check, dan tes terarah evakuasi lulus, tetapi suite Flutter penuh memiliki lima kegagalan widget/test assertion dan Android debug build belum selesai karena pengunduhan artefak Gradle tertahan. Emulator tersedia sebagai AVD namun tidak berhasil tersambung (`offline`), jadi pengujian manual Android tidak dilakukan.

## 2. Audit aplikasi Flutter

### Arsitektur dan navigasi

Aplikasi menggunakan struktur fitur di bawah `mobile/lib/` dengan service HTTP, model JSON, dan halaman per area. `SessionGate` memulihkan sesi lalu memilih home sesuai role; navigasi publik dikelola melalui `AppBottomNavigation`. Home menampilkan konten berita dan peringatan dari service Laravel. Halaman peta risiko dan evakuasi memiliki alur lokasi yang hanya mengambil GPS setelah pengguna menekan tombol.

Tema utama menggunakan font Poppins, latar blush `#FFEEF1`, dan warna aksi merah `#D50032`. Halaman fitur yang diperiksa menggunakan empty/error/loading states serta aksi retry. Tidak dilakukan redesign besar.

### API base URL dan Android transport

`mobile/lib/config/api_config.dart` menggunakan `API_BASE_URL` dari `--dart-define`; fallback development `http://10.0.2.2:8000/api` ditujukan untuk Android emulator. Perangkat fisik harus diberikan alamat LAN melalui define. `ApiConfig.validate()` menolak URL tidak valid atau berisi kredensial dan mensyaratkan HTTPS saat release.

`AndroidManifest.xml` utama tidak mengizinkan cleartext secara global. `src/debug/AndroidManifest.xml` mengaktifkan cleartext untuk debug, sehingga penggunaan HTTP terbatas ke varian development. Release harus menggunakan HTTPS. Emulator maupun perangkat fisik belum berhasil diuji terhadap server Laravel.

### Authentication dan session

Login mengirim email/password sesuai kontrak API. Register memakai endpoint Laravel dan tidak langsung membuat sesi. Token disimpan dengan secure storage; service terautentikasi memasang `Authorization: Bearer …`. Logout selalu membersihkan token lokal dan mencoba revokasi server. Session restore mempertahankan token ketika server tidak terjangkau dan menghapus sesi saat server mengembalikan 401. Penolakan 403 dibedakan dari sesi yang berakhir.

Tes service autentikasi dalam suite Flutter tidak termasuk lima kegagalan yang dilaporkan dan mencakup login, register, restore ketika jaringan gagal, respons 401/403, serta logout.

### Fitur publik dan endpoint Laravel

Semua URL berikut berasal dari `ApiConfig`; ringkasan kontrak Flutter:

| Fitur | Endpoint yang digunakan | Akses |
|---|---|---|
| Register / login / logout | `POST /register`, `POST /login`, `POST /logout` | Register/login publik; logout Bearer |
| Session user / profil | `GET /user`, `PATCH /user` | Bearer Sanctum |
| Berita dan materi edukasi | `GET /v1/mobile/news`, detail `GET /v1/mobile/news/{source}/{item}` | Publik; kategori dipilih melalui query |
| Peringatan | `GET /v1/mobile/warnings`, detail `GET /v1/mobile/warnings/{id}` | Publik |
| Peta risiko | `GET /v1/map/risk-layers`, `GET /v1/map/irbi-districts` | Publik; layer InaRISK dikonfigurasi Laravel |
| Analisis lokasi | `POST /v1/location-analysis` | Publik; koordinat hanya dikirim setelah aksi pengguna |
| Tempat evakuasi | `GET /v1/evacuation-posts` | Publik; response server telah melalui public verification gate |
| Nearby | `POST /v1/evacuation-posts/nearby` | Publik; koordinat dan radius dikirim ke backend |
| Directions | `POST /v1/evacuation-posts/{id}/directions` | Publik; respons rute/unavailable berasal dari backend |
| Kontak darurat | `GET /v1/emergency-contacts` | Publik |
| Notifikasi pribadi | `GET /v1/me/notifications`, `PATCH /v1/me/notifications/{id}/read` | Bearer Sanctum |
| Laporan pengguna | `GET/POST /reports`, `GET /reports/{id}` | Memakai Bearer untuk operasi akun |
| Riwayat SOS | `GET /v1/me/sos`, detail `GET /v1/me/sos/{id}` | Bearer Sanctum |

Halaman edukasi memakai kategori `edukasi` pada Mobile Content API, bukan dataset lokal sebagai feed berita. Help Center/FAQ aplikasi masih berupa teks statis; web juga menyediakan halaman bantuan statis, dan tidak ditemukan endpoint backend khusus FAQ. Konten tersebut bukan data operasional atau status bencana.

### GPS, GIS, dan evakuasi

Permission lokasi Android berada di manifest, tetapi native `LocationService.getCurrentLocation()` hanya dipanggil dari aksi tombol lokasi pada peta risiko, halaman evakuasi, formulir laporan, atau alat profil. Permission denied, denied permanently, GPS disabled/unavailable, dan format lokasi tidak valid ditangani lewat pesan yang berbeda. Home dapat membaca lokasi terakhir yang tersimpan untuk konteks tampilan; pembacaan itu bukan akses sensor GPS baru.

Koordinat analisis lokasi dikirim ke Laravel, tanpa duplikasi point-in-polygon atau analisis IRBI di Flutter. Nilai IRBI null/status unavailable dipertahankan. Risk map memuat katalog layer dan endpoint IRBI dari Laravel; WebView memakai URL service yang dikirim backend. Peta risiko dan daftar tempat evakuasi adalah modul berbeda.

Evacuation list dan nearby menggunakan API yang sama dengan website. Jarak garis lurus diberi label terpisah dari jarak perjalanan. Directions memakai respons server dan menyediakan navigasi eksternal jika routing tidak tersedia. Cache offline untuk daftar publik berasal dari response operasional `data`; kandidat perencanaan tidak digabungkan ke daftar Flutter.

Peringatan dan berita memiliki cache offline dengan penanganan stale/error serta retry. Cache tidak mengganti sumber backend ketika koneksi tersedia. Kontak darurat juga memakai endpoint Laravel dengan cache publik sebagai fallback.

## 3. Perubahan pada pekerjaan ini

- Tidak ada perubahan pada source runtime Flutter, Laravel, kontrak API, database, atau migration.
- `mobile/test/evacuation_service_test.dart` diformat menggunakan `dart format`; cakupan regresinya memastikan `planning_candidates` diabaikan oleh parser daftar operasional.
- Laporan ini adalah satu-satunya file dokumentasi baru.

Fungsi service Flutter yang mengabaikan `planning_candidates` telah tersedia sebelum audit ini. Tidak dibuat ulang karena sudah melindungi data operasional dari kandidat perencanaan.

## 4. Pengujian aktual pada implementasi awal

Tabel dan diagnosis di bagian ini merekam hasil implementasi awal. Status pengulangan terbaru ada pada Bagian 7 dan menjadi sumber status akhir.

| Pemeriksaan | Hasil |
|---|---|
| Flutter focused `test/evacuation_service_test.dart` | **LULUS — 3 tests** |
| Seluruh Flutter unit/widget tests | **GAGAL — 36 lulus, 5 gagal (41 total)** |
| `flutter analyze` | **LULUS — No issues found** |
| `dart format --output=none --set-exit-if-changed` pada 26 file scope | **LULUS — 0 file perlu format** setelah format satu test |
| Android `flutter build apk --debug` | **BELUM TERVERIFIKASI** — Gradle mulai kompilasi, lalu tertahan mengunduh `x86_64_debug` dan `armeabi_v7a_debug` runtime dari `storage.googleapis.com`; proses dihentikan tanpa hasil build. APK yang sudah ada bertanggal 17 November 2026, jadi bukan bukti build pada pekerjaan ini |
| Android emulator/device smoke test | **BELUM TERVERIFIKASI** — tidak ada device connected; AVD `Medium_Phone_API_37.0` tetap `offline` setelah dicoba dijalankan |

### Lima kegagalan suite Flutter

1. `news_page_test.dart`: model `NewsArticle.id` bertipe `String`, sedangkan test mengharapkan integer. Ini mismatch assertion test terhadap kontrak model yang ada.
2. `news_page_test.dart`: widget test mencapai timeout pada `pumpAndSettle()` ketika menunggu halaman edukasi.
3. `notification_page_test.dart`: widget test mencapai timeout pada `pumpAndSettle()` saat memuat filter notifikasi.
4. `profile_page_test.dart`: test mencari label `Provinsi` sebelum menggulir form; field tidak berada di tree yang dibangun pada posisi awal layar.
5. `report_list_page_test.dart`: test mengharapkan teks `Laporan belum dapat dimuat.` secara persis, sedangkan tampilan saat riwayat SOS tersedia merender `Pembaruan laporan gagal: ...` agar SOS tetap tampil bersama status error laporan.

Kegagalan tersebut dilaporkan apa adanya; nilai harapan test dan fitur tidak diubah hanya untuk membuat suite tampak lulus. Kegagalan pada test halaman berita perlu dibereskan sebelum suite publik dapat dinyatakan bersih. Kegagalan notifikasi/profil/laporan perlu diperiksa terpisah.

## 5. Pengujian manual dan keterbatasan

Pada pengujian ulang, aplikasi berhasil dijalankan pada perangkat fisik; rincian layar yang benar-benar diperiksa ada di Bagian 7. Tidak seluruh alur publik diuji. GPS permission lifecycle baru, autentikasi pada perangkat, directions, dan interaksi yang mengirim laporan/SOS belum dilakukan. Release build juga tidak dibuat; HTTPS release policy hanya diperiksa dari kode konfigurasi.

Tidak ada penulisan langsung ke database live dan tidak dilakukan migration/DDL. Konten halaman yang diamati berhasil dirender menggunakan build yang menunjuk ke API Laravel development pada LAN, tetapi tidak semua request HTTP diinspeksi terpisah.

## 6. Pekerjaan tersisa

1. Triage enam kegagalan suite terbaru: fallback `API_BASE_URL`, assertion tipe ID berita, dua `pumpAndSettle` timeout, assertion field Provinsi, dan assertion error laporan.
2. Lengkapi smoke test yang belum dilakukan pada perangkat: izin GPS baru, auth/session dengan akun uji, notifikasi, kontak darurat, dan jalur navigasi/directions setelah ada tujuan operasional.
3. Validasi release build dengan HTTPS dan pastikan konfigurasi debug cleartext tidak ikut pada manifest release hasil merge.
4. Jika FAQ harus selalu sinkron dari backend, tentukan terlebih dahulu kontrak/endpoint bantuan bersama website dan mobile; endpoint semacam itu tidak ditemukan pada implementasi saat ini.

## Keputusan

API dan business logic utama Flutter telah tersambung ke Laravel sesuai source yang diperiksa, termasuk perlindungan agar kandidat perencanaan tidak tampil sebagai daftar operasional. Namun Phase 3.5.4 **belum dapat dinyatakan selesai**: suite terbaru masih memiliki enam kegagalan dan beberapa alur pada perangkat belum terverifikasi.

## 7. Pembaruan verifikasi perangkat fisik — 21 November 2026

Pembaruan ini mencatat pemeriksaan ulang setelah perangkat Android fisik tersambung. Hasil di bagian ini menggantikan status build dan smoke test yang sebelumnya belum terverifikasi; hasil test lama di atas diperbarui oleh pengulangan suite yang tercatat berikutnya.

### Perangkat dan build

- Perangkat terdeteksi melalui ADB: Xiaomi `2209116AG`, Android 13 (API 33), ABI `arm64-v8a`.
- Aplikasi berhasil dikompilasi sebagai debug, dipasang, dan dibuka melalui `flutter run --device-id 1e3be3810013 --debug --dart-define=API_BASE_URL=http://192.168.18.31:8000/api`.
- Laravel lokal dijalankan pada `0.0.0.0:8000` selama pemeriksaan. Respons endpoint katalog layer dari host lokal menghasilkan HTTP 200. Build debug memakai HTTP pada jaringan development; ini bukan validasi konfigurasi release HTTPS.
- Tidak ada crash yang terlihat selama layar yang dicoba. Log perangkat memuat beberapa peringatan native/WebView dan frame awal yang terlambat; aplikasi tetap terbuka. Kinerja pada sesi ini tidak membuktikan penggunaan RAM jangka panjang atau kestabilan semua perangkat.

### Smoke test manual pada HP

| Area | Hasil | Bukti yang diamati |
|---|---|---|
| Peluncuran dan Home | **LULUS** | Home tampil dengan kartu peringatan aktif, layanan utama, dan berita terkini. |
| Risk map | **LULUS** | Basemap OpenStreetMap dan poligon IRBI 2025 nasional tampil; legenda dan ringkasan kategori terlihat. |
| Halaman tempat evakuasi | **LULUS DENGAN DATA KOSONG** | Basemap peta tampil; panel menunjukkan 0 lokasi operasional dalam radius 25 km dan ringkasan wilayah/IRBI serta ketiadaan peringatan terstruktur. Tidak ada kandidat perencanaan yang tampak sebagai lokasi operasional. |
| Nearby | **TERLIHAT BERHASIL MERENDER EMPTY STATE** | Halaman evakuasi menampilkan hasil kosong yang eksplisit. Tidak ada titik tujuan yang tersedia untuk menguji detail atau navigasi rute. |
| Koneksi ke backend Laravel yang dipilih | **LULUS UNTUK LAYAR YANG DICOBA** | Build ditujukan ke API LAN Laravel yang sedang aktif; konten warning/IRBI dan status nearby berhasil dirender. Pemeriksaan ini bukan pencatatan atau validasi setiap request HTTP secara terpisah. |
| GPS permission flow baru | **BELUM TERVERIFIKASI** | Tidak memicu ulang dialog/permintaan GPS pada sesi ini. UI memuat konteks lokasi yang telah tersedia di perangkat; alamat dan koordinat tidak disalin ke laporan. |
| Directions | **BELUM TERVERIFIKASI** | Tidak ada lokasi operasional untuk dipilih sebagai tujuan. |
| Login, register, logout, notifikasi pribadi, submit SOS/laporan | **BELUM TERVERIFIKASI** | Tidak dilakukan karena memerlukan kredensial/aksi akun atau pengiriman data yang tidak dibutuhkan untuk smoke test publik ini. |

Pemeriksaan dilakukan melalui UI perangkat, screenshot lokal, dan hierarki UI Android. Screenshot dan dump UI disimpan hanya sebagai artefak sementara di direktori `mobile/build/`; tidak berisi bukti yang disalin ke laporan seperti alamat atau koordinat pengguna.

### Pengulangan test suite dan analisis statis

Pada pengulangan melalui terminal host Windows, `flutter test --reporter expanded` menghasilkan **35 test lulus dan 6 gagal dari 41 test**. `flutter analyze` lulus dengan `No issues found`. Enam kegagalan aktual:

1. `test/api_config_test.dart`: fallback aktual adalah `http://192.168.18.31:8000/api`, sedangkan test mengharapkan `http://10.0.2.2:8000/api`. Source saat ini menetapkan alamat LAN sebagai development fallback; ini tidak sesuai dengan maksud fallback emulator dan membuat konfigurasi bergantung pada IP LAN. Perangkat fisik pada smoke test menerima URL melalui `--dart-define`.
2. `test/news_page_test.dart`: tipe ID artikel yang aktual berupa `String` (`'20'`, `'6'`, `'5'`, `'4'`), tetapi assertion mengharapkan integer.
3. `test/news_page_test.dart`: `pumpAndSettle` timeout pada pengujian halaman edukasi.
4. `test/notification_page_test.dart`: `pumpAndSettle` timeout pada pengujian filter notifikasi.
5. `test/profile_page_test.dart`: assertion `Provinsi` gagal karena field tidak ditemukan dalam tree/viewport pada saat assertion.
6. `test/report_list_page_test.dart`: test mengharapkan tepat `Laporan belum dapat dimuat.`, tetapi widget tidak merender string tersebut dalam kondisi ketika histori SOS tetap ditampilkan.

Tidak ada source aplikasi atau test yang diubah untuk menutupi kegagalan tersebut. Test suite masih **GAGAL** dan fallback API perlu diperbaiki/ditinjau terpisah sebelum Phase 3.5.4 dinyatakan selesai.

### Status akhir yang diperbarui

- Android debug build pada perangkat fisik ARM64: **LULUS**.
- Smoke test manual terbatas pada Home, risk map, dan halaman/nearby evakuasi: **LULUS** untuk rendering dan empty state yang diamati.
- Full test suite: **GAGAL — 35 lulus, 6 gagal**.
- `flutter analyze`: **LULUS**.
- GPS permission lifecycle, directions, auth flows pada perangkat, notifikasi pribadi, dan seluruh jalur publik lainnya: **BELUM TERVERIFIKASI**.
- Tidak ada migration, DDL, atau penulisan langsung ke database live dalam verifikasi ini. Tidak ada source code yang diubah; hanya laporan ini diperbarui.

Pada verifikasi 21 November, Phase 3.5.4 masih tertahan enam kegagalan dan beberapa alur perangkat. Hasil perbaikan dan verifikasi terbaru di Bagian 8 menggantikan keputusan sementara tersebut.

## 8. Test stabilization dan verifikasi akhir — 21 November 2026

### Akar masalah dan perbaikan

| Kegagalan sebelumnya | Akar masalah | Perbaikan |
|---|---|---|
| API fallback memakai IP LAN | `ApiConfig.developmentBaseUrl` masih berisi IP komputer, sehingga tidak cocok untuk Android emulator dan berubah mengikuti jaringan lokal. | Fallback dikembalikan ke `http://10.0.2.2:8000/api`. HP fisik menggunakan `--dart-define=API_BASE_URL=...`. Validasi HTTPS release tidak diubah. |
| Assertion ID berita gagal | `NewsArticle.fromJson` memang mengubah ID menjadi `String`, sementara test membandingkannya dengan integer. | Expected ID pada test memakai string sesuai model/kontrak aktual. |
| `pumpAndSettle` berita timeout | `NewsService` menulis cache memakai `FlutterSecureStorage`; platform storage tidak disediakan pada widget test, sehingga proses load tidak tuntas dan indikator loading terus berjalan. | Test widget memasang `FlutterSecureStorage.setMockInitialValues({})`; `pumpAndSettle` kembali digunakan untuk menunggu UI selesai, bukan dihindari. |
| `pumpAndSettle` notifikasi timeout | `NotificationPage` membaca preferensi dan cache melalui secure storage sebelum menyelesaikan load; widget test tidak memock platform tersebut. | Test memakai mock secure storage yang terisolasi; filter kategori tetap diuji satu per satu. |
| Field Provinsi tidak ditemukan | `ListView` pada form edit bersifat lazy; field yang jauh di bawah viewport belum dibangun saat assertion awal. Gender juga dirender sebagai label UI `Perempuan`, bukan nilai API `perempuan`. | Test menggulir ke alamat, Provinsi, tanggal lahir, dan dropdown sebelum assertion; label diuji sesuai tampilan UI. Widget form tidak perlu diubah. |
| Pesan error laporan gagal ditemukan | Saat histori SOS tetap tersedia, UI menampilkan error inline dengan prefix `Pembaruan laporan gagal:`; test mengharapkan kalimat error sebagai satu widget teks penuh. | Assertion mempertahankan pemeriksaan SOS dan memeriksa prefix serta pesan error yang terkandung dalam teks aktual. |

Perbaikan mengubah satu file konfigurasi Flutter dan empat file test. Tidak ada perubahan API/backend, database, atau workflow website.

### Hasil verifikasi otomatis

| Pemeriksaan | Hasil aktual |
|---|---|
| Focused tests pada lima file terkait | **LULUS — 9 tests** |
| Seluruh Flutter test suite | **LULUS — 41 tests, 0 gagal** |
| `flutter analyze` | **LULUS — No issues found** |
| `dart format --output=none --set-exit-if-changed` pada enam file relevan | **LULUS — 0 file perlu format** |
| `flutter build apk --debug --target-platform android-arm64 --dart-define=API_BASE_URL=http://192.168.18.31:8000/api` | **LULUS — exit code 0; `build/app/outputs/flutter-apk/app-debug.apk` terbentuk** |

Build menggunakan target ARM64 untuk HP fisik dan bukan build universal untuk emulator; ini menghindari pengunduhan/runtime ABI yang tidak diperlukan bagi smoke test perangkat ini.

### Smoke test perangkat fisik

Build terpasang dan dibuka pada Xiaomi `2209116AG`, Android 13/API 33.

| Alur aman | Hasil aktual |
|---|---|
| Home dan peringatan | **LULUS DENGAN CATATAN FRESHNESS** — layar tampil. UI secara eksplisit menandai data peringatan tersimpan dan pembaruan sumber gagal. Ini bukan bukti data peringatan baru/fresh. |
| Berita terkini dan kategori edukasi | **LULUS** — daftar berita, kategori edukasi, serta detail artikel dapat dibuka. |
| Peta risiko | **LULUS** — OSM dan layer IRBI 2025 tampil. |
| Halaman profil | **LULUS UNTUK NAVIGASI/TAMPILAN** — halaman profil terbuka; perubahan atau penyimpanan profil tidak dilakukan. |
| Kontak darurat | **LULUS UNTUK TAMPILAN** — daftar kontak dimuat; tidak ada nomor yang ditekan atau panggilan dibuat. Data yang terlihat mencakup entri Kota Padang; cakupan nasional direktori tidak diverifikasi di smoke test ini. |
| Notifikasi | **LULUS UNTUK DAFTAR YANG TERLIHAT** — daftar peringatan tampil setelah pemuatan; item tidak dibuka atau ditandai dibaca. Notifikasi privat yang membutuhkan akun tidak diverifikasi karena tidak ada kredensial akun uji yang diberikan. |
| GPS permission | **PROMPT TERVERIFIKASI, IZIN BELUM DIBERIKAN** — setelah tombol lokasi ditekan, Android menampilkan dialog izin. Tidak ada pilihan yang dibuat dan tidak ada koordinat baru yang diambil atau dikirim. Dialog dibiarkan terbuka untuk keputusan pengguna. |
| Nearby dan directions | **TERBATAS** — smoke test sebelumnya menampilkan empty state 0 lokasi dalam radius 25 km. Tidak ada titik operasional untuk mencoba detail/rute. |

Sebagai cek transport read-only, GET dari HP ke endpoint Laravel `mobile/news`, `mobile/warnings`, dan `map/risk-layers` masing-masing menerima **HTTP 200**. GET dari host ke katalog layer juga menerima HTTP 200. Status 200 tidak membuktikan freshness sumber; indikator stale pada Home tetap harus dipahami sebagai kegagalan pembaruan provider/cache, bukan keberhasilan mengambil data baru. Tidak semua request aplikasi diinspeksi satu per satu.

### Keamanan dan cakupan

- Tidak dijalankan migration/DDL atau seeder; tidak ada penulisan langsung ke database live.
- Tidak dikirim SOS/laporan, tidak ada panggilan telepon, dan tidak ada perubahan profil.
- Tidak digunakan kredensial yang tidak tersedia. Alur login/logout dan notifikasi privat tetap hanya ditopang automated tests, bukan uji akun pada perangkat.
- Dialog izin lokasi masih menunggu pilihan pengguna. Status akhir lokasi pada perangkat adalah belum diberikan sampai pengguna memilih di dialog.
- Tidak dibuat release build; HTTPS release hanya tetap dijaga oleh validasi konfigurasi. Manifest release hasil merge tidak diperiksa pada build ini.
- Tidak ada source Laravel yang diubah.

### Keputusan akhir Phase 3.5.4

**Memenuhi kriteria implementasi dan verifikasi teknis Phase 3.5.4:** seluruh 41 test lulus, analyze dan format bersih, APK debug ARM64 berhasil dibuat, serta halaman publik utama telah diperiksa pada HP fisik. Smoke test tetap memiliki batasan yang tercatat: izin GPS menunggu pilihan pengguna, akun uji tidak tersedia untuk alur privat, dan directions tidak dapat diuji tanpa lokasi operasional.

Peringatan Home masih menunjukkan data tersimpan dengan pembaruan sumber gagal. Konektivitas HP ke API terbukti melalui GET HTTP 200, tetapi freshness data peringatan tidak terbukti oleh uji ini dan masalah sumber/freshness tidak diubah dalam pekerjaan stabilisasi Flutter ini.
