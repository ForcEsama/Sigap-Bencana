# Panduan Manual Smoke Test GIS SIGAP BENCANA

Panduan ini membantu developer menguji peta melalui Google Chrome dan Android. Ini adalah **prosedur pengujian**, bukan bukti bahwa semua langkah telah berhasil. Catat hasil dan lampirkan screenshot saat tes benar-benar dilakukan.

## 1. Persiapan website dan backend

### Prasyarat

- Repository SIGAP BENCANA terbuka pada komputer developer.
- PHP, Composer, ekstensi PHP yang dipakai aplikasi, dan MySQL/Laragon tersedia.
- Koneksi internet tersedia untuk OpenStreetMap, ArcGIS REST InaRISK/BNPB, serta font/CDN yang dipakai halaman.
- Konfigurasi lokal `.env` sudah disiapkan developer. Periksa `APP_KEY`, `APP_URL`, koneksi database, dan session/cache driver secara lokal. **Jangan menyalin nilai rahasia `.env` ke laporan atau screenshot.** Tidak ada migration yang perlu dijalankan untuk smoke test ini.
- Jangan mengubah `.env`, konfigurasi jaringan, atau konfigurasi layer hanya untuk membuat tes tampak lulus. Jika alamat jaringan saat ini tidak cocok, hentikan dan minta persetujuan untuk menyesuaikannya.

### Jalankan server Laravel

Dari root repository:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

Biarkan terminal server tetap terbuka. Host `0.0.0.0` membuat server development dapat menerima koneksi dari perangkat LAN/emulator yang diarahkan kepadanya. Jika MySQL dipakai oleh session/cache atau layanan halaman saat ini, pastikan service Laragon terkait sudah berjalan. Perintah di atas tidak menjalankan migration.

### URL dan kebutuhan login

Halaman peta web adalah:

```text
http://127.0.0.1:8000/peta-risiko
```

Route `/peta-risiko` bersifat publik dan tidak membutuhkan login. Peta dan API katalog/IRBI juga dapat diuji sebagai guest.

Endpoint API Laravel yang dipakai halaman:

```text
GET http://127.0.0.1:8000/api/v1/map/risk-layers
GET http://127.0.0.1:8000/api/v1/map/irbi-districts
```

Katalog publik tidak memerlukan token login. Endpoint IRBI mengirim data peta administratif yang juga dipakai Flutter. Untuk cek cepat, buka kedua URL tersebut di Chrome; keberhasilan respons JSON hanya membuktikan API merespons, bukan peta telah berhasil digambar.

Konfigurasi 12 layer InaRISK berada di `config/risk_map.php`. Jangan mengganti URL saat smoke test. API katalog menyajikan service URL, metadata URL, legend URL, jenis service, sumber, dan fallback legend untuk frontend.

## 2. Persiapan Flutter/Android

### Menjalankan aplikasi

Pastikan emulator/perangkat Android terdeteksi:

```powershell
cd mobile
flutter devices
```

Jalankan menggunakan ID yang ditampilkan oleh perintah tersebut:

```powershell
flutter run -d <device-id>
```

Jika dependency belum tersedia, `flutter pub get` dapat dijalankan dari folder `mobile`. Jangan menerima perubahan dependency yang tidak terkait smoke test; periksa perubahan `pubspec.lock`/`pubspec.yaml` setelahnya.

Setelah aplikasi terbuka, pilih **Masuk sebagai Guest** bila halaman Welcome meminta pilihan, lalu buka tab **Map/Peta**. Peta dapat dilihat tanpa login. Login tidak diperlukan untuk menguji katalog layer maupun IRBI.

### API base URL dan akses jaringan

Saat panduan ini dibuat, `mobile/lib/config/api_config.dart` memakai konstanta berikut:

```text
http://192.168.18.31:8000/api
```

Artinya alamat katalog mobile saat ini dibentuk menjadi `/v1/map/risk-layers`, sedangkan IRBI menjadi `/v1/map/irbi-districts` di bawah base URL tersebut. Pastikan alamat IP itu memang alamat komputer yang menjalankan Laravel dan dapat dijangkau dari Android. Jangan mempublikasikan IP jaringan atau detail konfigurasi internal di screenshot publik.

