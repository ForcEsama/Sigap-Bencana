# Phase 3.5.3.1 — Evacuation Data Source & Pipeline Readiness Audit

**Tanggal pemeriksaan:** 21 November 2026 (Asia/Jakarta)  
**Jenis:** Audit read-only; tidak ada source, database, migration, kandidat, atau konfigurasi yang diubah.

## 1. Ringkasan kondisi aktual

Database live `sigap_bencana` diperiksa lewat koneksi Laravel Boost read-only. Keenam tabel evakuasi/provenance yang diminta tersedia dan menggunakan InnoDB, tetapi semuanya memiliki **0 record**. Tidak ada sumber terdaftar, kandidat, keputusan review, post operasional, metadata post, atau event operasional. Karena `evacuation_posts` kosong, jumlah post yang memenuhi public availability gate adalah **0**; tidak ada post untuk diklasifikasikan sebagai gagal karena status, provenance, atau status verifikasi.

Penyebab utama halaman publik kosong yang terbukti adalah **belum ada post operasional terverifikasi di database**. Tidak ditemukan adapter/provider fetch atau layanan sinkronisasi eksternal. Dua CSV Padang tersedia sebagai data perencanaan lokal, tetapi belum diimpor sebagai kandidat provenance. Walaupun ada service pembaca CSV, controller Blade memberi daftar perencanaan kosong dan API mengembalikan `planning_candidates: []`, sehingga kedua klien tidak menerimanya.

Fondasi provenance dan workflow review admin tersedia; fondasi tersebut bukan pipeline pengambilan data. Sebuah kandidat juga tidak otomatis menjadi tujuan publik: kandidat harus disetujui, ditautkan ke post, dan post harus berstatus selain `inactive`.

**Keputusan:** sistem **belum siap untuk pengisian/publikasi otomatis atau cakupan nasional**. Sistem siap memulai Phase 3.5.3.2 untuk membangun satu pipeline kandidat terkendali, setelah sumber pilot dan aturan onboarding disepakati. Public gate tidak perlu dilonggarkan.

## 2. Statistik database live

Jumlah diperoleh melalui query `SELECT COUNT`, agregasi, dan metadata `information_schema` read-only. Tidak ada nilai pribadi atau payload yang dibaca/dicantumkan.

| Tabel | Jumlah | Temuan |
|---|---:|---|
| `external_data_sources` | 0 | Belum ada provider/sumber terdaftar. |
| `external_evacuation_records` | 0 | Tidak ada kandidat dengan status apa pun; grouping `verification_status` kosong. |
| `evacuation_post_reviews` | 0 | Tidak ada riwayat review. |
| `evacuation_posts` | 0 | Tidak ada post operasional. |
| `evacuation_post_metadata` | 0 | Tidak ada metadata post. |
| `evacuation_post_operational_events` | 0 | Tidak ada event operasional. |

| Relasi/gate | Jumlah |
|---|---:|
| EER tertaut ke `evacuation_posts` | 0 |
| Post dengan external record berstatus `verified` | 0 |
| Post berstatus `inactive` | 0 |
| Post memenuhi `publiclyAvailable()` | 0 |
| Post tidak memenuhi gate | 0 post yang ada; tidak ada populasi untuk diklasifikasikan |

Agregasi SQL atas tabel kosong mengembalikan `NULL` untuk beberapa kolom `SUM`; angka 0 di tabel ringkasan adalah hitungan baris, bukan nilai SUM yang disamarkan.

### Status migration terkait

