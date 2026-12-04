# Phase 3.4C.2 — Post-Activation Integration Verification

**Tanggal pemeriksaan:** 20 November 2026  
**Status akhir:** **PASS WITH CONDITIONS**  
**Cakupan:** review statis source, metadata database read-only, dan Pint `--test`. Tidak ada perubahan data/source dan tidak ada tindakan review sungguhan.

## 1. Ringkasan

Migration Phase 3.4B sudah aktif dan schema live cocok dengan model serta workflow Phase 3.4C/3.4C.1 yang diperiksa. Semua foreign key, tipe kolom, aturan penghapusan, dan engine InnoDB yang diperlukan tersedia. Route UI kandidat terlindungi `auth` dan middleware admin yang memeriksa role admin serta status akun aktif. Approval dan keputusan review memakai transaksi serta lock pada candidate; pemilihan lokasi existing tidak menulis ulang data post, sedangkan post baru dibuat `inactive`.

Gate publik konsisten di halaman web dan endpoint API: lokasi harus mempunyai external record berstatus `verified` dan status operasionalnya bukan `inactive`. Status `full` tidak dikecualikan oleh gate dan tetap mengikuti perilaku sebelumnya.

**Kondisi operasional penting:** ketiga tabel provenance/review berjumlah nol. Karena itu saat ini tidak ada evacuation post yang lolos persyaratan external record `verified`; daftar publik, pencarian nearby, dan directions yang memakai scope tersebut akan kosong/tidak menemukan lokasi sampai asosiasi verified tersedia. Ini mencegah kandidat perencanaan tampil sebagai lokasi resmi, tetapi dapat membuat lokasi lama yang belum ditautkan ke provenance tidak tampak untuk masyarakat.

PHPUnit tidak dijalankan: pada runtime yang diperiksa `is_readable('vendor/autoload.php')` masih `false`, dan diagnosis sebelumnya membuktikan PHPUnit memerlukan hasil tersebut untuk memuat bootstrap. Tidak ada tes fitur yang diklaim lulus. Pemeriksaan Pint read-only berhasil.

## 2. Model dan relasi

| Model | Tabel/relasi yang diperiksa | Cast dan kecocokan |
|---|---|---|
| `ExternalDataSource` | `external_data_sources`; `evacuationRecords()` has-many ke `ExternalEvacuationRecord` | `is_active` boolean, `config` array/JSON; sesuai kolom live |
| `ExternalEvacuationRecord` | `external_evacuation_records`; `source()` belongs-to via `external_data_source_id`; `evacuationPost()` belongs-to via `evacuation_post_id`; `reviews()` has-many; `reviewer()` belongs-to via `reviewed_by` | koordinat decimal:7; JSON `normalized_payload`; observed/first/last/reviewed timestamps datetime; field names sesuai schema |
| `EvacuationPostReview` | `evacuation_post_reviews`; `evacuationRecord()` belongs-to via `external_evacuation_record_id`; `reviewer()` belongs-to via `reviewer_id` | `changes_snapshot` array/JSON; `reviewed_at` datetime; constants keputusan sesuai kapasitas `varchar(24)` |
| `EvacuationPost` | `evacuation_posts`; `metadata()` has-one; `externalRecords()` has-many dengan foreign key konvensional `evacuation_post_id` | koordinat decimal:7; capacity/occupancy integer; `publiclyAvailable()` merangkai gate status operasional dan verified provenance |

Konvensi foreign key Eloquent sesuai kolom aktual. FK user mengarah ke `users.id bigint unsigned`; FK post mengarah ke `evacuation_posts.id bigint unsigned`.

## 3. Admin review workflow

### Route dan authorization

Route di `routes/web.php` berada di dalam grup `auth` dan grup middleware `admin`:

- `GET /dashboard-operasional/kandidat-evakuasi`
- `GET /dashboard-operasional/kandidat-evakuasi/{candidate}`
- `POST /dashboard-operasional/kandidat-evakuasi/{candidate}/approve`
- `POST /dashboard-operasional/kandidat-evakuasi/{candidate}/decision`

Alias `admin` terdaftar di `bootstrap/app.php`. `EnsureAdmin` menolak request jika akun tidak aktif atau role bukan `UserRole::Admin`. Link daftar kandidat juga tersedia di sidebar administrasi.

### Daftar, detail, dan riwayat

