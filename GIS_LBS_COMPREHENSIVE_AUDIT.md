# Audit Menyeluruh GIS dan LBS SIGAP BENCANA

Tanggal audit: 14 November 2026  
Ruang lingkup: repository Laravel dan Flutter, REST API, migration dan skema MySQL yang tersambung, serta katalog ArcGIS REST InaRISK.  
Jenis pekerjaan: audit read-only. Tidak ada kode aplikasi, environment, maupun data database yang diubah.

## 1. Ringkasan Eksekutif

Proyek sudah memiliki peta risiko InaRISK, daftar lokasi evakuasi, deteksi GPS, reverse geocoding untuk formulir laporan web/mobile, feed peringatan, dan API bersama. Beberapa alur tampil dan terhubung ke sumber data, tetapi sistem belum melakukan analisis GIS/LBS menyeluruh berdasarkan titik pengguna.

Temuan paling penting:

1. Peta risiko web dan Android memuat layanan raster `ImageServer` BNPB secara langsung. Katalog REST yang diperiksa mencantumkan 12 service risiko yang dikonfigurasi, semuanya sebagai `ImageServer`. Metadata langsung gempa bumi dan tanah longsor terbaca; permintaan metadata langsung banjir mendapat HTTP 521 selama pemeriksaan, sehingga ketersediaan aktual seluruh operasi metadata/legenda belum dapat disimpulkan hanya dari daftar katalog.
2. Legenda statis kategori tinggi/sedang/rendah di web dan Flutter tidak berasal dari legenda InaRISK, dan ditampilkan bersamaan dengan legenda resmi yang dimuat Android. Itu berisiko memberi arti kelas yang keliru untuk raster terpilih.
3. Tabel MySQL runtime `risk_zones` hanya mempunyai `id`, `created_at`, `updated_at` dan kosong. Migration pemulihan kolomnya masih `Pending`. Peta risiko tetap tampil karena mengambil raster InaRISK langsung, bukan memakai tabel ini.
4. Tabel `evacuation_posts` di database runtime kosong. Saat ini situs dan API menyertakan 12 kandidat tempat evakuasi dari CSV perencanaan. Semua 12 koordinat berstatus `digitized_unverified`; kode menampilkan peringatan bahwa lokasi itu belum diverifikasi dan bukan panduan evakuasi. Kandidat ini belum boleh dianggap posko aktif resmi.
5. Mobile menghitung jarak garis lurus ke lokasi evakuasi dengan Haversine dan mengurutkan daftar setelah lokasi tersedia. Web dapat menghitung jarak garis lurus pada bagian pratinjau kandidat. Belum ada perhitungan rute/jarak jalan maupun rekomendasi keselamatan berdasarkan jaringan jalan.
6. Layanan peringatan memeriksa status dan masa berlaku, tetapi endpoint tidak menerima lokasi pengguna untuk menyaring wilayah. Kolom lokasi warning bersifat opsional; cakupan utama juga disimpan sebagai teks `affected_area`. Database runtime memiliki 7 early warning, tetapi 0 memenuhi status published dan jendela waktu mulai/kedaluwarsa pada saat query audit.
7. Mobile dan web menggunakan API/backend Laravel yang sama untuk laporan, peringatan database, dan pos evakuasi. Peta InaRISK sendiri diakses langsung oleh browser/WebView dari ArcGIS, bukan melalui backend Laravel. Pencarian lokasi di peta risiko mobile saat ini hanya tampilan disabled.

Kesimpulan: fondasi visual GIS tersedia, dan fondasi LBS untuk memperoleh lokasi serta menemukan kandidat evakuasi terdekat sebagian tersedia. Belum terbukti ada identifikasi risiko per koordinat, geofilter peringatan, peta kejadian publik, ataupun navigasi evakuasi berbasis rute. Sebelum menambah fitur, selesaikan konsistensi database, verifikasi koordinat posko, satukan sumber legenda, dan tetapkan kebijakan lokasi/peringatan.

## 2. Gambaran Arsitektur Sistem

| Bagian | Implementasi yang ditemukan |
|---|---|
| Website | Laravel 13.38.0, PHP 8.3; halaman Blade dan JavaScript/Leaflet. Route peta risiko, evakuasi, peringatan, serta laporan terdapat di `routes/web.php`. |
| Backend | Laravel REST API; 28 route API tercatat oleh `php artisan route:list --path=api`. Endpoint publik dan endpoint `auth:sanctum` digunakan sesuai data/aksi. |
| Mobile | Flutter; `http` untuk REST API, secure storage untuk sesi/lokasi tersimpan, dan Android `PlatformView` berbasis WebView untuk peta Leaflet. |
| Database | MySQL pada koneksi aplikasi yang diperiksa melalui Laravel Boost. Struktur runtime tidak sepenuhnya sesuai migration dan status migration. |
| Peta risiko | OSM sebagai basemap; 12 layanan InaRISK/BNPB berbentuk ArcGIS ImageServer dipanggil langsung dari Blade atau WebView Android menggunakan Esri Leaflet. |
| Lokasi perangkat | Browser Geolocation API di web; Android permission + `LocationManager` dan `Geocoder` melalui `MethodChannel` di mobile. |
| Evakuasi | Record terverifikasi seharusnya berasal dari `evacuation_posts`; sumber saat ini kosong. Kandidat historis/perencanaan dibaca dari CSV repository dan dikirim API sebagai kumpulan terpisah. |

