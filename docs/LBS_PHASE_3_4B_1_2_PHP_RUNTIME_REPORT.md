# Phase 3.4B.1.2 — PHP CLI and Filesystem Runtime Diagnosis

**Tanggal pemeriksaan:** 20 November 2026  
**Project:** `C:\laragon\www\sigap-bencana`  
**Status akhir:** **NOT READY** untuk menjalankan PHPUnit; Pint hanya terverifikasi dalam mode pemeriksaan tanpa penulisan.

## Ringkasan

Pemeriksaan ini membuktikan bahwa PHP CLI yang ditemukan adalah PHP 8.3.33 dari instalasi Laragon. Artisan yang dipanggil melalui `php artisan` juga berjalan dengan binary tersebut. Keempat file yang diperiksa memiliki path kanonis yang benar, terdeteksi ada, dan dapat dibaca lewat `fopen()` serta `file_get_contents()`, tetapi fungsi metadata PHP `is_readable()` dan `is_writable()` mengembalikan `false` untuk semuanya.

Penyebab langsung PHPUnit gagal telah dibuktikan: PHPUnit 12.5.39 memanggil `is_readable()` untuk bootstrap dan melempar `Cannot open bootstrap script` ketika hasilnya false. Ini menjelaskan kegagalan bootstrap walaupun pembacaan file biasa berhasil. Penyebab tingkat sistem yang membuat hasil pemeriksaan akses PHP bertentangan dengan operasi baca **belum dapat dipastikan**. ACL yang diperiksa memberikan `Modify` kepada `NT AUTHORITY\Authenticated Users`, sehingga bukti saat ini tidak menunjukkan penolakan ACL Windows sederhana.

Pint 1.32.1 berhasil menjalankan `--test` pada satu file PHP tanpa menulis file. Kemampuan menjalankan formatter Pint yang menulis perubahan belum diuji dan tidak diklaim berhasil.

## 1. Runtime yang diperiksa

| Pemeriksaan | Hasil |
|---|---|
| `Get-Command php` / `where.exe php` | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` |
| `PHP_BINARY` | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` |
| `PHP_VERSION` | `8.3.33` |
| PHP SAPI CLI | `cli` |
| `php --ini` | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.ini`; tidak ada direktori tambahan yang dipindai |
| `php artisan --version` | Berhasil; Laravel Framework `13.38.0` |
| PHP-CGI yang tersedia | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php-cgi.exe`, versi `8.3.33` |
| Identitas PowerShell | `desktop-qlvhabn\dirga` |
| `get_current_user()` | String kosong; fungsi ini mengembalikan pemilik skrip menurut PHP dan tidak mengidentifikasi token proses Windows |

Perintah `php artisan` dijalankan melalui resolusi `php` di atas, sehingga binary untuk pemanggilan Artisan pada pemeriksaan ini sama dengan PHP CLI. Keberadaan PHP-CGI versi sama hanya terverifikasi dari binary yang tersedia; binary dan konfigurasi proses web Laragon yang sedang melayani aplikasi tidak berhasil dipastikan.

Konfigurasi terkait pada CLI: `open_basedir` kosong/tidak dibatasi, `disable_functions` kosong, `include_path` adalah `.;C:/laragon/etc/php/pear`, `sys_temp_dir` dan `upload_tmp_dir` tidak ditetapkan. Tidak ditemukan bukti bahwa `open_basedir` atau fungsi yang dinonaktifkan menyebabkan gejala ini.

## 2. Pemeriksaan filesystem PHP

Seluruh path relatif diresolusikan dari working directory `C:\laragon\www\sigap-bencana`. `realpath()` menghasilkan lokasi dalam project yang diharapkan; item PowerShell menunjukkan atribut `Archive` dan tidak melaporkan target/link. Tidak ada indikasi symlink atau perbedaan canonical path pada file yang diuji.

| Path | `is_file` | `file_exists` | `is_readable` | `is_writable` | `stat` | `fopen` baca | `file_get_contents` |
|---|---:|---:|---:|---:|---:|---:|---:|
| `vendor/autoload.php` | true | true | false | false | berhasil, 748 byte | berhasil | berhasil |
| `vendor/bin/phpunit` | true | true | false | false | berhasil, 3.689 byte | berhasil | berhasil |
| `vendor/bin/pint` | true | true | false | false | berhasil, 3.330 byte | berhasil | berhasil |
| `app/Models/EvacuationPost.php` | true | true | false | false | berhasil, 1.871 byte | berhasil | berhasil |

`fopen()` membuka file untuk baca dan berhasil membaca satu byte. `file_get_contents()` juga berhasil membaca awal file. Tidak ada operasi tulis yang dicoba, sesuai batasan pemeriksaan.

## 3. ACL Windows dan diagnosis perbedaan

`icacls` pada project, `vendor`, dan empat file menampilkan izin `Modify` untuk `NT AUTHORITY\Authenticated Users`, selain izin baca/eksekusi untuk `BUILTIN\Users`. Identitas sesi adalah anggota konteks desktop yang sama. Pemeriksaan ini tidak menemukan dasar untuk menyimpulkan bahwa ACL menolak pembacaan biasa; operasi baca PHP juga berhasil.

