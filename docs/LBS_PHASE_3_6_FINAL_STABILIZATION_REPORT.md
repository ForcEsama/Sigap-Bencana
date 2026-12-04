# Phase 3.6 — Final Stabilization & Data Integration Report

**Tanggal pemeriksaan:** 22 November 2026 (Asia/Jakarta)  
**Status akhir (diperbarui 22 November 2026):** **PASS WITH CONDITIONS** — BNPB national-layer preview mengambil 6 fitur pos pengungsi dan layer regional BNPB Sumatera mengambil 401 titik pengungsian dari tiga provinsi. Ini belum merupakan cakupan nasional. Kedua feed berstatus preview; tidak ada data yang ditulis ke database live dan tidak ada lokasi operasional baru.

## Ringkasan

Phase 3.6 dilanjutkan tanpa mengulang import. Pemeriksaan read-only mengonfirmasi 12 kandidat CSV Padang tersimpan di `external_evacuation_records` dan seluruhnya `pending_review`. Tidak ada post, review, atau operational event yang dihasilkan import. Checksum file aktual, payload, dan combined checksum database cocok. Nilai draft pada referensi sebelumnya mengandung typo; itu bukan mismatch pada file atau database.

Seluruh koordinat kandidat masih merupakan digitasi visual awal: 12/12 bertanda `needs_manual_review`, akurasinya tidak diukur, dan tidak ada evidence independen terlampir. Karena PDF peta sumber tidak tersedia di tree dokumentasi project dan koordinat tidak tercantum eksplisit dalam data, tidak ada koordinat yang dapat dinyatakan terverifikasi. Status tidak diubah.

Pemeriksaan host terbaru berhasil mengambil feature aktual dari layer BNPB `pos_pengungsi`, layer regional BNPB `titik_pengungsian_sumatera`, dan resource GeoJSON PU. Adapter/importer disiapkan untuk membuat kandidat pending-review, dengan deduplikasi, audit sync run, dan kebijakan tanpa overwrite. Feature aktual dihitung pada preview saja; tidak ada impor live atau perubahan status operasional.

Pada verifikasi stabilisasi terdahulu, Laravel dan Flutter lulus automated tests dan delapan file Dart dirapikan. Pada addendum BNPB terbaru, perubahan hanya menyentuh pipeline backend, test, dan laporan; tidak ada perubahan Blade/Flutter/schema atau write database live. Smoke test browser dan perangkat Android tidak dilakukan karena perubahan terbaru berfokus pada pipeline sumber data.

## 1. Kondisi database dan import Padang

Identitas koneksi yang diperiksa secara read-only:

- Database: `sigap_bencana`
- Host/port: `127.0.0.1:3306`
- Hostname: `DESKTOP-QLVHABN`
- MySQL: `8.4.3`

| Tabel | Jumlah saat verifikasi |
|---|---:|
| `external_data_sources` | 1 |
| `external_evacuation_records` | 12 |
| `evacuation_post_reviews` | 0 |
| `evacuation_posts` | 0 |
| `evacuation_post_metadata` | 0 |
| `evacuation_post_operational_events` | 0 |

Source `padang-tea-planning-csv` ada satu kali, bertipe `csv`, dan `is_active=0`. Source tetap nonaktif; tidak ada fetch provider. Importer tidak dijalankan ulang.

Semua 12 kandidat:

- berstatus `pending_review`;
- memiliki `submitted_by=NULL`;
- belum terhubung ke `evacuation_post_id` maupun `proposal_target_evacuation_post_id`;
- merupakan revision root versi 1 dalam grup masing-masing;
- belum memiliki review atau operational event.

Kode lokasi yang ditemukan tepat satu kali pada CSV draft, CSV koordinat, dan EER: `A1`, `A2`, `B1`, `B2`, `C1`, `D1`, `D2`, `E1`, `F1`, `G1`, `H1`, `I1`. Masing-masing CSV mempunyai 12 baris dan tidak memiliki kode duplikat.

## 2. Evaluasi 12 kandidat dan bukti koordinat

### Pemeriksaan konsistensi

- Nama, alamat, deskripsi: tersedia pada 12/12 kandidat.
- Pasangan latitude/longitude: lengkap pada 12/12.
- Koordinat unik: 12 pasangan berbeda.
- Nilai numerik berada di kisaran latitude `-1.0483000` sampai `-0.8040000` dan longitude `100.3230000` sampai `100.4333000`.
- Seluruhnya berada dalam bounding box Indonesia yang digunakan untuk pemeriksaan plausibilitas. Ini **bukan** bukti bahwa titik sesuai batas Kota Padang atau alamat lokasi.
- Semua payload menetapkan metode `manual_visual_digitization_from_geographic_graticule`, review status `needs_manual_review`, dan `accuracy_m=null`.
- Semua 12 payload menyatakan kapasitas sebagai rekomendasi perencanaan, bukan kapasitas operasional. Tabel `evacuation_posts` masih kosong; tidak ada kapasitas operasional dari CSV yang diterapkan.

| Kode | Status pemeriksaan koordinat | Kesimpulan lokasi |
|---|---|---|
| A1, A2, B1, B2 | `needs_manual_review` | Koordinat ada dan unik; belum ada bukti independen yang mengikat titik ke simbol/alamat tertentu. |
| C1, D1, D2, E1 | `needs_manual_review` | Koordinat ada dan unik; belum ada bukti independen yang mengikat titik ke simbol/alamat tertentu. |
| F1, G1, H1, I1 | `needs_manual_review` | Koordinat ada dan unik; beberapa catatan sumber menyebut titik representatif/lahan luas; tetap perlu pemeriksaan lapangan/peta. |

Provenance menunjuk dokumen `LAMP 2 - PETA JALUR EVAKUASI & TABEL IDENTIFIKASI KOTA PADANG.pdf` beserta referensi halaman per baris. File PDF tersebut tidak ditemukan di tree `docs/` project, dan payload mencatat koordinat tidak tercantum eksplisit serta residual/galat transformasi belum dihitung. Dengan bukti yang tersedia, kecocokan koordinat dengan nama dan alamat **belum dapat dinyatakan**. Keberadaan di bounding box dan konsistensi nama/kode bukan pengganti validasi.

Checksum file aktual:

- Draft: `fe155a10ff779b165024a5a541a38bbe98e15df9ce84aaef2b9270d23adc68dd`
- Coordinates: `d86678de7ffd37728567a4693ac497bbcc8bc262ef89af95528796dcf5617b55`
- Combined: `dd6b65da84bd836d76f8d593d1654fb56b0d77fab7a522ac3f4595acb1e059cc`

Hash draft aktual (64 karakter) yang dihitung dari file sama dengan nilai di payload. Coordinates dan combined juga cocok dengan payload/database. Hash draft pada prompt verifikasi sebelumnya kurang satu karakter; koreksi ini hanya memperbaiki referensi laporan dan tidak memerlukan perubahan file atau database.

### Kesiapan workflow review

Kandidat siap diperiksa admin sebagai kandidat pending. Workflow review tidak mensyaratkan source aktif untuk menampilkan/mencari kandidat; status sumber `is_active=0` mencegahnya berperan sebagai feed aktif, bukan alasan untuk mengubah status kandidat. Approval tetap tertahan sampai verifikasi koordinat yang sah beserta evidence reference dan attestation reviewer tersedia. Tidak ada verifikasi, approval, rejection, atau aktivasi yang dilakukan dalam laporan ini.

## 3. BNPB dan PU

### BNPB