## 3. Hasil Audit Website Laravel

### GIS

- `resources/views/risk-map/index.blade.php` membuat peta Leaflet dengan basemap OpenStreetMap dan memasang `L.esri.imageMapLayer` untuk service yang dipilih. Filter layer membaca `config/risk_map.php`.
- Halaman menampilkan metadata sumber, pesan cakupan, dan meminta legenda dari operasi REST `/legend?f=json`. Metadata tanggal di konfigurasi bernilai `null`; UI secara jujur menyatakan tanggal tidak dicantumkan.
- Peta risiko tidak menggambar lokasi `disaster_reports`, `early_warnings`, `evacuation_posts`, atau record `risk_zones`. Tidak ditemukan API publik untuk titik kejadian pada peta risiko. Tempat evakuasi memiliki halaman/peta tersendiri.
- Legenda HTML “Legenda Zona Risiko SIGAP BENCANA” memakai warna kategori generik. Legenda tersebut tidak dibentuk dari legenda service aktif. Ini tidak selaras dengan keterangan bahwa legenda resmi mengikuti raster yang dipilih.
- Service langsung diakses dari browser. Keberhasilan bergantung pada jaringan, CORS, ketersediaan server BNPB, dan skrip eksternal Leaflet/Esri Leaflet. Pesan kegagalan menjaga basemap tetap tampak.

### LBS

- `resources/views/reports/create.blade.php` meminta izin melalui `navigator.geolocation.getCurrentPosition`, memasukkan latitude/longitude ke formulir, lalu meminta alamat perkiraan ke Nominatim/OpenStreetMap. Alamat diberi status perkiraan dan pengguna diminta meninjau.
- `resources/views/evacuation-posts/index.blade.php` juga dapat meminta posisi browser untuk menaruh penanda pengguna dan menghitung jarak garis lurus kandidat terdekat. Pesan UI menyebut koordinat awal kandidat belum diverifikasi dan hasil bukan rute perjalanan.
- Akses browser memerlukan izin pengguna dan secure context (localhost atau HTTPS). Audit kode tidak membuktikan izin diberikan atau GPS browser bekerja pada perangkat tertentu.
- Tidak ada alur yang mengambil koordinat web lalu meminta backend melakukan pencarian risiko atau geofilter peringatan. Data warning yang wilayahnya hanya berupa teks tidak cukup untuk analisis spasial otomatis.

### Integrasi dan halaman data

- `app/Http/Controllers/Web/EvacuationPostController.php` membaca record database dan menambahkan `EvacuationPlanningDestinationService::all()` dari CSV.
- Controller memeriksa rentang koordinat dan hanya mengirim marker dengan koordinat valid. Marker record database dan kandidat perencanaan dibedakan.
- Bagian web pratinjau menghitung jarak kandidat menggunakan rumus Haversine di JavaScript. Jarak itu berupa garis lurus, bukan rute jalan.
- Form laporan menyimpan koordinat dan alamat yang dimasukkan/diperkirakan pengguna; server memvalidasi latitude `[-90,90]` dan longitude `[-180,180]` di `app/Http/Controllers/Web/DisasterReportController.php`.

## 4. Hasil Audit Mobile Flutter

### GIS

- `mobile/lib/risk_map/risk_map_page.dart` menanam `AndroidView` bertipe `sigap/risk-map`. `mobile/android/app/src/main/kotlin/com/example/mobile/RiskMapPlatformView.kt` membangun peta Leaflet/OSM dan menggunakan daftar 12 service InaRISK yang saat ini ditulis ulang di Kotlin.
- Web dan Android menggunakan katalog, nama service, kelas layanan `ImageServer`, dan jenis bahaya yang sama. Namun daftar mobile ditulis terpisah dari `config/risk_map.php`, sehingga perubahan katalog pada satu platform dapat tidak terbawa ke platform lain.
- Peta Android meminta metadata dan legenda resmi per service. Di lapisan Flutter atasnya, `RiskMapPage._riskLegendCard()` tetap menggambar legenda tetap “Zona Risiko SIGAP BENCANA” dengan kategori tinggi/sedang/rendah. Ini bukan legenda yang dikembalikan REST dan dapat bertentangan dengan legenda resmi di WebView.
- Kotak “Cari Lokasi...” pada `risk_map_page.dart` adalah `TextField(enabled: false)`: belum dapat mencari alamat, memindahkan peta ke lokasi, atau menghubungkan posisi GPS pengguna ke peta risiko.
- `PlatformView` peta risiko hanya diberikan untuk Android; platform lain menampilkan pemberitahuan bahwa peta tersedia pada Android.

