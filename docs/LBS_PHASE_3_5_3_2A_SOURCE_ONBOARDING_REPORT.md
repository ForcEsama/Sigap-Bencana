# Phase 3.5.3.2A — Evacuation Data Source Onboarding & Pilot Selection

**Tanggal pemeriksaan:** 21 November 2026 (Asia/Jakarta)  
**Jenis:** Validasi teknis/administratif read-only. Tidak ada feature data diimpor/ditulis, tidak ada provider diaktifkan, dan tidak ada source, database, konfigurasi, atau migration yang diubah.

## 1. Ringkasan dan keputusan

**Keputusan implementasi adapter provider pilot Padang: NO-GO.** Dari sumber eksternal yang diperiksa, belum ada yang memenuhi seluruh syarat pilot: endpoint produksi dapat dibaca dengan status HTTP terkonfirmasi, terdapat records Kota Padang yang terbukti, skema/koordinat dan stable identifier telah dipastikan, serta lisensi/izin penggunaan dapat diterima.

Hasil terpenting:

- BNPB GIS menyediakan REST service/layer yang metadata-nya terbaca. Namun layer yang diperiksa untuk `pos_pengungsi`, `Lokasi_Pengungsian` (Gunung Ruang), dan `Titik_Pos_Pengungsi` tidak mencakup Padang. Service `titik_pengungsian_sumatera` punya full extent yang mencakup sebagian Sumatera Barat secara geografis, tetapi tidak ada bukti feature di dalam Kota Padang, schema layer lengkap, jumlah feature, freshness, atau izin penggunaan.
- Portal Satu Data memuat dataset PU “Master Data Aset Infrastruktur - Tempat Evakuasi Sementara” dan URL resource GeoJSON dapat diidentifikasi. Namun tool web tidak dapat menampilkan payload `application/geo+json`, sehingga status HTTP, isi/schema, jumlah, CRS, dan cakupan Padang belum dapat diverifikasi. Portal mirror yang dapat dibaca menyatakan license **License Not Specified**. Link aplikasi SIGI PU yang dipublikasikan saat ini merespons 404 di browser.
- Dua CSV Padang tetap sumber dokumen perencanaan yang relevan untuk jalur review, tetapi koordinatnya masih digitasi awal belum terverifikasi dan angka kapasitas adalah rekomendasi perencanaan. Keduanya tidak layak menjadi feed operasional/publik otomatis.
- Tidak ada sumber eksternal yang dapat disetujui untuk adapter pilot sekarang. Lanjut implementasi provider hanya setelah owner/izin, record Padang, endpoint dan schema dikonfirmasi. Pipeline generik tanpa provider bisa dirancang terpisah, tetapi jangan mengaktifkan fetch.

Tidak dilakukan pengambilan payload feature/GeoJSON ke repository, database, atau penyimpanan lain. Periksaan berasal dari halaman metadata REST/katalog dan respons browser untuk viewer PU; jumlah record dari layer tidak berhasil diperoleh.

## 2. Metode dan batas bukti

- Referensi repository: `docs/LBS_PHASE_3_5_3_1_EVACUATION_DATA_READINESS_AUDIT.md` dan `docs/EVACUATION_HYBRID_DATA_ARCHITECTURE.md`.
- Memeriksa halaman katalog dan metadata layer BNPB REST, halaman katalog dataset PU, dan URL aplikasi geospasial PU.
- Tidak mengirim query yang mengembalikan features/atribut record. Percobaan membuka operasi count-only melalui web reader tidak berhasil; karena itu angka record tidak dilaporkan.
- Web reader tidak memperlihatkan kode status numerik untuk halaman REST yang berhasil dirender. URL yang dapat dirender berarti halaman metadata dapat diakses, tetapi **bukan bukti HTTP status code tertentu**. Untuk resource GeoJSON, web reader gagal memproses content type `application/geo+json`; status HTTP tidak teramati.
- Aplikasi geospasial PU dibuka langsung di browser dan menampilkan **404**.
- Tidak menguji kredensial, query layer dengan data sensitif, ataupun memakai backend aplikasi untuk fetch.
- Tidak menyimpulkan cakupan data dari nama layanan saja. Spatial extent hanya bukti geometri extent service; bukan bukti record pada Kota Padang.

