# Phase 3.5.6 — Extended Admin Mobile & Integration Testing Report

## Ringkasan

**Status: PASS WITH CONDITIONS.** Backend admin API dan integrasi Flutter untuk inventaris evakuasi, review kandidat, serta pengelolaan wilayah peringatan telah dibuat dengan otorisasi admin aktif. Workflow kandidat memakai controller review website yang sama; service validasi kode IRBI juga dipakai bersama oleh website dan API. Endpoint publik dan public verification gate tidak diubah.

Kondisi yang masih membatasi penyelesaian penuh: source website tidak menyediakan workflow pembuatan, pengubahan isi, atau perubahan status peringatan, sehingga API mutasi tersebut tidak dibuat. Smoke test read-only pada HP Xiaomi telah dilakukan menggunakan akun admin uji yang diberikan pengguna. Dashboard admin, daftar kandidat, daftar peringatan, dan inventaris evakuasi berhasil dibuka; kandidat dan inventaris saat itu menampilkan empty state, sedangkan peringatan memuat daftar data. Tidak ada aksi operasional, approval, perubahan wilayah, atau perubahan data yang dilakukan. Login menggunakan Sanctum sehingga penerbitan token autentikasi merupakan bagian dari alur login; smoke test tidak melakukan penulisan data operasional. Tidak ada migration, DDL, atau import.

## Endpoint admin

Semua endpoint baru berada di bawah `auth:sanctum` dan middleware `admin`. Middleware tersebut menolak akun nonaktif dan role selain admin.

| Endpoint | Fungsi |
|---|---|
| `GET /api/v1/operations/evacuation-posts` | Inventaris semua post, termasuk `inactive`; filter `status`, `search`, dan `per_page`. |
| `GET /api/v1/operations/evacuation-posts/{id}` | Detail post, metadata wilayah/sumber, dan provenance terverifikasi. |
| `GET /api/v1/operations/evacuation-posts/{id}/history` | Endpoint audit operasional yang sudah tersedia, digunakan ulang. |
| `PATCH /api/v1/operations/evacuation-posts/{id}/status` | Perubahan status melalui service operasional dan audit yang sudah tersedia. |
| `PATCH /api/v1/operations/evacuation-posts/{id}/occupancy` | Perubahan okupansi melalui service operasional dan audit yang sudah tersedia. |
| `GET /api/v1/operations/evacuation-candidates` | Daftar kandidat dengan filter status, sumber, dan pencarian. |
| `GET /api/v1/operations/evacuation-candidates/{id}` | Detail provenance, checksum, actor, revision chain, review history, dan eligibility. |
| `POST /api/v1/operations/evacuation-candidates/{id}/verify-coordinates` | Verifikasi koordinat dengan evidence reference dan fingerprint kandidat yang sama. |
| `POST /api/v1/operations/evacuation-candidates/{id}/approve` | Approval melalui transaksi dan guard kandidat yang sama dengan website. |
| `POST /api/v1/operations/evacuation-candidates/{id}/decision` | Reject atau request revision dengan alasan. |
| `GET /api/v1/operations/early-warnings` | Daftar peringatan admin, termasuk filter status/pencarian. |
| `GET /api/v1/operations/early-warnings/{id}` | Detail peringatan. |
| `GET /api/v1/operations/early-warnings/{id}/districts` | Daftar wilayah terhubung dan katalog IRBI 2025 yang tersedia. |
| `POST /api/v1/operations/early-warnings/{id}/districts` | Tambahkan asosiasi kode wilayah tervalidasi. |
| `DELETE /api/v1/operations/early-warnings/{id}/districts/{code}` | Lepas asosiasi saja; peringatan tetap tersimpan. |

`php artisan route:list --path=api/v1/operations/evacuation --verbose` mengonfirmasi endpoint admin evakuasi/kandidat membawa middleware `Authenticate:sanctum` dan `EnsureAdmin`. Route warning menggunakan grup middleware yang sama. Pengujian feature juga mengonfirmasi masyarakat, petugas lapangan, dan admin nonaktif ditolak.

