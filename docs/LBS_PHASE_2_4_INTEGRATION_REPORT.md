# SIGAP BENCANA — Phase 2.4 Integration Report

**Tanggal:** 16 November 2026  
**Cakupan:** Integrasi analisis lokasi pada halaman Peta Risiko website dan Flutter.  
**Status:** Integrasi frontend selesai; pengujian browser dan perangkat Android belum dilakukan.

## 1. Ringkasan

Website dan Flutter sekarang memiliki aksi **Gunakan lokasi saya** yang meminta koordinat hanya setelah pengguna menekan tombol. Kedua platform mengirim latitude, longitude, dan tahun IRBI ke `POST /api/v1/location-analysis`; analisis wilayah dan IRBI tetap dilakukan backend Phase 2.3.

Hasil menampilkan kabupaten/kota dan provinsi jika ditemukan, indeks IRBI administratif jika tersedia, serta status data yang tidak tersedia. `not_found` tidak ditampilkan sebagai aman, nilai skor null tidak diubah menjadi nol, pencocokan peringatan `unavailable` tidak dianggap sebagai tidak ada peringatan, dan UI menjelaskan bahwa IRBI bukan risiko pada titik GPS serta analisis raster InaRISK di koordinat belum tersedia.

Koordinat tidak disimpan oleh UI atau service Flutter, tidak dimasukkan ke log aplikasi, dan request memakai POST. Flutter menggunakan MethodChannel `sigap/location` yang sudah ada untuk permission dan GPS. Android menyimpan hanya penanda bahwa izin pernah diminta agar penolakan permanen dapat dibedakan; tidak ada koordinat yang disimpan di preferensi tersebut.

## 2. File yang dibuat atau diubah

- `resources/views/risk-map/index.blade.php` — menambahkan panel analisis lokasi, browser geolocation yang hanya berjalan sesudah klik, POST ke endpoint API, hasil administratif/IRBI, dan status permission/jaringan.
- `mobile/lib/config/api_config.dart` — menambahkan URL endpoint analisis lokasi berdasarkan API base URL yang sudah ada.
- `mobile/lib/profile/location_service.dart` — meneruskan kode error native agar UI dapat membedakan izin ditolak, izin ditolak permanen, dan layanan lokasi nonaktif. Fungsi penyimpan lokasi yang sudah ada tidak digunakan oleh fitur baru.
- `mobile/lib/risk_map/location_analysis_service.dart` — client POST, parsing response Phase 2.3, timeout, error jaringan/API, dan nilai nullable.
- `mobile/lib/risk_map/risk_map_page.dart` — menambahkan tombol lokasi, loading, hasil, error, dan retry pada halaman peta yang sudah ada. Dependensi dapat diinjeksi untuk tes.
- `mobile/android/app/src/main/kotlin/com/example/mobile/MainActivity.kt` — membedakan penolakan izin biasa dan permanen pada handler permission Android yang sudah ada.
- `tests/Feature/LocationAnalysisWebIntegrationTest.php` — memastikan panel web terhubung ke endpoint melalui POST, geolocation hanya dipanggil oleh aksi UI, dan tidak ada penyimpanan web ke local/session storage.
- `mobile/test/location_analysis_service_test.dart` — menguji bentuk POST, parsing hasil, skor null, status unavailable, dan respons API gagal.
- `mobile/test/risk_map_location_analysis_test.dart` — menguji permission hanya setelah aksi pengguna, izin ditolak/permanen, GPS mati, unavailable/null, dan tidak memanggil penyimpanan lokasi.
- `docs/LBS_PHASE_2_4_INTEGRATION_REPORT.md` — laporan ini.

## 3. Batasan dan privasi