- Pada perangkat fisik, perangkat dan komputer biasanya harus berada di jaringan yang sama; firewall komputer juga harus mengizinkan koneksi ke port 8000.
- Pada Android Emulator standar, `10.0.2.2` adalah alias khusus menuju loopback komputer host menurut dokumentasi resmi Android. Kode proyek saat ini tidak membaca `--dart-define` untuk base URL; untuk memakai alias tersebut perlu perubahan konstanta di `api_config.dart`. Panduan ini tidak melakukan perubahan itu. Minta persetujuan sebelum mengganti alamat jaringan.
- Jangan memakai `localhost` atau `127.0.0.1` di aplikasi Android untuk mengakses server komputer: alamat itu menunjuk ke perangkat/emulator itu sendiri. Pengecualian alias emulator host dijelaskan di atas.

Untuk memastikan target backend sama dengan website:

1. Jalankan hanya satu Laravel server pada port 8000.
2. Bandingkan alamat host pada `ApiConfig.baseUrl` dengan host yang dapat dijangkau dari perangkat.
3. Dari browser Android, buka endpoint katalog menggunakan host tersebut, misalnya `http://<host-komputer>:8000/api/v1/map/risk-layers`, dan pastikan JSON berisi 12 layer yang sama dengan hasil Chrome komputer.
4. Buka halaman Map di aplikasi dan periksa terminal server Laravel. Cocokkan request `/api/v1/map/risk-layers` serta `/api/v1/map/irbi-districts` dengan waktu membuka peta. Bila terminal tidak memperlihatkan request, jangan menyimpulkan aplikasi sudah memakai backend yang benar; gunakan pencatatan jaringan Android Studio/ADB yang tersedia di lingkungan developer.

### Permission lokasi

Android manifest mendeklarasikan izin lokasi, tetapi permission GPS tidak diperlukan untuk menampilkan basemap, layer risiko, katalog, atau IRBI administratif. Jangan mengaktifkan layanan GPS atau mengubah permission demi tes ini. Jika OS meminta izin dari fitur lain, catat prompt tersebut; pengujian lokasi berada di luar smoke test GIS ini.

## 3. Checklist Google Chrome — website

Gunakan Chrome komputer dengan DevTools (`F12`) dan tab **Network** terbuka. Aktifkan **Preserve log** agar request saat pergantian layer tidak hilang. Mulai dari kondisi jaringan normal.

1. Buka `http://127.0.0.1:8000/peta-risiko` dalam keadaan logout/guest. Halaman harus terbuka tanpa redirect login atau HTTP error.
2. Pastikan basemap OpenStreetMap terlihat, kontrol zoom tersedia, serta peta terpusat di Indonesia.
3. Pilih mode **Layer Risiko InaRISK**. Buka dropdown dan pastikan tersedia 12 pilihan yang terdaftar di tabel pada bagian 5.
4. Pilih satu layer, tunggu sampai status loading selesai. Pastikan raster layer terlihat pada cakupan yang tersedia. Periksa request `.../ImageServer/exportImage` di Network bila browser menampilkannya; respons harus berupa gambar/raster yang berhasil, bukan halaman error ArcGIS.
5. Catat legenda aktif sebelum berpindah layer. Pilih layer lain. Pastikan raster berubah dan legenda diperbarui sesuai layer baru.
6. Setelah beberapa pergantian, pastikan legenda dari layer sebelumnya tidak tertinggal atau ditumpuk dengan legenda baru. Saat loading, legend lama seharusnya tidak disajikan sebagai legend layer aktif.
7. Uji kegagalan secara terbatas memakai Chrome DevTools **Network request blocking** untuk URL service ImageServer yang sedang dipilih. Jangan memblokir host Laravel atau OSM. Pastikan UI menampilkan pesan/fallback yang jelas dan basemap/kontrol tetap berfungsi. Hapus aturan blocking setelah tes dan muat ulang halaman.
8. Pilih mode **IRBI Kabupaten/Kota 2025**. Pastikan kontrol tahun menunjukkan 2025 dan polygon administratif Indonesia dimuat dari endpoint IRBI Laravel.
9. Klik beberapa kabupaten/kota. Popup harus menunjukkan nama wilayah, jenis indeks/ancaman yang dipilih, nilai indeks dan kategori bila tersedia, tahun 2025, serta sumber InaRISK/BNPB.
10. Pilih ancaman yang datanya tidak tersedia pada wilayah yang dipilih. Nilai harus ditampilkan sebagai data tidak tersedia/kosong sesuai UI; **jangan tampil sebagai 0**. Nilai 0 hanya valid jika memang tercatat 0 dari sumber.
11. Periksa Console. Catat exception JavaScript, CORS, tile, metadata, legend, atau popup yang muncul; screenshot Console dan Network tanpa cookie/token.

