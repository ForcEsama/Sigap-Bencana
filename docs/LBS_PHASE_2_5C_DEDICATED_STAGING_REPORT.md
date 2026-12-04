# SIGAP BENCANA — Phase 2.5C Dedicated Staging Report

**Tanggal laporan:** 17 November 2026 (Asia/Jakarta)  
**Tanggal snapshot backup:** 16 November 2026  
**Cakupan:** MySQL staging instance khusus, restore snapshot Phase 2.5A, dan pemeriksaan isolasi.  
**Keputusan:** Instance staging terpisah berhasil dibuat dan diverifikasi. Migration belum dijalankan.

## 1. Instance MySQL staging

| Properti | Nilai terverifikasi |
|---|---|
| Engine | MySQL Community Server 8.4.3 |
| Binary | `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe` |
| Host / port | `127.0.0.1:3307` |
| Database | `sigap_bencana_staging` |
| Hostname | `DESKTOP-QLVHABN` |
| Data directory staging | `C:\laragon\data\mysql-8.4-staging` |
| Data directory utama | `C:\laragon\data\mysql-8.4` |
| PID file staging | `C:\laragon\data\mysql-8.4-staging.pid` |
| Error log staging | `C:\laragon\data\mysql-8.4-staging-error.log` |
| Temporary directory staging | `C:\laragon\data\mysql-8.4-staging-tmp` |
| Secure file directory | `C:\laragon\data\mysql-8.4-staging-files` |
| Konfigurasi khusus | `C:\laragon\data\mysql-8.4-staging.ini` |
| MySQL X Protocol | Dinonaktifkan dengan `mysqlx=0`; tidak ada listener port 33070 |
| PID listener port 3307 | 27792 |
| PID listener port 3306 | 29092 |

Direktori staging belum ada sebelum persiapan. Sebelum inisialisasi, port 3307 tidak memiliki listener dan data directory aktif dipastikan berbeda. Instance baru dijalankan sebagai proses `mysqld.exe` tersembunyi; tidak didaftarkan sebagai pengganti service Laragon. Listener staging hanya bind ke loopback (`127.0.0.1`). Konfigurasi, data directory, temporary directory, dan secure-file directory memiliki ACL yang membatasi akses ke akun Windows pengguna dan SYSTEM.

## 2. Startup dan keamanan akun

Startup instance kedua berhasil. PID file cocok dengan PID pemilik listener 3307. Error log mencatat server siap menerima koneksi pada port 3307. Instance utama tetap mendengarkan pada port 3306 dengan PID yang sama sebelum dan sesudah setup.

Akun aplikasi database staging adalah `sigap_staging@127.0.0.1`. Hak akses yang diverifikasi:

- `USAGE` pada tingkat server.
- `ALL PRIVILEGES` hanya pada `sigap_bencana_staging.*`.
- Tidak ada grant global selain `USAGE`.

Credential root staging dan akun aplikasi staging disimpan di file opsi MySQL di luar repository, dengan ACL khusus. Nilai credential tidak dicantumkan pada laporan. File bootstrap tanpa password dihapus setelah root staging diberi password.

**Catatan proses setup:** inisialisasi pertama dihentikan oleh penanganan stderr PowerShell, dan pemeriksaan sesudahnya memastikan data directory masih kosong serta port 3307 belum aktif. Percobaan berikutnya menginisialisasi serta memulai instance, lalu berhenti karena API generator password yang tidak tersedia pada versi PowerShell setempat. Pada masa bootstrap tersebut listener hanya tersedia di loopback; root staging diamankan sebelum schema dibuat dan backup dipulihkan. Tidak ada upaya menulis ke instance utama. Tidak ada audit koneksi lokal lain selama jeda bootstrap.

Log startup juga memuat warning nonfatal tentang direktori data ICU regex yang tidak ditemukan pada instalasi binary, dan sertifikat CA self-signed. Server tetap mencapai status ready dan query verifikasi lulus. Jika aplikasi staging kelak membutuhkan fungsi regex ICU atau TLS terverifikasi, warning tersebut perlu ditinjau terpisah.

## 3. Backup dan hasil restore

Backup Phase 2.5A dipakai tanpa membuat ulang backup atau mengubah file sumber.