## Implementasi backend

- `AdminEvacuationPostController` memberi inventaris terpaginasikan yang tidak memakai `publiclyAvailable()`; controller hanya mengembalikan field admin yang diperlukan dan provenance yang terverifikasi, tanpa raw payload kandidat.
- `EvacuationCandidateReviewController` menegosiasikan JSON untuk API dan tetap mengembalikan tampilan/redirect untuk website. Validasi, locking, head-only revision guard, coordinate evidence gate, self-approval prevention, reviewer identity, dan transaksi tetap memakai alur yang sama. JSON detail memberi alasan blokir dan tidak mengirim seluruh payload bebas; provenance yang ditampilkan dibatasi ke field sumber/dokumen perencanaan.
- `EarlyWarningAffectedDistrictService` menjadi sumber katalog dan operasi attach/detach bersama. Kode/label tetap berasal dari dataset IRBI 2025, kode duplikat ditolak, dan proses tambah dilakukan dalam transaksi. Website tetap menggunakan redirect dan view yang sama.
- Tidak ada jalur untuk mengubah status/isi peringatan karena tidak ditemukan route/form/workflow website yang mendukungnya. API hanya membaca peringatan dan mengelola asosiasi wilayah yang memang tersedia pada website.
- Endpoint publik daftar/nearby/directions dan `EvacuationPost::publiclyAvailable()` tidak diubah.

## Integrasi Flutter

- Inventaris operasional Flutter sekarang meminta endpoint admin, menampilkan filter status (termasuk `inactive`) dan pencarian, membuka detail post, dan tetap memakai endpoint status, okupansi, serta riwayat operasional yang telah ada.
- Dashboard admin menautkan halaman review kandidat dan wilayah peringatan.
- Halaman review mendukung daftar/filter status dan sumber, detail provenance/checksum, revision group/versi/parent, riwayat review, koordinat, dan alasan approval diblokir. Reviewer dapat meminta revisi, menolak, menyetujui sesuai eligibility backend, dan mengirim evidence reference untuk koordinat apabila backend menyatakan tindakan tersebut tersedia.
- Halaman peringatan menampilkan daftar/detail dan memungkinkan penambahan/penghapusan asosiasi wilayah dari katalog IRBI yang disediakan backend. Tidak ada perubahan isi atau status peringatan dari mobile.
- Request memakai `ApiConfig`, Sanctum Bearer token, timeout, pesan jaringan/validasi, dan penanganan sesi 401. UI tidak memberi otorisasi sendiri; backend tetap menjadi penentu akses.
- Fitur dashboard laporan/SOS, penugasan, penanganan, serta operasi status/okupansi dari Phase 3.5.5 dipertahankan.

## File yang dibuat/diubah

- `app/Http/Controllers/Api/AdminEvacuationPostController.php`
- `app/Http/Controllers/Api/AdminEarlyWarningController.php`
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `app/Http/Controllers/Web/EarlyWarningRegionController.php`
- `app/Services/EarlyWarningAffectedDistrictService.php`
- `routes/api.php`
- `mobile/lib/config/api_config.dart`
- `mobile/lib/admin/admin_dashboard_page.dart`
- `mobile/lib/admin/admin_evacuation_service.dart`
- `mobile/lib/admin/admin_evacuation_page.dart`
- `mobile/lib/admin/admin_extended_service.dart`
- `mobile/lib/admin/admin_extended_page.dart`
- `tests/Feature/EvacuationCandidateReviewTest.php`
- `tests/Feature/EvacuationPublicVerificationGateTest.php`
- `tests/Feature/AdminEarlyWarningRegionsTest.php`
- `mobile/test/admin_evacuation_page_test.dart`
- `mobile/test/admin_evacuation_service_test.dart`
- `mobile/test/admin_extended_service_test.dart`

## Pengujian aktual