**Pembedaan wajib:** layer InaRISK adalah visualisasi raster spasial; IRBI adalah indeks administratif kabupaten/kota. Popup IRBI bukan estimasi risiko pada setiap koordinat GPS.

## 4. Checklist Android — emulator/perangkat

Sebelum tes, buka terminal Laravel dan catat host/port yang berjalan. Pastikan `ApiConfig.baseUrl` menunjuk ke host tersebut dan perangkat bisa menjangkaunya. Jangan mengubah konfigurasi jaringan di tengah tes tanpa persetujuan.

1. Buka browser Android dan minta `http://<host-komputer>:8000/api/v1/map/risk-layers`. Respons JSON harus menampilkan 12 layer. Catat URL yang dipakai dan bandingkan host/konten dengan Chrome komputer.
2. Jalankan aplikasi, pilih **Guest** jika diperlukan, lalu buka tab **Peta**.
3. Pastikan basemap OSM tampil dan kontrol peta dapat dipakai. Tidak diperlukan izin lokasi untuk tahap ini.
4. Tekan kontrol layer/filter, lalu pilih beberapa jenis bencana. Tunggu status loading selesai dan pastikan layer berubah tanpa membuat peta blank atau kehilangan basemap.
5. Periksa bagian legenda. Hanya legenda untuk layer raster aktif yang terlihat; legenda layer sebelumnya tidak tertinggal dan tidak ada legenda raster ganda di dalam WebView maupun Flutter overlay.
6. Jika memungkinkan, blokir hanya host/service ImageServer pada jaringan test atau gunakan DevTools WebView/Network Inspector. Pastikan pesan error muncul dan bukan klaim layer berhasil. Jangan putuskan seluruh internet jika tujuan tesnya membedakan kegagalan BNPB dari kegagalan Laravel/OSM.
7. Pindah ke **IRBI 2025**, pilih jenis indeks, tunggu polygon dan ringkasan risiko dimuat.
8. Ketuk beberapa kabupaten/kota. Popup harus berisi nama daerah, nilai/kategori yang tersedia, tahun, dan sumber.
9. Uji satu data ancaman null. Pastikan aplikasi menyatakan data tidak tersedia, bukan menampilkan angka nol.
10. Periksa terminal Laravel pada waktu membuka peta. Pastikan request katalog dan endpoint IRBI berasal dari perangkat dan menuju Laravel server yang sama dengan website. Jika akses jaringan gagal, catat host, perangkat/emulator, dan status HTTP tanpa mengubah konfigurasi.
11. Simpan screenshot peta awal, layer aktif beserta legend, popup IRBI, dan kondisi error yang diuji.

## 5. Pengujian katalog dan 12 layer InaRISK

### Periksa tiap operasi secara terpisah

Jangan menganggap katalog tercantum berarti metadata, legend, dan raster berhasil. Isi satu hasil terpisah pada setiap kolom:

- **Katalog:** respons `GET /api/v1/map/risk-layers` memuat ID/label layer satu kali dan URL service yang sesuai. Cocokkan dengan katalog REST resmi BNPB.
- **Metadata:** buka URL metadata di kolom tabel. Catat HTTP status dan waktu. Respons harus JSON ArcGIS yang dapat dibaca; catat tipe ImageServer, extent/cakupan, band/pixel bila ada, dan spatial reference. Jangan pakai body cache lama sebagai verifikasi live.
- **Legenda:** buka operasi `/legend?f=json`. Catat HTTP status dan apakah service mengirim item legend yang dapat dipakai. Bila endpoint mengembalikan legend kosong/tidak tersedia, nilai itu harus dicatat apa adanya; kemudian verifikasi fallback UI.
- **Raster:** cara utama adalah memilih layer di halaman SIGAP dan melihat request aktual `exportImage` di Network. Catat HTTP status, `Content-Type`, ukuran/hasil gambar, dan apakah area Indonesia berada dalam extent layer. Secara opsional, buka operasi `exportImage` memakai bbox yang berada di dalam extent metadata serta `bboxSR`/`imageSR` yang sesuai. Jangan menggunakan hasil kosong di luar extent sebagai bukti service gagal.

Template URL operasi untuk tiap service:

```text
Metadata: <service-url>?f=pjson
Legend:   <service-url>/legend?f=json
Raster:   <service-url>/exportImage?bbox=<xmin>,<ymin>,<xmax>,<ymax>&bboxSR=<wkid>&size=800,600&imageSR=<wkid>&format=png32&f=image
```

Untuk Raster, ganti bbox dengan area yang masuk dalam extent metadata. Pastikan `wkid` yang dipilih valid untuk request tersebut. Peta dapat memiliki area tanpa data raster; bedakan respons image yang valid tetapi transparan/kosong dari HTTP/network/server error.