- Daftar query menggunakan `ExternalEvacuationRecord`, eager-load source/post/reviewer, menghitung review, mendukung filter status yang di-allowlist serta pencarian nama/alamat/sumber, dan pagination.
- Detail mengambil candidate dan memuat relasi source, post, reviewer, review beserta reviewer. Kandidat serupa ditampilkan sebagai saran pemeriksaan manual, bukan keputusan otomatis.
- View detail menampilkan riwayat review dan hanya menawarkan aksi approval/rejection/revisi untuk status `pending_review` atau `needs_revision`.
- Penolakan dan permintaan revisi memerlukan alasan dan menambahkan baris history baru.

### Transaksi dan proteksi data operasional

Approval dan decision masing-masing memakai `DB::transaction()` serta `lockForUpdate()` pada candidate. Approval juga mengunci post existing. Status candidate diperiksa ulang di dalam transaksi untuk mencegah keputusan final diproses ulang.

- Target existing hanya ditautkan; controller tidak meng-update kolom `evacuation_posts`. Halaman menginformasikan bahwa data post existing tidak ditimpa.
- Target new membuat post dari nama, deskripsi, alamat, koordinat candidate dengan status `inactive`, lalu menyimpan snapshot perubahan dan hasil resolusi administratif.
- Candidate yang sudah tertaut tidak dapat diarahkan ke post lain atau dijadikan post baru.
- Status/reviewer/timestamp candidate dan baris `EvacuationPostReview` ditulis dalam transaksi yang sama. Jika insert review gagal, source test menyediakan kasus rollback untuk memverifikasi perilaku tersebut, tetapi test itu tidak dijalankan pada preflight ini.

Insert post baru kompatibel dengan schema aktual: `name`, `address`, `latitude`, `longitude` diisi; `description` nullable; `current_occupancy` memiliki default 0; `capacity`, fasilitas, dan kontak nullable; `status` diisi `inactive`. Migration ini tidak memerlukan kolom `category`.

## 4. Public API verification gate

`EvacuationPost::scopeVerifiedForPublic()` menambahkan `whereHas('externalRecords')` untuk `verification_status = verified`; jika tabel/kolom penting tidak tersedia, scope menghasilkan nol hasil. `scopePubliclyAvailable()` juga mensyaratkan `status <> inactive`.

Penggunaan gate yang ditemukan:

- Website `GET /tempat-evakuasi` dan detail `/tempat-evakuasi/{id}`.
- API `GET /api/v1/evacuation-posts`.
- API `POST /api/v1/evacuation-posts/nearby` melalui `EvacuationNearbyService`.
- API `POST /api/v1/evacuation-posts/{id}/directions` sebelum meminta hasil routing.

API mengembalikan `planning_candidates: []`; tidak ada endpoint publik yang mengeluarkan record planning langsung. Kandidat pending tetap tersedia melalui controller admin yang berada di route admin.

Gate tidak memfilter `source.is_active`; persyaratan yang diminta hanya verification status dan operational status. Status `full` tetap lolos scope karena hanya string `inactive` yang dikecualikan. Dengan demikian, pengecualian `full` tidak berubah.

## 5. Kecocokan schema live

Metadata dibaca dari koneksi `mysql` dengan query read-only. Identity yang diperiksa: `sigap_bencana`, host konfigurasi `127.0.0.1`, port `3306`, MySQL `8.4.3`.

| Tabel | Engine | Row count saat pemeriksaan |
|---|---|---:|
| `external_data_sources` | InnoDB | 0 |
| `external_evacuation_records` | InnoDB | 0 |
| `evacuation_post_reviews` | InnoDB | 0 |
| `evacuation_posts` | InnoDB | — |
| `users` | InnoDB | — |

Kolom yang diperiksa secara khusus:

| Kolom | Tipe live | Null/default | Pemakaian |
|---|---|---|---|
| `external_evacuation_records.verification_status` | `varchar(24)` | NOT NULL, default `pending_review` | Model, daftar filter, transisi verified/rejected/needs_revision |
| `external_evacuation_records.evacuation_post_id` | `bigint unsigned` | NULL | Belongs-to post dan link approval |
| `external_evacuation_records.reviewed_by` | `bigint unsigned` | NULL | Reviewer terakhir; FK `SET NULL` |
| `evacuation_post_reviews.external_evacuation_record_id` | `bigint unsigned` | NOT NULL | Foreign key `RESTRICT` ke candidate |
| `evacuation_post_reviews.reviewer_id` | `bigint unsigned` | NOT NULL | Foreign key `RESTRICT` ke users |

Foreign key live yang terverifikasi:

| Constraint | Relasi | On delete |
|---|---|---|
| `eer_source_fk` | record → `external_data_sources` | RESTRICT |
| `eer_post_fk` | record → `evacuation_posts` | SET NULL |
| `eer_reviewer_fk` | record → `users` | SET NULL |
| `epr_record_fk` | review → record | RESTRICT |
| `epr_reviewer_fk` | review → `users` | RESTRICT |

Seluruh tabel di atas memakai InnoDB; transaksi review dan foreign key berada pada engine transaksional yang sama.

## 6. Hasil pemeriksaan dan batas verifikasi

- **PASS — model/relasi:** nama tabel, foreign key, casts, dan relasi sesuai metadata aktif.
- **PASS — struktur review admin:** route admin, filter, detail, riwayat, approval, rejection, dan revision ditemukan dalam source dan view.
- **PASS — transaksi/data protection:** approval/decision transactional; post existing tidak di-update; post baru nonaktif.
- **PASS — public gate statis:** semua endpoint web/API publik yang ditemukan memakai gate verified dan operational status; `full` tidak dikecualikan.
- **PASS — database metadata:** tabel, engine, kolom khusus, foreign key, dan row count diverifikasi read-only.
- **PASS — Pint read-only:** `php vendor/bin/pint --test --format agent` pada model terkait dan controller review/API menghasilkan `passed`.
- **BELUM TERVERIFIKASI — PHPUnit/runtime HTTP:** tidak menjalankan PHPUnit karena `is_readable('vendor/autoload.php')` masih `false`; sebelumnya PHPUnit 12.5.39 berhenti pada pemeriksaan bootstrap tersebut. Tidak ada approval, rejection, API publik, atau query Eloquent aplikasi yang dieksekusi sebagai tes pada fase ini.
- **BELUM TERVERIFIKASI — perilaku data riil:** tabel provenance kosong, sehingga belum ada record yang dapat digunakan untuk memeriksa candidate detail, riwayat aktual, atau hasil lokasi verified pada UI/API.

## 7. Temuan dan risiko

1. **Lokasi publik saat ini berpotensi kosong.** Tiga tabel baru belum memiliki record. Karena semua akses publik mewajibkan record `verified`, evacuation posts lama yang belum ditautkan ke record verified tidak akan muncul pada index, nearby, atau directions. Jangan melonggarkan gate; tentukan alur verifikasi/provenance yang sah untuk lokasi lama sebelum menganggap daftar publik lengkap.
2. **`category` tidak ada pada tabel live `evacuation_posts`.** Model/resource memiliki akses atribut `category`, tetapi pembacaan atribut yang tidak terdapat pada schema mengembalikan `null`; controller manajemen telah memeriksa keberadaan kolom sebelum memakai kategori. Workflow Phase 3.4C tidak mensyaratkan kategori, tetapi konsumen tidak boleh mengasumsikan nilainya tersedia.
3. **Pint berhasil hanya dalam mode `--test`.** Pemeriksaan tidak memvalidasi kemampuan formatter menulis file; tidak ada file yang diformat atau diubah.
4. **Workflow belum teruji secara dinamis.** Test source mencakup otorisasi, filter/keputusan, perlindungan data post, dan rollback transaksi, tetapi belum dijalankan karena kendala bootstrap PHPUnit.

## 8. Rekomendasi tahap selanjutnya

1. Pulihkan kemampuan PHPUnit memuat bootstrap melalui diagnosis runtime yang telah dilaporkan; jangan mengganti vendor/bootstrap untuk melewati `is_readable()`.
2. Jalankan test yang sudah ada secara terarah (`EvacuationCandidateReviewTest`, `EvacuationPostApiTest`, dan `EvacuationPostNearbyApiTest`) pada lingkungan test yang terisolasi setelah bootstrap dapat dibaca. Pastikan test memakai database test, bukan database operasional.
3. Sebelum integrasi provider eksternal, tentukan dan dokumentasikan cara merekam provenance untuk evacuation posts yang sudah terverifikasi agar public gate tidak menyembunyikan data yang seharusnya tersedia. Jangan membuat record verified secara otomatis tanpa review yang berwenang.
4. Setelah alur data terverifikasi dan tes lulus, lanjutkan integrasi provider pada fase terpisah. Integrasi provider eksternal belum dilakukan pada pemeriksaan ini.

## Batasan yang dipatuhi

Tidak ada migration, DDL, perubahan database/data, staging, approval/rejection nyata, source code, ACL, atau konfigurasi PHP yang diubah. PHPUnit tidak dijalankan. Tidak ada klaim pengujian manual browser/API.
