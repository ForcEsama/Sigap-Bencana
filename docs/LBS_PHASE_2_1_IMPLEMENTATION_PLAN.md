# SIGAP BENCANA — Phase 2.1: Rencana Arsitektur, Privasi, dan Rekonsiliasi LBS

**Tanggal audit:** 16 November 2026 (Asia/Jakarta)  
**Jenis pekerjaan:** audit dan perencanaan read-only  
**Cakupan:** Laravel REST API, Blade, Flutter Android, MySQL, dan sumber GIS/routing nasional.

> Phase 2.1 tidak mengubah kode aplikasi, skema, data, migration, konfigurasi, maupun dependency. Tidak ada migration, rollback, seeder, atau operasi tulis database yang dijalankan. Rencana ini belum merupakan persetujuan untuk menerapkan Phase 2.2.

## 1. Ringkasan eksekutif

Repository sudah mempunyai akuisisi GPS Android dan browser untuk alur tertentu, menyimpan koordinat pada laporan/SOS, peta administratif IRBI 2025, serta daftar pos evakuasi. Namun belum tersedia layanan LBS Laravel bersama untuk mengubah satu titik menjadi ringkasan wilayah, mencocokkan peringatan, atau menghitung rute evakuasi. Aturan pencocokan warning dan pengurutan jarak evakuasi saat ini berbeda/berada di klien Flutter.

Keputusan desain yang disetujui diterjemahkan menjadi dua jalur terpisah: **GPS saat ini** hanya dikirim saat pengguna meminta analisis dan tidak dipersistenkan; **lokasi tersimpan** adalah lokasi pilihan yang secara sadar dikelola akun, dan tidak pernah ditampilkan sebagai GPS aktual. Beberapa lokasi tersimpan per akun lebih berguna untuk rumah/kerja/keluarga; usulan awal batas produk lima lokasi, dapat ditinjau setelah kebutuhan dan beban diketahui.

Rekomendasi implementasi: rekonsiliasi migration dan pemulihan file migration historis yang hilang terlebih dahulu; tetapkan kode wilayah nasional dan verifikasi boundary; bangun satu API analisis Laravel dengan status per sumber; normalisasi wilayah warning; verifikasi pos operasional nasional; lalu uji routing di belakang Laravel sebelum menghubungkan kedua klien. IRBI hanya konteks indeks tingkat kabupaten/kota; raster InaRISK belum boleh diperlakukan sebagai analisis titik tanpa operasi spasial yang diverifikasi.

## 2. Keputusan desain yang telah disetujui

- Mendukung **Current GPS Location** dan **Saved Location** sebagai konsep, UI, serta kebijakan penyimpanan yang berbeda.
- Izin GPS hanya diminta saat fitur memerlukan GPS. Fitur non-LBS tetap dapat dipakai tanpa izin.
- Website dan Flutter menggunakan Laravel sebagai sumber bersama untuk validasi, matching, hasil, dan status sumber.
- Perjalanan ke tempat evakuasi direncanakan memakai rute jalan. Tidak ada provider yang sudah diintegrasikan atau rute yang sudah dibuktikan oleh audit ini.
- Data Padang/TEA yang belum diverifikasi tidak dapat dipromosikan menjadi pos operasional maupun dianggap mewakili Indonesia.
- Nilai null, sumber tidak tersedia, data lama, layanan yang belum didukung, dan lokasi di luar cakupan harus dibedakan; semuanya tidak boleh menjadi nilai nol atau “risiko rendah”.

## 3. Kondisi repository terkini

| Status | Bukti/kondisi |
|---|---|
| **Sudah tersedia di kode** | Flutter memakai Android MethodChannel untuk meminta lokasi, memperoleh latitude/longitude, accuracy, captured timestamp, serta mencoba alamat. Browser Geolocation tersedia pada form laporan web. API laporan dan SOS memvalidasi rentang koordinat. |
| **Sudah tersedia, tetapi lokal/terbatas** | Flutter menyimpan deteksi GPS terakhir dan lokasi profil melalui secure storage lokal; belum tersinkron dengan akun/API. Flutter menghitung Haversine untuk mengurutkan pos. IRBI 2025 disediakan melalui GeoJSON lokal nasional yang digunakan endpoint peta. |
| **Tersedia di kode, belum diuji runtime pada audit** | Alur permission/provider, geocoder, browser geolocation, API peta, dan konsumsi Android. Tidak dilakukan smoke test browser/perangkat pada audit ini. Android saat ini dapat meminta ulang permission melalui panggilan lokasi; perlu penanganan permanently denied dan tautan Settings sebelum LBS dirilis. |
| **Belum tersedia** | API LBS analisis koordinat, CRUD lokasi tersimpan lintas platform, pencocokan warning geografis backend, query IRBI point-to-admin backend, routing jalan, serta sumber nasional terverifikasi untuk pos evakuasi operasional. |
| **Snapshot DB saat audit** | 3 laporan dengan koordinat dalam rentang; 0 SOS; 0 pos evakuasi operasional; 7 warning published tetapi semuanya kedaluwarsa, semua hanya mempunyai area teks dan tidak punya koordinat; 514 polygon pada snapshot IRBI adalah sumber file, bukan tabel database; risk_zones kosong dan hanya memiliki kolom dasar. |
| **Tidak dapat diverifikasi** | Kinerja GPS pada perangkat nyata, cakupan/akurasi sumber nasional terkini, data feed live saat request audit, identifikasi raster InaRISK, kualitas rute di daerah terpencil/bencana, dan SLA provider. |