### LBS

- `MainActivity.kt` meminta izin `ACCESS_FINE_LOCATION` dan `ACCESS_COARSE_LOCATION`, mencari posisi dari GPS/network provider, memiliki timeout, dan mencoba alamat dengan Android `Geocoder`. Izin lokasi Android dideklarasikan di `mobile/android/app/src/main/AndroidManifest.xml`.
- `mobile/lib/profile/location_service.dart` memvalidasi format koordinat dan menyimpan lokasi terakhir ke `flutter_secure_storage`. Layanan sendiri tidak menjamin lokasi terbaru; pemanggil perlu memilih antara posisi terakhir tersimpan dan permintaan GPS baru.
- Form laporan mobile menaruh koordinat GPS dan alamat dari Geocoder pada formulir, lalu mengirim data ke `/api/reports`. Jika alamat tidak tersedia, koordinat tetap dapat digunakan dan alamat perlu dilengkapi manual.
- `mobile/lib/evacuation/evacuation_page.dart` memulihkan lokasi terakhir, menyediakan deteksi lokasi, menghitung Haversine, dan mengurutkan pos/kandidat berdasarkan jarak. Angka kandidat diberi tanda perkiraan. Tidak ditemukan routing jalan atau pemrosesan geospasial server.
- Jika perangkat tidak memberi izin, layanan lokasi nonaktif, lokasi tidak didapat, atau Geocoder gagal, Android mengembalikan error/alamat null. Aplikasi tidak memiliki mekanisme offline tile untuk layer InaRISK/OSM; halaman peta menyatakan peta memerlukan koneksi internet.

## 5. Hasil Audit Backend REST API

### Route dan akses yang relevan

| Method / path | Controller | Akses dan fungsi GIS/LBS |
|---|---|---|
| `GET /api/v1/evacuation-posts` | `Api\EvacuationPostController@index` | Publik; mengembalikan record database dan properti `planning_candidates` terpisah. Tidak menerima titik origin, bbox, radius, atau paging pencarian. |
| `GET /api/v1/warnings` | `Api\EarlyWarningController@index` | Publik; active/published, belum kedaluwarsa, sudah mulai, dan punya metadata URL sumber. Tidak ada filter lokasi. |
| `GET /api/v1/mobile/warnings` | `Api\MobileContentController@warnings` | Publik; menggabungkan warning database, feed BMKG nowcast, insiden BNPB, dan gempa BMKG. Respons menandai `kind`, sumber, serta status; tidak menyaring berdasarkan lokasi pengguna. |
| `GET /api/reports`, `POST /api/reports`, `GET /api/reports/{id}` | `Api\DisasterReportController` | Dalam `auth:sanctum`. Daftar/detail dibatasi ke user pemilik; create hanya masyarakat dan memvalidasi rentang koordinat. Tidak ada endpoint peta kejadian publik. |
| `GET /api/user`, `PATCH /api/user`, `POST /api/logout` | `AuthController`/`ProfileController` | Dalam `auth:sanctum`; data pengguna/perubahan profil membutuhkan token. |
| `/api/v1/operations/*` | Controller operasi | Dilindungi role middleware pada route operasi. Bukan API GIS publik. |

Daftar route API lengkap saat audit menampilkan 28 route. Tidak ditemukan endpoint `/api/.../risk-zones`, endpoint analisis titik risiko, ataupun endpoint peta kejadian publik. Dokumen `docs/API_DESIGN.md` sendiri menandai endpoint `risk-zones`, incidents, dan filter spasial sebagai rancangan, bukan endpoint terdaftar.

### Validasi, format, dan batas akses

- Laporan dan SOS memvalidasi rentang koordinat di controller. API laporan mengikat kepemilikan ke pengguna autentikasi. Namun `DisasterReportController` mengembalikan model/raw paginator, sehingga output API dapat memuat kolom internal termasuk path media/status internal; ini risiko minimisasi data untuk endpoint privat, bukan endpoint publik.
- `EvacuationPostResource` memeriksa koordinat dan menandai `has_valid_coordinates`; kandidat CSV diberi `record_type=planning_candidate`, `is_planning_candidate=true`, dan `has_verified_coordinates=false`.
- `EarlyWarningController` mengeluarkan peringatan aktif berdasar status/waktu dan URL sumber, tetapi memakai `affected_area` teks. Koordinat warning dapat null. Tidak cukup untuk menentukan apakah pengguna berada di dalam wilayah yang terdampak.
- Endpoint warning mobile menambahkan feed insiden tanpa masa berlaku (`expires_at: null`) dan memisahkan `kind=incident` dari `kind=warning`. Insiden bukan peringatan aktif dan semestinya diperlakukan berbeda di UI.
- Tidak ada backend geocoding. Web meminta Nominatim dari browser, sedangkan mobile menggunakan Android Geocoder. Provider serta hasil alamat dapat berbeda; alamat bukan identitas spasial presisi.
- `mobile/lib/config/api_config.dart` menetapkan base URL tetap `http://192.168.37.183:8000/api`. Untuk penggunaan jaringan non-development, alamat LAN tidak portabel dan HTTP tidak mengenkripsi token maupun koordinat.

