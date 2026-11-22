# SIGAP BENCANA — Rancangan Hybrid Data Architecture Lokasi Evakuasi

**Tanggal riset:** 20 November 2026  
**Status:** Rancangan untuk ditinjau — belum ada implementasi, perubahan database, migrasi, atau impor CSV.

## 1. Ringkasan keputusan arsitektur

SIGAP BENCANA memakai **Hybrid Data Architecture** untuk lokasi evakuasi.

- **Sumber eksternal** (BNPB/BPBD/portal pemerintah) diproses hanya oleh backend Laravel.
- **CSV/manual import** menjadi jalur tambahan yang dapat ditelusuri, termasuk dua CSV Padang. CSV bukan sumber operasional otomatis.
- **Data admin internal** dapat dibuat dan diverifikasi langsung oleh admin.
- `evacuation_posts` tetap menjadi data operasional bersama untuk Laravel Blade dan Flutter. Kedua klien tidak memanggil sumber eksternal secara langsung.
- Status verifikasi data dipisahkan dari status operasional agar lokasi yang belum diperiksa tidak tampil sebagai tujuan evakuasi aktif.

Keputusan ini menjaga data terakhir yang sudah tersimpan tetap berguna saat penyedia eksternal gagal, tanpa menyamakan data cache/hasil impor dengan data resmi yang sudah diverifikasi.

## 2. Kondisi repository yang relevan

| Komponen saat ini | Kondisi | Konsekuensi rancangan |
| --- | --- | --- |
| `evacuation_posts` | Menyimpan nama, deskripsi, alamat, koordinat, kapasitas, fasilitas, kontak, dan `status`. | Tetap menjadi entitas operasional publik; jangan menjadikan `status` yang ada sebagai satu-satunya status verifikasi. |
| `evacuation_post_metadata` | Sidecar satu-ke-satu berisi kabupaten/kota IRBI, provinsi, serta sumber URL/dokumen/halaman. | Dipertahankan sebagai provenance dasar untuk data admin yang telah terbit. |
| `EvacuationPlanningDestinationService` | Membaca dua CSV Padang dan menyajikannya sebagai kandidat perencanaan, bukan post operasional. | Perilaku ini benar dan harus dipertahankan sampai koordinat serta statusnya diverifikasi. |
| API Laravel dekat lokasi | Mengambil post aktif dari database dan menghitung jarak di backend. | Tetap menjadi satu-satunya API yang dipakai website dan Flutter. |
| Database saat pemeriksaan ini | Koneksi MySQL pada `127.0.0.1:3306` menolak koneksi read-only. Tidak ada query tulis yang dijalankan. | Rancangan skema di bawah berlandaskan migration/model yang ada, bukan inspeksi data live pada 20 November 2026. |

## 3. Hasil riset sumber eksternal

Hasil berikut memisahkan lokasi evakuasi/posko dari data risiko, fasilitas umum, dan batas administratif. Keberadaan endpoint bukan persetujuan otomatis untuk sinkronisasi produksi.

