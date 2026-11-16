# Final Quality Assurance GIS SIGAP BENCANA — Tahap 1

**Tanggal pemeriksaan:** 15 November 2026 (Asia/Jakarta)  
**Cakupan:** layanan InaRISK, peta web, integrasi peta Flutter/Android, snapshot IRBI 2025, tes GIS, lima kegagalan tes Flutter, dan database `risk_zones`.  
**Batas:** pemeriksaan ini tidak menambah fitur, tidak menjalankan migration, dan tidak menulis ke database runtime.

## 1. Ringkasan

| Area | Status | Hasil |
|---|---|---|
| Tes Laravel GIS dan API | **LULUS** | 9 tes, 96 assertion. |
| Flutter GIS dan analisis statis | **LULUS** historis; **BELUM TERVERIFIKASI** pada pengulangan QA | Laporan remediasi mencatat 3 tes GIS lulus. Pengulangan kali ini macet tanpa keluaran lebih dari 90 detik dan dihentikan; `flutter analyze` lulus. |
| 12 layer InaRISK | **BELUM TERVERIFIKASI** | Katalog mengidentifikasi 12 ImageServer. Lingkungan ini tidak memperoleh respons HTTP live yang konsisten untuk metadata, legenda, dan raster. Kegagalan transport tidak membuktikan layanan BNPB gagal. |
| Website dan Android visual/interaktif | **BELUM TERVERIFIKASI** | Tidak tersedia browser automation atau emulator/perangkat Android. Request lokal halaman web memberi HTTP 200, tetapi bukan pengujian browser. |
| Snapshot IRBI 2025 | **LULUS** untuk jumlah, skor, null, dan label yang diperiksa | 514 polygon dan 514 skor; Belitung Timur berlabel lengkap, skor 112.36, ranking 362. Geometry ada. Tidak tersedia baseline byte-for-byte untuk membuktikan geometri identik sebelum koreksi label. |
| Lima tes Flutter non-GIS | **GAGAL** | Full suite yang dijalankan menghasilkan 14 lulus dan 5 gagal. Tidak ada kegagalan yang berada pada tes GIS. |
| Database | **LULUS** untuk pemeriksaan read-only; **BELUM TERVERIFIKASI** untuk kesiapan tabel `risk_zones` | Tabel kosong, hanya tiga kolom dasar, dan migration pemulihan Pending. Tidak ada migration atau query tulis dijalankan. |

**Rekomendasi:** jangan nyatakan Tahap 1 selesai dulu. Bukti langsung pada browser/perangkat dan pengujian live tiga jenis endpoint untuk semua service masih belum cukup.

## 2. Pemeriksaan 12 service InaRISK

Pemeriksaan eksternal dilakukan 15 November 2026 sekitar **18:13 WIB** melalui alat HTTP browsing. Pada saat itu katalog REST menampilkan 12 service yang dikonfigurasi. metadata, legend, dan `exportImage` kemudian diminta per service. Pengambilan ulang lokal sekitar **18:39 WIB** gagal pada transport/proxy sebelum menghasilkan status HTTP; URL banjir menghasilkan HTTP 521 pada pemeriksaan browsing. Status 521 adalah hasil request alat tersebut, bukan bukti bahwa BNPB menghapus atau mematikan service.