## 6. Hasil Audit Database

Skema runtime dibaca secara read-only melalui Laravel Boost; `php artisan migrate:status` juga hanya membaca status.

| Tabel | Skema/isi yang teramati | Arti untuk GIS/LBS |
|---|---|---|
| `risk_zones` | Runtime hanya `id`, `created_at`, `updated_at`; jumlah row 0. | Migration awal mendesain nama, jenis, risk level, titik, radius, sumber/tanggal, dan active. Migration `2026_10_24_070712_restore_missing_columns_on_risk_zones_table` berstatus Pending. Model `RiskZone` tetap mengharapkan kolom-kolom tersebut. Skema ini bukan sumber peta aktif saat ini. |
| `evacuation_posts` | Kolom sesuai migration; jumlah row 0. | Tidak ada posko database untuk ditampilkan; keluaran saat ini mengandalkan kandidat CSV perencanaan. |
| `early_warnings` | Kolom memiliki latitude/longitude nullable, `affected_area`, waktu dan status; 7 row, 0 memenuhi published + mulai + belum kedaluwarsa pada query audit. | Peringatan saat ini tidak menyediakan data aktif dalam database; geofilter tidak tersedia. |
| `early_warning_sources` | Tabel dan kolom sumber terlihat di runtime. | Migrasi `2026_10_24_190235_create_early_warning_sources_table` masih Pending walaupun tabel sudah ada; status skema/migration tidak sinkron. |
| `disaster_reports` | Titik latitude/longitude decimal, alamat, waktu, status, user FK; migration memiliki indeks pasangan koordinat. | Data dapat dipetakan secara teknis, tetapi belum ada endpoint publik/tampilan layer kejadian dalam peta risiko. |
| `notifications` | `related_type`/`related_id` dan user FK, tanpa geometri. | Menyimpan aktivitas pengguna, bukan sumber GIS atau geofence. |
| `incident_histories` | FK opsional ke report/SOS dan actor; tidak punya lokasi sendiri. | Titik perlu diambil dari objek induknya apabila suatu saat dimasukkan ke peta. |

Migration yang masih `Pending` menurut runtime: restore risk zone columns, early warning sources, SOS idempotency keys, repair user profile fields, repair SOS auto-increment counters, dan penanda simulasi berita. Beberapa objek/kolom yang berkaitan sudah terlihat di runtime meski migrasinya Pending. Ini menandakan migration history tidak dapat dipakai sebagai satu-satunya bukti skema; deployment perlu rekonsiliasi terkontrol. Audit ini tidak menjalankan migration.

## 7. Hasil Audit GIS

### Sumber dan tipe layer

- Katalog resmi `https://gis.bnpb.go.id/server/rest/services/inarisk?f=pjson` mencantumkan seluruh service yang dipakai kode untuk banjir, banjir bandang, gempa bumi, tsunami, tanah longsor, letusan gunung api, kekeringan, cuaca ekstrem, karhutla, likuefaksi, gelombang ekstrem/abrasi, dan multi-bahaya sebagai `ImageServer`.
- Implementasi memakai adapter Esri Leaflet `imageMapLayer`, bukan mengubah ImageServer menjadi pola XYZ. Ini sesuai dengan tipe layanan yang terdaftar.
- Metadata langsung service gempa bumi dan tanah longsor berhasil dibaca; keduanya menunjukkan `bandCount: 1`, `pixelType: F32`, `bandNames: Band_1`, dan tidak menyatakan colormap/raster attribute table. Metadata tanggal juga tidak dinyatakan oleh UI. Permintaan metadata langsung banjir mengalami HTTP 521 saat pemeriksaan; itu bukti gangguan pada waktu audit, bukan bukti endpoint dihapus.
- Katalog service membuktikan nama dan tipe service tercantum, tetapi tidak membuktikan semua request gambar/legenda selalu sukses, cakupan data pada setiap zoom, freshness data, atau kesesuaian interpretasi kelas untuk seluruh wilayah Sumatera Barat.

### Kesesuaian visualisasi

- Data InaRISK dipakai untuk layer risiko yang diseleksi. Layer bahaya, kerentanan, dan kejadian tidak masuk ke daftar filter risk di `config/risk_map.php`.
- REST legend digunakan di web dan Android, tetapi legenda statis UI mengklaim kelas risiko generik yang tidak dibuktikan sebagai kelas layer aktif. Kategori “tinggi/sedang/rendah” jangan dipakai untuk menafsirkan raster `Band_1` kecuali service legend atau metadata kelas mendukungnya.
- Data lokal `risk_zones` tidak memiliki geometri polygon pada rancangan migration (hanya koordinat pusat dan radius perkiraan). Saat ini tabel runtime bahkan belum memiliki kolom tersebut. Lingkaran radius bukan batas resmi zona.
- Basemap dan layer risiko tidak menyediakan offline cache yang ditemukan. Cakupan layer dicek dengan extent metadata, tetapi extent luas tidak berarti setiap piksel dalam area punya nilai.