| Migration | Ledger live | Catatan |
|---|---|---|
| `2026_10_21_092628_create_evacuation_posts_table` | Ran, batch 1 | Tabel tersedia. |
| `2026_11_17_115555_create_evacuation_post_metadata_table` | Ran, batch 11 | Tabel tersedia. |
| `2026_11_20_120000_create_evacuation_provenance_foundation_tables` | Ran, batch 12 | Foundation provenance tersedia. |
| `2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records` | Ran, batch 13 | Field actor/revision tersedia. |
| `2026_11_21_120000_create_evacuation_post_operational_events_table` | Ran, batch 14 | Tabel event tersedia. |
| `2026_11_17_093447_add_category_to_evacuation_posts_table` | Tidak ditemukan pada ledger yang diperiksa | Kolom `category` juga tidak ada pada schema live. Catat sebagai migration terpisah yang pending/terlewat; tidak dicoba dalam audit ini. |

Kolom kategori tidak dibutuhkan public gate, tetapi model/resource dan UI menyebut kategori. Tangani sebagai kompatibilitas terpisah; jangan jadikan perbaikan kategori prasyarat pipeline kecuali pilot memerlukannya. Tidak ada migration yang dijalankan.

## 3. Implementasi external source dan pipeline

### Yang tersedia

- `ExternalDataSource` merupakan model registry provider dengan URL, attribution, lisensi, owner, konfigurasi, dan flag aktif.
- `ExternalEvacuationRecord` menyimpan identitas sumber, external ID/record key, data normalisasi, koordinat, status verifikasi, dan relasi post/review.
- `EvacuationPostReview` menyimpan keputusan review; workflow admin mendukung approval, rejection, `needs_revision`, versi kandidat, resubmission, dan proposal post sesuai jenis operasi.
- Pembuatan manual admin menghasilkan EER `pending_review`, bukan post operasional. Approval create menghasilkan post `inactive`, sehingga publikasi operasional tetap tindakan terpisah.
- Candidate review admin mendukung approval candidate eksternal dan link ke post existing.

### Yang belum tersedia / belum berjalan

- Tidak ditemukan provider adapter BNPB/BPBD/Satu Data/PU/OSM.
- Tidak ditemukan service/job/command fetch, pagination, jadwal sinkronisasi, atau sync-run logging untuk data evakuasi.
- Tidak ditemukan normalizer/deduplicator/importer eksternal yang membuat EER dari provider.
- Tabel registry dan kandidat live kosong; belum ada source aktif.
- Tidak ada payload sumber eksternal yang tersimpan maupun bukti provider pernah di-fetch.
- CSV Padang belum masuk ke EER; service CSV hanya untuk daftar perencanaan.

**Kesimpulan:** fondasi provenance/review dan jalur kandidat manual ada, tetapi pipeline fetch/import operasional belum ada.

## 4. CSV Padang yang tersedia

| File | Baris data | Kode lokasi unik | Koordinat terisi | Status pada file |
|---|---:|---:|---:|---|
| `docs/EVACUATION_PADANG_PDF_DRAFT.csv` | 12 | 12 | 0 | 12 `historical_planning_data_unverified` |
| `docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv` | 12 | 12 | 12 | 12 `digitized_unverified` |

Kode pada kedua file adalah kode lokasi TEA, bukan kode administrasi. CSV koordinat menyebut digitasi visual dari simbol peta/graticule dan memerlukan review manual; service menandai `has_verified_coordinates=false`. Kapasitas draft adalah rekomendasi perencanaan, bukan kapasitas operasional terverifikasi. CSV tidak diimpor atau diubah dalam audit ini.

`EvacuationPlanningDestinationService` membaca kedua file, menggabungkan melalui `location_code`, dan menyaring kandidat yang berstatus planning/digitized unverified. Namun:

- `Web\\EvacuationPostController::index()` mengirim `planningDestinations => []` tanpa memanggil service; preview Blade karena itu kosong.
- `Api\\EvacuationPostController::index()` mengirim `planning_candidates => []` secara eksplisit.
- Flutter dapat menggabungkan `data` dan `planning_candidates`, tetapi endpoint saat ini mengirim array kosong.
- Nearby dan directions hanya menggunakan post publik operasional; kandidat CSV memang tidak masuk hasilnya.