## 3. Validasi layer BNPB GIS

Direktori Hosted REST publik dapat dibuka dan memuat kandidat bernama `pos_pengungsi`, `Lokasi_Pengungsian`, `Titik_Pos_Pengungsi`, dan `titik_pengungsian_sumatera`. Direktori ini juga memuat banyak layer bencana/kejadian lain; layer bernama “pengungsian” tidak otomatis menjadi daftar shelter permanen.

| Layer/service | URL yang diperiksa | Metadata dan cakupan | Field / stable ID | Jumlah/status HTTP / freshness / ketentuan | Penilaian untuk Padang |
|---|---|---|---|---|---|
| `Hosted/pos_pengungsi`, layer 0 | [FeatureServer](https://gis.bnpb.go.id/server/rest/services/Hosted/pos_pengungsi/FeatureServer/0) | Feature Layer point; query JSON/GeoJSON tercantum pada metadata. Spatial reference 102100/3857. Extent sekitar 127.5° BT dan 1.5° LU setelah interpretasi Web Mercator, bukan Padang. `MaxRecordCount=2000` bukan total record. | Fields yang tersedia: `fid` (OID), `pos_pengun`, `tipe_pos_p`, `asal_pengu`, `latitude`, `longitude`. `fid` adalah OID pada layer; metadata tidak menjamin ID tahan terhadap republish. Tidak ada field alamat kab/kota, kapasitas atau fasilitas pada field list ini. | Halaman metadata dapat dibuka, tetapi kode HTTP numerik dan count tidak terekspos. Tidak ada last-updated yang terbaca. Lisensi/copyright text kosong pada metadata layer. | **Tidak layak untuk pilot Padang**: extent jauh dari Padang; data coordinate completeness dan feature freshness tidak diperiksa. Field asal pengungsi tidak dibutuhkan katalog publik dan harus dibuang. [Metadata layer](https://gis.bnpb.go.id/server/rest/services/Hosted/pos_pengungsi/FeatureServer/0) |
| `Hosted/Lokasi_Pengungsian`, layer 0 | [FeatureServer](https://gis.bnpb.go.id/server/rest/services/Hosted/Lokasi_Pengungsian/FeatureServer) | Service memuat layer `Titik Pengungsian Gn Ruang`, SRID 4326, decimal degrees. Full extent kira-kira 125.387–125.419 BT, 2.335–2.367 LU; spesifik sekitar Gunung Ruang, bukan Padang. Mendukung JSON query, max record response 2000. | Service-level halaman tidak menunjukkan skema field layer. Stable key tidak terkonfirmasi. | Service metadata dapat dibuka; kode status/count/freshness tidak tersedia. Lisensi/copyright tidak dinyatakan di metadata yang terbaca. | **Tunda/tolak untuk pilot Padang**: layer yang teridentifikasi eksplisit adalah titik pengungsian Gunung Ruang, bukan Kota Padang. [Metadata service](https://gis.bnpb.go.id/server/rest/services/Hosted/Lokasi_Pengungsian/FeatureServer) |
| `Hosted/Titik_Pos_Pengungsi`, layer 0 | [FeatureServer](https://gis.bnpb.go.id/server/rest/services/Hosted/Titik_Pos_Pengungsi/FeatureServer) | Service memuat layer `Titik Pos Pengungsi`, SRID 4326. Full extent kira-kira 107.011–107.151 BT, 6.897–6.751 LS, berada sekitar Bandung/Jawa Barat, bukan Padang. JSON dan max response 2000 tercantum. | Field layer dan stable ID tidak berhasil diverifikasi. Jangan menganggap ada alamat, capacity, facilities, atau district. | Metadata service dapat dibuka; tidak ada count, update time, atau license/copyright yang terbaca. Kode HTTP numerik tidak diekspos. | **Tidak layak untuk pilot Padang** karena cakupan service yang tampak berada di Bandung. [Metadata service](https://gis.bnpb.go.id/server/rest/services/Hosted/Titik_Pos_Pengungsi/FeatureServer) |
| `Hosted/titik_pengungsian_sumatera`, layer 15 | [FeatureServer](https://gis.bnpb.go.id/server/rest/services/Hosted/titik_pengungsian_sumatera/FeatureServer) | Service menamai layer 15 `titik_pengungsian_sumatera`, SRID 4326. Full extent 95.34–100.65 BT dan -0.95–5.86 LS. Extent besar ini membentang di sebagian Sumatera Barat dan secara bbox menyentuh/beririsan dengan area Padang, namun tidak membuktikan feature berada di Kota Padang. | Layer detail tidak berhasil dimuat; field list, stable ID, validitas individual coordinates, dan atribut pribadi tidak diketahui. | Service metadata tersedia; count, tanggal update, lisensi, dan HTTP numeric status belum terverifikasi. | **Kandidat alternatif untuk investigasi lanjutan, bukan pilot approved.** Perlu metadata layer/feature count dan cek point-in-Padang yang aman, izin penggunaan tertulis/term, dan review PII sebelum disetujui. [Metadata service](https://gis.bnpb.go.id/server/rest/services/Hosted/titik_pengungsian_sumatera/FeatureServer) |

### Hasil kualitas dan keamanan BNPB

Tidak ada feature rows yang diambil, jadi angka koordinat kosong/invalid, duplikasi, record di luar Indonesia, atau nilai nama yang tidak konsisten **tidak dapat dihitung**. Spatial extent service di atas adalah metadata, bukan pemeriksaan geometri setiap record. Field `asal_pengu` pada `pos_pengungsi` dan kemungkinan field dalam layer survey dapat mengandung informasi orang/pengungsi; jangan simpan atau tayangkan. Hanya atribut minimum lokasi publik yang eksplisit diizinkan, bukan nama/telepon koordinator, asal pengungsi, jumlah individu, atau atribut kontak personal.

## 4. Validasi Kementerian Pekerjaan Umum

### Dataset dan endpoint

- Portal Satu Data menampilkan dataset **Master Data Aset Infrastruktur - Tempat Evakuasi Sementara**, publisher Ditjen Cipta Karya, release date 2021-05-29, modified 2024-07-17 pada katalog Open Data PU yang terindeks. Dataset page mirror menulis **License Not Specified**, dan mencatat hak cipta Kementerian PU. [Katalog Open Data PU](https://portaldata.demoserver.id/dataset/master-data-aset-infrastruktur-tempat-evakuasi-sementara)
- Satu Data staging mengidentifikasi nama resource “Data dan Sebaran Tempat Evakuasi Sementara” sebagai GeoJSON dan melaporkan URL resource aktif saat diperiksa portal pada 14-11-2026, tetapi halaman portal staging bukan bukti bahwa endpoint masih aktif sekarang. [Metadata Satu Data staging](https://fe-staging.data.go.id/dataset/dataset/master-data-aset-infrastruktur-tempat-evakuasi-sementara)
- URL GeoJSON yang muncul saat membuka resource:
  [ast_tempatevakuasisementara_fulltable.geojson](https://data.pu.go.id/sites/default/files/geojson/ast_tempatevakuasisementara_fulltable.geojson)
- Web reader gagal memproses respons bertipe `application/geo+json`. Ini membuktikan reader menerima indikasi content type tersebut, tetapi tidak memberi status HTTP numerik dan tidak membuka schema/feature count. Tidak ada feature payload yang disimpan.
- Link aplikasi geospasial yang diberikan portal: `https://sigi.pu.go.id/ast/index.html?layer=ast_tempatevakuasisementara_fulltable`; saat diuji langsung di browser hasilnya **HTTP 404**.
- Viewer/calon dataset tidak menyediakan bukti dari sesi ini mengenai apakah layer mencakup Kota Padang. Nama “Master Data” atau “Tempat Evakuasi Sementara” tidak cukup untuk menyimpulkan coverage nasional.
- Informasi atribut, point geometry, koordinat, CRS, stable ID, kapasitas, fasilitas, dan waktu observasi pada feature **belum diverifikasi**. Metadata dataset tidak mengungkap field list. Frequency selain tanggal modified katalog tidak diketahui.
- Lisensi tercatat tidak ditentukan; status “public/open” katalog tidak sama dengan izin reuse yang jelas. **Jangan onboard atau fetch rutin sebelum lisensi/terms diklarifikasi dengan Ditjen Cipta Karya/walidata.**

**Penilaian:** dataset PU adalah **sumber pemerintah paling menjanjikan untuk investigasi pilot**, tetapi **NO-GO untuk adapter pilot saat ini**: HTTP status actual/payload schema dan record Padang belum dibuktikan, aplikasi geospasial 404, license unspecified, serta stable ID/coordinate quality tidak diketahui.

## 5. Perbandingan dan pemilihan pilot

| Kandidat | Endpoint/format | Mencakup Kota Padang? | Koordinat/schema | ID dan kualitas | Izin/atribusi | Keputusan |
|---|---|---|---|---|---|---|
| BNPB `pos_pengungsi` | ArcGIS REST JSON/GeoJSON metadata | **Tidak**, extent sekitar 127.5 BT, 1.5 LU | Point layer; field lat/long; CRS geometry 3857 | OID tersedia, durability lintas publish tidak dijamin; feature quality/count tak diperiksa | Tidak ada license/copyright yang dinyatakan | Tolak untuk pilot Padang |
| BNPB `Lokasi_Pengungsian` | ArcGIS FeatureServer JSON | **Tidak**, layer bernama titik pengungsian Gunung Ruang | SRID 4326; field layer tidak didapat | Count/stable id tidak diketahui | Terms tidak ditemukan | Tolak untuk pilot Padang; kontekstual untuk event Ruang saja |
| BNPB `Titik_Pos_Pengungsi` | ArcGIS FeatureServer JSON | **Tidak**, extent sekitar Bandung | SRID 4326; field layer tidak didapat | Count/stable id tidak diketahui | Terms tidak ditemukan | Tolak untuk pilot Padang |
| BNPB `titik_pengungsian_sumatera` | ArcGIS FeatureServer, layer ID 15 | **Belum terbukti**; extent beririsan secara kasar tetapi feature di dalam Padang belum dipastikan | SRID 4326; schema/detail layer gagal dibuka | Count dan stable ID belum diketahui | Terms tidak ditemukan | Alternatif untuk investigasi terarah, belum boleh adapter |
| PU master data TEA | GeoJSON endpoint teridentifikasi; web reader tidak memparse payload | **Belum diketahui** | Tidak diketahui | Tidak diketahui | License Not Specified | Kandidat utama untuk dimintakan klarifikasi/validasi lebih lanjut; NO-GO fetch |
| CSV Padang lokal | CSV 2 file, 12 kode berpasangan | Berdasarkan sumber dokumen Kota Padang | Draft coordinate blank; preliminary coordinate digitasi visual | `location_code` unik per file, tetapi merupakan kode lokasi TEA, bukan ID administrasi; sumber dokumen dan page tercatat | Penggunaan internal berdasar dokumen yang sudah digunakan project; jangan melampaui hak dokumen sumber | Boleh jadi input candidate admin setelah pemeriksaan koordinat dan provenance, tidak menjadi lokasi operasional langsung |

**Sumber utama provider pilot:** belum ada (NO-GO).  
**Prioritas untuk ditindaklanjuti:** minta klarifikasi/izin dan schema resource PU; bersamaan, lakukan investigasi metadata terarah terhadap layer BNPB Sumatera tanpa mengambil atribut sensitif.  
**Alternatif lokal yang sudah tersedia:** CSV Padang sebagai data kandidat perencanaan untuk review manusia; bukan pengganti data operationally verified.  
**Ditolak untuk Padang:** layer BNPB Gn Ruang, Bandung, dan `pos_pengungsi` yang extent-nya jauh dari Padang.

## 6. Field allowlist dan minimisasi data

Allowlist kandidat umum (field masuk hanya bila tersedia, relevan, dan syarat sumber mengizinkan):

- `provider_record_id`: ID stabil sumber yang dikonfirmasi; simpan sebagai external ID.
- `name`: nama fasilitas/pos yang memang merupakan nama lokasi, bukan nama orang.
- `facility_type`: klasifikasi lokasi bila eksplisit.
- `address`: alamat fasilitas publik bila disediakan.
- `province_name`, `regency_city_name`, `district_name`: hanya label administratif fasilitas; validasi terhadap referensi lokal.
- `latitude`, `longitude`, `source_crs`: koordinat publik dan CRS asli; normalisasi ke WGS84 dengan menyimpan provenance transformasi.
- `description`: deskripsi layanan lokasi yang non-personal dan disetujui.
- `capacity`, `facilities`, `operational_status`: **hanya** jika provider secara eksplisit menyediakannya untuk lokasi tersebut, definisi/updated-at ada, dan nilainya ditinjau admin.
- `source_url`, `source_record_id`, `source_observed_at`, `attribution`, `license`, `ingested_at`, content fingerprint.
- `source_dataset_scope` atau disaster/event identifier untuk membedakan shelter permanen dari posko tanggap darurat.

Jangan ingest/publish nama atau nomor telepon pribadi koordinator, identitas/asal pengungsi, jumlah perorangan, kontak personal, foto/attachment yang berpotensi mengidentifikasi orang, atau atribut bebas yang belum ditinjau. Kontak fasilitas hanya dapat diproses jika berupa kontak institusi yang secara eksplisit dipublikasikan untuk umum dan dasar/izin penyimpanannya telah dicek. Field yang tidak tersedia tidak dibuat-buat atau diisi null dengan narasi seolah telah diverifikasi.

## 7. Rekomendasi CSV Padang

Pembacaan file lokal (tanpa perubahan):

| File | Rows | Koordinat | Keterangan |
|---|---:|---|---|
| `docs/EVACUATION_PADANG_PDF_DRAFT.csv` | 12 | Kosong pada 12 baris | Dokumen mengidentifikasi TEA, rute, kapasitas rekomendasi, dokumen dan halaman. Semua status `historical_planning_data_unverified`. |
| `docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv` | 12 | Terisi 12 baris | Semua berstatus `digitized_unverified`; metode digitasi visual, error/residual belum dihitung, dan perlu manual review. |

File memiliki 12 `location_code` unik dan kode yang berpasangan; keduanya **layak sebagai sumber kandidat tambahan untuk admin review**, bukan langsung sebagai operational posts. Rekomendasi bila diimplementasikan kelak:

- source type CSV/dokumen, provenance mengacu pada nama dokumen, halaman, kode lokasi dan checksum berkas;
- satukan lewat `location_code`, bukan fuzzy name atau kode administrasi;
- pertahankan input koordinat sebagai calon koordinat beserta metode `manual_visual_digitization_from_geographic_graticule`, akurasi null/unknown, `needs_manual_review`;
- jangan memindahkan angka capacity planning ke `evacuation_posts.capacity` sebelum verifikasi fisik/sumber;
- record masuk EER `pending_review`; tidak dibuat post, status active, atau public marker sebelum approval dan aktivasi terpisah;
- impor berulang gunakan checksum file + kode lokasi untuk idempotency, simpan perubahan versi/audit, dan tidak menimpa post verified.

## 8. Rancangan manifest onboarding

Tabel `external_data_sources` saat ini menyediakan `slug`, `name`, `source_type`, `provider_name`, `base_url`, `attribution`, `license_name`, `owner_name`, `is_active`, dan `config`. Tidak perlu kolom/migration tambahan untuk manifest pilot dasar. Isi aktual **jangan dibuat/diaktifkan dalam audit ini**.

Manifest calon PU (belum disetujui):

| Atribut manifest | Rekomendasi sementara |
|---|---|
| source slug | `pu-tea-infrastructure` (usulan saja, belum dibuat) |
| source name | Master Data Aset Infrastruktur - Tempat Evakuasi Sementara |
| provider / owner | Ditjen Cipta Karya, Kementerian Pekerjaan Umum (berdasarkan metadata katalog) |
| endpoint | `https://data.pu.go.id/sites/default/files/geojson/ast_tempatevakuasisementara_fulltable.geojson` (dapat diidentifikasi; belum diverifikasi status/payload pada klien kompatibel) |
| format | GeoJSON |
| attribution | Minta teks atribusi resmi owner; jangan mengarang |
| license/terms | **Belum dinyatakan** di metadata yang diperiksa; blok onboarding sampai klarifikasi |
| coverage | Belum diverifikasi; jangan set “nasional” dari nama dataset |
| CRS | GeoJSON sesuai RFC biasanya WGS84, tetapi source payload belum diperiksa; **jangan asumsi** |
| stable external ID | Belum diketahui; identifikasi properti ID dari schema/pemilik. Jika tak stabil, jangan aktifkan sync upsert |
| field mapping / allowlist | Baru ditetapkan setelah schema tersedia; pakai allowlist Bagian 6 |
| deduplikasi | Unique source + stable provider ID; kandidat lintas sumber hanya ditandai untuk keputusan manusia |
| kebijakan update | Manual sync terbatas setelah izin; perubahan material menjadi candidate revision; tak mengubah verified post |
| batas request/timeout | Usulan awal: satu request, connect timeout 5 detik, total 20 detik, response cap 25 MB; paging/batching mengikuti dokumentasi provider. Nilai ini harus diuji pada implementasi dan bukan komitmen provider |
| kegagalan provider | Catat error tersanitasi/last successful fetch; pertahankan candidate dan approved post; jangan auto-delete/inactivate |

Manifest kandidat BNPB `titik_pengungsian_sumatera` memiliki status sama-sama **belum disetujui**. Base URL boleh disimpan nanti hanya setelah layer id 15 schema/extent/count Padang/ID/staleness/terms diverifikasi. `source_type` yang tersedia adalah string, sehingga tidak memerlukan migration; gunakan nilai konsisten yang sudah ditetapkan di kode onboarding.

## 9. Rancangan pipeline pilot (tahap berikutnya, belum diimplementasikan)

1. **Provider onboarding gate:** admin/owner setujui endpoint, scope Padang, lisensi, atribusi, stable ID, payload field allowlist, dan frequency. Jika salah satu critical item belum diketahui, fetch dinonaktifkan.
2. **Fetch read-only:** allowlist hostname/path persis; HTTPS; method GET; timeout, redirect policy, size cap, User-Agent/contact project; tidak menerima URL bebas dari UI agar tidak membuka SSRF.
3. **Validate response:** status 2xx, content type JSON/GeoJSON yang diizinkan, JSON parse, response/schema version, CRS, layer/collection scope, stable ID unik, coordinate ranges Indonesia/Padang, geometry point bila diperlukan.
4. **Minimize + normalize:** hanya field allowlist; tolak/strip PII sebelum menulis payload; ubah koordinat ke WGS84 dan rekam CRS/transformasi; validasi empty/null/outside Indonesia serta admin area.
5. **Deduplicate:** kunci deterministik `source_id + provider_record_id`; uniqueness database dan transaksi. Similarity nama/jarak hanya memberi warning untuk review manual, bukan auto merge.
6. **Persist candidate only:** buat/update EER `pending_review`, source reference, source timestamp, normalized payload minimised, attribution, observed checksum; jangan set `evacuation_post_id`, `reviewed_by`, atau `verified`.
7. **Change handling:** unchanged fingerprint menjadi idempotent no-op/last_seen update; material change tidak overwrite approved post, membuat revision/review candidate; provider failure tidak mengubah candidate/post atau menafsirkan missing feed sebagai deleted.
8. **Admin review:** tampilkan side-by-side source/provenance, koordinat/CRS, quality flags, potential duplicate, license/attribution, serta event/permanent classification; approval memakai workflow yang sudah ada.
9. **Operational activation:** create approval tetap inactive; admin operasional mengubah status terpisah dengan audit.
10. **Test sebelum real endpoint:** mock HTTP responses, pagination, timeout, 4xx/5xx, malformed schema, PII exclusion, CRS transform, outside-Indonesia/Padang, duplicate ID, concurrent retry, no-overwrite verified, dan preservation on outage. Pertahankan one backend Laravel untuk web/Flutter.

Struktur saat ini `external_evacuation_records` menyimpan normalized candidate/provenance dan review; `external_data_sources` menyimpan registry. Tabel `external_data_sync_runs` dan import batch tidak ada dalam schema aktual. Jika audit trail sync per-run dibutuhkan untuk produksi, rancang tahap schema terpisah sebelum implementasi; jangan menganggap tabel tersebut sudah tersedia atau menambah migration di Phase 3.5.3.2A.

## 10. Risiko dan pekerjaan tersisa

- Konfirmasi dari owner PU tentang lisensi/reuse, pemilik data, freshness dan definisi apakah objek permanen/temporer/operasi.
- Konfirmasi HTTP status aktual endpoint GeoJSON dengan klien yang mendukung MIME `application/geo+json`; cek schema tanpa menyebarkan PII.
- Uji spatial coverage secara point-level di Kota Padang; dataset extent bukan coverage proof.
- Minta layer 15 BNPB agar dapat diinspeksi: layer metadata, row count-only, fields, edit/update dates, ID permanence, privacy and terms.
- Untuk BNPB lainnya, minta izin/terms dan update cadence yang jelas; metadata copyright kosong tidak berarti lisensi open.
- Verifikasi jumlah coordinate null/out-of-range, duplicate IDs, duplicate normalized locations, dan geometry CRS setelah source dan privacy scope disetujui.
- Tetapkan kontak/atribusi yang benar dan dokumentasikan provenance.
- Public-gate dan admin-review workflow tidak berubah. Tidak ada data kandidat/public yang dibuat.
- Tidak dilakukan browser smoke test aplikasi SIGAP/Flutter; bukan scope audit ini.

## 11. File/sumber yang diperiksa

**Repository (read-only):**

- `docs/LBS_PHASE_3_5_3_1_EVACUATION_DATA_READINESS_AUDIT.md`
- `docs/EVACUATION_HYBRID_DATA_ARCHITECTURE.md`
- `database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php`
- `app/Models/ExternalDataSource.php`
- `app/Models/ExternalEvacuationRecord.php`
- `docs/EVACUATION_PADANG_PDF_DRAFT.csv`
- `docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv`

**Sumber web:**

- [BNPB Hosted REST catalog](https://gis.bnpb.go.id/server/rest/services/Hosted)
- [BNPB pos_pengungsi layer 0](https://gis.bnpb.go.id/server/rest/services/Hosted/pos_pengungsi/FeatureServer/0)
- [BNPB Lokasi_Pengungsian service](https://gis.bnpb.go.id/server/rest/services/Hosted/Lokasi_Pengungsian/FeatureServer)
- [BNPB Titik_Pos_Pengungsi service](https://gis.bnpb.go.id/server/rest/services/Hosted/Titik_Pos_Pengungsi/FeatureServer)
- [BNPB titik_pengungsian_sumatera service](https://gis.bnpb.go.id/server/rest/services/Hosted/titik_pengungsian_sumatera/FeatureServer)
- [Open Data PU dataset catalog](https://portaldata.demoserver.id/dataset/master-data-aset-infrastruktur-tempat-evakuasi-sementara)
- [Satu Data staging metadata](https://fe-staging.data.go.id/dataset/dataset/master-data-aset-infrastruktur-tempat-evakuasi-sementara)
- [PU GeoJSON resource](https://data.pu.go.id/sites/default/files/geojson/ast_tempatevakuasisementara_fulltable.geojson)
- [SIGI PU viewer](https://sigi.pu.go.id/ast/index.html?layer=ast_tempatevakuasisementara_fulltable)

## Kesimpulan akhir

**NO-GO untuk implementasi adapter provider pilot Padang sekarang.** BNPB hosted layers yang metadata lengkapnya terbaca tidak berisi cakupan Padang yang terbukti; layer Sumatera hanya memiliki extent yang beririsan, tanpa bukti record Padang/schema/ID/terms. Dataset PU memiliki URL GeoJSON dan metadata, tetapi license unspecified, browser web reader tidak mengekspos status/payload, dan viewer aplikasi 404. Tidak ada source eksternal yang lulus semua syarat.

CSV Padang dapat dipertimbangkan sebagai jalur kandidat internal tambahan dengan review manusia setelah verifikasi koordinat dan rekonsiliasi provenance. Sebelum provider adapter dibuat, selesaikan klarifikasi izin, schema/ID, freshness, dan point-level coverage Padang. Jangan mengaktifkan fetch atau public publication berdasarkan nama katalog/extent saja.