## 8. Hasil Audit LBS

| Tahapan alur lokasi | Website | Mobile | Status sistem |
|---|---|---|---|
| Meminta izin lokasi | Geolocation API browser | Android runtime permission fine/coarse | Ada di kode; belum diuji perangkat/browser nyata pada audit ini. |
| Mendapat koordinat | Browser memasukkan koordinat ke form | Android `LocationManager` melalui MethodChannel | Implementasi terlihat; akurasi/availability runtime belum terverifikasi. |
| Mengubah ke alamat | Reverse geocoding Nominatim untuk form laporan dan label perkiraan | Android `Geocoder` | Ada, provider dan format berbeda antar platform; hasil bisa tidak tersedia. |
| Menentukan risiko titik pengguna | Tidak ada query raster/polygon/API berdasarkan titik | Tidak ada query risiko; peta tidak memakai GPS pengguna | Belum diimplementasikan/terverifikasi. |
| Memfilter peringatan menurut lokasi | Tidak ada | Tidak ada | Belum diimplementasikan. API hanya mengirim kumpulan warning/incident. |
| Mencari evakuasi dekat | Haversine untuk pratinjau kandidat | Haversine dan urutkan daftar pos/candidate | Jarak garis lurus; sumber kandidat tidak terverifikasi. |
| Menentukan rute aman | Tidak ditemukan | Tidak ditemukan | Belum tersedia. |
| Ketika offline | Form dapat mempertahankan koordinat jika alamat lookup gagal; peta online tidak memuat | Lokasi tersimpan dapat ditampilkan kembali; peta OSM/InaRISK tidak punya offline tile | Mode offline GIS tidak tersedia; lokasi cached bukan posisi saat ini. |

LBS sekarang berarti terutama “mendapat lokasi perangkat dan menghitung jarak geometris”. Belum berarti “menilai risiko lokasi saat ini”, “memastikan peringatan berdampak pada pengguna”, atau “menentukan rute evakuasi yang aman”.

## 9. Evaluasi Integrasi Dua Platform

| Fitur/data | Website | Mobile | Keselarasan |
|---|---|---|---|
| Autentikasi/data laporan | Web session ke Laravel | Sanctum bearer ke Laravel | Backend sama; API laporan mengikat daftar/detail ke user. |
| Peta risiko | Leaflet + Esri Leaflet, config PHP | Leaflet + Esri Leaflet di Android WebView, konfigurasi ditulis ulang | Service yang dimaksud sama; konfigurasi duplikat rawan drift; legenda statis mobile dan web tidak otoritatif. |
| Pos evakuasi | Database + kandidat CSV perencanaan | Endpoint API yang juga mengirim kandidat dari service CSV | Data dan aturan sumber sama; table kosong membuat yang terlihat hanya kandidat perencanaan. |
| Lokasi pengguna | Browser Geolocation + Nominatim | Android GPS/Network + Geocoder | Output/geocoder berbeda, tetapi laporan keduanya mengirim koordinat ke backend. |
| Kedekatan evakuasi | Haversine pratinjau kandidat | Haversine untuk daftar dan detail | Sama-sama jarak garis lurus, bukan waktu/rute jalan; kandidat ditandai perkiraan. |
| Peringatan | Feed/controller Laravel dan service BMKG | API Laravel yang sama untuk warnings mobile | Masa berlaku ditangani; tidak ada personalisasi/filter lokasi di kedua platform. |
| Insiden di peta | Tidak ditemukan layer kejadian di peta risiko | Tidak ditemukan layer kejadian di peta risiko | Belum ada. |
| Offline | Tile eksternal online | Tile eksternal online | Tidak ada peta offline di kedua platform. |

## 10. Fitur yang Sudah Berfungsi Menurut Kode dan Pemeriksaan

- Route peta risiko tersedia untuk web dan memuat basemap OSM serta pilihan 12 jenis layer InaRISK (`config/risk_map.php`, `resources/views/risk-map/index.blade.php`).
- Android menampilkan peta risiko melalui PlatformView dan memilih layer dari daftar yang sama secara konseptual (`RiskMapPlatformView.kt`).
- Metadata/legend REST dipanggil dan ada fallback/error status di kedua implementasi peta.
- Halaman/API tempat evakuasi menyajikan record database dan memisahkan kandidat perencanaan; API publik terdaftar di `routes/api.php`.
- Mobile menghitung dan mengurutkan jarak garis lurus jika ada lokasi pengguna dan koordinat tempat.
- Form laporan web/mobile memakai koordinat GPS dan validasi rentang koordinat server.
- Warning API membatasi record database ke status aktif waktu dan URL sumber. Test suite memiliki tes aturan masa berlaku warning.
- Tes repository mencakup route/filter peta, daftar kandidat posko, koordinat/API laporan, dan warning aktif; audit ini tidak menjalankan tes tersebut.

