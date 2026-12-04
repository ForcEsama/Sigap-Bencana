# SIGAP BENCANA — Phase 2.5A Backup & Staging Report

**Waktu pelaksanaan:** 16 November 2026 (Asia/Jakarta)  
**Cakupan:** backup logical database aktif, pembuatan database staging, restore, dan verifikasi read-only.  
**Status:** Backup dan restore berhasil. Tidak ada migration yang dijalankan.

## 1. Ringkasan

| Pemeriksaan | Status | Hasil |
|---|---|---|
| Identitas database aktif | PASS | `sigap_bencana` pada `127.0.0.1:3306`, MySQL Community 8.4.3, hostname `DESKTOP-QLVHABN`. |
| Klasifikasi data aktif | NEEDS REVIEW | Tetap `UNKNOWN`; `APP_ENV=local` tidak membuktikan bahwa isi database hanya data development. |
| Backup logical | PASS | Dump lengkap tersimpan di luar repository, checksum SHA-256 dicatat dan diverifikasi ulang. |
| MySQL staging terpisah di port 3307 | BLOCKED | Tidak ada listener MySQL pada port 3307. |
| Staging database/account pada instance yang sama | PASS, dengan batasan | `sigap_bencana_staging` dipulihkan pada server/port yang sama; akun aplikasi staging dibatasi ke schema staging dan ditolak saat mencoba membaca schema aktif. Ini isolasi hak akses, bukan isolasi fisik server. |
| Restore dan kecocokan struktur | PASS | Restore tanpa error; 23 tabel, struktur, migration ledger, dan jumlah baris cocok. |
| Kesamaan seluruh isi dengan database aktif saat verifikasi | NEEDS REVIEW | Hanya kolom `users.phone` berbeda menurut hash per kolom; penyebab/waktu perubahannya tidak dapat dibuktikan. Staging merepresentasikan snapshot backup. |
| Migration/perbaikan schema | NOT TESTED | Tidak ada migration atau SQL tulis ke database aktif maupun staging. |

**Keputusan:** backup dan database staging dari snapshot tersedia untuk ditinjau. **NO-GO untuk menjalankan simulasi migration pada langkah ini** sampai selisih `users.phone`, klasifikasi database aktif, dan persiapan konfigurasi aplikasi staging ditinjau. Tidak ada tindakan lanjutan yang dilakukan.

## 2. Hasil backup

| Properti | Hasil |
|---|---|
| Database sumber terverifikasi | `sigap_bencana` |
| Host / port | `127.0.0.1:3306` |
| Hostname server | `DESKTOP-QLVHABN` |
| Versi server dan client | MySQL 8.4.3 |
| Waktu file backup | 2026-11-16 22:02:16.670 +07:00 |
| File | `C:\Users\Acer Nitro\AppData\Local\SIGAP-BENCANA\database-backups\sigap_bencana_20261116_220215.sql` |
| Ukuran | 5,012,714 bytes |
| SHA-256 | `742CEAC085BDE8C87E80EF8A3EFF933AF1FE3C009CF9F36699C8B7C851176268` |
| Exit code mysqldump | 0 |
| Pesan error mysqldump | Tidak ada |

Dump dibuat dengan `mysqldump` 8.4.3 dan opsi konsistensi `--single-transaction --quick`, serta `--routines --events --triggers --hex-blob --set-gtid-purged=OFF --no-tablespaces`. Seluruh tabel yang diperiksa menggunakan InnoDB. Tidak ditemukan trigger, routine, atau event dalam database sumber. Dump berisi 23 definisi tabel dan data `INSERT`; pemeriksaan tidak menemukan directive `CREATE DATABASE`, `USE`, `DEFINER`, trigger, routine, atau event. Nama database sumber tidak disertakan sebagai target restore.

Backup dan file kredensial staging berada di luar repository dan folder publik. Folder backup memiliki ACL Windows yang membatasi akses ke akun Windows pengguna saat ini. Nilai kredensial tidak dicatat dalam laporan. File opsi admin sementara telah dihapus setelah setiap verifikasi.

## 3. Staging dan isolasi

Port 3307 tidak tersedia, sehingga dibuat staging logis pada instance MySQL yang sama:

| Properti | Hasil |
|---|---|
| Database | `sigap_bencana_staging` |
| Hostname / port / versi | `DESKTOP-QLVHABN:3306`, MySQL 8.4.3 |
| Charset / collation | `utf8mb4` / `utf8mb4_unicode_ci` |
| Akun aplikasi staging | `sigap_staging` (credential disimpan pada file `.cnf` di folder backup terlindungi) |
| Hak akun terverifikasi | `USAGE` global dan `ALL PRIVILEGES` hanya pada `sigap_bencana_staging` |
| Akses akun staging ke `sigap_bencana` | Ditolak pada query read-only |

### Batas isolasi

Akun aplikasi staging tidak dapat membaca atau menulis database aktif. Namun, kedua schema tetap berada pada proses, host, port, dan data directory MySQL yang sama. Administrator MySQL tetap dapat mengakses keduanya; kegagalan server yang sama juga dapat berdampak pada keduanya. Karena itu, ini **isolasi privilege/schema**, bukan staging fisik yang terpisah. Tidak ada konfigurasi aplikasi staging yang dibuat, dan scheduler, worker, provider eksternal, serta egress aplikasi staging belum dikonfigurasi atau diuji.

File `.env` utama dan konfigurasi database aplikasi tidak diubah. File rahasia staging tidak berada di Git.

## 4. Hasil restore

Backup dipulihkan ke database `sigap_bencana_staging` dengan akun staging yang dibatasi. Identitas koneksi staging diverifikasi sebelum pemeriksaan. Restore selesai dengan exit code 0 dan tanpa error SQL. Tidak ada perintah restore yang diarahkan ke `sigap_bencana`.