- Endpoint yang dipakai adalah route Phase 2.3 yang sudah ber-rate-limit; tidak ada endpoint atau aturan analisis duplikat di Flutter.
- Tidak ada perubahan database, migration, migration ledger, atau konfigurasi environment.
- Tidak ada query tulis ke database aktif.
- Browser meminta izin melalui mekanisme geolocation browser. Browser biasanya membutuhkan secure context; `localhost` didukung oleh browser modern untuk pengembangan.
- Android memakai handler native yang telah ada. Jika izin ditolak permanen, UI meminta pengguna mengaktifkannya dari Pengaturan aplikasi. GPS/lokasi nonaktif menampilkan pesan dan opsi coba lagi.
- Posisi aktual dan perilaku permission pada perangkat belum diuji secara manual. Hasil pencarian wilayah memakai snapshot geometri yang batas/vintage-nya telah ditandai belum terverifikasi oleh Phase 2.3.

## 4. Hasil pengujian aktual

| Perintah | Hasil |
|---|---|
| `php artisan test --compact tests/Feature/LocationAnalysisWebIntegrationTest.php` | LULUS — 1 test, 11 assertion. |
| `php artisan test --compact tests/Feature/LocationAnalysisApiTest.php tests/Feature/LocationAnalysisWebIntegrationTest.php` | LULUS — 5 test, 35 assertion. Meliputi response endpoint Phase 2.3 dan markup/wiring web. |
| `flutter test --no-pub test/location_analysis_service_test.dart test/risk_map_location_analysis_test.dart` | LULUS — 7 test. Mencakup request HTTP tiruan, parsing null/unavailable, error API, permission ditolak/permanen, GPS nonaktif, dan aksi yang meminta lokasi. |
| `flutter analyze --no-pub` | LULUS — No issues found. |
| `vendor/bin/pint --dirty --format agent` | LULUS. Tidak ada masalah format PHP. |
| `flutter build apk --debug --no-pub` | BELUM TERVERIFIKASI — Gradle masih berjalan tanpa hasil akhir atau pesan kegagalan setelah lebih dari tiga menit, lalu proses dihentikan. Build native belum dapat dinyatakan lulus maupun gagal. |

Pengujian Flutter menggunakan mock untuk API dan lokasi. Tes tersebut tidak mengakses GPS, server Laravel aktif, atau MySQL pengguna. Tes Laravel yang dijalankan memeriksa route/API yang ada dan view; bukan browser sungguhan.

## 5. Pengujian manual yang masih diperlukan

### Website — Chrome

1. Buka `/peta-risiko` pada `localhost` atau origin HTTPS.
2. Pastikan browser belum meminta izin saat halaman pertama dibuka.
3. Klik **Gunakan lokasi saya**, lalu izinkan lokasi.
4. Pastikan kabupaten/kota, provinsi, dan skor/kategori IRBI cocok dengan response backend.
5. Coba tolak izin, matikan layanan lokasi, dan putuskan jaringan; pastikan pesan dan percobaan ulang tampil.
6. Pastikan tidak ada koordinat di URL, local storage, atau session storage.

### Android

1. Jalankan aplikasi dengan `ApiConfig.baseUrl` yang dapat dijangkau perangkat.
2. Buka tab Peta. Pastikan prompt izin belum muncul.
3. Tekan ikon **Gunakan lokasi saya**, izinkan lokasi, lalu periksa wilayah dan IRBI.
4. Ulangi dengan izin ditolak, izin permanen ditolak, dan GPS nonaktif.
5. Putuskan jaringan saat analisis dan pastikan retry tersedia.
6. Pastikan hasil `not_found`/unavailable bukan dianggap aman dan nilai null tidak tampil sebagai nol.

Belum ada klaim bahwa browser atau perangkat/emulator nyata telah menjalani langkah-langkah tersebut.

## 6. Database

**Tidak berubah.** Tidak ada migration, SQL tulis, atau koneksi baca eksplisit ke database aktif dalam pekerjaan integrasi ini. Koordinat tidak ditambahkan ke tabel mana pun.

## 7. Pekerjaan tersisa

- Konfirmasi hasil akhir build Android debug.
- Jalankan smoke test manual pada Chrome dan emulator/perangkat Android dengan backend yang dapat dijangkau.
- Sebelum penggunaan operasional, verifikasi sumber, topologi, dan vintage batas administratif IRBI yang digunakan Phase 2.3.
- Status peringatan yang cocok tetap terbatas oleh ketersediaan kode wilayah terdampak terstruktur; integrasi ini tidak menambah atau mengarang pencocokan.