**Penyebab langsung PHPUnit:** source PHPUnit 12.5.39 di `vendor/phpunit/phpunit/src/TextUI/Configuration/BootstrapLoader.php` memanggil `is_readable($filename)` sebelum `include_once`. Karena hasil runtime `false`, PHPUnit melempar `BootstrapScriptDoesNotExistException`, walaupun `fopen()` atas file yang sama berhasil. `phpunit.xml` menunjuk ke `vendor/autoload.php` dan path yang dilaporkan error adalah path absolut yang benar.

**Penyebab `is_readable()`/`is_writable()` yang mendasari:** belum diketahui. Bukti menyingkirkan path hilang, salah working directory, symlink yang tampak, `open_basedir`, dan penolakan ACL sederhana. Perbedaan ini konsisten pada beberapa file dan direktori project, tetapi pemeriksaan read-only ini belum mengisolasi apakah sumbernya PHP build/filesystem metadata API, effective token/security software, atau konteks eksekusi khusus. Tidak dilakukan percobaan tulis untuk memisahkan hasil `is_writable()` dari kemampuan menulis OS.

## 4. Hasil PHPUnit dan Pint

Versi dependency aktual yang dijalankan:

- PHPUnit `12.5.39`.
- Laravel Pint `1.32.1`.

Hasil diagnostik aman:

- `php vendor/bin/phpunit --version`: **berhasil** menampilkan versi, tetapi ini tidak memuat bootstrap dan bukan bukti test bisa berjalan.
- `php vendor/bin/phpunit --list-tests`: **gagal** sebelum daftar test; pesan aktual `Cannot open bootstrap script "C:\laragon\www\sigap-bencana\vendor\autoload.php"`. Tidak ada test yang dijalankan.
- `php vendor/bin/pint --version`: **berhasil** menampilkan versi.
- `php vendor/bin/pint --test --format agent app/Models/EvacuationPost.php`: **berhasil**, hasil `passed`; mode ini memeriksa format tanpa menulis file.
- Pint formatter normal yang menulis file **belum diuji**. `is_writable()` yang false membuat keberhasilan penulisan tidak dapat diasumsikan. Tidak dilakukan format atau percobaan tulis.

## 5. Hal yang belum dipastikan

- PHP binary, SAPI, dan `php.ini` yang dipakai proses web Laragon yang sedang berjalan. Versi PHP-CGI yang tersedia sama, tetapi konfigurasi efektif proses web belum dibaca.
- Mengapa PHP 8.3.33 mengembalikan `false` dari kedua fungsi akses metadata meskipun ACL terlihat memberi izin dan operasi baca berhasil.
- Apakah `fopen($path, 'ab')` atau operasi tulis biasa akan berhasil. Sengaja tidak diuji karena akan mengubah file operasional.
- Apakah Pint dapat memformat/menulis file project; hanya pemeriksaan `--test` yang aman telah dilakukan.
- Apakah masalah berasal dari komponen Windows di luar ACL yang tampak, seperti token efektif proses atau perangkat lunak keamanan. Belum ada bukti untuk memilih salah satunya.

## 6. Rekomendasi perbaikan minimal

1. Pertahankan binary dan konfigurasi saat ini; jangan mengganti PHP, ACL, atau `php.ini` sebelum sumber ketidaksesuaian dibuktikan.
2. Minta administrator memeriksa effective access token dan log keamanan/antivirus, lalu bandingkan `is_readable()` pada file kontrol di luar project dengan path project menggunakan binary CLI yang sama. Jangan mengubah permission sebagai langkah diagnosis.
3. Bandingkan konfigurasi efektif PHP-CGI/FastCGI Laragon dengan CLI (`php --ini` pada proses yang tepat atau diagnostik lokal sementara yang tidak dipublikasikan), tanpa membuka `phpinfo()` ke jaringan.
4. Setelah penyebab ditemukan dan perubahan disetujui, ulangi pemeriksaan akses metadata. Lalu jalankan PHPUnit pada subset yang aman; baru jalankan suite relevan setelah bootstrap berhasil.
5. Jalankan Pint mode tulis hanya setelah akses filesystem terverifikasi dan perubahan tersebut disetujui. Saat ini `--test` dapat dipakai untuk pemeriksaan non-mutatif.

Jangan melewati pemeriksaan `is_readable()` PHPUnit melalui perubahan vendor, mengganti bootstrap, atau menyalin vendor. Itu akan menyamarkan penyebab runtime dan bukan perbaikan minimal.

## 7. Status akhir

**NOT READY** untuk test PHPUnit maupun penggunaan Pint yang menulis file.

- PHPUnit dapat memulai executable dan menampilkan versinya, tetapi tidak dapat melewati pemeriksaan bootstrap; test belum berjalan.
- Pint dapat dijalankan dalam mode read-only `--test` dan file yang diperiksa lulus. Kemampuan Pint menulis perubahan belum terverifikasi.
- Bukti belum menunjukkan ACL Windows sebagai penyebab langsung. Akar masalah `is_readable()`/`is_writable()` masih memerlukan diagnosis runtime/effective-token oleh administrator sebelum perubahan konfigurasi atau permission dipertimbangkan.

### Batas pemeriksaan

Tidak ada perubahan ACL, konfigurasi PHP, dependency, file aplikasi, database, atau file operasional. Tidak ada test suite PHPUnit yang dijalankan, tidak ada format Pint yang menulis file, dan tidak ada operasi tulis diagnostik.