## 11. Fitur yang Belum Selesai

- Penggunaan hasil InaRISK untuk mengidentifikasi nilai/kelas risiko pada koordinat pengguna.
- Geofilter peringatan berdasarkan titik/poligon/wilayah terstruktur.
- Peta kejadian bencana yang aman untuk publik dan memakai status verifikasi/kebijakan privasi.
- Database posko evakuasi terverifikasi dan freshness kapasitas/status operasional.
- Rute/jarak tempuh ke tempat evakuasi dan pemeriksaan apakah rute/tujuan aman untuk bencana terkait.
- UI pencarian/centering lokasi di peta risiko mobile; kontrol cari lokasi saat ini nonaktif.
- Offline map data yang bisa digunakan saat kehilangan jaringan.
- Satu sumber konfigurasi layer dan legenda yang konsisten antara Blade dan Android.
- Sinkronisasi migration runtime, khususnya skema `risk_zones`.

## 12. Fitur yang Belum Terverifikasi

- Keberhasilan tiap 12 service untuk mengambil metadata, gambar raster, dan legenda pada browser/Android serta wilayah Sumatera Barat. Katalog tersedia, tetapi metadata banjir gagal 521 saat audit.
- Ketepatan kelas/warna InaRISK dan tanggal pembaruan semua layer. REST metadata yang diperiksa tidak memberikan tanggal data yang dipakai UI.
- Izin lokasi, akurasi GPS, reverse geocoding, dan perilaku timeout pada perangkat Android tertentu atau browser yang digunakan pengguna.
- Apakah user dapat mengakses raster BNPB dari jaringan tempat aplikasi dijalankan (CORS, proxy, kebijakan jaringan, dan reliabilitas eksternal).
- Validitas lapangan 12 koordinat kandidat TEA serta kondisi kapasitas, status, jalur, aksesibilitas, dan keamanan bangunan.
- Kesetaraan hasil geocoder antara Android dan browser, termasuk penggunaan alamat untuk membantu operator.
- Respons API waktu nyata dari semua platform; audit ini hanya meninjau route/kode dan agregat data runtime.

## 13. Permasalahan dan Risiko Teknis

| Tingkat | Temuan dan bukti | Dampak | Rekomendasi |
|---|---|---|---|
| Tinggi | Legenda tetap tinggi/sedang/rendah ditampilkan bersama legenda REST (Blade `risk-map/index.blade.php`, Flutter `risk_map_page.dart`, legenda asli `RiskMapPlatformView.kt`). | Pengguna dapat salah membaca kelas raster atau menganggap radius/warna sebagai batas resmi. | Gunakan hanya legenda service aktif. Jika legend tidak tersedia, tampilkan teks “Legenda resmi tidak tersedia”, bukan kategori buatan. |
| Tinggi | `risk_zones` runtime hanya tiga kolom timestamps; migration pemulihan Pending. | Model/fitur yang suatu saat membaca tabel dapat gagal; status migrasi dan database berbeda. | Rekonsiliasi migration terhadap backup dan skema aktual terlebih dahulu. Jangan menjalankan migration sebelum rencana dan tes pada salinan DB. |
| Tinggi | Tidak ada analisis risiko berbasis GPS atau geofilter warning. | Janji “informasi sesuai lokasi” belum dipenuhi; semua orang mendapat feed peringatan yang sama. | Tetapkan sumber geometri wilayah warning dan aturan matching sebelum membangun endpoint personalisasi. |
| Tinggi | `evacuation_posts` runtime kosong; 12 kandidat dari CSV memiliki koordinat unverified. | Tampilan kandidat dapat disalahartikan sebagai tempat evakuasi operasional jika disclaimer terlewat. | Verifikasi lapangan/otoritas, kapasitas, status, pemilik, tanggal validasi, akses, dan data rute sebelum mempublikasikan sebagai pos resmi. |
| Tinggi sebelum produksi | `mobile/lib/config/api_config.dart` memakai HTTP dan IP LAN tetap. | Tidak portabel; token dan koordinat tidak terlindungi TLS di jaringan. | Gunakan konfigurasi per environment dan endpoint HTTPS sebelum distribusi di luar jaringan development. |
| Sedang | Layer list ditulis dua kali; web PHP config dan string JS Android. | Risiko service/label berbeda antar platform. | Buat satu kontrak/config yang dikirim backend ke kedua platform atau tambahkan mekanisme validasi konsistensi. |
| Sedang | Jarak Haversine hanya garis lurus. | Tidak menggambarkan rute, hambatan, kondisi bencana, atau waktu tempuh. | Tampilkan label “jarak garis lurus”; rute memerlukan data jalan dan validasi risiko rute. |
| Sedang | Data tanggal InaRISK tidak tampak tersedia di konfigurasi; service external bisa gagal. | Kesegaran dan cakupan data tidak bisa dipastikan pengguna. | Tampilkan metadata yang benar-benar tersedia, waktu pemeriksaan sumber, dan status stale/failure secara jelas. |
| Sedang | Web menggunakan Nominatim dari client; Android menggunakan Geocoder perangkat. | Hasil alamat berbeda dan layanan alamat memerlukan koneksi, terpisah dari GPS. | Simpan koordinat sebagai sumber lokasi utama; beri atribusi geocoder dan perlakukan alamat sebagai label perkiraan. |
| Sedang | Migration runtime berstatus Pending meski beberapa tabel/kolom ada. | Deployment dan migrasi berikutnya berisiko berbeda antar mesin. | Buat audit migrasi/backup terpisah dan cocokkan setiap pending migration dengan data runtime; bukan dengan migrate:fresh. |