| Penyedia / bukti | Bentuk & cakupan | Informasi yang terbukti tersedia | Kelayakan | Batasan / keputusan |
| --- | --- | --- | --- | --- |
| BNPB GIS Server — [Hosted services](https://gis.bnpb.go.id/server/rest/services/Hosted) dan [contoh layer pos pengungsian](https://gis.bnpb.go.id/server/rest/services/Hosted/Lokasi_Pengungsian/FeatureServer/0) | ArcGIS FeatureServer; layer titik; cakupan dan masa kejadian berbeda per layer. | Katalog memuat layer seperti `Lokasi_Pengungsian`, `Titik_Pos_Pengungsi`, dan `pos_pengungsi`. Contoh layer mendukung query GeoJSON/JSON dan geometri WGS84. | **Kandidat prioritas, per-layer dan per-persetujuan pemilik data.** | Tidak ditemukan bukti satu katalog nasional, stabil, dan khusus tempat evakuasi aktif. Nama layer Hosted dapat bersifat kejadian/proyek. Beberapa survey BNPB mengandung nama/nomor koordinator dan data pengungsi; adapter wajib melakukan minimisasi atribut dan tidak menyimpan PII tanpa dasar yang jelas. |
| BNPB GIS — [layer pendataan pengungsi](https://gis.bnpb.go.id/server/rest/services/Hosted/service_c9897071b20e44c4a5171e36959bc077/FeatureServer/0) | ArcGIS FeatureServer, titik, metadata menyebut WGS84 (EPSG:4326). | Nama pos, wilayah administratif, tipe/jenis pos, tanggal buka dan atribut pengungsian tersedia pada metadata layer. | **Kandidat posko kejadian, bukan katalog shelter permanen.** | Metadata menunjukkan kapabilitas editing dan atribut sensitif. Hanya endpoint query yang telah diverifikasi, dengan allowlist endpoint, peninjauan admin, pemotongan PII, serta jadwal sinkronisasi terbatas. |
| Portal Satu Data Indonesia — [organisasi BNPB](https://data.go.id/dataset?organization=badan-nasional-penanggulangan-bencana) dan [contoh dataset dampak](https://data.go.id/dataset/dataset/kompilasi-data-kejadian-dan-dampak-bencana-2025) | Katalog dataset/API CKAN; cakupan tergantung publisher. | Dataset BNPB yang ditemukan berisi statistik kejadian/dampak dan jumlah pengungsi, bukan bukti katalog titik evakuasi nasional. | **Discovery/metadata source.** | Dataset harus dievaluasi satu per satu: lisensi, resource URL, tanggal pembaruan, skema, dan koordinat. Angka pengungsi/tempat pengungsian tidak boleh diperlakukan sebagai titik lokasi. |
| BPBD / Satu Data pemerintah daerah | Dataset, peta visual, atau layanan lokal; tidak ada kontrak API nasional yang dapat dibuktikan dari riset ini. | Ketersediaan beragam per daerah. | **Sumber resmi paling relevan secara lokal, melalui adapter per daerah.** | Onboarding hanya setelah ada URL resmi, pemilik, lisensi/izin, skema, cakupan, frekuensi, dan kontak penanggung jawab. Tidak ada klaim bahwa semua BPBD memiliki API titik evakuasi. |
| InaRISK / BNPB — [tentang InaRISK](https://inarisk.bnpb.go.id/about), [metodologi](https://inarisk.bnpb.go.id/v4/metodologi), dan [FAQ GIS service](https://inarisk.bnpb.go.id/perb/faq.html) | Layer risiko/bahaya, kerentanan, kapasitas, IRBI dan batas administratif; nasional. | Risiko spasial dan indeks risiko, bukan daftar posko/shelter. | **Pendukung analisis konteks saja.** | Tidak boleh diubah menjadi sumber lokasi evakuasi. IRBI kabupaten/kota bukan risiko pada satu koordinat dan bukan validasi status sebuah shelter. |
| BIG / Ina-Geoportal — [panduan dan katalog geospasial](https://tanahair.indonesia.go.id/portal-web/bantuan) | Katalog dan data geospasial pemerintah; ketersediaan unduhan/akses berbeda per dataset. | Infrastruktur metadata serta data rujukan geospasial/batas administratif. | **Pendukung validasi wilayah dan kualitas geometri.** | Bukan bukti tersedia data titik shelter nasional. Lisensi dan pembatasan setiap dataset harus diperiksa saat onboarding. |
| OpenStreetMap — [tag shelter darurat](https://wiki.openstreetmap.org/wiki/Tag%3Aemergency%3Asocial_facility%3Dshelter), [tagging terkait](https://wiki.openstreetmap.org/wiki/Key%3Aemergency%3Asocial_facility), dan [lisensi ODbL](https://wiki.openstreetmap.org/wiki/Legal) | Data komunitas global; kandidat fasilitas/titik. | Tag seperti `emergency:social_facility=shelter` dan `evacuation_center=yes` dapat menunjukkan kandidat shelter. | **Kandidat tambahan, tidak otomatis resmi.** | Kelengkapan/ketepatan tidak seragam; wajib atribusi dan kepatuhan ODbL. Hasil tidak boleh langsung diterbitkan sebagai titik resmi; masukkan sebagai `pending_review`. |

### Kesimpulan riset

1. BNPB GIS menyediakan bukti paling kuat bahwa beberapa feature layer titik pengungsian/posko dapat di-query, tetapi belum membuktikan adanya satu endpoint nasional yang stabil dan bersih dari data sensitif.
2. Portal data pemerintah adalah jalur discovery yang baik, bukan kontrak shelter nasional siap pakai.
3. BPBD resmi perlu adapter terpisah per pemilik data.
4. InaRISK dan BIG dipakai untuk konteks risiko/batas administratif, bukan untuk menciptakan titik evakuasi.
5. OSM hanya menghasilkan kandidat yang wajib diperiksa manusia.

## 4. Arsitektur yang diusulkan

```mermaid
flowchart LR
    provider["BNPB, BPBD, SDI, OSM kandidat"] --> adapter["Laravel provider adapter"]
    csv["CSV Padang / impor manual"] --> importer["Laravel import validator"]
    admin["Admin SIGAP"] --> review["Review dan keputusan admin"]
    adapter --> staging["Snapshot dan normalisasi sumber"]
    importer --> staging
    staging --> dedupe["Deduplikasi kandidat"]
    dedupe --> review
    review -->|"verified dan operasional"| operational["evacuation_posts + metadata"]
    review -->|"pending / rejected / inactive"| registry["Registry provenance dan review"]
    operational --> api["Laravel API lokasi evakuasi"]
    api --> web["Laravel Blade"]
    api --> mobile["Flutter"]
```

Alur penting:

1. Adapter atau importer menerima data ke **staging/registry internal**, tidak langsung ke `evacuation_posts` publik.
2. Normalisasi mengubah koordinat menjadi WGS84, membersihkan nama/alamat, dan menyimpan external ID serta waktu sinkronisasi.
3. Deduplikasi hanya mengusulkan kandidat duplikasi lintas sumber; ia tidak boleh menggabungkan record otomatis.
4. Admin memverifikasi, menolak, atau menonaktifkan. Hanya record verified dan operasional aktif yang hadir pada API publik.
5. API publik mengembalikan data cache operasional terakhir yang disetujui. Ia menampilkan waktu sinkronisasi/status stale secara jujur bila diperlukan.

## 5. Rancangan struktur database dan relasi

Tidak ada migration dibuat dalam tahap ini. Rancangan additive berikut menjadi dasar tahap implementasi berikutnya.

| Entitas yang diusulkan | Tujuan / atribut kunci | Relasi dan aturan |
| --- | --- | --- |
| `external_data_sources` | Registry provider: `slug`, nama, tipe (`bnpb_gis`, `bpbd_dataset`, `sdi_catalog`, `osm_candidate`, `csv`), base URL, lisensi/ketentuan, pemilik, aktif, konfigurasi non-rahasia. | Satu sumber memiliki banyak snapshot dan external reference. Rahasia autentikasi tetap berada di environment/configuration, bukan tabel. |
| `external_data_sync_runs` | Audit sinkronisasi: source, mulai/selesai, `success`/`failed`/`partial`, jumlah dibaca/ditolak/diusulkan, HTTP/status error yang disanitasi, `last_successful_sync_at`. | Tidak menyimpan payload atau PII mentah sebagai log aplikasi. Mendukung indikator stale tanpa menghapus cache. |
| `external_evacuation_records` | Staging record ternormalisasi: source, `external_record_id`, checksum konten, nama/alamat/koordinat, payload terpilih yang sudah diminimalkan, observasi sumber, status review. | Unique `(external_data_source_id, external_record_id)`. Satu record dapat ditautkan ke satu `evacuation_post` setelah disetujui; satu post dapat memiliki beberapa reference dari sumber berbeda. |
| `evacuation_post_external_references` | Provenance yang melekat ke post: post, source, external record, first/last seen, hash, field ownership, status referensi. | Unique `(external_data_source_id, external_record_id)`; tidak overwrite field admin-protected. |
| `evacuation_post_reviews` | Keputusan admin: `pending_review`, `verified`, `rejected`, `inactive`, reviewer, waktu, alasan, perubahan yang disetujui. | Riwayat append-only. `verified` adalah kelayakan data; `evacuation_posts.status` tetap status operasional. |
| `evacuation_post_import_rows` | Khusus CSV: batch, filename, checksum file, `location_code`, nomor baris, status, error, reference ke staging record. | Unique `(file_checksum, location_code)` untuk idempotensi. Menyimpan rute, metode digitasi, galat, dan catatan review tanpa memaksa semua ke kolom post operasional. |

### Perlindungan data yang sudah diverifikasi admin

- Setiap field yang diverifikasi admin memiliki ownership `admin_locked` atau catatan keputusan review.
- Sinkronisasi eksternal hanya memperbarui data staging/reference; perubahan yang bertabrakan menjadi review baru.
- Tidak ada sync yang boleh menurunkan status `verified` ke `pending_review`, mengubah kontak, koordinat, kapasitas, atau status operasional tanpa persetujuan admin.
- `rejected` menyimpan alasan dan referensi sumber agar record sama tidak berulang sebagai entri baru.

### Status yang disarankan

| Status verifikasi | Makna | Boleh muncul sebagai tujuan publik |
| --- | --- | --- |
| `pending_review` | Masuk dari sumber/import, belum dikonfirmasi. | Tidak. |
| `verified` | Identitas, lokasi, sumber, dan kelayakan telah disetujui admin. | Ya, jika status operasional juga `active`. |
| `rejected` | Kandidat salah, duplikat, atau tidak dapat dibuktikan. | Tidak. |
| `inactive` | Pernah sah namun tidak tersedia/tidak berlaku sementara atau permanen. | Tidak sebagai tujuan tersedia. |

Status di atas tidak mengganti `status` operasional yang sudah ada (`active`/`inactive`); keduanya harus dipertahankan sebagai dua dimensi terpisah.

## 6. Rancangan sinkronisasi, deduplikasi, dan review

### Kontrak adapter

Setiap adapter menjalankan pola yang sama:

1. Ambil metadata/record dengan timeout, retry terbatas, User-Agent, pagination, dan batas ukuran respons.
2. Validasi source allowlist, lisensi/ketentuan, CRS, koordinat Indonesia, external ID, dan tanggal observasi.
3. Normalisasi ke format kandidat SIGAP tanpa mengubah post publik.
4. Buat/upsert reference sumber berdasarkan `(source, external_record_id)` serta snapshot yang sudah diminimalkan.
5. Tandai perubahan material sebagai `pending_review`; simpan hasil sinkronisasi terakhir yang sukses.
6. Saat gagal, pertahankan post yang telah published; catat kegagalan, tampilkan umur data, dan jangan menghapus record karena satu kegagalan jaringan.

### Deduplikasi lintas sumber

Urutan aman:

1. **Deterministik:** external ID dari penyedia yang sama.
2. **Kandidat:** nama ternormalisasi + alamat/wilayah sama, atau jarak koordinat dalam ambang yang dapat dikonfigurasi.
3. **Keputusan manusia:** kandidat lintas sumber tidak boleh auto-merge. Admin memilih tautkan ke post yang ada, buat post baru, atau tolak.

Ambang jarak hanya sinyal deduplikasi, bukan bukti lokasi identik. Titik bidang/lahan luas dan koordinat digitalisasi awal Padang tidak boleh digabung otomatis.

### CSV Padang

Kedua file dipertahankan:

- `docs/EVACUATION_PADANG_PDF_DRAFT.csv`
- `docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv`

Rancangan importer menggabungkan tepat 12 pasangan `TEA` melalui `location_code`, lalu menyimpan provenance berikut di registry impor: kode lokasi, rute evakuasi, dokumen/halaman, status verifikasi, metode digitasi, galat koordinat, dan catatan review.

- `historical_planning_data_unverified` dan `digitized_unverified` harus menghasilkan `pending_review`, bukan post aktif.
- Kapasitas tetap diberi label rekomendasi perencanaan; tidak dipindahkan sebagai kapasitas operasional sampai diverifikasi.
- `location_code` TEA bukan kode administrasi.
- Import idempotent memakai checksum file + `location_code`; impor ulang file identik memperbarui registry/batch audit, bukan membuat post atau reference kedua.

## 7. Rancangan API bersama Laravel Blade dan Flutter

Tidak ada endpoint baru dibuat pada tahap rancangan. Kontrak implementasi yang direkomendasikan:

| API | Konsumen | Perilaku |
| --- | --- | --- |
| `GET /api/v1/evacuation-posts/nearby` yang sudah ada | Blade dan Flutter | Tetap hanya mengembalikan post `verified` dan operasional aktif; sertakan sumber, waktu sumber/sinkronisasi, serta label status tanpa menyatakan jarak Haversine sebagai rute jalan. |
| `GET /api/v1/evacuation-posts/{post}` | Blade dan Flutter | Detail publik: alamat, fasilitas, kapasitas hanya jika tersedia/terverifikasi, sumber, status, serta tindakan navigasi eksternal. |
| Admin source registry/sync/review API (baru, internal) | Dashboard admin | Mengelola provider, meminta sync manual, melihat kandidat dan error tersanitasi, mengubah keputusan review. Tidak terekspos pada aplikasi masyarakat. |
| Admin CSV preview/import API atau command (baru, internal) | Dashboard admin/CLI terotorisasi | Preview validasi dan dedupe sebelum commit. Tidak mengaktifkan data otomatis. |

Endpoint publik tidak perlu mengetahui URL/token provider. Semua lokasi pengguna tetap dikirim hanya saat pengguna meminta analisis/pencarian; koordinat tidak disimpan otomatis.

## 8. Roadmap implementasi berurutan

| Tahap | Ketergantungan | Hasil yang ditargetkan |
| --- | --- | --- |
| 1. Foundation provenance | Persetujuan rancangan ini. | Migration additive untuk source, sync run, staging/reference, dan review; model/policy/test. Tidak ada provider aktif. |
| 2. Admin review | Tahap 1. | Dashboard kandidat, compare provenance, approve/reject/inactive, serta protection field admin. |
| 3. Adapter BNPB/BPBD terpilih | URL, owner, lisensi, dan atribut source disetujui. | Satu adapter read-only berallowlist dengan sync manual, snapshot, minimisasi PII, dan test HTTP fake. |
| 4. Cache/scheduling | Adapter berhasil dan observability tersedia. | Sync terjadwal dengan lock, retry, status stale, notifikasi admin kegagalan; post publik tidak hilang saat sumber gagal. |
| 5. CSV Padang preview/import | Tahap 1–2 dan persetujuan reviewer. | Import idempotent sebagai kandidat `pending_review`, bukan aktivasi otomatis. |
| 6. Klien web/Flutter | Kontrak public API stabil. | Tampilkan provenance/status/umur data yang sama melalui Laravel API; tanpa direct external fetch. |
| 7. E2E & governance | Semua tahap di atas. | Test adapter, admin policy, dedupe, stale cache, data kosong, dan smoke test Chrome/Android. |

## 9. Risiko, keterbatasan, dan dependensi

- **Katalog nasional belum terbukti:** layanan BNPB yang ditemukan adalah hosted layer beragam; tidak boleh diperlakukan sebagai feed nasional permanen tanpa persetujuan dan uji skema.
- **Privasi:** atribut koordinator/nomor telepon/pengungsi dari survey harus dibatasi; tampilkan kontak hanya jika berwenang dan layak dipublikasikan.
- **Lisensi dan ketentuan:** periksa setiap dataset pada waktu onboarding. OSM membutuhkan atribusi dan kepatuhan ODbL.
- **Keusangan:** lokasi posko berubah menurut kejadian. `last_seen_at`, `last_successful_sync_at`, dan status stale perlu terlihat untuk admin.
- **Kualitas koordinat:** kandidat CSV Padang masih digitasi visual. Ia tidak boleh menjadi navigasi operasional sampai terverifikasi.
- **Administrasi:** label nama tidak cukup; gunakan kode kabupaten/kota IRBI setelah resolusi dan review yang benar.
- **Ketahanan layanan:** adapter harus memiliki timeout, retry, lock, pagination, cache, dan error sanitization. Gagal fetch tidak boleh menghapus data approved.
- **Database:** migration kategori `evacuation_posts` masih blocker MySQL 3958 terpisah. Rancangan ini tidak bergantung pada penyelesaian kategori tersebut dan tidak mengusulkan tindakan destruktif.

## 10. File yang akan dibuat atau diubah saat implementasi

Daftar ini adalah rencana, bukan perubahan yang dilakukan saat ini.

| Area | File baru/diubah yang diperkirakan |
| --- | --- |
| Database | Migration additive untuk source, sync run, staging/reference, review, dan import batch/row; tidak mengubah migration historis. |
| Domain Laravel | Model `ExternalDataSource`, `ExternalDataSyncRun`, `ExternalEvacuationRecord`, `EvacuationPostExternalReference`, `EvacuationPostReview`, serta model import batch/row. |
| Services/jobs | Interface adapter provider, adapter BNPB/BPBD yang telah disetujui, normalizer, dedupe/review service, job sync dengan lock. |
| Admin | Controller, request validation, policy, route, Blade dashboard source/sync/review/import preview. |
| API/public clients | Resource/controller evacuation posts untuk provenance/status terbatas; service Flutter/parser/UI yang hanya memakai Laravel API. |
| Testing | Feature/unit test untuk policy, state, idempotensi, HTTP timeout/gagal, stale cache, manual approval, dan tidak adanya overwrite field admin. |

## Rekomendasi tahap implementasi pertama

Mulai dari **Tahap 1 — Foundation provenance dan review**, tanpa mengaktifkan provider otomatis dan tanpa mengimpor CSV Padang. Tahap ini membuat batas aman: semua sumber eksternal/CSV masuk sebagai kandidat yang dapat ditelusuri, hanya admin yang dapat menerbitkan, dan data yang sudah verified terlindungi dari overwrite. Setelah itu, pilih **satu** endpoint BNPB atau BPBD yang owner, lisensi, cakupan, serta atributnya telah disetujui untuk pilot adapter read-only.