## 5. Perbandingan sumber dan staging

| Pemeriksaan read-only | Hasil |
|---|---|
| Daftar tabel | 23 sumber / 23 staging; sama |
| Kolom dan definisinya | Sama |
| Indeks | Sama |
| Foreign key | Sama |
| Engine, row format, collation tabel | Sama |
| Migration ledger | 18 baris; isi sama |
| Jumlah record semua 23 tabel | Sama saat verifikasi |
| Trigger / routine / event | 0 / 0 / 0 pada keduanya |
| `CHECKSUM TABLE` | Sama untuk 22 tabel; berbeda untuk `users` |
| Hash setiap kolom `users` | Berbeda hanya pada `phone` |
| Timestamp `created_at`, `updated_at`, `email_verified_at` di `users` | Sama |

Jumlah baris yang cocok pada verifikasi:

| Tabel | Baris | Tabel | Baris |
|---|---:|---|---:|
| `cache` | 32 | `cache_locks` | 0 |
| `disaster_report_assignments` | 2 | `disaster_reports` | 3 |
| `early_warning_sources` | 7 | `early_warnings` | 7 |
| `emergency_contacts` | 6 | `evacuation_posts` | 0 |
| `failed_jobs` | 0 | `incident_histories` | 9 |
| `job_batches` | 0 | `jobs` | 0 |
| `migrations` | 18 | `news` | 0 |
| `notifications` | 19 | `password_reset_tokens` | 0 |
| `personal_access_tokens` | 9 | `risk_zones` | 0 |
| `safety_guides` | 0 | `sessions` | 24 |
| `sos_request_idempotency_keys` | 0 | `sos_requests` | 0 |
| `users` | 5 |  |  |

> Nilai `users.phone` tidak ditampilkan karena dapat berisi data pribadi. Perbedaan itu mungkin mencerminkan perubahan pada sumber setelah waktu snapshot, tetapi waktu dan penyebabnya tidak terbukti. Prosedur ini tidak menjalankan SQL tulis pada database aktif. Staging dipertahankan sebagai hasil restore dari backup yang dicatat di atas; jangan menyamakan isinya dengan keadaan aktif yang lebih baru tanpa pemeriksaan dan keputusan pemilik data.

## 6. Migration dan database aktif

- Tidak ada `migrate`, rollback, `migrate:fresh`, `migrate:refresh`, atau perubahan migration ledger.
- Tidak ada SQL tulis pada database aktif.
- Status migration diperiksa secara read-only sebelum backup: **6 migration pending**, sesuai audit sebelumnya.
- Migration target `2026_10_25_171313_repair_missing_profile_fields_on_users_table` tidak dijalankan dan tidak disimulasikan.
- `.env`, source code aplikasi, dan migration historis tidak diubah.

## 7. Blocker dan keputusan berikutnya

1. **Database aktif berstatus UNKNOWN.** Pemilik sistem perlu mengonfirmasi klasifikasi dan kewenangan penggunaan data sebelum eksperimen schema.
2. **Selisih kolom `users.phone`.** Tinjau apakah snapshot backup memang boleh menjadi basis staging walau berbeda dari database aktif saat verifikasi. Jangan menimpa salah satu sisi untuk menyamakan data.
3. **Staging memakai instance yang sama.** Akun aplikasi telah dibatasi dan source access ditolak, tetapi instance/host terpisah pada port 3307 belum tersedia. Pertimbangkan instance terisolasi sebelum tahap yang membutuhkan jaminan pemisahan lebih kuat.
4. **Aplikasi staging belum disiapkan.** Belum ada environment/config aplikasi terpisah, dan belum diverifikasi bahwa scheduler, worker, notifikasi eksternal, serta jaringan keluar dinonaktifkan.
5. Enam migration masih pending. Jika nanti disetujui, evaluasi dan jalankan hanya migration target melalui konfigurasi staging yang diverifikasi, bukan seluruh antrean.

### Go / No-Go

| Keputusan | Status |
|---|---|
| Backup tersedia dan integritas file terverifikasi | PASS |
| Restore ke database staging selesai | PASS |
| Akun staging aplikasi tidak dapat mengakses database aktif | PASS |
| Salinan staging dan database aktif identik seluruh isi | NEEDS REVIEW (`users.phone` berbeda) |
| Aman menjalankan migration sekarang | **NO-GO — tunggu review pengguna atas selisih data dan isolasi staging** |

Setelah review, langkah yang mungkin adalah menyiapkan aplikasi staging yang memakai akun `sigap_staging`, menonaktifkan seluruh proses/provider eksternal, memverifikasi ulang target koneksi, lalu meminta persetujuan terpisah untuk simulasi migration. Laporan ini tidak mengotorisasi atau menjalankan langkah tersebut.

## 8. Bukti pemeriksaan yang benar-benar dilakukan

- Memeriksa identitas koneksi Laravel dan server MySQL tanpa mencetak kredensial.
- Memeriksa status migration read-only.
- Membuat logical dump, memeriksa exit code, ukuran, SHA-256, dan isi/directive dump.
- Membuat database dan akun staging pada instance yang sama karena port 3307 tidak tersedia.
- Memulihkan dump ke staging dan memverifikasi exit code.
- Membandingkan identitas server, grants, akses lintas-schema, daftar tabel, struktur, ledger, jumlah record, object inventory, checksum, dan hash kolom `users`.

Tidak dilakukan pengujian browser, Android, aplikasi staging, migration, atau restore ke database aktif. Tidak ada klaim bahwa backup telah diuji dengan restore point-in-time pada instance MySQL terpisah.

