# Phase 3.5.3 — Evacuation Data Integration & Public Visibility

## Ringkasan

Integrasi kandidat CSV Padang kini memiliki gerbang pemeriksaan koordinat berbasis review admin yang menyimpan actor, waktu, referensi bukti, fingerprint koordinat, dan snapshot tanpa menerima atau mengubah koordinat melalui request. Approval kandidat CSV hanya dapat dilakukan pada head revision yang sudah memiliki bukti review koordinat konsisten. Approval membuat satu post `inactive`; aktivasi tetap tindakan terpisah melalui `EvacuationPostOperationalService` yang mencatat event audit.

Gerbang visibilitas publik tetap fail-closed: post harus terhubung dengan provenance `verified` dan tidak berstatus `inactive`. API publik tidak menyertakan kandidat perencanaan, dan Flutter kini hanya membaca koleksi `data` operasional dari API Laravel.

**Status Phase 3.5.3: BELUM LAYAK DITUTUP.** Jalur implementasi dan automated tests lulus, tetapi database live saat pemeriksaan tidak memiliki kandidat, post, atau sumber data. Tidak ada lokasi yang dapat dibuktikan telah melewati alur real-data sampai publik. Import CSV `--apply` tidak dijalankan, dan browser/Android tidak diuji manual.

## Kondisi integrasi aktual

Pemeriksaan read-only live pada 21 November 2026 melalui Laravel Boost mengonfirmasi database `sigap_bencana`, host `DESKTOP-QLVHABN`, port `3306`, MySQL `8.4.3`. Keenam tabel berikut tersedia; seluruhnya memakai InnoDB dan seluruh hitungan saat diperiksa adalah nol:

| Tabel | Record |
|---|---:|
| `external_data_sources` | 0 |
| `external_evacuation_records` | 0 |
| `evacuation_post_reviews` | 0 |
| `evacuation_posts` | 0 |
| `evacuation_post_metadata` | 0 |
| `evacuation_post_operational_events` | 0 |

Tidak ada status kandidat atau status operasional yang memiliki record untuk dikelompokkan. Foundation provenance tercatat sekali pada batch 12, migration revision sekali pada batch 13, dan migration operational events sekali pada batch 14. Pemeriksaan ini hanya membaca metadata dan jumlah baris; tidak ada data operasional yang ditulis.

`PadangTeaCsvCandidateImporter` menggabungkan CSV berdasarkan `location_code`, menyimpan dokumen/checksum dalam provenance payload, menandai koordinat hasil digitasi sebagai `needs_manual_review`, dan menaruh kapasitas rekomendasi hanya dalam payload perencanaan. Importer tidak membuat `evacuation_posts`; kandidat baru berstatus `pending_review` dan tidak mempunyai target atau link post. Ia menolak/menandai konflik, bukan melakukan fuzzy merge atau menimpa candidate yang sudah direview. Revision group yang sudah terkait ke post operasional tidak diperpanjang menjadi child baru.

## Verifikasi koordinat CSV

Route `operational.evacuation-candidates.verify-coordinates` berada dalam grup middleware admin. Middleware `EnsureAdmin` mensyaratkan pengguna aktif dengan role admin. Handler `verifyCoordinates()` memvalidasi referensi bukti dan pernyataan eksplisit pemeriksa, lalu dalam transaksi mengunci head revision CSV. Ia hanya menerima kandidat `pending_review` dengan marker preliminary, memverifikasi koordinat masih sama dengan fingerprint yang ditampilkan, dan menolak koordinat di luar cakupan Indonesia.

Keputusan review `coordinates_verified` menyimpan `reviewer_id`, `reviewed_at`, alasan/referensi bukti, koordinat yang diperiksa, metode digitasi, SHA-256, dan hasil `verified_without_coordinate_change`. Payload kandidat mendapat marker yang mengacu ke review dan fingerprint; latitude/longitude EER tidak diubah. Approval memeriksa ulang review tersebut dan memastikan actor, bukti, koordinat, dan fingerprint masih konsisten di dalam transaksi yang mengunci revision head. Marker payload saja tidak cukup untuk membuka approval.

Form tidak menyediakan input pengganti koordinat. Admin mencatat rujukan bukti dan menyatakan telah membandingkan bukti dengan koordinat yang ditampilkan. Sistem menyimpan audit atas pemeriksaan manusia, tetapi tidak mengunduh atau mengesahkan keaslian dokumen/URL secara otomatis; validitas substansi tetap tanggung jawab reviewer.

## Approval dan aktivasi operasional

Kandidat CSV yang belum mempunyai review koordinat yang valid ditahan dari approval. Approval hanya memproses revision head dengan status `pending_review`. Kandidat versi lama tetap dapat dibaca untuk audit, tetapi revision-chain guard menolak keputusan baru pada versi superseded. Review dan payload versi sebelumnya tidak dihapus.

Approval yang berhasil membuat post baru `inactive` atau menautkan candidate sesuai aturan yang sudah ada. Untuk CSV, kapasitas rekomendasi tidak dipetakan ke `evacuation_posts.capacity`; tidak ada post dibuat saat import atau verifikasi koordinat. Duplicate approval dan rantai yang sudah terhubung ke post ditolak agar satu grup revisi tidak membuat beberapa post.

Aktivasi menggunakan service operasional yang sudah ada. Perubahan status mengunci post, memastikan kapasitas/occupancy konsisten, dan menulis operational event dalam transaksi yang sama. Masyarakat dan petugas lapangan tidak mendapat akses mutasi. Approval provenance dan aktivasi bukan satu tindakan.

## Public visibility