Ini jalur preview perencanaan yang belum tersambung, bukan alasan untuk melemahkan public gate. Kandidat CSV harus tetap dipisahkan dari tujuan operasional sampai sumber, lokasi, kapasitas, dan statusnya diverifikasi.

## 5. Sumber data yang ditemukan dan validitas akses

Pemeriksaan web membaca direktori katalog/metadata saja; tidak mengambil feature rows, tidak melakukan fetch melalui aplikasi, dan tidak mengimpor data. Akses dan ketentuan harus divalidasi ulang ketika adapter disiapkan.

| Sumber | Akses/cakupan yang terbukti | Field/koordinat | Kapasitas/fasilitas | Frekuensi/lisensi | Penilaian |
|---|---|---|---|---|---|
| **BNPB GIS Hosted ArcGIS REST** | Direktori REST publik dapat dibuka dan memuat `Lokasi_Pengungsian`, `Titik_Pos_Pengungsi`, `pos_pengungsi`, dan layer lain. Contoh `pos_pengungsi` adalah Feature Layer titik, metadata mendukung JSON/GeoJSON, tetapi extent contoh lokal dan tidak membuktikan feed nasional. [Katalog Hosted BNPB](https://gis.bnpb.go.id/server/rest/services/Hosted), [metadata layer pos_pengungsi](https://gis.bnpb.go.id/server/rest/services/Hosted/pos_pengungsi/FeatureServer/0) | Contoh layer memiliki nama pos (`pos_pengun`), tipe pos (`tipe_pos_p`), asal pengungsi, latitude dan longitude. Geometry layer memakai SRID Web Mercator 3857; CRS harus dipastikan/ditransformasi per layer. | Tidak ada field capacity/facilities pada contoh layer yang diperiksa. | Metadata yang diperiksa tidak menyatakan frekuensi refresh atau lisensi reuse. | Katalog dan metadata **terverifikasi dapat diakses**; feature rows, cakupan nasional, freshness, izin reuse, PII dan kualitas data **belum diverifikasi**. Kandidat pilot per-layer setelah izin/atribusi/allowlist disepakati. Katalog juga memuat layer pengungsian terkait kejadian tertentu (mis. Gunung Ruang), bukan bukti katalog shelter permanen nasional. |
| **Kementerian Pekerjaan Umum — Master Data Aset Infrastruktur Tempat Evakuasi Sementara** | Katalog Satu Data menampilkan terbit 24-10-2022 dan modifikasi 18-11-2024. Ada resource aplikasi geospasial serta GeoJSON yang ditandai aktif (HTTP 200 saat portal memeriksa pada 14-11-2026). Halaman yang terindeks berada pada subdomain staging dan resource aktual tidak berhasil dibuka dalam audit. [Metadata dataset PU pada Satu Data](https://fe-staging.data.go.id/dataset/dataset/master-data-aset-infrastruktur-tempat-evakuasi-sementara) | Skema, field koordinat/CRS dan GeoJSON belum diperiksa. | Tidak dapat dipastikan dari metadata yang dapat dibaca. | Lisensi/ketentuan dan jadwal selain tanggal metadata dataset belum diverifikasi. | Sumber pemerintah ditemukan di katalog, tetapi akses konten belum diverifikasi oleh audit ini. Validasi URL GeoJSON produksi, pemilik, wilayah, skema, izin dan freshness sebelum adapter. |
| **Portal pemerintah daerah / BPBD** | Katalog BNPB menampilkan contoh layer lokal `BPBD_Pasaman`; ini membuktikan layanan lokal tertentu, bukan kontrak API nasional. [Katalog Hosted BNPB](https://gis.bnpb.go.id/server/rest/services/Hosted) | Tidak ada skema nasional tunggal; harus diperiksa per layanan. | Tidak diketahui secara lintas daerah. | Lisensi dan pembaruan mengikuti masing-masing pemilik. | Sumber potensial per daerah. Jangan menganggap seluruh BPBD memiliki API. Minta URL pemilik resmi, cakupan, izin, skema dan jadwal. |
| **OpenStreetMap** | Skema tagging shelter/evacuation center tersedia pada dokumentasi komunitas; kelengkapan dan status resmi objek tidak dijamin. [Tag shelter](https://wiki.openstreetmap.org/wiki/Tag%3Aemergency%3Asocial_facility%3Dshelter), [tag emergency social facility](https://wiki.openstreetmap.org/wiki/Key%3Aemergency%3Asocial_facility) | Objek bergeometri dapat memiliki tag, tetapi atribut tidak konsisten. | Tidak ada jaminan kapasitas/fasilitas mutakhir. | ODbL memerlukan atribusi dan kewajiban lisensi yang relevan. [Lisensi dan atribusi OSM](https://www.openstreetmap.org/copyright) | Kandidat penemuan saja; bukan sumber resmi/operasional otomatis. Masukkan ke review, cek lisensi, atribusi, coverage dan duplikasi. |

Tidak ditemukan bukti feed titik evakuasi resmi yang sekaligus terkini, berlisensi jelas, dan mencakup seluruh Indonesia. Metadata sumber tidak otomatis menjadikan setiap feature lokasi aktif yang layak dipublikasikan.

## 6. Public availability gate

`EvacuationPost::scopeVerifiedForPublic()` mensyaratkan external record terkait di `external_evacuation_records` dengan `verification_status = verified`. `scopePubliclyAvailable()` menambahkan `evacuation_posts.status <> inactive`.

- Verifikasi memakai `external_evacuation_records.evacuation_post_id`, bukan `proposal_target_evacuation_post_id`. Proposal pending tidak membuka gate target.
- `pending_review`, `needs_revision`, dan `rejected` tidak memenuhi syarat verified.
- Post `inactive` dikecualikan walaupun ada EER verified.
- Post `full` tetap lolos gate: scope hanya mengecualikan `inactive`; status penuh adalah informasi operasional, bukan status verifikasi.
- API list menggunakan `publiclyAvailable()`; nearby melalui `EvacuationNearbyService` juga menggunakan scope tersebut; directions mencari post melalui scope yang sama.
- Halaman Blade `/tempat-evakuasi` dan detail memakai scope yang sama.
- Flutter mengakses daftar/nearby/directions melalui Laravel; tidak memiliki jalur untuk menerbitkan kandidat sendiri.

Gate bekerja sesuai tujuan. Tidak ada post atau EER yang dapat memenuhi syarat saat ini. Setelah approval create, post baru tetap `inactive` sampai admin mengubah status operasional secara terpisah; jadi “sudah direview tetapi belum tampak” dapat terjadi sesuai desain.

## 7. Admin workflow

- **Manual:** admin aktif dapat membuat EER lewat UI manajemen; actor, revision root dan fingerprint diisi server-side; status awal `pending_review`; belum ada post operasional.
- **Eksternal:** penyimpanan/review EER didukung, tetapi belum ada pipeline yang mengisinya.
- **Review:** daftar/detail kandidat, sumber, status, riwayat review/revisi, approval, rejection dan `needs_revision` tersedia.
- **Approval:** manual create dapat membuat post baru `inactive`; kandidat dapat ditautkan ke post existing. Proposal update memiliki operasi terpisah dan tidak memverifikasi target hanya karena diajukan.
- **Revisi:** candidate manual/proposal memiliki route resubmission; versi lama dan review history dipertahankan.
- **Aktivasi:** status operasional dipisah dari provenance; approval tidak otomatis mengaktifkan post.

Admin dapat meninjau candidate yang sudah ada tanpa mengubah post existing secara langsung melalui proposal, tetapi saat audit tidak ada candidate untuk diproses.

## 8. Website, Flutter, empty/error, dan cache

| Platform | Sumber aktual | Empty/error |
|---|---|---|
| Website | `GET /tempat-evakuasi`; Blade mengambil post yang memenuhi public gate. | View memiliki empty state post publik. Preview CSV menerima array kosong dari controller. Query failure menjadi kegagalan halaman, bukan daftar kosong. |
| Laravel API | `GET /api/v1/evacuation-posts`; `POST /api/v1/evacuation-posts/nearby`; `POST /api/v1/evacuation-posts/{id}/directions`. | Index: HTTP 200, `data: []`, `planning_candidates: []`. Nearby tanpa hasil: `data: []`, count 0. Validasi/kegagalan layanan tetap error, berbeda dari no-data. |
| Flutter | `EvacuationService.fetchPlaces()`, `fetchNearby()`, `fetchDirections()` menggunakan API Laravel. | Parser bisa menggabungkan candidates dengan posts. `OfflineCache` dipakai untuk daftar saat request gagal dan hasil diberi `isOffline`; bila tidak ada cache, error dan retry ditampilkan. Respons 200 kosong menampilkan “Belum ada tempat evakuasi yang tersedia”; nearby kosong menjelaskan tidak ada lokasi dalam radius. |

Cache Flutter dapat mempertahankan hasil lama di perangkat, tetapi bukan bukti data baru tersedia di server. Audit ini tidak memeriksa cache perangkat.

## 9. Penyebab data belum tersedia/belum muncul

1. **Tabel live kosong — terbukti:** tidak ada source, candidate, review, post, atau metadata.
2. **Belum ada fetch/import eksternal — terbukti dari kode diperiksa:** model ada, adapter/job/sync/import tidak ditemukan.
3. **CSV belum jadi candidate — terbukti:** 12 pasangan CSV tersedia, tetapi EER kosong dan tak ada importer provenance.
4. **Admin review bukan blocker saat ini:** tidak ada candidate `pending_review` untuk ditinjau.
5. **Public gate sesuai desain:** tanpa post dan EER verified, jumlah publik 0; post inactive juga sengaja ditahan.
6. **Planning CSV tidak tampil — terbukti:** Blade controller dan API mengirim array kosong; Flutter hanya membaca API.
7. **Tidak ada bukti render data populated:** browser dan Android manual tidak diuji karena belum ada data publik; kesimpulan UI berasal dari source/API contract.

## 10. Rekomendasi arsitektur

Pertahankan satu backend Laravel dan satu database. Sumber harus diproses server-side menjadi EER `pending_review`, lalu melalui admin review. Jangan menulis langsung ke post publik atau mengubah gate.

Sebelum fetch, tetapkan manifest sumber: owner resmi, URL produksi, cakupan, lisensi/izin, atribusi, skema/CRS, frekuensi, observasi, field allowlist, kebijakan PII, dan stable ID untuk deduplikasi. Rahasia provider tetap di environment, bukan tabel. Adapter perlu pagination/limit, timeout, logging sync tersanitasi, dan menjaga post yang sudah approved ketika provider gagal.

Alur minimal:

1. Pilih satu pilot: dataset PU GeoJSON yang tercatat di katalog atau satu layer BNPB yang owner/izin/cakupannya dikonfirmasi. Jangan anggap keduanya siap produksi.
2. Buat adapter read-only dan normalisasi koordinat, field allowlist, PII minimization, stable external ID, provenance dan attribution.
3. Upsert idempotent hanya ke EER `pending_review`; perubahan material perlu review baru, bukan overwrite post.
4. Sediakan preview/import CSV Padang terpisah; cocokkan dengan `location_code`, rekam dokumen/metode digitasi, tandai koordinat belum terverifikasi, dan jangan menganggap kapasitas rekomendasi sebagai operasional.
5. Admin memutuskan create/link/reject/revise. Aktivasi operasional dilakukan terpisah sesudah verified.
6. Website dan Flutter tetap memakai API Laravel yang sama.
7. Tambahkan daerah satu per satu dengan cakupan dan freshness terukur sebelum menyebut “nasional”.

## 11. Urutan Phase 3.5.3.2 dan selanjutnya

1. **3.5.3.2A — Source onboarding:** konfirmasi pemilik, URL produksi, lisensi/izin, wilayah, skema, CRS, freshness dan field yang boleh diproses.
2. **3.5.3.2B — Pipeline kandidat pilot:** adapter, normalizer, provenance, idempotency/dedupe, sync audit dan test fake; tanpa auto-publish.
3. **3.5.3.2C — CSV Padang preview/import:** validasi read-only, preview, checksum/batch audit, mapping kandidat dan review; jangan ubah file asli.
4. **3.5.3.2D — Admin review integration:** filter source/batch, provenance, dedupe hints dan history; status operasional tidak ikut berubah.
5. **3.5.3.2E — Public visibility verification:** setelah ada data yang sah diverifikasi/diaktifkan, tes endpoint, browser dan Android untuk empty/populated, nearby, detail, cache, serta attribution/status.
6. **Perluasan nasional:** onboarding adapter BPBD/pemerintah daerah per sumber dan ukur coverage/freshness.

## 12. Risiko dan keterbatasan

- Hanya katalog/metadata BNPB yang diperiksa. Feature rows tidak diambil; cakupan, freshness, izin, jumlah records dan kualitas aktual belum diketahui.
- Dataset PU ditemukan di metadata katalog. URL GeoJSON produksi, field, CRS dan lisensinya tidak berhasil diverifikasi pada sesi ini; jangan menebak URL.
- Tidak ada koordinat evakuasi verified di database.
- Koordinat Padang adalah digitasi visual awal yang eksplisit belum diverifikasi; belum layak untuk navigasi operasional.
- Lisensi/PII tiap layer BNPB harus diperiksa; status institusi sebagai pemerintah bukan bukti izin reuse seluruh atribut.
- Satu layer lokal tidak membuktikan cakupan nasional.
- Tidak dilakukan smoke test browser/Android; evaluasi klien berbasis kode dan response contract.
- Migration `add_category_to_evacuation_posts_table` tidak tercatat dan kolom `category` tidak ada live. Ini blocker kompatibilitas terpisah; tidak ada DDL dilakukan.
- Statistik live adalah snapshot waktu pemeriksaan dan bisa berubah setelahnya.

## 13. File dan sumber yang diperiksa

**Repository:** `ExternalDataSource`, `ExternalEvacuationRecord`, `EvacuationPost`, `EvacuationPostMetadata`, `EvacuationPostReview`, `EvacuationPostOperationalEvent`; `EvacuationPlanningDestinationService`, `EvacuationNearbyService`, `EvacuationPostProposalService`; web/API evacuation controllers dan resource; `routes/web.php`, `routes/api.php`; public evacuation Blade views; admin candidate views/controllers; Flutter `evacuation_service.dart`, `evacuation_page.dart`, `evacuation_post.dart`; dua CSV Padang; `docs/EVACUATION_HYBRID_DATA_ARCHITECTURE.md`; migration/ledger metadata terkait. Pemeriksaan database seluruhnya read-only.

**Sumber eksternal:** BNPB GIS Hosted REST catalog dan metadata layer `pos_pengungsi`; metadata dataset PU Tempat Evakuasi Sementara di Satu Data; dokumentasi tagging shelter OpenStreetMap dan halaman lisensi/atribusi OSM (tautan tertera pada tabel sumber).

## Kesimpulan akhir

**Belum siap untuk sinkronisasi atau publikasi sumber evakuasi nasional. Siap melanjutkan ke Phase 3.5.3.2 sebagai implementasi pipeline pilot terkendali**, dengan prasyarat sumber pilot diverifikasi lebih dahulu. Penyebab data publik kosong berdasarkan bukti: **enam tabel live kosong, belum ada fetch/import, belum ada post operasional terverifikasi, dan daftar CSV tidak dihubungkan ke halaman/API.** Public gate berfungsi sebagai perlindungan dan tidak boleh dilonggarkan.