- Fokus Laravel (`EvacuationCandidateReviewTest`, `EvacuationPublicVerificationGateTest`, `AdminEarlyWarningRegionsTest`): **28 passed, 171 assertions**.
- Full Laravel PHPUnit suite: **296 passed, 1,840 assertions**.
- PHPUnit menggunakan SQLite `:memory:` sesuai `phpunit.xml`; tidak mengakses atau menulis database live.
- Laravel Pint `--dirty --format agent`: **passed**.
- PHP syntax lint pada file PHP baru/berubah: **passed**.
- Route list: route baru terdaftar; middleware Sanctum/admin terverifikasi.
- Flutter full test suite: **52 passed**.
- `flutter analyze`: **No issues found**.
- `dart format --output=none --set-exit-if-changed` untuk file Flutter yang diubah: **passed**, tidak ada format tersisa.
- Android debug ARM64: `flutter build apk --debug --target-platform android-arm64` **berhasil**, artifact `mobile/build/app/outputs/flutter-apk/app-debug.apk`.
- HP Xiaomi `2209116AG` (Android 13, ARM64) dipakai untuk smoke test langsung. Aplikasi berhasil login sebagai admin menggunakan kredensial uji yang diberikan pengguna, membuka dashboard admin, halaman Review & Peringatan, tab daftar peringatan, serta halaman Operasional Evakuasi. Kandidat evakuasi dan inventaris post menampilkan empty state; daftar peringatan berhasil memuat beberapa item. Aplikasi kemudian keluar kembali ke layar masuk. Pengujian ini bersifat navigasi dan pembacaan saja: tidak membuka/mengubah detail kandidat, tidak menambah/menghapus asosiasi wilayah, dan tidak melakukan approval, reject, request revision, verifikasi koordinat, perubahan status, occupancy, ataupun laporan/SOS. Riwayat operasional tidak dapat diuji karena inventaris tidak menyediakan post. Smoke test mengonfirmasi akses dasar admin dan rendering halaman, bukan seluruh aksi atau seluruh skenario API.

## Keselamatan dan dampak

- Tidak dibuat atau dijalankan migration/DDL.
- Tidak ada SQL tulis, seeder, impor CSV `--apply`, atau mutasi data operasional live. Login admin dilakukan atas instruksi pengguna; alur autentikasi menerbitkan token Sanctum dan aplikasi keluar kembali melalui kontrol logout. Tidak dilakukan pemeriksaan database token secara langsung.
- Seluruh feature tests Laravel memakai SQLite in-memory.
- Endpoint publik dan verification gate tetap sama; post belum lolos gate tetap tersembunyi untuk publik, sementara inventaris admin dapat menemukan post `inactive`.
- Mutasi status/okupansi tetap memanggil service operasional yang sudah ada sehingga audit event, actor, reason, dan request UUID tetap dipertahankan.

## Gap dan risiko tersisa

1. Peringatan dapat dibaca dan asosiasi wilayah dapat dikelola, tetapi create/update/status warning tidak tersedia di website saat ini; membangun API untuk itu memerlukan workflow/otorisasi bisnis yang disepakati lebih dahulu.
2. Smoke test perangkat hanya membuktikan login, navigasi, pemuatan daftar peringatan, serta empty state kandidat dan inventaris evakuasi. Detail dan tindakan review, pengelolaan wilayah terdampak, riwayat operasional, status/occupancy, dan skenario penolakan role belum diuji di perangkat; tindakan mutasi live sengaja tidak dilakukan.
3. Flutter candidate approval pada target existing meminta ID post; backend tetap memvalidasi target dan provenance. UX pemilihan dari inventaris dapat disempurnakan jika diperlukan.
4. SQLite membuktikan perilaku request/transaksi dalam suite, tetapi tidak membuktikan perilaku konkurensi row-lock InnoDB MySQL.

**Kesimpulan:** ruang lingkup integrasi API yang sesuai workflow website dan integrasi Flutter telah berjalan serta lulus tes otomatis. Smoke test read-only admin Android berhasil untuk halaman yang disebutkan, dengan data kandidat dan inventaris kosong pada saat pemeriksaan. Phase 3.5.6 tetap **PASS WITH CONDITIONS** karena workflow mutasi peringatan belum tersedia/ditetapkan dan sebagian alur perangkat belum diuji.