## 14. Rekomendasi Pengembangan

| Prioritas | Masalah | Bukti | Dampak | Solusi yang direkomendasikan | Platform |
|---|---|---|---|---|---|
| P1 | Legenda salah sumber | Dua legenda statis versus legend REST | Interpretasi risiko menyesatkan | Hilangkan legenda statis dan hubungkan UI hanya ke legend service aktif; cek fallback per layer | Web + mobile |
| P1 | Database risk zone tidak cocok migration | Schema runtime vs `RiskZone`, pending migration | Fitur lokal tidak bisa andal | Rekonsiliasi aman pada salinan DB, lalu rencanakan migration tambahan/backfill sesuai data; jangan menjalankan sebelum ditinjau | Backend/DB |
| P1 | Kandidat evakuasi belum terverifikasi dan tabel kosong | Query agregat DB + CSV status `digitized_unverified` | Rekomendasi bisa membahayakan jika disalahartikan | Validasi koordinat/status dengan otoritas BPBD/pemilik data; bedakan kandidat dari pos aktif secara visual/API | Web + mobile + data |
| P2 | Belum ada risiko pada koordinat pengguna | Tak ada query/API raster point identify/geometri | LBS inti belum terbentuk | Tetapkan metode resmi: layanan identify/raster function InaRISK atau polygon risk dataset; dokumentasikan kelas, skala, cakupan, ketidakpastian sebelum expose nilai | Backend + GIS |
| P2 | Belum ada warning lokasi | warning API tak menerima koordinat/filter wilayah | Warning tidak dipersonalisasi | Dapatkan geometri wilayah terdampak resmi; implementasikan point-in-polygon atau pencocokan wilayah baku; tetap sediakan feed umum | Backend + dua platform |
| P2 | Evakuasi hanya jarak garis lurus | Haversine di web/mobile | Kedekatan tidak setara akses | Pertahankan label jarak lurus; tahap lanjutan gunakan routing jalan dan hindari rute melewati hazard/penutupan | Mobile + web |
| P3 | Tidak ada peta insiden publik | Tidak ada route/resource incidents publik; laporan scoped owner | Peta tidak menunjukkan kejadian terverifikasi | Putuskan model publikasi, anonimisasi, status minimal verified, pembulatan koordinat, dan retention; baru buat resource/API | Backend + dua platform |
| P3 | Satu konfigurasi peta belum terpusat | config PHP vs Kotlin JS list | Perubahan tidak konsisten | Sajikan katalog map dari Laravel atau generated shared asset; simpan fallback jelas ketika API config gagal | Backend + dua platform |
| P4 | HTTP LAN dan tidak ada offline tiles | `api_config.dart`; WebView remote tiles | Token/lokasi tidak aman dan peta hilang saat offline | HTTPS dan environment configs; evaluasi lisensi/ukuran/ketentuan penggunaan sebelum offline map cache | Mobile/backend |
| P5 | Belum ada verifikasi perangkat dan integrasi eksternal dalam audit | Pemeriksaan saat ini statis + metadata eksternal parsial | Tidak terbukti berfungsi di jaringan/perangkat target | Tambah QA: izin GPS, denied/approximate, service timeout, raster/legend fallback, API contracts, dan uji koordinat acuan | Dua platform |

## 15. Roadmap Pengembangan Bertahap

1. **Stabilkan sumber dan tampilan GIS:** selesaikan rekonsiliasi database tanpa menghapus data; hilangkan legenda statis yang tidak otoritatif; verifikasi seluruh metadata/legend InaRISK, termasuk cakupan Sumatera Barat.
2. **Pastikan data lokasi evakuasi dapat dipercaya:** validasi koordinat dan status melalui sumber/otoritas yang berwenang; pindahkan data yang disetujui ke record resmi `evacuation_posts`; sediakan tanggal verifikasi dan status kapasitas.
3. **Finalisasi kebutuhan LBS:** pilih definisi “risiko di sekitar”, sumber geometri warning, radius/administrative boundary, privasi dan consent, serta perilaku bila koordinat atau jaringan tidak tersedia.
4. **Implementasikan analisis spasial server:** API yang menerima koordinat tervalidasi dan memberikan sumber/versi/tanggal data serta ketidakpastian. Hindari mengarang skor dari nilai pixel tanpa metadata kelas.
5. **Personalisasi peringatan dan evakuasi:** setelah geometri resmi tersedia, filter warning menurut area dan hitung pos terdekat. Rute aman hanya setelah data jaringan jalan/penutupan/hazard rute tersedia.
6. **Samakan kontrak web/mobile:** satu konfigurasi layer, satu definisi legenda, satu aturan jarak/status, dan endpoint yang dipakai kedua klien.
7. **Uji dan siapkan operasi:** uji eksternal provider saat tersedia, kasus izin ditolak/GPS mati/offline, koordinat batas, data kosong/stale, authorization, sanitasi data publik, serta TLS/environment produksi.

