# Phase 3.4C.6.3 — PHP CLI MySQL Connection Diagnosis

## Ringkasan diagnosis

Error Artisan sebelumnya berasal dari **pembatasan jaringan pada konteks eksekusi Codex yang tersandbox**, bukan ketidakcocokan PHP/PDO atau MySQL yang mati. Bukti pembeda: probe socket dari PHP CLI dalam sandbox gagal dengan Windows socket error `10013`, sedangkan probe yang sama diizinkan mengakses host berhasil; query `SELECT` melalui Laravel `mysql` dari konteks host tersebut juga berhasil mengembalikan identitas database yang diharapkan.

Tidak ada perubahan sistem, ACL, firewall, PHP, konfigurasi, source, vendor, atau database. Tidak ada migration, DDL, maupun SQL tulis yang dijalankan. Migration Phase 3.4C.6.1 tetap belum aktif.

## 1. PHP executable dan runtime

| Pemeriksaan | Hasil |
|---|---|
| Perintah `php` yang ditemukan | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` |
| `PHP_BINARY` | Path yang sama dengan executable di atas |
| Versi | PHP 8.3.33 CLI, ZTS, Windows x64 |
| `php artisan --version` | Laravel Framework 13.38.0 |
| Loaded `php.ini` | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.ini` |
| Additional ini files | Tidak ada |

Artisan dipanggil lewat perintah `php artisan`, sehingga memakai executable PHP yang sama.

## 2. Ekstensi database

`PDO`, `pdo_mysql`, dan `mysqli` terdaftar pada PHP CLI. `extension_loaded()` mengonfirmasi `PDO=loaded` dan `pdo_mysql=loaded`. Tidak ditemukan indikasi ekstensi PDO MySQL hilang.

## 3. Konfigurasi Laravel efektif

Bootstrap aplikasi berhasil membaca konfigurasi efektif tanpa mencetak username atau password:

| Kunci aman untuk ditampilkan | Nilai |
|---|---|
| driver | `mysql` |
| host | `127.0.0.1` |
| port | `3306` |
| database | `sigap_bencana` |
| unix socket | tidak disetel |

Kredensial tidak dimasukkan ke laporan. Tidak ada file konfigurasi atau environment yang diubah.

## 4. Status MySQL dan uji jaringan

Pemeriksaan `Get-Service` tidak dapat membaca Service Control Manager dan `Get-NetTCPConnection` tidak dapat mengakses sumber CIM dari konteks terbatas. Status Windows service secara langsung karena itu tidak dapat dipastikan lewat API tersebut.

Namun, konektivitas dari konteks eksekusi yang berbeda dapat dibandingkan:

| Konteks | Uji | Hasil |
|---|---|---|
| Eksekusi sandbox standar | `Test-NetConnection 127.0.0.1:3306` | Gagal (`TcpTestSucceeded=False`) |
| Eksekusi sandbox standar | PHP `fsockopen` ke `127.0.0.1:3306` | Gagal, errno `10013`, “An attempt was made to access a socket in a way forbidden by its access permissions” |
| Eksekusi host yang diberi izin untuk probe read-only | PHP `fsockopen` ke `127.0.0.1:3306` | Berhasil tersambung |
| Eksekusi host berizin | Query Laravel/PDO `SELECT DATABASE(), @@hostname, @@port, VERSION()` | Berhasil: `sigap_bencana`, `DESKTOP-QLVHABN`, `3306`, `8.4.3` |

Probe host hanya membuka lalu menutup socket. Query PDO hanya membaca identitas server dan tidak mengubah data. Keberhasilan query Laravel/PDO sekaligus membuktikan MySQL merespons di port yang dimaksud dari konteks host yang diizinkan.

## 5. Kesimpulan sebab

PHP executable, versi, `php.ini`, ekstensi, dan konfigurasi efektif konsisten dengan kebutuhan proyek. PHP/PDO Laravel dapat terhubung saat mendapat jalur jaringan host. Kegagalan `10013` hanya terjadi pada konteks sandbox standar, sedangkan konteks host yang berizin berhasil. Bukti ini menunjuk pada **pembatasan akses socket/network sandbox Codex** sebagai penyebab error Artisan sebelumnya.

Kegagalan sebelumnya terjadi saat PDO membuat koneksi dan memeriksa keberadaan tabel `migrations`, sebelum migration mencapai DDL. Pada tugas ini tidak ada perintah migration yang dijalankan atau diulang.

## 6. Rekomendasi langkah berikutnya

- Jalankan perintah Artisan yang memerlukan MySQL dari terminal host/Laragon yang memiliki akses jaringan lokal, atau gunakan konteks eksekusi Codex yang secara eksplisit diizinkan mengakses `127.0.0.1:3306`.
- Izin yang diperlukan spesifik: **konektivitas TCP loopback dari proses PHP CLI ke `127.0.0.1:3306`**. Bukti pada probe berizin menunjukkan akses ini cukup; tidak perlu mengubah ACL Windows, firewall, `php.ini`, `.env`, atau mengganti versi PHP.
- Jangan menjalankan ulang migration dalam diagnosis ini. Migration tetap pending; aktivasi berikutnya harus mengikuti instruksi eksplisit pengguna dan prosedur penghentian jika terjadi error DDL/3958.
- Backup yang sebelumnya diperiksa masih berstatus **NOT VERIFIED**; diagnosis koneksi ini tidak mengubah hasil verifikasi backup.

## Status

**Penyebab teridentifikasi: pembatasan koneksi jaringan pada sandbox.** Koneksi host read-only terverifikasi berhasil. Status service Windows tidak diperiksa langsung karena SCM/CIM dibatasi, tetapi MySQL terbukti aktif merespons melalui koneksi TCP dan query Laravel/PDO.