| Jalur | Gate yang diperiksa |
|---|---|
| Website daftar | `EvacuationPost::publiclyAvailable()` |
| Website detail | Query detail menggunakan `publiclyAvailable()` |
| API daftar | Query memakai `publiclyAvailable()`; payload `planning_candidates` kosong |
| API nearby | `EvacuationNearbyService` mengambil post dari scope publik yang sama |
| API directions | Post target dicari melalui `publiclyAvailable()` |
| Peta halaman evakuasi website | Marker berasal dari post publik yang telah difilter controller |
| Flutter | Menggunakan endpoint Laravel; parser hanya membaca `data`, mengabaikan `planning_candidates` |

Scope publik membutuhkan tabel/kolom provenance yang diperlukan dan setidaknya satu EER terhubung dengan `verification_status=verified`; jika tabel atau kolom tidak tersedia, query mengembalikan nol record. Scope juga mengecualikan `inactive`. Status `full` tidak dikecualikan dan tetap mengikuti kebijakan sebelumnya. Kandidat `pending_review`, `needs_revision`, `rejected`, atau kandidat perencanaan yang belum terhubung sebagai provenance verified tidak tampil sebagai lokasi operasional.

Peta risiko adalah tampilan GIS terpisah dan bukan layer marker tempat evakuasi. Peta pada halaman publik tempat evakuasi menggunakan koleksi post yang telah melalui gate. API directions hanya mengembalikan rute untuk post publik; bila provider routing tidak tersedia, respons menyatakan unavailable, bukan mengarang rute.

Karena tabel live kosong, respons publik saat ini semestinya berupa daftar kosong (bukan lokasi yang belum terverifikasi). Pengujian SQLite membuktikan filter aplikasi; tidak dilakukan permintaan browser/API manual terhadap instance aplikasi.

## Perubahan implementasi

- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`: aksi verifikasi koordinat berbasis bukti, revision-head locking, validasi ulang saat approval, dan audit review.
- `app/Models/EvacuationPostReview.php`: konstanta keputusan audit `coordinates_verified`.
- `app/Services/PadangTeaCsvCandidateImporter.php`: pencegahan perluasan revision chain yang sudah ditautkan ke post operasional.
- `routes/web.php`: route admin untuk verifikasi koordinat.
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`: bukti/koordinat terkunci, riwayat, kondisi approval, dan formulir pemeriksaan.
- `mobile/lib/evacuation/evacuation_service.dart`: daftar publik Flutter hanya mem-parsing `data`, tidak menggabungkan kandidat perencanaan.
- `tests/Feature/PadangTeaCsvCandidateImporterTest.php`: coverage bukti koordinat, authorization, approval aman, aktivasi terpisah, dan revision chain.
- `mobile/test/evacuation_service_test.dart`: regression test memastikan kandidat perencanaan dalam response tidak menjadi post publik; test binding diinisialisasi untuk jalur cache offline.

Tidak ada migration, DDL, perubahan schema, import `--apply`, atau penulisan database live.

## Hasil pengujian

Seluruh automated Laravel menggunakan database testing proyek (SQLite in-memory), bukan database live.

| Pemeriksaan | Hasil aktual |
|---|---|
| Focused evacuation/provenance/public visibility PHPUnit | **LULUS — 37 tests, 321 assertions** |
| Full PHPUnit suite | **LULUS — 290 tests, 1.803 assertions** |
| PHP syntax lint file PHP yang berubah | **LULUS** — controller, model, importer, route, test |
| Laravel Pint pada file PHP yang berubah | **LULUS** |
| Flutter `test/evacuation_service_test.dart` | **LULUS — 3 tests** |
| `flutter analyze` | **LULUS — No issues found** |
| `git diff --check` | **LULUS** — hanya peringatan normal terkait konversi CRLF pada file lain yang telah berubah sebelumnya |
| Browser/Android manual | **BELUM DILAKUKAN** |

Kasus tes mencakup kandidat tanpa verifikasi tidak dapat disetujui, penolakan aktor non-admin/nonaktif, bukti kosong atau fingerprint stale, audit identitas dan waktu reviewer, koordinat tetap, post inactive setelah approval, kapasitas rekomendasi tidak menjadi kapasitas operasional, aktivasi terpisah dengan audit event, duplikasi approval, revision head, API publik, nearby/directions, fail-closed saat schema provenance hilang, dan parser Flutter yang mengabaikan planning candidates.

## Keterbatasan dan pekerjaan tersisa

1. Live database saat QA kosong untuk keenam tabel sehingga tidak ada data nyata yang dapat ditelusuri dari CSV hingga tampil di publik.
2. CSV belum diimpor ke database; perintah `evacuation:import-padang-tea --apply` tidak dijalankan sesuai batasan.
3. Koordinat awal masih hasil digitasi visual. Admin harus memeriksa sumber yang dapat ditelusuri; sistem merekam attestasi/referensi, tetapi tidak memverifikasi isi atau otoritas URL secara otomatis.
4. Belum dilakukan smoke test browser maupun Android pada perangkat/emulator.
5. Sumber eksternal BNPB/PU belum diaktifkan dan tidak ada fetch pipeline eksternal yang digunakan dalam pekerjaan ini.

## Rekomendasi dan keputusan penutupan

Implementasi software dan automated visibility gate **LULUS**. Untuk menutup Phase 3.5.3 secara keseluruhan, masih dibutuhkan: review sumber/bukti koordinat per kandidat, persetujuan terpisah untuk menjalankan importer pada live database, review kandidat oleh admin yang berwenang, aktivasi operasional dengan audit event, lalu smoke test browser dan Android terhadap data yang sudah disetujui.

Karena tidak ada data live yang tersedia dan alur real-data belum dijalankan, rekomendasi saat ini adalah **belum menutup Phase 3.5.3**. Tidak ada data dipublikasikan atau diklaim telah diverifikasi secara manual.
