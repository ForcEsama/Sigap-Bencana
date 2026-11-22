# Phase 3.4C.1 — Public API Verification Gate

## Ringkasan

Endpoint dan halaman publik tempat evakuasi sekarang hanya mengembalikan `evacuation_posts` yang mempunyai setidaknya satu `external_evacuation_records` tertaut dengan `verification_status = verified`, serta `status` operasional bukan `inactive`. Nilai `full` tetap mengikuti perilaku sebelumnya dan tetap dapat ditampilkan. Kueri menggunakan `whereHas` sehingga database memeriksa keberadaan kandidat terverifikasi tanpa mengambil seluruh kandidat ke PHP.

Jika tabel atau kolom provenance belum tersedia, query publik ditutup dengan hasil kosong. Sistem tidak menganggap post lama atau kandidat planning sebagai verified. Data operasional dan CSV tidak diubah.

## Jalur yang diperiksa

| Jalur | Perilaku setelah gate |
| --- | --- |
| `GET /tempat-evakuasi` | Menampilkan hanya post terverifikasi dan operasional selain `inactive`; pratinjau CSV yang belum diverifikasi disembunyikan. |
| `GET /tempat-evakuasi/{evacuationPost}` | Post tanpa bukti verifikasi atau `inactive` menjadi 404. |
| `GET /api/v1/evacuation-posts` | `data` hanya berisi post terverifikasi dan operasional. Field `planning_candidates` tetap ada untuk kompatibilitas, nilainya `[]`. |
| `POST /api/v1/evacuation-posts/nearby` | Service memakai query yang sama; radius, filter koordinat, pengurutan Haversine, dan metadata response tetap dipertahankan. |
| `POST /api/v1/evacuation-posts/{evacuationPost}/directions` | Rute hanya dibuat jika ID dapat ditemukan melalui query post publik terverifikasi dan operasional. |
| `POST /api/v1/location-analysis` | Tidak membaca atau mengembalikan lokasi evakuasi pada kontrak aktual; tidak ada kebocoran kandidat di response ini. |
| `/dashboard-operasional/tempat-evakuasi` dan workflow kandidat admin | Tetap tidak memakai scope publik. Admin tetap dapat mengelola post dan memeriksa kandidat sesuai middleware admin. |

Flutter memakai endpoint daftar dan nearby Laravel yang sama, sehingga menerima hasil tersaring yang sama; tidak ada implementasi filter verifikasi terpisah di Flutter.

## Kondisi data sebelum perubahan

Pemeriksaan read-only Laravel Boost mengonfirmasi koneksi default adalah database `sigap_bencana` di host `DESKTOP-QLVHABN`, port `3306`, MySQL `8.4.3`.

- `evacuation_posts`: **0 record**. Query agregat per status juga tidak menemukan baris.
- `external_evacuation_records`: tabel tidak tersedia dalam schema database saat pemeriksaan, sejalan dengan migration Phase 3.4B yang belum dijalankan.
- Draf perencanaan CSV yang sebelumnya diberikan pada response publik mencakup **12** baris yang berstatus belum diverifikasi. Daftar tersebut sekarang tidak dikirim/digambar sebagai tujuan publik. File CSV tetap tersimpan apa adanya dan tidak diimpor.

Dengan demikian, tidak ada post operasional legacy yang hilang dari hasil publik pada snapshot pemeriksaan (jumlah awalnya memang nol). Bila data legacy ditambahkan sebelum provenance tersedia, query tetap menyembunyikannya sampai admin menghubungkan kandidat verified. Mekanisme aman untuk meninjau dan menghubungkan lokasi lama tetap melalui workflow admin; tidak ada auto-approval atau kandidat buatan.

## Implementasi query

`EvacuationPost::publiclyAvailable()` menerapkan dua syarat: status operasional bukan `inactive`, dan `whereHas('externalRecords')` dengan kondisi eksplisit `verification_status = verified`. Banyak kandidat per post didukung; satu kandidat tidak dapat menunjuk ke lebih dari satu post karena foreign key-nya satu nilai. Kandidat pending/rejected/revision tidak memenuhi bukti kecuali ada kandidat lain yang verified tertaut ke post yang sama.

Pemeriksaan skema sebelum menyusun `whereHas` penting karena database saat ini belum memiliki tabel provenance. Jika tabel/kolom belum tersedia, scope menambahkan kondisi false dan endpoint tetap mengembalikan bentuk respons normal dengan daftar kosong. Tidak ada fallback legacy yang meloloskan post tanpa verifikasi.

## Perubahan file

- `app/Models/EvacuationPost.php`: relasi kandidat dan scope `verifiedForPublic` / `publiclyAvailable`.
- `app/Services/EvacuationNearbyService.php`: nearby menggunakan scope terpusat.
- `app/Http/Controllers/Api/EvacuationPostController.php`: daftar dan directions memakai scope; `planning_candidates` mempertahankan key tetapi mengembalikan array kosong.
- `app/Http/Controllers/Web/EvacuationPostController.php`: daftar/detail memakai scope; kandidat draf CSV tidak lagi dikirim ke halaman publik.
- `resources/views/evacuation-posts/index.blade.php`: keadaan tanpa data menjelaskan bahwa data yang belum diverifikasi tidak tampil sebagai tujuan.
- `tests/Feature/EvacuationPublicVerificationGateTest.php`: test gate daftar, nearby, halaman/detail, directions, analysis, schema belum tersedia, serta akses admin.
- `tests/Feature/EvacuationPostApiTest.php`, `tests/Feature/EvacuationPostNearbyApiTest.php`, `tests/Feature/EvacuationPostPageTest.php`: test lama disesuaikan agar post publik mempunyai bukti verified dan planning draf tidak lagi dianggap lokasi publik.

## Verifikasi

Perintah yang diminta untuk test terkait memakai PHPUnit dengan `phpunit.xml` yang diarahkan ke SQLite `:memory:`. Test belum dapat dijalankan karena runner berhenti sebelum bootstrap test dengan `Cannot open bootstrap script "C:\laragon\www\sigap-bencana\vendor\autoload.php"`. Pemeriksaan runtime menunjukkan file bootstrap ada, tetapi `is_readable()` bernilai false; izin/dependency tidak diubah. Hasil test karenanya **BELUM TERVERIFIKASI**, bukan lulus.

Pint pada file PHP terkait juga tidak dapat menyimpan hasil karena `app/Models/EvacuationPost.php` dilaporkan tidak writable dan `is_writable()` bernilai false. Tidak ada ACL yang diubah. Sintaks semua file PHP yang disentuh lolos `php -l`.

Browser dan Android belum diuji manual. Tidak ada migration, DDL, staging, atau operasi tulis database yang dijalankan. Tidak ada perubahan schema maupun data pengguna/lokasi.

## Batasan dan tindak lanjut

1. Migration Phase 3.4B belum tersedia pada database aktif; akibatnya seluruh daftar lokasi publik tetap kosong sampai tabel provenance tersedia dan kandidat ditinjau.
2. Tidak ada `GET /api/v1/evacuation-posts/{id}` pada route API saat ini; detail publik yang ada adalah halaman web. Endpoint directions sudah dilindungi.
3. Data draf CSV tetap tidak terhubung ke workflow review pada fase ini. Admin perlu meninjau sumber dan koordinat melalui proses yang disetujui sebelum kandidat dimasukkan dan ditautkan.
4. Sebelum memakai ulang field `planning_candidates`, aplikasi mobile/API perlu memastikan field tersebut diperlakukan sebagai informasi review internal, bukan lokasi tujuan publik. Saat ini response mempertahankan key dengan nilai kosong.