| Pemeriksaan | Hasil |
|---|---|
| File backup | `%LOCALAPPDATA%\SIGAP-BENCANA\database-backups\sigap_bencana_20261116_220215.sql` |
| SHA-256 sebelum restore | `742CEAC085BDE8C87E80EF8A3EFF933AF1FE3C009CF9F36699C8B7C851176268` |
| SHA-256 saat verifikasi akhir | Sama |
| Ukuran | 5,012,714 bytes |
| Restore target | Hanya `sigap_bencana_staging` pada port 3307 |
| Exit code restore | 0 |
| Restore error | Tidak ada error SQL yang menghentikan restore |

Database pada port 3307 melaporkan `DATABASE()=sigap_bencana_staging`, hostname `DESKTOP-QLVHABN`, port `3307`, versi `8.4.3`, dan data directory staging yang diminta.

## 4. Perbandingan hasil restore

Database baru pada port 3307 dibandingkan secara read-only dengan snapshot staging Phase 2.5A pada port 3306:

| Pemeriksaan | Hasil |
|---|---|
| Tabel | 23; nama tabel sama |
| Jumlah record | Sama pada seluruh tabel |
| Kolom dan tipe/nullability/default | Sama |
| Indeks | Sama |
| Foreign key | Sama |
| Engine, row format, collation tabel | Sama |
| Migration ledger | 18 baris; isi sama |
| Migration target `2026_10_25_171313_repair_missing_profile_fields_on_users_table` | 0 baris pada ledger |
| Hash nilai `users.phone` per ID | Sama dengan snapshot staging lama |
| Trigger / routine / event | 0 / 0 / 0 |

Contoh jumlah record yang dihitung langsung pada staging port 3307 dan snapshot lama port 3306:

| Tabel | Baris |
|---|---:|
| `users` | 5 |
| `disaster_reports` | 3 |
| `notifications` | 19 |
| `early_warnings` | 7 |
| `cache` | 32 |
| `migrations` | 18 |

Nilai `users.phone` tidak ditampilkan. Hash-nya sama dengan snapshot backup yang dipulihkan. Perbedaan ID 1 antara snapshot dan database aktif yang dilaporkan pada Phase 2.5B tetap terjaga; tidak ada nilai nomor telepon yang disamakan atau ditimpa.

## 5. Isolasi staging dan status database utama

- Query `SHOW GRANTS` memastikan akun aplikasi tidak memiliki hak global untuk membaca atau menulis schema lain.
- Pada instance port 3307, database bernama `sigap_bencana` tidak tersedia untuk akun staging dan query terhadap `sigap_bencana.users` gagal.
- Credential staging port 3307 juga diuji secara read-only terhadap port 3306; pembacaan `sigap_bencana.users` ditolak.
- Port 3306 tetap berjalan pada PID 29092. Laravel Boost setelah setup masih melaporkan database aktif `sigap_bencana`, hostname yang sama, MySQL 8.4.3, dan data directory utama `C:\laragon\data\mysql-8.4`.
- Database staging lama pada port 3306 tidak dihapus.
- `my.ini` utama Laragon, service utama, dan `.env` aplikasi tidak diubah. Tidak ada database aktif yang direstore atau dimigrasikan.

Pemisahan ini memakai server process dan data directory berbeda, tetapi binary MySQL yang sama pada host Windows yang sama. Kegagalan host atau hak administrator Windows tetap dapat memengaruhi kedua instance.

## 6. Kesiapan migration

**Status: NO-GO untuk menjalankan migration sekarang; staging terpisah telah siap untuk ditinjau sebagai target simulasi.**

- File migration target masih tersedia di repository.
- Ledger staging berisi 18 migration; migration target belum tercatat.
- Tidak ada migration, `--pretend`, rollback, `migrate:fresh`, atau `migrate:refresh` yang dijalankan.
- Tidak ada perubahan pada database aktif. Di instance staging, perubahan terbatas pada inisialisasi instance, pengamanan akun root, pembuatan akun/grant staging, pembuatan schema target, dan pemulihan snapshot; tidak ada perubahan migration atau data snapshot setelah restore.
- Persetujuan dan review terpisah tetap diperlukan sebelum simulasi migration dimulai.

Tahap 2.5C berhenti pada staging yang sudah dipulihkan dan diverifikasi. Aplikasi Laravel belum dikonfigurasi untuk menggunakan koneksi port 3307; konfigurasi utama sengaja dibiarkan apa adanya.