### Lembar hasil manual per layer

Tuliskan waktu pemeriksaan dan status HTTP di kolom hasil, misalnya `LULUS — HTTP 200, 18:42 WIB`. Gunakan `GAGAL` hanya jika request yang sesuai benar-benar gagal di jaringan pengujian. Gunakan `BELUM DITES` bila langkah belum dilakukan. Jika proxy/firewall menghalangi, catat bahwa transport tidak menghasilkan HTTP status; jangan menyimpulkan service BNPB gagal.

| Jenis layer | URL service | Langkah katalog / indikator | Katalog: hasil / HTTP / waktu | Metadata: hasil / HTTP / waktu | Legend: hasil / HTTP / waktu | Raster: hasil / HTTP / waktu | Catatan |
|---|---|---|---|---|---|---|---|
| Banjir | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_banjir/ImageServer` | Cari ID `banjir` pada API katalog; tercantum satu kali dan URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Banjir bandang | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_banjir_bandang/ImageServer` | Cari ID `banjir_bandang`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Gempa bumi | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_gempabumi/ImageServer` | Cari ID `gempa_bumi`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Tsunami | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_tsunami/ImageServer` | Cari ID `tsunami`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Tanah longsor | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_tanah_longsor/ImageServer` | Cari ID `tanah_longsor`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Letusan gunung api | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_letusan_gunungapi/ImageServer` | Cari ID `letusan_gunung_api`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Kekeringan | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_kekeringan/ImageServer` | Cari ID `kekeringan`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Cuaca ekstrem | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_cuaca_ekstrim/ImageServer` | Cari ID `cuaca_ekstrem`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Kebakaran hutan dan lahan | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_kebakaran_hutan_dan_lahan/ImageServer` | Cari ID `kebakaran_hutan_lahan`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Likuefaksi | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_likuefaksi/ImageServer` | Cari ID `likuefaksi`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Gelombang ekstrem dan abrasi | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_gelombang_ekstrim_dan_abrasi/ImageServer` | Cari ID `gelombang_abrasi`; URL cocok. | ____ | ____ | ____ | ____ | ____ |
| Multi-bahaya | `https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_multi/ImageServer` | Cari ID `multi_bahaya`; URL cocok. | ____ | ____ | ____ | ____ | ____ |

### Ringkasan operasi katalog

| Endpoint | Hasil manual | HTTP status dan waktu | Catatan |
|---|---|---|---|
| `https://gis.bnpb.go.id/server/rest/services/inarisk?f=pjson` | ____ | ____ | Pastikan nama service sesuai dengan 12 baris di atas. |
| `http://<host-laravel>:8000/api/v1/map/risk-layers` | ____ | ____ | Pastikan API Laravel mengirim 12 entri dan URL tiap service cocok. |

## 6. Lembar hasil IRBI

Uji endpoint terlebih dahulu, lalu UI pada web dan Android. Endpoint menggunakan backend Laravel yang sama; popup/ringkasan harus tetap menyatakan bahwa nilai IRBI berlaku pada unit kabupaten/kota.

| Pemeriksaan | Website | Android | Catatan / bukti |
|---|---|---|---|
| `GET /api/v1/map/irbi-districts` merespons GeoJSON yang dapat dibaca | ____ | ____ | HTTP status, waktu, jumlah feature yang diterima: ____ |
| Mode/tahun IRBI 2025 tersedia dan terpilih | ____ | ____ | ____ |
| Batas kabupaten/kota seluruh Indonesia tampak dan dapat dipilih | ____ | ____ | Catat area yang tidak tergambar atau tertutup. ____ |
| Popup memuat nama kabupaten/kota | ____ | ____ | Nama wilayah: ____ |
| Popup memuat jenis indeks/ancaman dan nilai jika tersedia | ____ | ____ | Jenis dipilih: ____; nilai: ____ |
| Kategori berasal dari data (bukan kategori buatan UI) | ____ | ____ | Kategori: ____ |
| Tahun dan sumber ditampilkan | ____ | ____ | Harus menunjukkan 2025 dan sumber InaRISK/BNPB. |
| Nilai null tidak berubah menjadi nol | ____ | ____ | Wilayah/ancaman yang dites: ____; hasil yang tampil: ____ |
| Ringkasan tinggi/sedang/rendah/data belum tersedia konsisten dengan filter | ____ | ____ | ____ |
| Kegagalan API menampilkan status/error dan tidak mengarang data | ____ | ____ | ____ |

