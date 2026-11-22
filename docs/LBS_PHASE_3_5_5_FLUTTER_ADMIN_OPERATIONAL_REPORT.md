# Phase 3.5.5 — Flutter Admin Operational Integration Report

## 1. Ringkasan

Flutter kini menggunakan API Laravel yang sudah tersedia untuk ringkasan peringatan publik, antrean laporan/SOS admin, tindak lanjut laporan, serta operasi status, okupansi, dan riwayat lokasi evakuasi. Semua mutasi menggunakan Sanctum Bearer token dan endpoint backend; UI meminta alasan dan konfirmasi sebelum perubahan status/okupansi atau penyelesaian laporan.

Integrasi **belum mencakup seluruh pekerjaan admin website**. Backend saat ini belum menyediakan API admin untuk mengelola peringatan/wilayah terdampak dan review kandidat/provenance evakuasi. Daftar evakuasi admin mobile juga menggunakan endpoint publik yang hanya memuat post yang lolos verification gate dan bukan `inactive`; tidak tersedia API untuk menelusuri seluruh post operasional.

## 2. Endpoint aktual yang digunakan

| Fungsi | Method dan endpoint | Akses backend | Integrasi mobile |
|---|---|---|---|
| Antrean laporan, SOS, petugas aktif | `GET /api/v1/operations/queue` | Sanctum + `admin` (admin aktif) | Dashboard, daftar dan ringkasan antrean |
| Verifikasi/tolak laporan | `PATCH /api/reports/{id}/verification` | Sanctum + `officer`; backend menerima petugas lapangan/admin aktif | Verifikasi dan penolakan; alasan penolakan diwajibkan |
| Penugasan laporan | `PATCH /api/v1/operations/reports/{id}/assignment` | Sanctum + `admin` | Memilih petugas aktif dan mengirim penugasan |
| Perubahan penanganan laporan | `PATCH /api/reports/{id}/handling` | Sanctum + `officer`; backend menerima petugas lapangan/admin aktif | Mulai penanganan dan selesaikan dengan catatan serta konfirmasi |
| Penugasan/penolakan SOS | `PATCH /api/v1/operations/sos/{id}/status` | Sanctum + `officer`; backend memberlakukan aturan assignment/transisi | Penugasan ke petugas aktif dan penolakan dengan alasan |
| Ringkasan peringatan dan catatan kejadian | `GET /api/v1/mobile/warnings` | Publik, read-only | Menggunakan `WarningService` yang sudah ada; menampilkan jumlah/status muat, bukan mengelola peringatan |
| Daftar lokasi yang tersedia untuk publik | `GET /api/v1/evacuation-posts` | Publik, read-only dan menerapkan public verification gate | Menampilkan detail yang ada pada resource untuk operasi admin terbatas |
| Ubah status operasional evakuasi | `PATCH /api/v1/operations/evacuation-posts/{id}/status` | Sanctum + `admin`; service memeriksa admin aktif | Status, alasan, UUID idempotensi dan konfirmasi |
| Ubah okupansi evakuasi | `PATCH /api/v1/operations/evacuation-posts/{id}/occupancy` | Sanctum + `admin`; service memvalidasi kapasitas dan mengunci post | Nilai absolut, alasan, UUID idempotensi dan konfirmasi |
| Riwayat operasional evakuasi | `GET /api/v1/operations/evacuation-posts/{id}/history` | Sanctum + `admin` | Riwayat actor, alasan, waktu, serta aksi |

Semua URL di atas menggunakan `ApiConfig` terpusat. Tidak ada token atau kredensial yang dimasukkan ke source.

## 3. Fitur yang terintegrasi

- Dashboard admin tetap memakai antrean laporan/SOS backend yang sudah tersedia dan menambahkan ringkasan read-only peringatan serta pintu ke operasi evakuasi.
- Kartu laporan/SOS menampilkan detail yang disediakan response queue, termasuk alamat, koordinat, deskripsi, status dan actor terkait.
- Admin dapat memverifikasi/menolak laporan, menugaskan laporan, memulai/menyelesaikan penanganan, menugaskan SOS, dan menolak SOS melalui route Laravel yang ada.
- Aksi penyelesaian/tolak meminta catatan. Aksi tindak lanjut laporan meminta catatan dan konfirmasi. Perubahan status/okupansi evakuasi meminta alasan minimal sesuai validasi UI dan konfirmasi.
- Halaman operasional evakuasi menampilkan post yang dikembalikan endpoint daftar publik, mengubah status/okupansi dan membaca riwayat melalui endpoint admin. `request_uuid` UUID v4 dibuat untuk setiap aksi agar cocok dengan mekanisme idempotensi server.
- HTTP 401 ditangani sebagai sesi berakhir dan mengarahkan pengguna ke welcome/login; HTTP 403 disampaikan sebagai akses ditolak. Error validasi/server dan koneksi ditampilkan tanpa stack trace.
- Menu admin hanya dibuka melalui jalur role `admin` pada dashboard bersama. Masyarakat tidak diberi shortcut admin; petugas tetap memakai dashboard tugas petugas yang berbeda. Otorisasi sebenarnya tetap ditegakkan backend, bukan visibilitas menu.

## 4. Batas dukungan backend