API saat ini menyediakan GET /api/v1/map/risk-layers, GET /api/v1/map/irbi-districts, GET /api/v1/warnings, GET /api/v1/mobile/warnings, dan GET /api/v1/evacuation-posts. Belum ada endpoint LBS. API report/SOS menerima koordinat untuk menyimpan laporan, bukan untuk analisis LBS.

## 4. Audit privasi dan consent

### Current GPS

- Kirim koordinat hanya ketika pengguna memulai tindakan LBS. Gunakan HTTPS/TLS dari browser/perangkat ke Laravel dan dari Laravel ke provider eksternal.
- Gunakan POST body, bukan query string; jangan menyertakan koordinat, alamat, atau body request pada log aplikasi, reverse proxy, analytics, crash reporting, maupun error context. Gunakan request ID dan status sumber untuk observabilitas.
- OS permission dan consent pemrosesan adalah dua hal berbeda. Sebelum mengirim titik ke backend, jelaskan tujuan, sumber yang mungkin menerima koordinat (misalnya provider routing), apakah titik disimpan, dan berikan tindakan lanjut yang jelas.
- Tidak perlu menyimpan riwayat lokasi untuk kebutuhan LBS yang dijelaskan. Jangan menyimpan GPS sementara, lokasi IP, atau lokasi cache ke profil secara otomatis.
- Proposed policy awal untuk uji: tolak timestamp yang lebih tua dari 5 menit atau timestamp jauh di masa depan; tandai accuracy di atas 100 m atau tidak ada sebagai kualitas rendah dan jangan mengklaim hasil presisi. Angka ini adalah ambang produk sementara untuk divalidasi, bukan standar resmi. captured_at berasal dari klien dan dapat salah jam; Laravel juga perlu mencatat received_at tanpa koordinat.
- Lokasi cache Flutter harus ditampilkan sebagai “lokasi terakhir terdeteksi” beserta waktunya. Jangan gunakan diam-diam sebagai current GPS untuk tindakan LBS; minta pengguna memilihnya sebagai lokasi tersimpan/rujukan atau melakukan deteksi baru.
- Jangan meminta permission berulang. Bedakan denied sementara dengan permanently denied bila platform mendukung; berikan tombol membuka pengaturan. Jika location service mati, timeout, tidak akurat, atau ditolak, sediakan penjelasan, coba lagi yang dipicu pengguna, atau pilihan lokasi tersimpan/manual untuk alur yang mengizinkan.

### Saved Location

- Simpan hanya setelah pengguna memilih tindakan simpan dan melihat tujuan pemakaian. Pengguna dapat melihat, mengubah, dan menghapus lokasi miliknya.
- Gunakan Sanctum dan otorisasi kepemilikan di setiap operasi berdasarkan user_id; jangan mempercayai user_id kiriman klien.
- Penghapusan lokasi bersifat langsung pada record aktif. Tentukan masa kedaluwarsa backup dan prosedur pemulihan di kebijakan operasi; jangan menyimpan salinan riwayat lokasi baru.
- Simpan label dan koordinat; alamat/admin label hanya untuk display dan bukan sumber otoritatif untuk pencocokan. Hindari alamat rinci jika tidak diperlukan.
- Consent menyebutkan pemakaian analisis dan pihak ketiga. Pencabutan permission GPS tidak otomatis menghapus lokasi tersimpan; penghapusan saved location adalah tindakan terpisah dan eksplisit.

## 5. Desain Current GPS Location

1. Pengguna membuka tindakan LBS dan memilih “Gunakan lokasi saat ini”.
2. Klien meminta OS/browser permission bila belum tersedia dan memeriksa service GPS.
3. Klien mengirim latitude, longitude, accuracy_meters, captured_at, dan source=current_gps ke API analisis menggunakan POST/TLS.
4. Laravel memvalidasi rentang koordinat, umur, accuracy, batas payload/rate, lalu menganalisis tanpa menulis koordinat ke database.
5. Respons berisi hasil dan status masing-masing sumber. Klien menampilkan kapan lokasi diambil dan bila kualitasnya rendah.
6. Refresh adalah permintaan baru yang dimulai pengguna; jangan membuat polling GPS latar belakang.

Browser Geolocation membutuhkan secure context untuk deployment publik (HTTPS; localhost mempunyai pengecualian pengembangan). Koordinat laporan/SOS yang memang menjadi bagian record laporan tetap memiliki lifecycle laporan tersendiri; kebijakan tidak menyimpannya berlaku untuk query LBS biasa.

## 6. Desain Saved Location

Rekomendasi: **beberapa lokasi per pengguna**, dengan batas awal produk maksimum lima (bukan batas teknis permanen). Ini mendukung rumah, tempat kerja, dan keluarga tanpa menganggap satu alamat sebagai lokasi aktual. Pilihan lokasi harus eksplisit pada setiap analisis.

Usulan tabel baru saved_locations (belum dibuat):

| Kolom | Tipe/aturan usulan |
|---|---|
| id | bigint primary key |
| user_id | bigint FK users.id, ON DELETE CASCADE |
| label | varchar(80), wajib, trim dan validasi |
| latitude, longitude | DECIMAL(10,7), wajib; rentang WGS84 divalidasi aplikasi dan constraint DB bila kompatibel MySQL |
| address | nullable, batas panjang, label tampilan yang dapat dikoreksi pengguna; bukan bukti wilayah resmi |
| is_primary | opsional. Tambahkan hanya bila ada use case default yang disetujui; perubahan harus atomik per user |
| timestamps | created_at, updated_at; tidak ada captured_at karena titik tersimpan adalah pilihan lokasi, bukan hasil GPS saat ini |