Gunakan data snapshot sebagai nilai administratif. Jangan menafsirkan indeks IRBI kabupaten/kota sebagai risiko di koordinat GPS, dan jangan mencampur IRBI dengan raster InaRISK.

## 7. Mengambil dan menyimpan bukti screenshot

Untuk setiap screenshot, sertakan nama platform, waktu lokal, mode (InaRISK/IRBI), layer/tahun/filter, dan status hasil. Ambil gambar yang menunjukkan kontrol/legend/popup yang sedang diuji. Untuk error, sertakan bagian pesan dan status request di Network/Logcat bila tersedia.

- **Chrome:** gunakan `Win+Shift+S` atau DevTools screenshot. Sertakan URL halaman tanpa query/token sensitif. Screenshot Network harus memperlihatkan nama request, status HTTP, dan waktu; hilangkan cookie, header Authorization, serta informasi akun.
- **Android:** gunakan screenshot emulator atau tombol perangkat. Catat model emulator/perangkat, versi Android, dan koneksi (Wi-Fi/data) tanpa mencantumkan kredensial jaringan. Untuk aplikasi, sertakan layer aktif dan legend; untuk error sertakan pesan di layar serta request terkait dari Android Studio/ADB bila tersedia.
- Simpan bukti pada folder hasil QA yang disepakati tim, dengan nama seperti `web-layer-banjir-20261115-184200.png` atau `android-irbi-popup-20261115-184500.png`. Jangan menimpa screenshot sebelumnya.
- Jangan sertakan `.env`, token Sanctum, cookie sesi, alamat rumah, nomor telepon, atau data personal dalam screenshot.

## 8. Format pencatatan error

Salin format ini untuk setiap kejadian:

```text
ID tes:
Platform/browser/perangkat:
Tanggal dan waktu (WIB):
Mode dan layer/tahun/filter:
Langkah sebelum error:
Hasil yang diharapkan:
Hasil aktual:
URL endpoint (hapus token/query sensitif):
HTTP status / Content-Type / waktu respons:
Pesan error UI:
Console / Logcat / Network detail:
Jaringan (Wi-Fi/data/offline; tanpa password):
Screenshot/bukti:
Apakah request mencapai Laravel:
Apakah request mencapai gis.bnpb.go.id:
Kesimpulan sementara: aplikasi / Laravel / jaringan-proxy / service sumber / belum diketahui
```

Jika DevTools menunjukkan `ERR_TUNNEL_CONNECTION_FAILED`, timeout proxy, DNS, atau tidak ada HTTP status, catat sebagai masalah transport/jaringan yang belum terlokalisasi. Jangan tandai layanan BNPB gagal hanya berdasarkan respons proxy.

## 9. Kriteria hasil

- **LULUS:** langkah dilakukan dan bukti sesuai indikator; catat status HTTP/time atau screenshot yang mendukung.
- **GAGAL:** hasil aktual bertentangan dengan indikator dan tersedia bukti yang dapat diulang (request/UI/log/screenshot).
- **BELUM DITES:** langkah belum dilakukan atau tidak tersedia perangkat/jaringan/bukti. Jangan menyebutnya lulus.
- **TIDAK DAPAT DIPASTIKAN:** transport gagal sebelum status HTTP atau penyebab belum diketahui; sertakan pesan jaringan dan jangan atribusikan ke BNPB/aplikasi tanpa bukti.

Smoke test dianggap cukup untuk review ketika semua 12 baris layer memiliki pemeriksaan katalog, metadata, legend, dan raster yang tercatat; checklist browser dan Android dijalankan; popup IRBI diuji pada kedua platform; serta setiap kegagalan memiliki bukti dan klasifikasi penyebab sementara. Status **BELUM DITES** pada layer/operasi kritis berarti QA Tahap 1 belum dapat dinyatakan selesai.

## Sumber dan referensi proyek

- [Laporan re-audit GIS Tahap 1](GIS_PHASE_1_REAUDIT_REPORT.md)
- [Laporan remediasi GIS Tahap 1](GIS_PHASE_1_REMEDIATION_REPORT.md)
- [Laporan final QA GIS Tahap 1](GIS_PHASE_1_FINAL_QA_REPORT.md)
- [Katalog ArcGIS REST InaRISK BNPB](https://gis.bnpb.go.id/server/rest/services/inarisk?f=pjson)
- [Dokumentasi resmi Android Emulator: alamat jaringan dan alias host `10.0.2.2`](https://developer.android.com/studio/run/emulator-networking-address)