Direktori REST BNPB mencantumkan service `titik_pengungsian_sumatera`. Item metadata yang tersedia memuat extent `95.34–100.65° BT` dan `-0.95–5.86°`, serta spatial reference WGS84, tetapi informasi extent bukan bukti bahwa feature berada di Kota Padang. Metadata yang terbaca tidak menyediakan field list layer, stable identifier yang dijamin, waktu pembaruan, lisensi, atau bukti feature Padang. Karena itu service belum layak untuk ingest kandidat Padang. [Item metadata BNPB](https://gis.bnpb.go.id/server/rest/services/Hosted/titik_pengungsian_sumatera/FeatureServer/info/iteminfo), [direktori service Hosted BNPB](https://gis.bnpb.go.id/server/rest/services/Hosted)

### Kementerian Pekerjaan Umum

Katalog staging Satu Data Indonesia mencantumkan dataset **Master Data Aset Infrastruktur - Tempat Evakuasi Sementara** dan resource GeoJSON “Data dan Sebaran Tempat Evakuasi Sementara”. Katalog menyebut URL resource aktif pada pemeriksaan portal tanggal 14 November 2026; pemeriksaan saat ini tidak berhasil membaca body GeoJSON untuk memvalidasi schema, feature count, CRS aktual, stable ID, cakupan Padang, freshness, atau field sensitif. Lisensi/ketentuan juga belum dapat dipastikan sebagai izin ingest yang dapat diterima. [Katalog dataset Satu Data (staging)](https://fe-staging.data.go.id/dataset/dataset/master-data-aset-infrastruktur-tempat-evakuasi-sementara), [URL GeoJSON PU yang terdaftar](https://data.pu.go.id/sites/default/files/geojson/ast_tempatevakuasisementara_fulltable.geojson)

**Status integrasi BNPB/PU: belum dibuat dan belum diaktifkan.** Tidak ada adapter, sinkronisasi, atau penulisan data eksternal. Blocker spesifik adalah bukti feature Padang, schema/ID stabil, freshness, izin penggunaan, dan penyaringan PII yang belum tersedia lengkap. Integrasi baru dapat dibuat setelah pemilik data atau metadata endpoint mengonfirmasi unsur tersebut.

## 4. Website, Flutter, public gate, dan UI admin

### Public availability

Source dan test yang ada mempertahankan gate `EvacuationPost::publiclyAvailable()`: post harus memiliki EER verified yang tertaut dan status operasional bukan `inactive`. `full` tetap termasuk perilaku publik yang berlaku. Endpoint daftar, nearby, directions, dan halaman web memakai gate yang sama; Flutter menggunakan API Laravel yang sama dan tidak mempublikasikan kandidat sendiri.

Automated feature tests lulus untuk kandidat pending/rejected/legacy yang tidak lolos gate, post inactive, status full, daftar/nearby/directions, serta fail-closed ketika schema provenance tidak tersedia. Saat ini tidak ada post operasional live, sehingga daftar publik semestinya kosong; tidak ada data kandidat planning yang dibuka ke publik.

### Admin review dan operasional

Implementasi admin website/API yang sudah tersedia mencakup antrean/detail kandidat, provenance/revision/review history, coordinate verification gate, keputusan review, inventaris termasuk `inactive`, serta layanan status/occupancy dan audit. Flutter memakai endpoint backend admin tersebut. Tidak ada aksi review atau perubahan operasional live dalam pemeriksaan ini.

### Sidebar dan header admin

Pemeriksaan source menemukan ikon menu `Wilayah Peringatan`, `Kelola Tempat Evakuasi`, dan `Review Kandidat Evakuasi` di shared sidebar; ikon fitur umum berada di shared component yang juga dipakai role masyarakat. Seluruh halaman dashboard operasional yang diperiksa memuat `operational-user-header`, termasuk bell notifikasi dan identitas/profil admin. Spacing/sidebar rules juga berada di shared component. Tidak ada source-level omission yang dapat diperbaiki dengan aman dari source saat ini, sehingga file Blade tidak diubah.

Namun visual browser smoke test **tidak terlaksana**: akses browser lokal dari Computer Use berhenti karena URL aktif Brave tidak dapat dipastikan oleh runtime, dan browser connector tidak tersedia pada sesi. Karena itu kehadiran markup bukan bukti bahwa glyph/icon font dan posisi header benar-benar terlihat di browser. Keluhan visual sidebar/header belum dapat dinyatakan lulus secara visual.

## 5. Pengujian aktual

### Laravel

- PHPUnit focused (`PadangTeaCsvCandidateImporterTest`, `EvacuationCandidateReviewTest`, `EvacuationPublicVerificationGateTest`): **36 passed, 317 assertions**.
- Full PHPUnit suite: **298 passed, 1,853 assertions**.
- `phpunit.xml` mengatur `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`; tidak ada config cache. Tes tidak menggunakan database live.
- Syntax lint importer, command, dan test: **lulus**.
- Laravel Pint pada tiga file PHP tersebut: **passed**.

Bootstrap awal gagal di proses sandbox karena `is_readable()` mengembalikan false untuk file project, meskipun file ada dan `fopen()` berhasil. PHP CLI host Laragon 8.3.33 dapat menjalankan focused dan full suite; tidak ada perubahan vendor, ACL, PHP config, bootstrap, atau database.

### Flutter

- Focused API config: **3 passed**.
- Full Flutter suite setelah format: **53 passed**.
- `flutter analyze`: **No issues found**.
- `dart format` akhir: **75 file, 0 perlu perubahan**. Delapan file publik/admin lama sebelumnya tidak terformat lalu dirapikan secara mekanis.
- Android debug ARM64: `flutter build apk --debug --target-platform android-arm64 --no-pub` **berhasil**. APK lokal: `mobile/build/app/outputs/flutter-apk/app-debug.apk`, ukuran sekitar 111 MB.
- Gradle mencetak peringatan Java restricted native access; build tetap selesai dengan sukses.

File Dart yang hanya dirapikan formatnya:

- `mobile/lib/guest_access_page.dart`
- `mobile/lib/notifications/notification_page.dart`
- `mobile/lib/profile/emergency_contact_directory_page.dart`
- `mobile/lib/profile/profile_local_data.dart`
- `mobile/lib/profile/profile_page.dart`
- `mobile/lib/profile/profile_tools_pages.dart`
- `mobile/lib/reports/report_form_page.dart`
- `mobile/test/warning_service_test.dart`

### Smoke test manual

- Browser: **tidak dilakukan**, karena Computer Use tidak dapat memastikan URL browser yang aktif. Tidak ada klaim visual/manual browser.
- Android fisik: **tidak dilakukan**. `adb` tidak tersedia pada PATH, `ANDROID_HOME`/`ANDROID_SDK_ROOT` tidak disetel, dan binary `adb.exe` tidak ditemukan pada lokasi SDK umum yang diperiksa. Build APK bukan bukti smoke test perangkat.

## 6. Perubahan pada lanjutan ini dan keselamatan

Perubahan pada sesi lanjutan ini:

- Memperbarui laporan Phase 3.6 ini dengan kondisi database setelah import, bukti kandidat, provider, dan hasil test aktual.
- Memformat delapan file Dart di atas; tidak ada perubahan perilaku yang dimaksud.

Tidak ada perubahan source Laravel, Blade, migration, schema, konfigurasi, atau data. Tidak ada import ulang, SQL write, DDL, seeder, approval, verifikasi koordinat, aktivasi status, atau pengujian terhadap database live. Semua query database pada pemeriksaan adalah read-only; automated test memakai SQLite in-memory.

## 7. Pekerjaan tersisa

1. Admin perlu mendapatkan/membuka dokumen peta sumber dan bukti lokasi yang dapat ditelusuri, memeriksa setiap titik terhadap alamat/identitas, lalu membuat evidence reference dan attestation melalui workflow resmi. Jangan memverifikasi hanya dari bounding box.
2. Setelah bukti lengkap, reviewer yang berwenang dapat memutuskan kandidat. Approval/aktivasi live tetap tindakan terpisah dan tidak dilakukan oleh sesi ini.
3. Untuk BNPB, dibutuhkan metadata layer dan feature Padang yang terverifikasi, field/stable ID/freshness, kebijakan PII, serta izin/atribusi. Untuk PU, dibutuhkan payload/schema GeoJSON yang terbaca, cakupan Padang, ID stabil, freshness dan lisensi yang dapat diterima.
4. Browser smoke test sidebar/header dan halaman publik/admin menunggu browser lokal tersedia pada sesi yang dapat diakses.
5. Android smoke test menunggu perangkat dan Android SDK/ADB tersedia. Yang telah diuji hanya unit/widget tests dan debug build.

## 8. Keputusan akhir Phase 3.6

| Kriteria | Status | Bukti/batasan |
|---|---|---|
| Kandidat Padang tersedia melalui importer dan status aman | **PASS** | 12 EER pending, tanpa post/review/event; tidak diimport ulang. |
| Kualitas koordinat dan bukti untuk approval | **BELUM LULUS** | 12/12 digitasi visual, `needs_manual_review`, akurasi null; dokumen/evidence independen belum tersedia. |
| BNPB/PU terintegrasi bila sumber tervalidasi | **BELUM TERPENUHI** | Metadata belum cukup untuk memastikan Padang, schema/ID/freshness dan izin; tidak dibuat fetch spekulatif. |
| Public gate dan integrasi backend | **PASS (AUTOMATED)** | Full Laravel suite lulus; tidak ada post live untuk uji visibilitas manual. |
| Website dan Flutter menggunakan API/business logic yang sama | **PASS (SOURCE/AUTOMATED)** | Kontrak dan tests Laravel/Flutter tersedia; browser dan perangkat tidak diuji manual pada sesi ini. |
| Laravel/Flutter automated checks | **PASS** | Laravel 298 tests; Flutter 53 tests; analyze, format, Pint, PHP lint, ARM64 debug build lulus. |
| Browser dan Android smoke test | **BELUM DIVERIFIKASI** | Browser runtime tidak tersedia; ADB/perangkat tidak ditemukan. |

**Keputusan Phase 3.6: PASS WITH CONDITIONS.** Fondasi import, public gate, backend/mobile automated checks, dan build stabil. Phase 3.6 belum memenuhi syarat operasional penuh untuk melanjutkan karena belum ada kandidat Padang dengan koordinat yang dibuktikan, belum ada lokasi terverifikasi yang dapat tampil ke publik, provider BNPB/PU belum memenuhi syarat ingest, dan smoke test browser/Android belum terlaksana.

**Rekomendasi:** jangan lanjutkan Phase 3.7 sebelum review manusia atas evidence koordinat kandidat, keputusan approval/aktivasi yang terpisah, dan evaluasi keterbatasan integrasi sumber serta smoke test. Tidak ada tindakan live yang menunggu persetujuan yang dieksekusi dalam laporan ini.

---

## Addendum — Penemuan Sumber Nasional (22 November 2026)

Addendum ini memperluas pemeriksaan sumber dari pilot Padang menjadi cakupan nasional. Padang tetap dipakai hanya untuk menguji kualitas dan workflow. Dua belas kandidat CSV Padang tidak diimpor ulang dan tidak diubah. Temuan addendum ini menggantikan pernyataan terdahulu yang dapat terbaca seolah-olah sumber hanya dicari untuk Padang.

### Cakupan pencarian dan batas bukti

Direktori ArcGIS REST BNPB (root, `Hosted`, dan `inarisk`), service/layer evakuasi yang terindeks, portal Satu Data Bencana BNPB, katalog dataset PU, service BIG yang ditentukan, serta portal Ina-Geoportal/Satu Peta diperiksa dengan perspektif nasional dan contoh regional. Pencarian menemukan layer regional dari Badung/Mandalika, Ambon, dan Sleman serta data posko kejadian Sumatera. Ini membuktikan adanya sumber regional yang dapat melengkapi sumber nasional, tetapi **tidak** membuktikan persebaran nasional yang lengkap.

Lingkungan eksekusi tidak dapat menyelesaikan DNS ke `gis.bnpb.go.id`, `data.pu.go.id`, maupun `data.bnpb.go.id` ketika mencoba mengambil JSON/GeoJSON/fitur secara langsung (`No such host is known`). Pembaca web juga tidak dapat membuka endpoint query ArcGIS yang diminta, API CKAN, atau body PU GeoJSON (`application/geo+json` tidak didukung pembaca). Oleh karena itu:

- Status HTTP dan body respons query fitur tidak berhasil diverifikasi langsung dari sesi ini.
- Jumlah feature, persebaran provinsi/kabupaten, daftar fitur aktual, kualitas koordinat aktual, dan hitungan Padang tidak dapat dinyatakan.
- Hasil metadata/indeks katalog di bawah **bukan** hasil query feature dan tidak boleh ditafsirkan sebagai feature count atau ketiadaan data.
- Tidak ada bukti yang membenarkan klaim cakupan nasional telah tersedia.

### Inventaris dan klasifikasi sumber

| Sumber/layer | Bukti yang tersedia | Cakupan yang benar-benar terbukti | Penilaian Phase 3.6 |
|---|---|---|---|
| BNPB ArcGIS `Hosted/titik_pengungsian_sumatera` | Service ada pada direktori Hosted; item metadata menyebut spatial reference WGS84 dan extent Sumatera. Layer metadata serta query fitur nasional/regional tidak berhasil diambil langsung. | Hanya extent layanan yang beririsan dengan bagian Sumatera; extent bukan bukti data per kota/provinsi. | `NEEDS_PROVIDER_CONFIRMATION` — layer schema, ID, data aktual, freshness, attribution/license, dan distribusi fitur perlu di-query. [Direktori Hosted](https://gis.bnpb.go.id/server/rest/services/Hosted), [metadata item](https://gis.bnpb.go.id/server/rest/services/Hosted/titik_pengungsian_sumatera/FeatureServer/info/iteminfo) |
| BNPB ArcGIS `Hosted/pos_pengungsi`, layer `pos_pengungsi` | Metadata layer terindeks menunjukkan field `fid` (OID), nama pos, tipe pos, asal pengungsi, latitude, longitude dan operasi query. Bentuknya cocok untuk lokasi posko kejadian, bukan bukti shelter permanen. Metadata tidak menjamin `fid` stabil lintas penerbitan/sinkronisasi. | Data aktual dan sebaran feature tidak berhasil diperiksa; tidak ada distribusi nasional yang terverifikasi. | `NEEDS_PROVIDER_CONFIRMATION` — perlu query nasional berpaginal, waktu/event status, ID stabil, kepemilikan, terms, dan minimisasi data sebelum kandidat ingest. [Metadata layer](https://gis.bnpb.go.id/server/rest/services/Hosted/pos_pengungsi/FeatureServer/0) |
| BNPB ArcGIS `Hosted/service_c989...` pendataan pengungsi | Metadata menyebut atribut nama, kabupaten/kecamatan/desa, dan field nomor HP/nama koordinator pada form. | Layer/schema mengindikasikan data tanggap darurat; feature count dan sebaran tidak diambil. | `NOT_SUITABLE` untuk ingest katalog publik dalam bentuk mentah karena skema mencakup PII dan data pengungsi. Jangan simpan atribut personal; sumber ini hanya dapat dipertimbangkan ulang setelah izin, minimisasi, dan query yang benar-benar terpisah. [Metadata layers](https://gis.bnpb.go.id/server/rest/services/Hosted/service_c9897071b20e44c4a5171e36959bc077/FeatureServer/layers) |
| BNPB InaRISK `inarisk/RENEVAK_tsunami` — `TITIK_KUMPUL` (10), `TEA USULAN` (11), `TES` (12), routes (13–15) | Service metadata terindeks mengonfirmasi layer titik dan garis, field nama/keterangan/jenis/atribut bangunan pada layer tempat evakuasi. Service memakai projected WKID 3395 (WGS 84 / World Mercator). Query didukung. Item metadata tidak memuat deskripsi, attribution, atau license yang memadai. Extent projected service berada di sekitar Badung/Bali (inferensi dari SRID 3395 dan koordinat extent). | Contoh regional Badung, bukan nasional; feature count dan feature aktual tidak berhasil diambil. TEA secara eksplisit berlabel usulan. | `CONTEXTUAL_LAYER_ONLY` untuk informasi rencana/rute/titik kumpul; TES/TEA dapat menjadi kandidat regional setelah feature dan terms dikonfirmasi. `NOT_SUITABLE` sebagai sumber nasional atau status operasional otomatis. [Service](https://gis.bnpb.go.id/server/rest/services/inarisk/RENEVAK_tsunami/MapServer), [metadata layers](https://gis.bnpb.go.id/server/rest/services/inarisk/RENEVAK_tsunami/MapServer/layers) |
| BNPB InaRISK `thematic/Data_Mandalika`, `Rencana_Tempat_Evakuasi` | Metadata menunjukkan layer point, WKID 4326, atribut `FID`, `Id`, `Keterangan` dengan nilai campuran termasuk TEA/TES rekomendasi dan sirine. ID semantik stabil dan feature count tidak terkonfirmasi. | Extent kecil sekitar Mandalika/Lombok, bukan cakupan nasional (inferensi berdasarkan extent). | `CONTEXTUAL_LAYER_ONLY`; data rencana/rekomendasi dan sirine harus dibedakan, tidak boleh disamakan dengan shelter aktif. [Layer metadata](https://gis.bnpb.go.id/server/rest/services/thematic/Data_Mandalika/MapServer/0) |
| BNPB InaRISK `thematic/JALUR_EVAKUASI_KOTA_AMBON` | Legend membedakan titik kumpul, rambu, arah/jalur, dan TEA/TES rekomendasi. | Regional Kota Ambon; query feature, schema, freshness dan jumlah tidak didapat. | `CONTEXTUAL_LAYER_ONLY` sampai sumber daya dan status rekomendasi diverifikasi. Dapat membantu peta konteks lokal, bukan feed shelter nasional. [Legend](https://gis.bnpb.go.id/server/rest/services/thematic/JALUR_EVAKUASI_KOTA_AMBON/MapServer/legend) |
| BNPB InaRISK `Jalur_evakuasi` | Layer yang terindeks adalah jaringan jalan (arteri/kolektor/lokal/lain), geometri garis, SRID 4326; item metadata menjelaskan `renevak`. | Extent regional lintas sebagian Jawa/Bali, bukan nasional dan bukan lokasi shelter. | `CONTEXTUAL_LAYER_ONLY` untuk konteks rute; tidak dipetakan ke `evacuation_posts`. [Service metadata](https://gis.bnpb.go.id/server/rest/services/inarisk/Jalur_evakuasi/MapServer) |
| BNPB Satu Data — `Kompilasi Data Kejadian dan Dampak Bencana Bansor Sumatera 2025` | Halaman dataset menyebut data titik terdampak dan posko pengungsian; resource dictionary memuat `id`, `nama`, `lokasi`, `lat`, `lon`, `tipe`, `keterangan`, `foto_lokasi`. License resource tercatat Open Data Commons Attribution; last updated 10/12 Juni 2026. | Dataset kejadian Sumatera 2025, bukan katalog fasilitas permanen/nasional; isi XLSX dan distribusi per kabupaten tidak berhasil diperiksa. | `NEEDS_PROVIDER_CONFIRMATION` — metadata resource tampak berguna untuk calon sumber kejadian terbatas, tetapi file dan baris aktual, kabupaten, ID unik, PII, freshness, serta izin perlu diverifikasi sebelum adapter. Jangan masukkan `foto_lokasi` tanpa pemeriksaan. [Dataset](https://data.bnpb.go.id/dataset/kompilasi-data-kejadian-dan-dampak-bencana-bansor-sumatera-2025), [dictionary resource](https://data.bnpb.go.id/dataset/kompilasi-data-kejadian-dan-dampak-bencana-bansor-sumatera-2025/resource/8444ab39-70b3-4e24-ac0e-335308bb2170) |
| Satu Data Bencana BNPB, organisasi `data-integrasi` dan CKAN | Katalog terindeks menampilkan 60 dataset organisasi data-integrasi; contoh relevan berupa jalur evakuasi Kabupaten Sleman 2020 dan dataset regional lain. Dataset Bansor Sumatera 2025 memiliki resource koordinat sebagaimana baris di atas. Panggilan CKAN API tidak berhasil dari lingkungan ini. | Katalog memiliki dataset lintas daerah, tetapi tidak menunjukkan registry titik shelter nasional yang seragam. Tidak ada hitungan distribusi nasional terverifikasi. | `NEEDS_PROVIDER_CONFIRMATION` sebagai katalog discovery; tiap resource harus di-onboard terpisah, bukan menganggap seluruh CKAN sebagai provider dengan satu skema. [Katalog data-integrasi](https://data.bnpb.go.id/dataset/?organization=data-integrasi), [portal BNPB](https://data.bnpb.go.id/) |
| Kementerian PU — Master Data Aset Infrastruktur TEA | Katalog mencatat publisher Ditjen Cipta Karya, release 2021-05-29, modified 2024-07-17, GeoJSON URL aktif saat pengecekan katalog 14 November 2026, tetapi lisensi unspecified dan metadata skema nyaris kosong. Body GeoJSON tidak bisa diambil. | Cakupan nasional, jumlah feature, Padang/provinsi yang ada, ID, CRS, properties, dan geometri tidak terbukti. | `NEEDS_PROVIDER_CONFIRMATION`; kandidat menarik untuk katalog fasilitas tetapi belum boleh dibuat adapter. Perlu validasi file aktual dan terms tertulis. [Katalog staging Satu Data](https://fe-staging.data.go.id/dataset/dataset/master-data-aset-infrastruktur-tempat-evakuasi-sementara), [resource GeoJSON](https://data.pu.go.id/sites/default/files/geojson/ast_tempatevakuasisementara_fulltable.geojson), [aplikasi SIGI PU](https://sigi.pu.go.id/ast/index.html?layer=ast_tempatevakuasisementara_fulltable) |
| BIG Satu Peta — `PUBLIK/BATAS_WILAYAH` layer 2 | Metadata menunjukkan polygon administrasi kabupaten/kota, WKID 4326, atribut nama dan kode wilayah, serta dukungan JSON/GeoJSON. Ini dapat membantu spatial join/point-in-polygon dan filter administratif; bukan dataset shelter. Informasi reuse/license belum terverifikasi. | Layer disajikan untuk wilayah Indonesia pada metadata service; geometri feature individual dan jumlah tidak diambil. | `CONTEXTUAL_LAYER_ONLY` sebagai referensi geospasial setelah ketentuan penggunaan dan versi batas dikonfirmasi. Jangan menyimpulkan titik masuk kab/kota hanya dari bounding box kasar. [Service BIG](https://kspservices.big.go.id/satupeta/rest/services/PUBLIK/BATAS_WILAYAH/MapServer), [metadata layers](https://kspservices.big.go.id/satupeta/rest/services/PUBLIK/BATAS_WILAYAH/MapServer/layers) |
| BIG layer yang diberikan `PUBLIK/SUMBER_DAYA_ALAM_DAN_LINGKUNGAN/MapServer/10` | Nama layer sebenarnya “Peta Kawasan Rawan Bencana Gunung Api (Titik)”; service copyright menyebut Sekretariat Kebijakan Satu Peta. Itu layer bahaya gunung api, bukan titik evakuasi. | Produk tematik nasional/regional sesuai ketersediaan layer; fitur Padang tidak diperiksa dan tidak relevan sebagai shelter. | `CONTEXTUAL_LAYER_ONLY` untuk konteks risiko jika diperlukan, bukan sumber kandidat. [Service dan layer list](https://kspservices.big.go.id/satupeta/rest/services/PUBLIK/SUMBER_DAYA_ALAM_DAN_LINGKUNGAN/MapServer) |
| BIG Ina-Geoportal (`onemap.big.go.id`, `tanahair.indonesia.go.id`) | Portal discovery/geospasial. BIG menyatakan akses publik Geoportal KSP v2 melalui registrasi SSO JIGN; service REST publik terpisah dapat mempunyai akses berbeda. | Tidak ada dataset shelter atau hitungan feature nasional yang dapat dibuktikan dari pemeriksaan ini. | `NEEDS_PROVIDER_CONFIRMATION` untuk tiap dataset; portal bukan provider shelter tersendiri. [Info akses BIG](https://big.go.id/news/2024/08/05/permudah-akses-geoportal-ksp-20) |

Tidak ada sumber yang saat ini memperoleh `READY_FOR_INTEGRATION` atau `READY_WITH_RESTRICTIONS`: feature aktual/cakupan dan/atau izin belum tervalidasi. Kandidat Bansor berstatus `NEEDS_PROVIDER_CONFIRMATION`; metadata schema/license saja belum cukup untuk readiness. `CONTEXTUAL_LAYER_ONLY` dan `NOT_SUITABLE` berlaku untuk penggunaan yang lebih sempit sebagaimana dijelaskan.

### Cakupan nasional: temuan dan gap

Penemuan service resmi yang terlihat secara katalog adalah regional dan bertipe berbeda: lokasi/TEA/TES rekomendasi Badung, perencanaan evakuasi Mandalika, perencanaan rute/kawasan evakuasi Ambon, jalur di Sleman, dan dataset posko bencana Bansor Sumatera. Ini contoh cakupan provinsi/kota yang dapat menjadi onboarding per sumber. Tidak ada feature query yang berhasil dipakai untuk menyusun matriks provinsi/kabupaten; jumlah provinsi/kabupaten dengan feature terkonfirmasi tetap **belum diketahui**, bukan nol. Tidak ada bukti bahwa salah satu layer tersebut meliputi seluruh Indonesia.

### Arsitektur ekspansi nasional yang direkomendasikan

1. Tetap pertahankan satu `ExternalDataSource` per pemilik/resource dengan `slug`, attribution, license/terms, dan konfigurasi tanpa secret. Jangan menggabungkan schema sumber hanya karena formatnya sama.
2. Gunakan identifier provider (`GlobalID`/dataset key) hanya jika provider menjamin kestabilan. Jika hanya ArcGIS OID/FID atau ID integer lokal, simpan sebagai provider-scoped key bersama service/layer/version; catat risiko berubah saat republication. Untuk sumber tanpa key stabil, checksum canonical payload + geometri + administrative code dapat mendeteksi perubahan, tetapi tidak membuktikan identitas; konflik harus masuk review, bukan auto-merge.
3. Adapter menyimpan record ke `external_evacuation_records` `pending_review` dengan provenance snapshot, `retrieved_at`, source/service/layer id, provider ID, spatial reference, dan status freshness di payload yang sudah diminimalkan. Jangan salin capacity/rekomendasi ke kapasitas operasional.
4. Ingest per resource secara bertahap memakai pagination/ID batches dan bounding-box viewport; gunakan boundary polygon kabupaten/kota untuk validasi point-in-polygon setelah CRS dikonversi. Hindari memuat seluruh feature nasional di satu request. Batas viewport hanya mengurangi payload; data tetap dibatasi berdasarkan administrative boundary, tidak sekadar extent service.
5. Backend Laravel tetap mengabstraksi provider. Website dan Flutter meminta hasil melalui API Laravel yang sama; jangan memanggil ArcGIS/GeoJSON provider langsung dari klien. Public `evacuation_posts` tetap melewati verification gate. Layer risiko, jalur, titik kumpul, TEA usulan, dan titik posko bencana harus memiliki jenis/label yang terpisah dari shelter operasional.
6. Pipeline produksi memerlukan pencatatan sync run yang tahan histori. Schema aktif yang ditinjau sebelumnya tidak memiliki tabel `external_data_sync_runs`; jangan mengklaim sync audit run tersimpan penuh tanpa perubahan schema. Bila diperlukan, ajukan migration additive setelah disetujui. Sementara itu adapter tidak boleh diaktifkan terjadwal/live.

### Dampak pada integrasi website dan Flutter

Source sekarang tetap menaruh `evacuation_posts` sebagai daftar operasional publik dan memakai backend Laravel bagi web/Flutter. Tidak ada kontrak klien yang perlu diubah hanya untuk onboarding sumber. Kandidat/provider dan layer kontekstual tidak boleh dikirim sebagai post publik atau dihitung sebagai nearby shelter/directions. Query berdasarkan viewport baru layak ditambahkan setelah kebutuhan peta dibuktikan; pertama kali harus menjadi endpoint backend dengan batas maksimum area/fitur, pagination, CRS WGS84 di kontrak, cache dan kegagalan provider yang tidak menutupi data terverifikasi. Belum ada perubahan endpoint, website, Flutter, atau provider.

### Keputusan implementasi dan pemeriksaan

- **Adapter baru:** tidak dibuat. Tidak ada resource yang lolos bukti feature aktual + sebaran + lisensi/atribusi + identitas/freshness yang dibutuhkan. Menulis adapter sekarang akan mengasumsikan kontrak yang belum terbukti.
- **Sumber tambahan yang perlu ditindaklanjuti:** minta akses jaringan host/unduhan resmi untuk GeoJSON PU dan query ArcGIS; unduh XLSX Bansor untuk audit record-level; minta pemilik BNPB/PU menjelaskan versi, update cadence, ID, cakupan, dan izin reuse. Untuk layer nasional, jalankan query seluruh cakupan secara paginated dan bentuk matriks jumlah per provinsi/kabupaten sebelum menyebut coverage.
- **Data CSV Padang:** tetap 12 pending; tidak diimpor ulang, disetujui, diubah, atau diaktifkan. Dokumen peta PDF sumber belum ditemukan di `docs`; belum ada evidence tambahan yang membuat koordinat dapat dinyatakan verified.
- **Tes:** tidak ada kode adapter atau kontrak yang diubah, sehingga tidak ada test baru yang relevan dijalankan pada addendum ini. Hasil Laravel/Flutter yang sudah tercatat di bagian 5 berasal dari pemeriksaan sebelumnya dan bukan bukti keberhasilan provider query atau distribusi nasional.
- **Database dan keselamatan:** tidak ada query tulis, live import, migration, DDL, approval/rejection, perubahan attestation, atau aktivasi. Tidak ada source code, schema, database, atau data kandidat yang diubah; hanya laporan Phase 3.6 ini yang diperbarui.

**Status Phase 3.6 setelah perspektif nasional diterapkan: PASS WITH CONDITIONS (belum siap Phase 3.7).** Import Padang, status pending, workflow dan public gate sebelumnya tetap aman. Sasaran integrasi nasional belum tercapai: feature query/distribusi nasional tidak dapat diverifikasi dari jaringan sesi ini dan belum ada provider yang memenuhi syarat untuk adapter. Sebelum klaim coverage atau aktivasi integrasi, diperlukan hasil query nasional yang dapat dihitung serta perjanjian/ketentuan reuse sumber yang jelas.

---

## Addendum terbaru — adapter dan preview pengumpulan data nasional

Bagian ini memperbarui temuan lama mengenai akses provider: dari terminal host Windows, BNPB ArcGIS dan GeoJSON PU sekarang dapat diakses. Pernyataan sebelumnya bahwa isi kedua sumber belum berhasil diambil tidak lagi menggambarkan kondisi pemeriksaan terbaru.

### Implementasi yang disiapkan

- Adapter ArcGIS BNPB untuk `Hosted/pos_pengungsi/FeatureServer/0`, memakai metadata schema, `returnIdsOnly`, dan permintaan fitur per batch `objectIds` (default 200; rentang 1–1000). Adapter berhenti jika tipe layer, OID, field wajib, atau isi batch berubah/tidak cocok.
- Adapter GeoJSON Kementerian PU untuk resource resmi TEA. File saat ini kecil (28 KB, 34 fitur), dibaca sebagai FeatureCollection dengan CRS wajib WGS84; tidak ada nilai koordinat/geometry yang dibuat saat sumber tidak menyediakannya.
- Dua command memiliki default preview tanpa write: `evacuation:sync-bnpb-displacement-posts` dan `evacuation:sync-pu-tea-assets`. Opsi `--apply` saja yang membuat/menggunakan registry source, sync run, dan kandidat.
- Record baru direncanakan sebagai EER root `pending_review`, `submitted_by=NULL`, dan tanpa `evacuation_post_id` maupun proposal target. Tidak ada post, review approval, operational event, perubahan public gate, atau sinkronisasi terjadwal.
- `uid` PU dan `fid` ArcGIS menjadi identitas provider-scoped; `record_key` deterministik serta unique di bawah source. Hash konten tidak memasukkan waktu fetch. Record identik menjadi unchanged; jika konten provider berubah, importer melaporkannya sebagai conflict dan mempertahankan EER lama. Tidak dibuat child revision otomatis karena alur head-only yang aman belum tersedia untuk kedua source ini.
- Allowlist PU mengecualikan `creator`, `updater`, URL foto/video, biaya, dan field lain yang tidak diperlukan. BNPB mengecualikan atribut asal pengungsi dan mengambil nama pos, tipe, koordinat serta ID saja. Tidak ada nomor telepon atau identitas pengungsi yang disimpan.
- Sync run mencatat jumlah fetch/create/unchanged/conflict/reject, checksum resource PU, waktu run, dan distribusi provinsi yang benar-benar diberikan PU. Untuk BNPB, layer tidak menyediakan atribut provinsi/kabupaten; distribusi wilayah karena itu tidak diklaim berasal dari provider.

### Feature aktual yang diperiksa (preview saja)

| Sumber | Respons dan identitas | Feature aktual | Persebaran aktual | Kualitas lokasi / batasan |
|---|---|---:|---|---|
| [BNPB ArcGIS pos_pengungsi layer 0](https://gis.bnpb.go.id/server/rest/services/Hosted/pos_pengungsi/FeatureServer/0) | Metadata dan query berhasil; OID `fid`; nama `pos_pengun`; tipe `tipe_pos_p`; atribut latitude/longitude. | **6** object ID dan **6** fitur; batch preview melaporkan 6 direncanakan baru, 0 konflik, 0 rejected. | Atribut layer tidak berisi provinsi/kabupaten. Join titik read-only terhadap polygon IRBI 2025 yang sudah ada memetakan 6/6 ke **Maluku Utara / Halmahera Barat**. Ini hasil spatial join internal, bukan atribut asli provider. | 6/6 koordinat lolos rentang dan dipetakan ke batas administratif. Ini feed pos pengungsian kejadian, bukan registry shelter permanen. `fid` adalah OID layer dan belum dijamin stabil setelah republish; terms/lisensi belum dikonfirmasi. |
| [PU Master Data Aset Infrastruktur TEA GeoJSON](https://data.pu.go.id/sites/default/files/geojson/ast_tempatevakuasisementara_fulltable.geojson) | HTTP GET 200; `application/geo+json`; 28.239 byte; CRS `EPSG:4326`; `Last-Modified: 14 Jul 2024 05:18:24 GMT`; SHA-256 `06bf39b41b0810e445b7e76eb3d5621d843907553c57f567bee49aeb6b128f8a`. | **34** fitur; 34 direncanakan baru, 0 unchanged/conflict/rejected pada preview. | 34 label provinsi berbeda, masing-masing satu record: Aceh; Bali; Banten; Bengkulu; DI Yogyakarta; DKI Jakarta; Gorontalo; Jambi; Jawa Barat; Jawa Tengah; Jawa Timur; Kalimantan Barat; Kalimantan Selatan; Kalimantan Tengah; Kalimantan Timur; Kalimantan Utara; Kepulauan Bangka Belitung; Kepulauan Riau; Lampung; Maluku; Maluku Utara; Nusa Tenggara Barat; Nusa Tenggara Timur; Papua; Papua Barat; Riau; Sulawesi Barat; Sulawesi Selatan; Sulawesi Tengah; Sulawesi Tenggara; Sulawesi Utara; Sumatera Barat; Sumatera Selatan; Sumatera Utara. | `uid` dan `objectid` masing-masing unik 34/34. Semua 34 geometry, `koord_x`, `koord_y`, dan `kab_kota` kosong. `updated` semua bertanggal 4 Agu 2021 UTC; `last_sync` 8 Agu 2021 UTC. Nama data fasilitas (`nm_dat_das`) hanya ada pada sebagian record; untuk yang kosong antrean memakai label teknis `Rekaman sumber PU TEA: {uid}`, jelas ditandai sebagai label ID, bukan nama lokasi. Lisensi/reuse belum dinyatakan pada halaman katalog yang diperiksa. |

Dataset PU menunjukkan satu label per provinsi yang ada di file, tetapi **34 record ini bukan bukti seluruh kabupaten/kota Indonesia telah terdata**. Geometri dan koordinat tidak tersedia, sehingga record berguna sebagai kandidat administratif untuk review, bukan tujuan navigasi atau shelter operasional. Layer BNPB yang ter-query hanya membuktikan enam titik pada satu kabupaten; cakupan nasionalnya tidak terpenuhi.

### Kondisi database live setelah preview

Pemeriksaan SELECT/metadata read-only setelah kedua preview:

- `external_evacuation_records` tetap mempunyai **12** record dari source `padang-tea-planning-csv`, semuanya `pending_review`.
- Belum ada record pada source slug BNPB atau PU.
- Tabel `external_data_sync_runs` belum ada dan migration target belum tercatat pada ledger.
- Kedua preview menghasilkan rencana masing-masing 6 dan 34 kandidat; tidak menjalankan `--apply`.
- Tabel/post/review/operational event live tidak dibuat atau diubah oleh pekerjaan ini. Tidak ada migration, DDL, import live, approval, verifikasi koordinat, aktivasi, atau perubahan CSV Padang.

### Migration dan cara aktivasi yang harus disetujui terpisah

Migration additive yang disiapkan hanya membuat tabel baru `external_data_sync_runs` dengan FK `external_data_sources` RESTRICT, UUID run unik, status, waktu, counter, kode error, dan summary JSON. Migration tidak mengubah tabel lama dan **belum dijalankan**. SQLite in-memory menjalankannya hanya dalam automated tests.

Preview yang sudah berhasil dan tidak menulis database:

```text
php artisan evacuation:sync-bnpb-displacement-posts --batch-size=200
php artisan evacuation:sync-pu-tea-assets
```

Setelah pengguna menyetujui aktivasi tabel audit secara eksplisit, migration tunggal yang akan dijalankan adalah:

```text
php artisan migrate --database=mysql --path=database/migrations/2026_11_21_183731_create_external_data_sync_runs_table.php --no-interaction
```

Persetujuan aktivasi schema **tidak** menjalankan import. Impor live memerlukan persetujuan terpisah dan perintah berikut:

```text
php artisan evacuation:sync-bnpb-displacement-posts --apply --batch-size=200
php artisan evacuation:sync-pu-tea-assets --apply
```

Dengan snapshot preview saat ini, dampak awal yang diperkirakan ialah sampai **6 kandidat BNPB + 34 kandidat PU** dalam status `pending_review`, beserta source registry dan dua sync-run record. Jumlah dapat berubah jika provider berubah sebelum eksekusi. Tidak ada `evacuation_posts`, approval/review, atau operational event yang dibuat. Semua 12 kandidat Padang dipertahankan. Kandidat PU tanpa koordinat tetap tanpa koordinat dan tidak dapat digunakan sebagai tujuan rute.

### File dan verifikasi implementasi

Dibuat/diubah untuk integrasi provider:

- `app/Services/EvacuationSourceAdapters/BnpbArcGisDisplacementPostAdapter.php`
- `app/Services/EvacuationSourceAdapters/PuTemporaryEvacuationAssetAdapter.php`
- `app/Services/BnpbArcGisCandidateSyncService.php`
- `app/Services/PuTemporaryEvacuationCandidateSyncService.php`
- `app/Console/Commands/SyncBnpbDisplacementPosts.php`
- `app/Console/Commands/SyncPuTemporaryEvacuationAssets.php`
- `app/Models/ExternalDataSyncRun.php`
- `app/Models/ExternalDataSource.php` (relasi sync runs)
- `database/migrations/2026_11_21_183731_create_external_data_sync_runs_table.php` (belum dijalankan)
- `tests/Feature/BnpbArcGisCandidateSyncTest.php`
- `tests/Feature/PuTemporaryEvacuationCandidateSyncTest.php`

Hasil pemeriksaan:

- Focused provider tests: **12 passed, 124 assertions**, SQLite in-memory.
- Full Laravel PHPUnit suite: **310 passed, 1.977 assertions**, SQLite in-memory.
- PHP syntax lint: **11/11 file lulus**.
- Pint `--dirty` pada 11 file lingkup perubahan: **passed**.
- Preview BNPB dan PU terhadap sumber aktual: berhasil; keduanya default read-only. Pemeriksaan browser/Android tidak diperlukan untuk perubahan pipeline server-side ini dan tidak dilakukan.
- Tidak ada penulisan ke database live. Riwayat Phase 3.6 tersebut sebelumnya mempunyai 12 kandidat Padang dan itu tetap dipertahankan.

### Keputusan Phase 3.6 sebelum perluasan BNPB 22 November

Integrasi pengambilan data yang benar-benar dapat dijangkau telah diimplementasikan untuk BNPB pos pengungsi dan PU TEA. Sumber BNPB/PU lain (Satu Data BNPB, layer InaRISK/BIG, dan sumber regional lain) belum diaktifkan karena layer yang diperiksa berjenis kontekstual/perencanaan, skema atau ketentuan reuse belum cukup, atau bukan titik fasilitas yang dapat dipetakan. Tidak ada adapter untuk mereka yang mengarang schema.

**Status tetap PASS WITH CONDITIONS; belum memenuhi syarat melanjutkan ke Phase 3.7.** Implementasi dan preview siap, tetapi live database belum menerima 40 kandidat. PU feature juga belum mempunyai koordinat atau kabupaten/kota. Lisensi/reuse terms kedua provider masih perlu dikonfirmasi sebelum publikasi; setiap kandidat tetap melalui workflow review, approval, dan aktivasi terpisah.

---

## Addendum — BNPB National-Layer Coverage Expansion (22 November 2026)

Addendum ini memperbarui hasil BNPB sebelumnya. Cakupan query tanpa filter berarti seluruh feature yang tersedia pada layer yang dipanggil; nama layanan atau dukungan pagination bukan bukti cakupan seluruh Indonesia.

### Perubahan implementasi

- `BnpbArcGisDisplacementPostAdapter` sekarang meminta `returnCountOnly` dan `returnIdsOnly`, memastikan count sama dengan daftar ID, membagi feature request dengan ukuran efektif yang tidak melebihi `maxRecordCount`, dan berhenti jika `exceededTransferLimit` atau batch tidak lengkap. Seluruh langkah menerapkan bounding box yang sama jika `--bbox=west,south,east,north` diberikan.
- Pengambilan memakai strategi seluruh object ID lalu batch berdasarkan ID; bukan `resultOffset`/`resultRecordCount`. Dokumentasi Esri menjelaskan array object ID dari `returnIdsOnly=true` tidak terkena batas jumlah feature biasa dan dapat digunakan untuk meminta feature per subset ID. [Esri Feature Service Query](https://developers.arcgis.com/rest/services-reference/enterprise/query-feature-service/)
- Ditambahkan `BnpbSumatraEvacuationPointsAdapter`, profil source terpisah, dan command preview/pengumpulan `evacuation:sync-bnpb-sumatra-points`. Adapter hanya menyimpan field allowlist; source `objectid` dipakai sebagai identitas lokal layer, bukan dianggap ID stabil lintas publikasi.
- Preview mencatat distribusi administrasi dari atribut sumber serta kelompok nama+wilayah yang sama persis sebagai kemungkinan duplikasi. Pemeriksaan ini hanya memberi sinyal review; tidak melakukan merge otomatis.
- Query bbox menggunakan envelope WGS84 dan diterapkan konsisten ke count, daftar ID, serta permintaan fitur. Peta publik tetap tidak memuat semua feature; consumer dapat meminta area viewport.

File yang berubah pada perluasan ini:

- `app/Services/EvacuationSourceAdapters/BnpbArcGisDisplacementPostAdapter.php`
- `app/Services/EvacuationSourceAdapters/BnpbSumatraEvacuationPointsAdapter.php`
- `app/Services/BnpbArcGisCandidateSyncService.php`
- `app/Console/Commands/SyncBnpbDisplacementPosts.php`
- `app/Console/Commands/SyncBnpbSumatraEvacuationPoints.php`
- `tests/Feature/BnpbArcGisCandidateSyncTest.php`
- `tests/Feature/BnpbSumatraEvacuationSyncTest.php`
- `docs/LBS_PHASE_3_6_FINAL_STABILIZATION_REPORT.md`

### Hasil preview BNPB aktual

| Layer | Count provider | ID diterima | Fitur diambil | Batch fitur | Request total | Koordinat | Rencana kandidat baru | Konflik sumber tersimpan |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| `Hosted/pos_pengungsi/FeatureServer/0` | 6 | 6 | 6 | 1 | 4 | 6 tersedia, 0 kosong/tidak valid | 6 | 0 |
| `Hosted/titik_pengungsian_sumatera/FeatureServer/15` | 401 | 401 | 401 | 3 | 6 | 401 tersedia, 0 kosong/tidak valid | 401 | 0 |

Kedua layer melaporkan `maxRecordCount=2000` dan `supportsPagination=true`. Untuk layer Sumatera, batch size yang diminta 200 menghasilkan tiga feature request (200+200+1). Count provider dan jumlah object ID cocok, seluruh ID diminta, jumlah feature per batch cocok, dan tak satu pun batch menyatakan transfer limit terlampaui. Di sini “request total” menghitung metadata + count + ID-list + feature batches; tidak ada request mutasi.

Perintah preview yang benar-benar dijalankan:

```text
php artisan evacuation:sync-bnpb-displacement-posts --batch-size=200
php artisan evacuation:sync-bnpb-sumatra-points --batch-size=200
php artisan evacuation:sync-bnpb-displacement-posts --batch-size=200 --bbox=94,-11,142,6
php artisan evacuation:sync-bnpb-sumatra-points --batch-size=200 --bbox=99,-3,101.5,-0.3
```

Distribusi `pos_pengungsi` tidak tersedia sebagai atribut layer. Spatial join read-only koordinat terhadap snapshot poligon IRBI 2025 menghasilkan 6 titik pada **Maluku Utara / Halmahera Barat**. Ini hasil pencocokan spasial internal, bukan atribut BNPB.

Distribusi atribut layer Sumatera:

| Provinsi | Fitur |
|---|---:|
| Aceh | 168 |
| Sumatera Barat | 151 |
| Sumatera Utara | 82 |
| **Total** | **401** |

Terdapat 29 label kabupaten/kota pada field sumber. Rinciannya: **Aceh** — Aceh Tamiang 82, Bener Meriah 42, Gayo Lues 15, Aceh Barat 5, Aceh Singkil 5, Nagan Raya 5, Aceh Selatan 4, Aceh Utara 3, Aceh Barat Daya 3, Kota Sabang 1, Aceh Jaya 1, Aceh Besar 1, Pidie Jaya 1; **Sumatera Barat** — Kota Padang 54, Agam 35, Padang Pariaman 25, Kota Solok 22, Kota Padang Panjang 13, Solok 2; **Sumatera Utara** — Kota Sibolga 28, Kota Medan 18, Humbang Hasundutan 10, Kota Padang Sidempuan 8, Tapanuli Tengah 7, Serdang Bedagai 3, Mandailing Natal 2, Kota Binjai 1, Deli Serdang 1, Tapanuli Utara 4. Ejaan wilayah ditampilkan sebagaimana atribut provider.

Untuk layer Sumatera, 19 kelompok nama+kabupaten/kota+provinsi berulang secara persis, dengan 19 baris surplus pada kelompok tersebut. Ini **kemungkinan duplikasi**, bukan kesimpulan bahwa lokasi fisiknya sama. Tidak ada auto-merge. `conflicts=0` hanya berarti belum ada perubahan bertentangan terhadap record dari source slug ini; preview tidak menggabungkan sumber berbeda dan tidak mengklaim 12 kandidat CSV Padang bebas duplikasi semantik.

### Verifikasi bounding box

- Preview seluruh layer `pos_pengungsi`: 6 feature.
- Preview bbox Indonesia `94,-11,142,6` pada layer itu: 6 feature.
- Preview bbox `99,-3,101.5,-0.3` pada layer Sumatera: 127 feature; seluruhnya beratribut provinsi Sumatera Barat, terbagi pada enam label kabupaten/kota.

Ini membuktikan filter area diterapkan oleh adapter pada count, ID-list, dan feature fetch. Bounding box nasional merupakan uji satu query, bukan strategi untuk mengirim semua data sekaligus ke peta.

### Layer BNPB lain yang diperiksa

| Layer | Bukti aktual | Keputusan |
|---|---|---|
| `Hosted/Titik_Pos_Pengungsi/FeatureServer/0` | 494 feature. Skema mencakup nama koordinator, enumerator, nomor HP, serta data demografi dan kondisi pengungsi. | Tidak diintegrasikan mentah; berisiko memuat PII dan informasi tanggap darurat sensitif. Field allowlist terbatas belum cukup untuk mengubah feed ini menjadi registry shelter tanpa izin, freshness, dan pemisahan data operasional yang jelas. |
| `Hosted/Posko_Desa/FeatureServer/0` | 23 point feature; atribut dominan berupa nama/kode provinsi, kabupaten, kecamatan, desa, dan `updated`, tanpa nama fasilitas evakuasi yang teridentifikasi. | Tidak diintegrasikan sebagai evacuation post karena semantik “posko desa” tidak membuktikan fasilitas pengungsian. |
| `Hosted/Lokasi_Pengungsian/FeatureServer/0` | Feature layer titik Gn. Ruang; count query tidak memberikan nilai count yang dapat dipakai dalam pemeriksaan ini. | Sumber kejadian/regional; tidak dipakai untuk klaim nasional. |
| `Hosted/Pos_Pengungsi_15_Juli_2020/FeatureServer/0` | Layer lama dengan atribut bujur, lintang, tempat; count query tidak memberikan nilai count yang dapat dipakai dalam pemeriksaan ini. | Tidak diintegrasikan karena konteks/tanggal kejadian lama dan freshness tidak tersedia. |
| InaRISK `RENEVAK_tsunami`, Mandalika, jalur/rencana evakuasi | Inventaris sebelumnya mengidentifikasi layer rencana, titik kumpul, jalur, atau usulan regional. | Bukan registry shelter nasional; dipertahankan sebagai konteks/perencanaan, tidak dicampur sebagai evacuation post operasional. |

### Status data dan keselamatan

- Hasil preview gabungan dua feed BNPB: **407** source records yang direncanakan sebagai kandidat baru (6 + 401). Ini bukan klaim 407 fasilitas unik di lapangan.
- Kandidat layer Sumatera membawa nama, kabupaten/kota, provinsi, koordinat dari provider, ID layer, URL, waktu pengambilan, `coordinate_status`, dan `coordinate_review_status=needs_manual_review`. Tidak ada kapasitas, fasilitas, kontak, atau alamat yang dikarang. Semua kandidat yang nantinya diimpor tetap melalui review; approval dan aktivasi tidak otomatis.
- Keempat preview (dua nasional, satu bbox Indonesia, satu bbox regional) memakai mode preview. Perintah `--apply` tidak dijalankan; tidak ada migration, DDL, source registry, EER, post, review, atau operational event yang ditulis ke database live. CSV Padang tidak dijalankan ulang.
- Import aktual memerlukan persetujuan terpisah. Dampak perkiraan dari snapshot ini: 6 kandidat source `pos_pengungsi` + 401 kandidat source Sumatera, masing-masing `pending_review`, tanpa `evacuation_posts`. `external_data_sync_runs` perlu tersedia karena implementasi apply menghentikan eksekusi bila tabel audit run belum ada. Snapshot dapat berubah sebelum import.

### Pengujian aktual lanjutan

- Focused BNPB tests setelah format: **9 passed, 83 assertions** di SQLite in-memory; HTTP provider difake. Meliputi count-vs-ID consistency, pagination melalui batch, bounding box, distribusi administrasi, possible duplicate label, dan tidak menulis pada preview.
- Full PHPUnit suite: **313 passed, 2.004 assertions** di SQLite in-memory.
- PHP syntax lint: seluruh 7 file PHP lingkup perubahan tidak menemukan syntax error.
- Laravel Pint: berhasil pada 7 file PHP lingkup perubahan. `--dirty` global tidak dipakai karena workspace memuat banyak perubahan lain yang tidak terkait; hanya file lingkup BNPB yang diformat.
- Preview host aktual: kedua layer BNPB dan kedua bbox selesai dengan exit code 0. Tidak dilakukan browser atau Android smoke test karena perubahan ini hanya berada pada pipeline pengambilan backend.

### Kesimpulan terbaru

Pengambilan BNPB tidak lagi berhenti pada halaman pertama dan sumber regional yang benar-benar tersedia kini dapat dipreview sebagai source terpisah. Namun, sumber BNPB yang berhasil diambil hanya membuktikan sebaran di tiga provinsi Sumatera serta satu kabupaten di Maluku Utara. Sebaran feature nasional tidak tersedia dari layer yang terverifikasi dalam pekerjaan ini. Freshness dan ketentuan reuse layer Sumatera juga belum ditentukan oleh atribut/metadata yang diperiksa, dan object ID adalah OID lokal.

**Status Phase 3.6: PASS WITH CONDITIONS; cakupan nasional belum tercapai dan belum layak dinyatakan selesai untuk lanjut Phase 3.7.** Hambatan berikutnya adalah onboarding sumber titik evakuasi provinsi/wilayah lain dengan feature aktual, ID/provenance yang dapat ditelusuri, freshness, serta ketentuan penggunaan yang jelas. Tidak ada import kandidat baru yang berjalan tanpa persetujuan pengguna.