Index cukup pada user_id untuk daftar dan ownership query; tidak perlu spatial index untuk daftar lokasi milik user. Jangan membuat unique koordinat karena titik sama dengan label berbeda dapat sah. FK cascade memastikan lokasi mengikuti penghapusan akun. Jangan menyimpan kode admin turunan sebagai kebenaran permanen tanpa versi boundary dan proses refresh.

Jika is_primary digunakan, jangan membuat unique (user_id,is_primary) karena semua nilai false juga harus berulang. Terapkan perubahan primary dalam transaksi dengan invariant per-user, atau rancang pointer primary terpisah setelah kebutuhan dibuktikan. Current GPS tidak memerlukan tabel.

## 7. Hasil rekonsiliasi migration dan schema

php artisan migrate:status --no-interaction telah digunakan sebagai pemeriksaan status read-only. Pemeriksaan schema dan agregat database dilakukan read-only melalui Laravel Boost. Tidak ada migration/rollback dijalankan.

| Migration pending | Kondisi runtime yang dibaca | Dampak/keputusan rencana |
|---|---|---|
| 2026_10_24_070712_restore_missing_columns_on_risk_zones_table | risk_zones kosong; hanya id, timestamps, PK. Kode GIS aktif memakai konfigurasi InaRISK dan GeoJSON IRBI; pencarian referensi menunjukkan RiskZone terutama model/migration/test. | Additive bila benar-benar diperlukan, tetapi bukan prasyarat LBS saat ini. Up menambah kolom non-null; aman terhadap snapshot kosong, belum tentu aman jika data muncul. Jangan jalankan sebelum membuktikan consumer aktif dan meninjau skema staging. Down migration no-op. |
| 2026_10_24_190235_create_early_warning_sources_table | Tabel sudah ada; struktur, FK cascade, serta unique early_warning_id dan source_identifier cocok dengan migration. 7 row terhubung. Migration juga mengklasifikasi news tertentu; query cocok saat audit: 0 row. | Reconcile migration history secara terkontrol di clone/staging. Jangan mengedit tabel migrations manual; up bersyarat tidak membuat tabel ulang dan transformasi saat ini tidak akan menyentuh row. down() no-op. |
| 2026_10_25_084741_create_sos_request_idempotency_keys_table | Tabel sudah ada dan skema/index/FK cocok; kosong. Controller SOS aktif menulis key untuk idempotensi. | Prioritas rekonsiliasi karena fitur runtime bergantung padanya. Terapkan hanya prosedur migrasi normal setelah staging clone membuktikan kondisi; tidak ada manual ledger edit. down() no-op. |
| 2026_10_25_171313_repair_missing_profile_fields_on_users_table | Kolom domicile/province/regency/district/village/postal_code/date_of_birth/gender tidak ada di users; migration bersifat additive nullable dan idempotent per kolom. Controller profil mengembalikan 503 bila schema field tidak ada. | Dibutuhkan untuk persistensi profil yang memakai field tersebut. Namun pulihkan/rekonsiliasi file migration historis yang hilang terlebih dahulu (lihat catatan di bawah), lalu validasi clone dan urutan rollout. down() no-op. |
| 2026_10_25_181318_repair_sos_auto_increment_counters | SOS dan idempotency kosong; next auto-increment 10 dan 6, sehingga tidak ada max ID yang memerlukan perbaikan. | Bukan kebutuhan LBS. Dapat dilewati/reconcile setelah meninjau tujuan migration; periksa hanya dengan backup/staging. Perubahan alter hanya bila counter lebih rendah dari MAX(id); down() no-op. |
| 2026_10_27_075433_add_is_simulation_to_news_table | Kolom is_simulation tidak ada; baris yang cocok untuk update migration = 0. Up menambah boolean default false dan mengubah konten cocok; down() menghapus kolom. | Reconcile demi konsistensi kode/schema jika modul news memerlukan field. Down bersifat kehilangan nilai setelah kolom dipakai; untuk produksi pilih forward-fix/restore backup, jangan mengandalkan rollback. Bukan prasyarat LBS. |

**Temuan integritas migration tambahan:** batch 2 pada tabel migrations mencatat 2026_10_24_000000_add_additional_profile_fields_to_users_table, tetapi file tersebut tidak ditemukan pada database/migrations. Jangan merekonstruksi file berdasarkan tebakan atau rollback batch tersebut. Pulihkan file persis dari Git/archive/team backup dan bandingkan dampaknya terhadap schema sebelum menjalankan migration apa pun.

**Schema penting lainnya:** disaster_reports dan sos_requests menyimpan koordinat DECIMAL(10,7), dengan indeks biasa; early_warnings mempunyai koordinat nullable dan affected_area text; evacuation_posts mempunyai koordinat wajib, kapasitas nullable, occupancy/status/facilities, tetapi belum ada atribut verifikasi/freshness khusus. users belum memiliki koordinat domisili. Jumlah row dan auto-increment adalah snapshot tanggal audit, bukan jaminan kondisi saat ini.

### Urutan rekonsiliasi aman

1. Tahan semua migration production sampai file migration historis hilang dipulihkan dan database runtime dikloning ke staging terisolasi.
2. Ambil backup konsisten (dump + binary log/PITR jika tersedia); simpan schema, migration ledger, row counts, FK/index/unique, engine/collation, dan auto-increment sebelum perubahan.
3. Pulihkan migration historis **dengan isi persis** dari riwayat repo atau arsip tim. Periksa apakah perubahan yang dicatat sudah tercermin pada DB dan dampak down()-nya.
4. Bandingkan semua migration pending dengan clone; jalankan satu per satu melalui mekanisme Laravel normal di staging. Jangan memanipulasi tabel migrations secara manual.
5. Smoke-test profil, warning metadata, SOS idempotensi, news resource, serta risk-map setelah setiap langkah yang relevan.
6. Baru jadwalkan produksi dengan backup terkini, jendela perubahan, monitoring, dan prosedur pemulihan yang sudah diuji.