## 16. Skenario Pengujian

Audit ini tidak menjalankan test suite. Tes terkait yang sudah tersedia di repository:

- `tests/Feature/RiskMapTest.php`: peta tamu/autentikasi dan penanganan skema zona risiko tidak lengkap.
- `tests/Feature/RiskMapLayerFilterTest.php`: opsi filter 12 jenis dan label sumber/tanggal.
- `tests/Feature/EvacuationPostApiTest.php`: API publik, data pos, 12 kandidat dan penanda koordinat kandidat unverified.
- `tests/Feature/EvacuationPostPageTest.php`: halaman daftar, kandidat dan disclaimer.
- `tests/Feature/EarlyWarningApiTest.php`: warning aktif/kedaluwarsa dan feed warning BMKG.
- `tests/Feature/DisasterReportApiTest.php`, `tests/Feature/WebDisasterReportTest.php`: otorisasi pemilik, validasi koordinat dan laporan.

Rencana pengujian lanjutan:

1. **REST InaRISK:** untuk semua 12 layer, cek katalog, metadata, legend, request gambar pada beberapa titik uji Sumatera Barat, HTTP/CORS, extent dan fallback. Catat waktu pengecekan serta endpoint yang gagal.
2. **Legenda:** pastikan hanya legenda layer yang aktif muncul; tidak ada kelas tinggi/sedang/rendah generik saat service tidak menyediakannya.
3. **Tabel:** bandingkan `migrate:status`, `SHOW CREATE TABLE`/schema, FK/index, dan record counts pada salinan DB; jangan menguji dengan reset database pengguna.
4. **Evakuasi:** koordinat valid/null/out-of-range, record aktif/nonaktif, kandidat vs resmi, sort berdasarkan jarak, zero results, dan perbedaan jarak garis lurus/rute.
5. **GPS Android/browser:** permission first grant/denied/approximate, lokasi stale, GPS dan network provider tidak tersedia, timeout, Geocoder null/offline, serta alamat tanpa koordinat valid.
6. **Warning geofence (setelah implementasi):** titik di dalam/luar/batas poligon, warning mulai nanti/kedaluwarsa, geometri hilang, lokasi tidak diberikan, dan area yang beririsan.
7. **Privasi/API:** guest/auth, owner/non-owner, role, koordinat di luar rentang, payload tanpa lokasi, rate limit, dan field internal yang tidak boleh dipublikasikan.
8. **Lintas platform/offline:** cocokkan data dan konfigurasi web-mobile; bedakan cache lokasi terakhir dari lokasi terkini; pastikan UI tidak menyebut peta online tersedia saat offline.

## Catatan Pemeriksaan Aktual

- `php artisan route:list --path=api --except-vendor`: berhasil, menampilkan 28 route.
- `php artisan migrate:status --no-interaction`: berhasil sebagai pemeriksaan read-only; menunjukkan migration risk-zone repair, warning-source, beberapa repair, dan `is_simulation` masih Pending.
- Laravel Boost database schema: berhasil membaca MySQL runtime.
- Query agregat read-only: `evacuation_posts` 0 record; `risk_zones` 0 record; `early_warnings` 7 record dengan 0 record lolos jendela status/waktu.
- Dataset repository: CSV draft memiliki 12 destinasi dan CSV koordinat memiliki 12 koordinat `digitized_unverified`, 0 `verified`.
- Pemeriksaan eksternal: katalog InaRISK menyebut seluruh 12 konfigurasi sebagai ImageServer; metadata gempa dan longsor terbuka; metadata banjir gagal HTTP 521. Browser/peta langsung dan perangkat Android tidak diuji.
- Tidak ada `php artisan test`, `flutter test`, `flutter analyze`, migration, atau perubahan database dijalankan dalam audit ini.

## Sumber eksternal yang diperiksa

- [Katalog ArcGIS REST InaRISK/BNPB](https://gis.bnpb.go.id/server/rest/services/inarisk?f=pjson)
- [Metadata ImageServer risiko gempa bumi](https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_gempabumi/ImageServer?f=pjson)
- [Metadata ImageServer risiko tanah longsor](https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_tanah_longsor/ImageServer?f=pjson)
- [Metadata ImageServer risiko banjir](https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_banjir/ImageServer?f=pjson) — HTTP 521 saat diperiksa.