- **Peringatan:** API mobile yang tersedia hanya membaca peringatan/catatan. Route perubahan peringatan hanya tersedia pada web; route admin API untuk membuat/mengubah/menghapus peringatan belum ditemukan.
- **Wilayah peringatan:** pengelolaan asosiasi kabupaten/kota hanya tersedia melalui route web admin. Belum ada API yang dapat digunakan Flutter.
- **Kandidat evakuasi/provenance:** daftar/detail kandidat, review, approval/rejection/needs-revision, verifikasi koordinat dengan bukti, serta revision history hanya tersedia pada workflow web. Flutter tidak membuat request untuk aksi tersebut.
- **Inventaris evakuasi:** endpoint `GET /api/v1/evacuation-posts` menerapkan gate publik. Post `inactive`, kandidat, atau post tanpa provenance verified tidak muncul. Karena itu admin mobile tidak dapat menemukan dan mengaktifkan kembali post tersebut. Perubahan ke `inactive` akan membuat post hilang dari daftar setelah refresh. Endpoint daftar/detail admin yang hanya-baca diperlukan sebelum pengelolaan inventaris penuh dapat dilakukan di Flutter.
- **Detail laporan/SOS:** antrean admin mengembalikan detail ringkas pada resource; tidak ditemukan endpoint detail operasional admin terpisah. UI memakai data queue aktual dan tidak mengakses endpoint `/reports/{id}` milik pengguna yang dibatasi ke pemilik laporan.
- **Petugas lapangan:** mobile mempertahankan alur tugas petugas yang sudah ada. Petugas tidak mendapat kontrol status/okupansi evacuation post; endpoint tersebut memerlukan admin.

Tidak ada kontrak API baru, business logic backend, migration, DDL, atau perubahan database pada pekerjaan ini. Public verification gate tidak diubah.

## 5. File yang dibuat/diubah

- `mobile/lib/config/api_config.dart` — konstanta URL status, okupansi, dan riwayat operasional evakuasi.
- `mobile/lib/admin/admin_operations_service.dart` — client yang dapat diuji, parsing detail laporan/SOS, dan request perubahan penanganan laporan.
- `mobile/lib/admin/admin_dashboard_page.dart` — ringkasan peringatan, akses operasi evakuasi, catatan/konfirmasi penanganan laporan, dan detail queue.
- `mobile/lib/admin/admin_evacuation_service.dart` — client API admin evakuasi, token Bearer, UUID request, parsing daftar serta history, dan penanganan 401/403/error.
- `mobile/lib/admin/admin_evacuation_page.dart` — daftar post yang tersedia, kontrol status/okupansi, konfirmasi, alasan, empty/error state, dan riwayat.
- `mobile/test/admin_operations_service_test.dart` — test queue, autentikasi, perubahan penanganan, 401/403.
- `mobile/test/admin_evacuation_service_test.dart` — test request status/okupansi, UUID, parsing data/riwayat, token dan 401/403.
- `mobile/test/admin_evacuation_page_test.dart` — widget test empty state dan kartu post.
- `docs/LBS_PHASE_3_5_5_FLUTTER_ADMIN_OPERATIONAL_REPORT.md` — laporan ini.

## 6. Hasil verifikasi aktual

- `flutter test`: **51 test lulus**, 0 gagal. Test memakai mock HTTP dan tidak menulis database live.
- `flutter analyze`: **No issues found**.
- `dart format --output=none --set-exit-if-changed` pada 8 file Dart terkait: **lulus, 0 file berubah**.
- `flutter build apk --debug --target-platform android-arm64`: **berhasil**. Artefak: `mobile/build/app/outputs/flutter-apk/app-debug.apk`.
- Tidak ada migration, DDL, seeder, import `--apply`, atau akses tulis ke database live.
- Perangkat Xiaomi `2209116AG` terdeteksi melalui ADB, tetapi tidak ada akun uji/admin yang disediakan dan tidak dilakukan instalasi/aksi operasional pada perangkat. Smoke test role admin pada perangkat **belum dilakukan**.
- Browser testing tidak dilakukan.

## 7. Risiko dan pekerjaan tersisa

1. Flutter belum dapat mengelola warning regions atau kandidat/review koordinat sampai tersedia API admin dengan policy yang sama seperti web.
2. Dibutuhkan endpoint admin read-only untuk daftar/detail seluruh evacuation post, termasuk inactive, tanpa melonggarkan endpoint publik. Setelah itu Flutter dapat menyediakan pencarian inventaris dan aktivasi kembali dengan audit.
3. Pengujian mock membuktikan pembentukan request dan penanganan UI/service, bukan authorization MySQL/live server, integritas event pada backend, konkurensi, atau transisi operasional nyata.
4. Smoke test perangkat memerlukan akun uji admin aktif dan base URL LAN/HTTPS yang dapat dijangkau perangkat. Pengujian mutasi berikutnya perlu dilakukan pada data uji yang aman atau environment terisolasi.

## 8. Keputusan

Integrasi operasional yang didukung API tersedia telah dibuat dan verifikasi lokal lulus. **Phase 3.5.5 selesai untuk endpoint yang tersedia**, tetapi cakupan belum menyamai seluruh dashboard admin website. Pengelolaan warning regions dan kandidat/provenance, inventaris post inactive, serta smoke test perangkat tetap belum terverifikasi/tersedia; laporan ini tidak menyatakan fitur-fitur tersebut selesai.