Tidak ada perubahan tabel yang diperlukan untuk Current GPS. saved_locations adalah satu-satunya tabel LBS baru yang mungkin diperlukan dan harus menunggu persetujuan Phase 2.2 serta rekonsiliasi schema.

## 8. Rekomendasi desain database

- Tambahkan tabel saved location terpisah, jangan menambah lat/lon ke users untuk banyak lokasi, dan jangan gunakan tabel risk_zones yang skemanya belum siap.
- Jangan membuat tabel history GPS. Hasil analisis satu kali bersifat stateless.
- Jangan menyimpan response provider routing atau geometri panjang sebagai data pengguna. Jika cache diperlukan, cache temporer dengan TTL, key yang di-hash/minimasi, dan evaluasi apakah key mengandung koordinat presisi; hindari menyimpan koordinat mentah pada cache key/log.
- Untuk boundary/ancaman, tetap gunakan data GIS terkelola dan versioned; hindari menyimpan ulang snapshot sumber tanpa metadata lisensi, tahun, kode wilayah, dan proses pembaruan.

## 9. Rancangan API LBS

Semua path adalah **kandidat desain**, belum tersedia. Pertahankan endpoint lama dan tambahkan versi/kontrak tanpa memindahkan API peta Phase 1.

| Kandidat | Auth | Request/validasi | Penyimpanan, error, dan akses |
|---|---|---|---|
| POST /api/v1/lbs/analyze | Publik untuk analisis satu kali (termasuk guest), rate-limit IP + device/app token secara wajar | JSON lokasi; koordinat wajib/rentang; accuracy non-negatif; ISO-8601 captured_at; batas umur dan payload. Tolak input hasil klasifikasi/admin dari klien. | Tidak menyimpan koordinat. 422 input tak valid/stale, 429 limit, 503 layanan inti tidak tersedia; respons parsial tetap per-sumber. Pertimbangkan anti-abuse tanpa mengumpulkan lokasi lebih banyak. |
| GET /api/v1/lbs/saved-locations | Sanctum | Tidak menerima user id; scope dari user terautentikasi. | Read milik sendiri saja; tidak menyimpan perubahan. 401 tanpa sesi. |
| POST /api/v1/lbs/saved-locations | Sanctum | Label, lat/lon, address opsional; validasi WGS84, label, maksimal 5 row/user. | Menulis satu record atas user saat ini setelah consent/action eksplisit. 422, 401, 429. |
| PATCH /api/v1/lbs/saved-locations/{id} | Sanctum | Hanya field yang boleh diedit, validasi ulang. | Otorisasi ownership; row milik lain tidak dibocorkan (404/403 sesuai pola API). 404, 422. |
| DELETE /api/v1/lbs/saved-locations/{id} | Sanctum | ID path; konfirmasi dilakukan UI. | Hapus milik sendiri; tidak menyimpan koordinat histori. 404 untuk bukan milik/tiada. |
| POST /api/v1/lbs/saved-locations/{id}/analyze | Sanctum | ID tersimpan; backend memuat titik hanya setelah ownership. Opsi threat/year terbatas pada allowlist server. | Tidak menyalin titik ke history. 404, 422, 429, status sumber parsial. Lebih aman daripada klien membaca titik lalu mengirim koordinat lagi. |
| POST /api/v1/lbs/evacuation-routes | Publik untuk current GPS atau Sanctum untuk saved ID; sebaiknya dua bentuk jelas, tidak mencampur | POST body dengan titik asal atau ID tersimpan yang dikuasai pengguna, mode yang diizinkan, batas hasil (mis. paling banyak 5). | Jangan menyimpan route. Backend memanggil provider; 503 jika tak tersedia, 429 untuk kuota. Jangan taruh koordinat di URL. |

Kandidat analisis current GPS:

    POST /api/v1/lbs/analyze
    Content-Type: application/json
    {
      "location": {
        "source": "current_gps",
        "latitude": -0.52,
        "longitude": 100.45,
        "accuracy_meters": 24.0,
        "captured_at": "2026-11-16T03:00:00Z"
      }
    }

Angka di atas contoh ilustratif untuk bentuk JSON, bukan hasil lokasi atau klasifikasi. Untuk Saved Location gunakan endpoint /saved-locations/{id}/analyze; backend mengambil koordinat dari record milik pengguna.

## 10. Rancangan respons analisis lokasi

Jangan membuat overall_risk. Tiap sumber memiliki status: available, unavailable, stale, unsupported, atau outside_coverage.

    {
      "data": {
        "location": {
          "source": "current_gps",
          "latitude": -0.52,
          "longitude": 100.45,
          "accuracy_meters": 24.0,
          "captured_at": "2026-11-16T03:00:00Z"
        },
        "administrative_area": {
          "status": "available",
          "level": "regency_city",
          "code": "<kode resmi tervalidasi>",
          "name": "<nama dari boundary tervalidasi>"
        },
        "irbi": {
          "status": "available",
          "year": 2025,
          "area_level": "regency_city",
          "index": null,
          "class": null,
          "source": "InaRISK / BNPB"
        },
        "warnings": { "status": "unavailable", "items": [] },
        "inarisk_point_analysis": { "status": "unsupported", "items": [] },
        "evacuation": { "status": "unavailable", "items": [] },
        "checked_at": "<timestamp server ISO-8601>"
      }
    }