| Layer | Katalog | Metadata REST live | Legend | Raster `exportImage` |
|---|---|---|---|---|
| Banjir — `layer_risiko_banjir` | Tercantum sebagai ImageServer (**LULUS**) | HTTP 521 pada alat browsing; request lokal tidak menerima respons (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP dari alat (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP dari alat (**BELUM TERVERIFIKASI**) |
| Banjir bandang — `layer_risiko_banjir_bandang` | Tercantum sebagai ImageServer (**LULUS**) | Body cache berumur sekitar 4 hari; bukan pemeriksaan live (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) |
| Gempa bumi — `layer_risiko_gempabumi` | Tercantum sebagai ImageServer (**LULUS**) | Body cache berumur sekitar 1 minggu; bukan pemeriksaan live (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) |
| Tsunami — `layer_risiko_tsunami` | Tercantum sebagai ImageServer (**LULUS**) | Body cache berumur sekitar 2 bulan; bukan pemeriksaan live (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) |
| Tanah longsor — `layer_risiko_tanah_longsor` | Tercantum sebagai ImageServer (**LULUS**) | Body cache berumur sekitar 2 minggu; bukan pemeriksaan live (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) |
| Letusan gunung api — `layer_risiko_letusan_gunungapi` | Tercantum sebagai ImageServer (**LULUS**) | Body cache sekitar 1 bulan; extent yang terlihat lebih sempit; bukan pemeriksaan live (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) |
| Kekeringan — `layer_risiko_kekeringan` | Tercantum sebagai ImageServer (**LULUS**) | Body cache sekitar 1 minggu; bukan pemeriksaan live (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) |
| Cuaca ekstrem — `layer_risiko_cuaca_ekstrim` | Tercantum sebagai ImageServer (**LULUS**) | Body cache sekitar 1 minggu; bukan pemeriksaan live (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) | Tidak ada status HTTP (**BELUM TERVERIFIKASI**) |
| Kebakaran hutan dan lahan — `layer_risiko_kebakaran_hutan_dan_lahan` | Tercantum sebagai ImageServer (**LULUS**) | URL tidak dapat diambil; HTTP tidak diketahui (**BELUM TERVERIFIKASI**) | HTTP tidak diketahui (**BELUM TERVERIFIKASI**) | HTTP tidak diketahui (**BELUM TERVERIFIKASI**) |
| Likuefaksi — `layer_risiko_likuefaksi` | Tercantum sebagai ImageServer (**LULUS**) | Cache miss; HTTP tidak diketahui (**BELUM TERVERIFIKASI**) | HTTP tidak diketahui (**BELUM TERVERIFIKASI**) | HTTP tidak diketahui (**BELUM TERVERIFIKASI**) |
| Gelombang ekstrem dan abrasi — `layer_risiko_gelombang_ekstrim_dan_abrasi` | Tercantum sebagai ImageServer (**LULUS**) | URL tidak dapat diambil; HTTP tidak diketahui (**BELUM TERVERIFIKASI**) | HTTP tidak diketahui (**BELUM TERVERIFIKASI**) | HTTP tidak diketahui (**BELUM TERVERIFIKASI**) |
| Multi-bahaya — `layer_risiko_multi` | Tercantum sebagai ImageServer (**LULUS**) | URL tidak dapat diambil; HTTP tidak diketahui (**BELUM TERVERIFIKASI**) | HTTP tidak diketahui (**BELUM TERVERIFIKASI**) | HTTP tidak diketahui (**BELUM TERVERIFIKASI**) |

Untuk metadata yang hanya tersedia dari cache, informasi lama menunjukkan ArcGIS 11.4, satu band F32, pixel 100 m, dan spatial reference WKID 3395. Informasi cache itu bukan metadata live pada tanggal QA dan tidak dipakai untuk menyatakan layanan saat ini sehat. Tidak ada tanggal data layer yang terverifikasi untuk ditampilkan.

**Kesimpulan layer:** daftar katalog dan konfigurasi tersedia; operasi metadata live, legend, serta raster perlu diuji ulang dari jaringan/browser pengguna. Daftar service konfigurasi tidak diubah dan tidak ada layer yang dihapus. Sumber: [katalog REST InaRISK BNPB](https://gis.bnpb.go.id/server/rest/services/inarisk?f=pjson).

## 3. Pengujian website

| Pemeriksaan | Status | Bukti |
|---|---|---|
| Route halaman peta merespons | **LULUS** terbatas | `Invoke-WebRequest http://127.0.0.1:8000/peta-risiko` menghasilkan HTTP 200 dan `text/html`. |
| Basemap benar-benar tampil di browser | **BELUM TERVERIFIKASI** | Tidak ada sesi browser automation/visual yang tersedia. HTTP 200 hanya membuktikan respons HTML. |
| Semua pilihan layer dan pergantian layer | **BELUM TERVERIFIKASI** | Tidak dapat diklik dalam pemeriksaan ini. Konfigurasi Laravel berisi 12 jenis layer. |
| Legenda berubah dan legenda lama hilang | **BELUM TERVERIFIKASI** | Implementasi meminta legenda dari URL layer aktif, namun perilaku browser belum diuji. |
| Pesan error layanan | **BELUM TERVERIFIKASI** | Mekanisme UI ada; belum diuji dengan kegagalan layanan di browser. |
| IRBI kabupaten/kota dan popup | **BELUM TERVERIFIKASI** visual; API **LULUS** lewat tes | Feature test endpoint lulus, tetapi popup belum diperiksa dengan klik pada browser. |

Tes otomatis bukan pengganti browser smoke test.

## 4. Pengujian Flutter Android

| Pemeriksaan | Status | Bukti |
|---|---|---|
| Flutter mengambil katalog dari API Laravel | **LULUS** pada tes service; perangkat **BELUM TERVERIFIKASI** | Tes parsing katalog API mock lulus pada sprint remediasi; pengulangan test runner kali ini macet. |
| Peta tampil di Android | **BELUM TERVERIFIKASI** | Emulator/perangkat tidak tersedia. |
| Ganti layer, legend tunggal, dan error handling | **BELUM TERVERIFIKASI** | Belum ada interaksi Android yang diamati. Kode menggunakan catalog API, ImageServer dan legend URL dari layer aktif. |
| IRBI memakai backend bersama | **LULUS** pada inspeksi kode dan tes API; perangkat **BELUM TERVERIFIKASI** | Flutter menerima `ApiConfig.irbiDistrictMap`; endpoint Laravel yang sama digunakan web dan Android WebView. Tes endpoint IRBI lulus. |

### Checklist smoke test manual Android

Tandai semua langkah berikut sebagai **BELUM TERVERIFIKASI** sampai dilakukan pada emulator/perangkat:

1. Buka halaman Peta Risiko dan pastikan tile OpenStreetMap tampil.
2. Buka pilihan layer dan pilih beberapa jenis bencana; pastikan basemap/zoom tetap ada.
3. Pastikan legenda mengikuti layer aktif dan hanya satu legenda raster tampil.
4. Putuskan akses layanan layer (tanpa mematikan API Laravel); pastikan pesan error terlihat dan aplikasi tidak menyebut data berhasil dimuat.
5. Pilih mode IRBI 2025, ketuk kabupaten/kota, dan periksa nama wilayah, indeks, kategori, tahun, sumber, serta nilai ancaman yang tidak tersedia.
6. Pastikan kegagalan layer InaRISK tidak membuat IRBI mengarang nilai atau menghilangkan basemap.

### Checklist smoke test manual website

Tandai semua langkah berikut sebagai **BELUM TERVERIFIKASI** sampai dilakukan pada browser:

1. Buka `/peta-risiko`, cek basemap, kontrol zoom, dan posisi awal Indonesia.
2. Pastikan semua 12 pilihan layer tersedia; ganti layer beberapa kali.
3. Amati legenda saat pergantian: legenda lama harus hilang, legenda baru harus berasal dari layer aktif.
4. Uji layer yang gagal dimuat; pesan error harus menjelaskan kegagalan dan basemap harus tetap digunakan.
5. Buka mode IRBI 2025, klik kabupaten/kota dan periksa nama, indeks, kategori, tahun, sumber.
6. Pilih ancaman yang datanya `null`; UI harus menyampaikan data tidak tersedia tanpa mengubahnya menjadi nol.

## 5. Validasi snapshot IRBI

Pemeriksaan read-only terhadap `resources/data/irbi/irbi_2025_districts.geojson` dan ranking snapshot menemukan:

| Validasi | Status | Hasil |
|---|---|---|
| Jumlah polygon | **LULUS** | 514 feature; metadata menyatakan 522 batas sumber, 8 dilewati, 514 batas hasil. |
| Jumlah skor aggregate multi-bahaya | **LULUS** | 514 nilai multi-bahaya; 514 pasangan wilayah cocok, tidak ada skor tanpa batas atau batas tanpa skor. |
| Belitung Timur | **LULUS** | Kode 1906, provinsi `KEPULAUAN BANGKA BELITUNG`; skor 112.36, kategori sedang, ranking 362. |
| Geometry Belitung Timur | **LULUS** untuk keberadaan; **BELUM TERVERIFIKASI** untuk identitas byte-for-byte | Feature masih `Polygon` dengan koordinat. Baseline sebelum koreksi label tidak tersedia di repository, sehingga identitas geometri sebelum/sesudah tidak bisa dihitung ulang secara independen. Remediasi sebelumnya hanya mengganti field label provinsi. |
| Nilai ancaman tidak tersedia | **LULUS** | Nilai tetap `null`, bukan 0. Cakupan tersedia/null: banjir 510/4; gempa bumi 514/0; tsunami 274/240; letusan gunung api 132/382; banjir bandang 420/94; gelombang/abrasi 322/192; karhutla 467/47; longsor 455/59; kekeringan 514/0; likuefaksi 381/133; cuaca ekstrem 514/0. |
| Pemisahan IRBI vs raster | **LULUS** pada kontrak/inspeksi kode | IRBI adalah indeks administratif kabupaten/kota; raster InaRISK tetap layer spasial terpisah dan bukan nilai pada setiap koordinat GPS. |
| Dataset 2026 | **TIDAK RELEVAN** untuk snapshot ini | Tidak ditambahkan atau dikarang. UI/data yang diuji tetap menunjuk IRBI 2024/2025. |

Sumber snapshot tercatat di metadata file: [Buku IRBI 2025, tabel multi-bahaya](https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page40.html). Pemeriksaan ini mengonfirmasi integritas lokal yang diminta, bukan verifikasi ulang seluruh angka terhadap setiap tabel publikasi eksternal.

## 6. Investigasi lima Flutter test failure

Full Flutter suite yang dijalankan pada sesi QA ini menghasilkan **14 lulus dan 5 gagal**. Kegagalan diperiksa satu per satu. Tidak ada satu pun file test di bawah yang merupakan tes GIS. Beberapa file sumbernya memiliki perubahan lokal untuk pekerjaan lain, jadi hasil ini tidak cukup untuk menyalahkan perubahan GIS.

| Tes | Expected vs actual | Temuan akar masalah | Status |
|---|---|---|---|
| `news_page_test.dart` — parsing data envelope/category | Expected ID integer `[20, 6, 5, 4]`; model menghasilkan string `['20', '6', '5', '4']`. | `NewsArticle.id` dideklarasikan `String`, dan `fromJson` memang memanggil `.toString()`. Ini mismatch kontrak test/model; tipe string mungkin mendukung ID artikel eksternal. Tidak aman mengganti expected atau tipe sebelum kontrak semua sumber artikel dipastikan. | **GAGAL**; perbaikan perlu keputusan kontrak ID, bukan perubahan GIS. |
| `news_page_test.dart` — artikel edukasi dirender | Gagal pada `pumpAndSettle` sebelum assertion isi artikel. | Test tidak mencapai pemeriksaan teks. `NewsPage` mengubah `_isLoading` setelah request dan cache selesai; `NewsService` juga melakukan operasi secure-storage melalui `OfflineCache`. Runner tidak mengidentifikasi secara pasti future/animasi yang menahan settling. Tidak terbukti sebagai timeout jaringan: test memakai `MockClient`. | **GAGAL**; penyebab settling **BELUM TERVERIFIKASI**. |
| `notification_page_test.dart` — filter kategori | Gagal pada `pumpAndSettle` sebelum interaksi/assertion filter. | `NotificationPage` menunggu preferensi lokal, notifikasi, dan feed peringatan (di-test warning service fake). Loading menampilkan `CircularProgressIndicator`. Penyebab async/plugin/timer yang persis tidak terisolasi; tidak ada bukti kegagalan filter itu sendiri. | **GAGAL**; akar timeout **BELUM TERVERIFIKASI**. |
| `profile_page_test.dart` — field profil bersama | Expected teks `Provinsi`, tetapi finder langsung setelah `pumpAndSettle` menemukan 0; `Alamat Domisili` dan `Jl. Merdeka 10` lolos. | Source `EditProfilePage` memang membangun field Provinsi setelah Alamat Domisili. Test memeriksa label sebelum scroll dan gagal. Mengapa label tidak tercakup finder pada saat itu belum terisolasi; test tidak pernah mencapai `scrollUntilVisible`. | **GAGAL**; sumber memiliki field, akar perbedaan render/finder **BELUM TERVERIFIKASI**. |
| `report_list_page_test.dart` — riwayat SOS saat laporan gagal | Expected exact `Laporan belum dapat dimuat.`; UI tidak merender string exact itu. | Saat SOS tampil bersama error laporan, UI membuat teks `Pembaruan laporan gagal: ${_error}`. Karena itu string pendek test tidak sama dengan salinan UI aktual. Ini mismatch copy/kontrak test, bukan bukti riwayat SOS hilang. | **GAGAL**; mismatch teks terkonfirmasi. |

Keempat tes widget yang memakai `pumpAndSettle`/finder gagal sebelum assertion hasil interaksi penuh. Tidak ada perubahan pada ekspektasi test yang dilakukan. `news_service.dart`, `notification_page.dart`, dan `profile_page.dart` termasuk file lokal yang berubah di worktree tetapi bukan bagian dari daftar perubahan GIS remediasi; diagnosis regression terhadap baseline sebelum perubahan lokal memerlukan commit/base pembanding yang bersih.

## 7. Hasil regresi dan perintah

| Perintah | Hasil aktual | Status |
|---|---|---|
| `php artisan test --compact tests/Feature/RiskMapTest.php tests/Feature/RiskMapLayerFilterTest.php tests/Feature/RiskMapConfigurationApiTest.php tests/Feature/ProvinceBoundaryTest.php tests/Feature/IrbiDistrictMapTest.php` | 9 tes lulus, 96 assertion, 1.448 ms | **LULUS** |
| `flutter analyze --no-pub` (dari `mobile/`) | `No issues found!` | **LULUS** |
| `flutter test --no-pub --reporter expanded test/risk_map_service_test.dart` (dari `mobile/`) | Pengulangan QA macet tanpa output selama lebih dari 90 detik, kemudian dihentikan; tidak ada hasil dari run ini. Laporan remediasi sebelumnya mencatat 3 tes GIS lulus. | **BELUM TERVERIFIKASI** ulang |
| `flutter test --no-pub --reporter expanded` (dari `mobile/`) | 14 lulus, 5 gagal: dua news, satu notification, satu profile, satu report history | **GAGAL** |
| `php artisan migrate:status --no-interaction` | Status migration dibaca; tidak menjalankan migration | **LULUS** sebagai pemeriksaan read-only |
| `Invoke-WebRequest http://127.0.0.1:8000/peta-risiko` | HTTP 200, `text/html; charset=utf-8` | **LULUS** hanya untuk HTTP response; browser **BELUM TERVERIFIKASI** |

Tes Laravel GIS menguji route/API dan snapshot. Itu tidak membuktikan layer eksternal benar-benar terlihat pada browser atau Android.

## 8. Status database — read-only

Laravel Boost menunjukkan MySQL runtime `risk_zones` berisi kolom `id`, `created_at`, dan `updated_at`, mempunyai 0 baris, dan hanya index primary key. Model `RiskZone` ada, tetapi pencarian referensi runtime di `app`, `routes`, `resources`, dan `mobile/lib` hanya menemukan model tersebut; peta aktif menggunakan service InaRISK dan snapshot IRBI, bukan tabel ini. Tes `RiskMapTest` memanipulasi skema hanya dalam konteks test.

Migration `2026_10_24_070712_restore_missing_columns_on_risk_zones_table` berstatus **Pending**. Pemeriksaan status juga menemukan migration lain Pending: sumber early warning, SOS idempotency, perbaikan profile/auto-increment, dan `is_simulation` news. Tidak ada migration yang dijalankan. Tabel `risk_zones` tidak menjadi ketergantungan runtime aktif untuk peta saat ini (**TIDAK RELEVAN** terhadap tampilan GIS saat ini), tetapi belum siap dipakai untuk query zona lokal.

## 9. Pekerjaan tersisa

1. Jalankan ulang metadata, legend, dan export raster 12 service dari jaringan/browser yang dapat menjangkau BNPB; rekam status HTTP per operasi dan waktu per request.
2. Lakukan browser smoke test website memakai checklist di atas, termasuk pergantian semua layer dan popup IRBI.
3. Jalankan checklist Android pada emulator/perangkat; pastikan tidak ada legenda ganda, filter bekerja, dan IRBI tetap dari API Laravel yang sama.
4. Jalankan ulang tes Flutter GIS pada runner yang stabil dan selidiki lima kegagalan non-GIS sebagai pekerjaan terpisah, tanpa mengubah expected value sekadar meluluskan tes.
5. Jika diperlukan untuk modul zona risiko lokal, rencanakan migrasi forward `risk_zones` secara terpisah dengan backup dan persetujuan target database. Jangan reset database.

## 10. Rekomendasi penutupan Tahap 1

**Tahap 1 belum layak ditutup.** Tes otomatis backend GIS dan analisis statis Flutter lulus, snapshot IRBI memenuhi pemeriksaan integritas lokal, dan HTTP halaman merespons. Namun raster/legend live seluruh service belum terbukti, visual/interaksi website dan Android belum diuji, dan pengulangan tes Flutter GIS macet. Tutup tahap setelah butir 1–3 dan tes Flutter GIS menghasilkan bukti yang dapat direproduksi. Lima kegagalan non-GIS perlu ditangani atau diberi keputusan eksplisit sebelum rilis yang mensyaratkan suite penuh hijau.