Nilai null di atas disengaja sebagai ilustrasi “tidak ada nilai per titik”; bukan skor nol. Contoh harus diperbarui saat kontrak disetujui. available untuk IRBI berarti indeks administratif ditemukan dan labelnya harus menjelaskan bahwa itu indeks kabupaten/kota, bukan risiko titik GPS. Bila posisi akurasi rendah melintasi batas admin, jangan memberi wilayah definitif; kembalikan status unavailable/ambiguous yang disepakati atau minta pengguna memilih wilayah.

## 11. Rancangan matching peringatan dini

Saat ini EarlyWarningController menyaring published, waktu mulai/expiry, dan metadata URL; resource menyertakan area text dan sumber. affected_area tidak memiliki kode administrasi/geometri baku. Mobile content menggabungkan sejumlah sumber dan Flutter memakai heuristik teks area; database snapshot memiliki 7 warning yang semua expired tanpa koordinat. Ini bukan matching nasional yang aman.

Rencana:

1. Inventarisasi provider resmi yang memberi wilayah terdampak terstruktur (kode admin resmi, polygon, atau daftar area dengan ontologi/alias yang terpelihara). Jangan cocokkan sekadar substring nama/alamat.
2. Normalisasi warning di backend ke kode area stabil atau geometri dengan provenance, published_at, starts_at, expires_at, source ID/URL, urgency asli, dan timestamp ingest/update.
3. Match lokasi ke wilayah terdampak berdasarkan boundary data yang sama; validasi masa aktif di server pada saat query. Warning yang tidak punya geometri/kode terstruktur hanya dapat diberi status unsupported untuk matching lokasi, meski tetap boleh tampil pada daftar umum.
4. Jangan infer kejadian dari peringatan dini dan jangan membuat severity/risk baru. Pertahankan urgensi sumber.
5. Sertakan source_status dan alasan partial failure, freshness/checked time; jangan mengubah feed gagal menjadi “tidak ada peringatan”.

Ketersediaan kode geometri seluruh warning resmi nasional **belum diverifikasi**.

## 12. Rancangan routing evakuasi

Alur server: pilih origin current GPS atau saved location → cari maksimal sejumlah kecil shelter yang **operasional, terverifikasi, koordinat valid, dan cakupan cocok** → minta rute per kandidat atau matrix provider → validasi response → urutkan dengan aturan transparan → kirim hasil seragam. Jika data shelter belum layak, endpoint tidak boleh memasarkan kandidat Padang sebagai tujuan operasional.

- Simpan sumber, status verifikasi, verified_at, updated_at, kapasitas, occupancy, fasilitas, status buka/operasional, dan kode admin untuk tiap shelter sebelum dipakai produksi. Saat ini model/table tidak mempunyai atribut provenance verifikasi yang cukup; database operasional kosong.
- Mulai dengan maksimal 5 tujuan terdekat berbasis straight-line sebagai prefilter saja, lalu hitung rute untuk kandidat terpilih. Hasil akhir bisa diurutkan berdasarkan jarak jalan atau durasi; keputusan produk perlu menetapkan prioritas dan hindari menganggap durasi provider sebagai waktu bencana aktual.
- Terapkan connection timeout, response timeout, retry terbatas hanya untuk kegagalan transient dan idempotent request, circuit breaker, caching singkat untuk pasangan origin/destination dengan minimisasi koordinat, serta rate limit. Jangan retry tanpa batas.
- Jika provider tidak mengembalikan rute: route.status=unavailable; duration dan road distance harus null. Jarak garis lurus boleh disajikan terpisah sebagai straight_line_distance_meters, diberi label jelas dan tidak dipakai sebagai jarak perjalanan.
- Route geometry boleh dipetakan bila provider mengembalikannya dan penggunaan/lisensi mengizinkan. Status shelter dan jalur dapat berubah saat bencana; tampilkan timestamp dan peringatan bahwa rute bukan konfirmasi jalan aman/terbuka.

## 13. Perbandingan penyedia routing

| Opsi | Cakupan/akurasi | API, biaya, batas | Self-host dan kecocokan |
|---|---|---|---|
| **OSRM** | Menggunakan data OpenStreetMap; kualitas bergantung pada kelengkapan OSM per daerah dan mode. Tidak ada jaminan jalan lokal/akses bencana benar. | API Route memberi rute dan Table memberi jarak/durasi; tidak ada hosted production SLA dari repositori proyek yang diverifikasi pada audit ini. Jangan bergantung pada demo publik untuk produksi. | Engine open source dapat di-self-host dari extract OSM dan profil car/bike/foot harus diproses di awal. Kontrol dan privasi lebih besar, tetapi operator menanggung compute, update graph, monitoring, dan SLA. [OSRM API](https://github.com/Project-OSRM/osrm-backend/blob/master/docs/http.md), [profil transport](https://github.com/Project-OSRM/osrm-backend/blob/master/docs/profiles.md). |
| **openrouteservice (ORS/HeiGIT)** | Berbasis OSM; kemampuan rute bergantung data, profil, limit jarak, dan aturan hosted. | Hosted membutuhkan API key dan pembatasan request/jarak/waypoint; kuota/biaya akun aktual harus diverifikasi pada dashboard dan syarat terbaru. Endpoint api.openrouteservice.org diumumkan deprecated per 28 April 2026; gunakan dokumentasi host terkini jika kelak dipilih. [Hosted restrictions](https://giscience.github.io/openrouteservice/hosted-api-restrictions), [pengumuman host](https://ask.openrouteservice.org/t/reducing-the-quota-of-deprecated-api-api.openrouteservice.org/8013). | Dapat dijalankan sendiri sebagai JAR atau Docker; menghindari limit hosted tetapi perlu operasi infrastruktur dan preprocessing dataset nasional. [Self-host docs](https://giscience.github.io/openrouteservice/run-instance/index). |
| **GraphHopper** | Hosted Directions API mendukung rute dan output terkait; rute jalan OSM tidak memastikan jalan bencana aman. Perlu uji sampel nasional. | API key diperlukan; pricing credit-based. Halaman harga saat audit memaparkan Free 500 credits/day, Basic 5.000/day €69/month, Standard 15.000/day €199/month, Premium 50.000/day €479/month; harga/terms dapat berubah dan biaya bergantung endpoint/fitur. Verifikasi saat pengadaan. [API docs](https://docs.graphhopper.com/openapi), [pricing](https://www.graphhopper.com/pricing/). | Engine open-source tersedia untuk server mandiri; hosted API adalah produk komersial. Self-host perlu evaluasi biaya dan kapasitas data/proses. [Engine](https://github.com/graphhopper/graphhopper). |

**Rekomendasi:** lakukan proof-of-concept perbandingan ORS hosted melalui proxy Laravel dan OSRM self-host; GraphHopper hosted dapat menjadi pembanding biaya/fitur. Belum pilih provider final sebelum menguji rute di Jawa, Sumatra, Kalimantan, Sulawesi, Papua, kepulauan/ferry, area rural, serta mengecek provider terms, kuota, uptime, pemrosesan koordinat dan pembiayaan. Untuk target kebencanaan jangka panjang, backend terkendali/self-host mengurangi ketergantungan API eksternal, tetapi tetap tidak menjamin jalan aman dan memerlukan operasi infrastruktur. OSM mempunyai attribution/ODbL; routing data berbeda dari layanan tile OSM. [OSM attribution guidelines](https://osmfoundation.org/wiki/Licence/Attribution_Guidelines). Pemeriksaan Geofabrik hanya menunjukkan extract Indonesia tersedia, bukan kualitas jalan nasional terjamin: [Indonesia extract](https://download.geofabrik.de/asia/indonesia.html).

## 14. Kesiapan sumber data nasional

| Data | Kondisi yang diketahui | Gap sebelum produksi |
|---|---|---|
| Boundary dan kode kab/kota | Snapshot IRBI 2025 mempunyai 514 polygon output; metadata audit menyebut 522 boundary source records, 8 dilewati, CRS sumber 3857 ditransformasi ke WGS84. Data bukan tabel DB dan dipakai untuk visualisasi. | Verifikasi kode resmi, daftar wilayah terkini/pemekaran, topologi, hasil point-in-polygon, lisensi/terms, tanggal versi, dan ketepatan join boundary-score. 514 tidak boleh dianggap otomatis lengkap untuk wilayah administrasi terkini. Tetapkan sumber kode stabil resmi dan update process sebelum memperluas. |
| IRBI | Snapshot tingkat kabupaten/kota 2025 tersedia dengan score aggregate dan beberapa nilai ancaman null. | Jangan interpolasi nilai ancaman null. Tahun 2026 tidak dimasukkan pada audit ini karena repository/snapshot yang dibaca menunjukkan IRBI 2025; sumber/tabel 2026 nasional tidak diverifikasi. |
| InaRISK | 12 ImageServer masuk katalog layer untuk tampilan raster. | Metadata/identify/coverage/NoData per service perlu diverifikasi; jangan menganggap operasi raster support query titik atau skala risiko identik. Risiko titik InaRISK belum siap. |
| Peringatan dini | Kode ingest BMKG dan daftar warning tersedia; area terdampak mayoritas teks. Data runtime yang diaudit seluruhnya expired. | Perlu feed/format resmi yang menyediakan kode/geometri terdampak nasional, expiry/freshness, dokumentasi dan terms. Sumber/availability live belum dites. BNPB kejadian dan BMKG warning adalah konsep berbeda. |
| Shelter | Tabel evacuation_posts tersedia namun 0 record. Ada 12 TEA kandidat dari dokumen Padang dan koordinat digitasi unverified. | Perlu daftar terverifikasi BPBD/BNPB/Pemda dan mekanisme operasional update seluruh Indonesia; status, lokasi, kapasitas/fasilitas, validasi lapangan, provenance dan lisensi. Kandidat Padang tidak operasional/nasional. |
| Jaringan jalan | Extract OSM Indonesia tersedia dan berlisensi ODbL dengan attribution. | Audit kualitas jalan, restriction, akses, ferry, perubahan pascabencana dan rural gaps per wilayah; proses pembaruan/hosting belum ditetapkan. OSM routing bukan informasi jalan tertutup/aman terkini. |

## 15. Arsitektur Laravel, website, dan Flutter

```mermaid
flowchart LR
  W[Website: browser GPS / pilihan saved] --> A[Laravel LBS API]
  F[Flutter: Android GPS / pilihan saved] --> A
  A --> V[Validasi freshness, accuracy, consent & rate]
  V --> G[Resolver boundary nasional + IRBI administratif]
  V --> E[Warning adapter berbasis kode/geometri]
  V --> S[Repository pos evakuasi terverifikasi]
  S --> R[Routing adapter Laravel]
  R --> P[ORS / OSRM / GraphHopper]
  A --> DB[(MySQL: saved_locations saja untuk lokasi pilihan)]
  A --> C[Kontrak respons dengan status per sumber]
  C --> W
  C --> F
```

Laravel mengelola aturan bersama, data sumber, izin endpoint, timeout, status dan format respons. Klien hanya mengakuisisi lokasi, meminta consent/permission, memilih GPS vs saved, menampilkan hasil, serta menyediakan retry yang dipicu pengguna. Jangan duplikasi aturan severity, warning matching, wilayah atau jarak di Flutter dan Blade.

## 16. Risiko teknis dan mitigasinya

| Risiko | Mitigasi rencana |
|---|---|
| Pengguna mengira IRBI adalah risiko satu titik | Label eksplisit tingkat kabupaten/kota, tahun, sumber, dan batas interpretasi; jangan gabungkan sebagai skor koordinat. |
| Warning text salah cocok atau expired tampil | Kode admin/geometri tervalidasi, waktu server, status per sumber, dan test alias/boundary; unknown matching = unsupported. |
| Pos tidak ada/salah koordinat atau tidak aktif | Gate hanya data terverifikasi; sumber dan update time; jangan promosikan kandidat sebagai shelter resmi. |
| Location leak via logs/provider | TLS, POST, redact body/query, minimisasi, consent, secrets backend-only, akses terbatas, retention policy. |
| Permission denial menutup aplikasi | Permission diminta saat perlu, edukasi, Settings flow untuk permanently denied, fallback saved/manual, fitur non-LBS tetap tersedia. |
| API/provider down | Timeout/circuit breaker, per-source status, no fabricated values, bounded retry, manual fallback. |
| Migration drift merusak fitur/data | Pulihkan migration historis, clone + backup, bandingkan constraints, staged regular migration, smoke tests, no blind rollback. |
| Provider rute tidak cocok di area bencana | Uji geografi nasional, status “route available” bukan “jalan aman”, operator/user confirmation dan sumber jalan tertutup bila kelak tersedia. |

## 17. Urutan implementasi Phase 2.2 yang disarankan

1. **Gerbang schema:** pulihkan migration historis yang hilang, backup/staging clone, rekonsiliasi pending migrations dan profil/SOS/news tanpa rollback destruktif.
2. **Kontrak dan privasi:** finalisasi request/response, batas umur/akurasi, consent copy, retention/log redaction, abuse limits, guest/auth boundaries.
3. **Data admin:** validasi boundary dan code set nasional, topologi dan point-in-polygon; uji edge/boundary/outside coverage.
4. **Saved location:** migration add-only yang disetujui, model/resource/policy, CRUD owner-only dan penghapusan; tidak menyentuh Current GPS history.
5. **API analyze:** satu service Laravel; hasil IRBI administratif beserta status yang tepat; InaRISK point tetap unsupported sampai operation diverifikasi.
6. **Warning matching:** cari sumber area terstruktur dan normalisasi; active window + sumber; jangan tampilkan expired sebagai active.
7. **Shelter dataset:** definisi schema provenance/verification dan pipeline sumber nasional; jangan aktifkan rekomendasi sebelum data berkualitas cukup.
8. **Routing pilot:** benchmark provider via backend proxy; timeout/quota/privacy/cost; rute tak tersedia tidak punya durasi/jarak jalan.
9. **Integrasi klien:** website kemudian Flutter memakai API dan kontrak yang sama; UI menjelaskan GPS versus saved, error/partial state.
10. **National release gate:** audit coverage, aksesibilitas, security/privacy, performance, recovery, dan smoke test semua platform sebelum menyebut layanan nasional siap.

## 18. Strategi pengujian

- **Laravel unit/feature:** validasi WGS84/invalid/null, umur dan accuracy, source status, area resolver, null IRBI, warning starts/expiry, saved-location ownership (user A tidak dapat baca/edit/delete milik user B), rate limit, serialization tanpa koordinat tersimpan, provider timeout/429/5xx, partial failure, serta idempotensi request bila ada write.
- **Data/GIS:** semua polygon dan kode, CRS, polygon validity, titik interior/border/luar negeri, batas admin bertetangga, satu titik dengan accuracy circle lintas boundary, label level kabupaten/kota dan sumber/tahun.
- **Routing:** provider HTTP fake pada tests; success, no route, timeout, malformed geometry, rate-limit, timeout budget; tidak ada angka route saat unavailable. Manual benchmark kota besar/rural/kepulauan tiap region.
- **Flutter:** mocked service/widget tests untuk permission states, explicit source current/saved, stale GPS, accuracy rendah, network errors, source status, retry, dan tidak menyamakan saved dengan live. Device test Android untuk denied/permanently denied/GPS off/settings/timeout.
- **Web:** browser HTTPS/localhost geolocation allow/deny/timeout, Chrome dan browser lain yang didukung, no permission prompt saat fitur non-LBS, keyboard/accessibility, API timeout/offline.
- **Regression:** GIS Phase 1 12 layer, IRBI 2025/popup, auth, report, SOS, warning dan evacuation list tetap lewat tes yang relevan. Migration di clone staging dan restore backup diuji, tidak di production.
- **Observability/privacy:** periksa log, proxy log, analytics dan error reports memakai fixture koordinat untuk memastikan tidak bocor.

## 19. Rencana backup dan rollback

Sebelum perubahan DB masa depan: ambil backup konsisten full database, simpan binary logs/PITR bila tersedia, verifikasi restore ke staging, catat schema/ledger/count/auto increment/FK/index, dan simpan versi release/code. Terapkan migration satu batch kecil dan smoke tests setelah tiap tahap.

migrate:rollback bukan strategi default: beberapa pending migrations mempunyai down() no-op, migration simulasi menghapus kolom, migration dasar risk_zones dapat drop table, dan migration profil lama berpotensi drop data profil. Gunakan forward-fix yang menjaga data jika perubahan telah dipakai; jika integritas data gagal, restore backup/PITR bersama versi kode yang kompatibel. Seluruh keputusan pemulihan produksi harus mempunyai owner dan jendela maintenance. **Tidak ada backup/restore/rollback dilakukan pada Phase 2.1.**

## 20. File yang kemungkinan perlu diubah pada implementasi berikutnya

Daftar ini indikatif; final file set ditentukan setelah gerbang schema/data disetujui. Tidak ada file di bawah yang diubah dalam Phase 2.1.

### Backend dan data

- routes/api.php
- app/Http/Controllers/Api/ — kandidat controller LBS baru; integrasi dengan EarlyWarningController, EvacuationPostController, IrbiDistrictMapController, ProfileController hanya bila kontrak diputuskan.
- app/Http/Requests/ — request validation untuk analisis, saved locations, routing.
- app/Http/Resources/ — kontrak lokasi/warning/shelter/route.
- app/Models/User.php dan model baru SavedLocation serta relasinya; model EarlyWarning, EvacuationPost hanya untuk atribut yang telah dibuktikan.
- app/Policies/ — ownership saved location.
- app/Services/ — boundary resolver, LbsAnalysisService, warning matcher, shelter query, routing interface/provider adapter; implementasi dipisah per sumber.
- config/ — konfigurasi LBS/provider melalui config/env, secret hanya server-side; jangan hardcode key.
- Migration baru saved_locations dan migration rekonsiliasi hanya setelah schema audit/staging; jangan edit migration yang telah diterapkan.
- resources/data/irbi/irbi_2025_districts.geojson dan source pipeline hanya bila perbaikan/verifikasi dataset diperlukan; perubahan data harus berdasar sumber/versioned.
- Tes tests/Feature dan tests/Unit untuk kontrak, policy, data, adapter, dan regresi GIS.

### Website

- resources/views/reports/create.blade.php untuk reuse browser location helper yang aman bila sesuai.
- resources/views/evacuation-posts/index.blade.php, show.blade.php untuk pemilihan origin, rute dan status sumber.
- resources/views/profile/edit.blade.php atau view lokasi profil yang ditetapkan untuk CRUD saved locations.
- resources/views/risk-map/index.blade.php hanya bila perlu menampilkan konteks IRBI/admin; jangan mengubah stabilisasi Phase 1 tanpa regression.
- JavaScript/CSS yang memang dipakai view tersebut dan browser integration tests.

### Flutter/Android

- mobile/lib/config/api_config.dart untuk base URL per environment (tidak diubah sekarang).
- mobile/lib/profile/location_service.dart, profile_local_data.dart, profile_service.dart, profile_tools_pages.dart, profile_page.dart untuk permission, source distinction, dan saved-location API.
- mobile/lib/reports/report_form_page.dart/report_service.dart, mobile/lib/warnings/*, mobile/lib/evacuation/*, mobile/lib/risk_map/* untuk consumer UI yang relevan, bukan duplikasi aturan.
- mobile/android/app/src/main/AndroidManifest.xml dan MainActivity.kt untuk alur permission native jika perbaikan diperlukan.
- Tes Flutter service/widget dan Android smoke test.

## Hal yang masih belum dapat diverifikasi

- Lima migration saat pending telah dibaca, tetapi prosedur rekonsiliasi belum diuji pada clone database; migration file historis yang hilang belum dipulihkan.
- Akurasi aktual polygon untuk semua titik nasional, kode administrasi terbaru, legalitas redistribusi semua dataset, dan proses update BNPB/BMKG/BPBD belum diverifikasi menyeluruh.
- InaRISK ImageServer identify/raster query tidak dibuktikan untuk seluruh 12 layer.
- Feed warning live, payload area terstruktur, koordinat/expiry tiap sumber, dan service availability tidak diuji pada runtime saat audit.
- API routing/provider, kuota akun, SLA/biaya final, wilayah rute OSM dan suitability jalan darurat belum diuji.
- Browser, emulator/perangkat Android, reverse geocoder, serta alur permission nyata tidak diuji.

## Referensi teknis provider

- [OSRM HTTP API](https://github.com/Project-OSRM/osrm-backend/blob/master/docs/http.md) dan [transport profiles](https://github.com/Project-OSRM/osrm-backend/blob/master/docs/profiles.md).
- [openrouteservice hosted restrictions](https://giscience.github.io/openrouteservice/hosted-api-restrictions), [self-host guide](https://giscience.github.io/openrouteservice/run-instance/index), [host deprecation announcement](https://ask.openrouteservice.org/t/reducing-the-quota-of-deprecated-api-api.openrouteservice.org/8013).
- [GraphHopper API](https://docs.graphhopper.com/openapi), [current pricing](https://www.graphhopper.com/pricing/), [open-source engine](https://github.com/graphhopper/graphhopper).
- [OpenStreetMap attribution guidance](https://osmfoundation.org/wiki/Licence/Attribution_Guidelines), [Indonesia OSM extract](https://download.geofabrik.de/asia/indonesia.html).

## Rekomendasi penutupan Phase 2.1

Phase 2.1 selesai sebagai **dokumen perencanaan**, bukan sebagai implementasi atau bukti bahwa LBS nasional siap. Sebelum Phase 2.2, tinjau kebijakan privasi/consent, ambang akurasi dan freshness, format kode wilayah nasional, kebutuhan multi saved-location, pilihan pilot routing, serta prosedur pemulihan migration. Setelah rencana ini ditinjau dan disetujui, mulai hanya gerbang rekonsiliasi schema dan verifikasi data; jangan meluncurkan matching/routing sebelum sumber nasional dan data operasional lulus validasi.

