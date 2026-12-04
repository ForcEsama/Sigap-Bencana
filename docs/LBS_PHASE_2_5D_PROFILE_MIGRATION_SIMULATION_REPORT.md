# SIGAP BENCANA — Phase 2.5D Profile Migration Simulation Report

**Tanggal pelaksanaan:** 17 November 2026 (Asia/Jakarta)  
**Cakupan:** koneksi Laravel ke MySQL staging dan simulasi migration profil menggunakan `--pretend`.  
**Status:** Simulasi berhasil pada staging khusus. Migration aktual belum dijalankan.

## 1. Ringkasan

| Pemeriksaan | Status | Hasil |
|---|---|---|
| Koneksi Laravel `mysql_staging` | PASS | Mengarah ke `127.0.0.1:3307/sigap_bencana_staging`, akun `sigap_staging`. |
| Pemakaian config cache aplikasi utama | PASS | Proses Artisan memakai override `APP_CONFIG_CACHE` terpisah; Laravel melaporkan konfigurasi tidak di-cache. File cache eksternal tidak dibuat. |
| Identitas MySQL dan versi | PASS | `DESKTOP-QLVHABN`, port 3307, MySQL 8.4.3. |
| Pembatasan akun staging | PASS | Grant hanya `USAGE` global dan hak pada `sigap_bencana_staging.*`; akses baca ke schema utama pada port 3306 ditolak. |
| Baseline staging | PASS | 5 pengguna, 18 entri ledger, 8 kolom profil target belum ada, migration target belum tercatat. |
| `migrate --pretend` target saja | PASS | Exit code 0; SQL hanya menambahkan 8 kolom nullable yang belum tersedia. |
| Perubahan database akibat simulasi | PASS | Tidak ada: jumlah user, hash data, kolom, dan ledger tetap sama sesudah simulasi. |
| Database utama | PASS | Tidak menjadi target perintah; tidak ada perintah tulis yang diarahkan ke port 3306. |

**Keputusan:** GO bersyarat untuk meninjau eksekusi migration aktual pada instance staging port 3307. **NO-GO untuk database utama.** Migration aktual belum dijalankan dan memerlukan review/persetujuan terpisah.

## 2. Konfigurasi aplikasi staging

- Ditambahkan koneksi eksplisit `mysql_staging` di `config/database.php` dengan host `127.0.0.1`, port `3307`, schema `sigap_bencana_staging`, dan username `sigap_staging`.
- Password dibaca melalui `DB_STAGING_PASSWORD`; nilai credential tidak ditulis ke source code, command line, laporan, atau repository.
- Credential staging dibaca dari file opsi MySQL terlindungi di `%LOCALAPPDATA%\SIGAP-BENCANA\database-backups\sigap_staging_mysql3307.cnf` dan hanya dipasang sebagai environment variable proses ketika menjalankan pemeriksaan.
- Default `database.default` di source tidak diubah. Untuk pemeriksaan ini, proses sementara mengatur `DB_CONNECTION=mysql_staging` dan juga mengarahkan `DB_*` proses ke staging sebagai pengaman tambahan.
- `APP_CONFIG_CACHE` diarahkan ke `C:\Users\Acer Nitro\AppData\Local\SIGAP-BENCANA\staging-runtime\config.php`. Laravel melaporkan `configurationIsCached=false`; file tersebut tidak ada. Cache config utama tidak digunakan.
- `.env`, konfigurasi utama Laragon, dan migration file tidak diubah.

## 3. Verifikasi koneksi dan pembatasan akun

Pemeriksaan sebelum simulasi dilakukan menggunakan koneksi bernama Laravel, lalu diverifikasi kembali tepat sebelum perintah `migrate`:

| Nilai | Hasil |
|---|---|
| `SELECT DATABASE()` | `sigap_bencana_staging` |
| `@@hostname` | `DESKTOP-QLVHABN` |
| `@@port` | `3307` |
| `VERSION()` | `8.4.3` |
| Default koneksi pada proses Artisan | `mysql_staging` |
| Config cache aktif | Tidak |

`SHOW GRANTS` menghasilkan:

- `USAGE ON *.*`
- `ALL PRIVILEGES ON sigap_bencana_staging.*`

Percobaan `SELECT COUNT(*) FROM sigap_bencana.users` menggunakan akun staging pada port 3306 ditolak. Pemeriksaan itu read-only; tidak ada query tulis pada database utama.

## 4. Baseline tabel `users`

Staging sebelum simulasi memiliki 11 kolom pada `users`: `id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `role`, `phone`, dan `is_active`. Jumlah pengguna: **5**.

| Kolom target | Status sebelum simulasi |
|---|---|
| `domicile_address` | Belum ada |
| `province` | Belum ada |
| `regency_city` | Belum ada |
| `district` | Belum ada |
| `village` | Belum ada |
| `postal_code` | Belum ada |
| `date_of_birth` | Belum ada |
| `gender` | Belum ada |

Migration ledger staging memiliki **18 baris**. Migration target `2026_10_25_171313_repair_missing_profile_fields_on_users_table` belum tercatat. Ledger juga memuat migration profil historis `2026_10_21_091940_add_profile_fields_to_users_table` dan `2026_10_24_000000_add_additional_profile_fields_to_users_table`; temuan provenance yang belum terverifikasi dari Phase 2.2B tetap berlaku.

Hash SHA-256 atas serialisasi record `users` dipakai hanya sebagai pemeriksaan integritas dan tidak memuat nilai pengguna pada laporan:

`e66278ba7bfe186c56ad5d745cf0143ed55283dfedce02165c26fc710b54d5ab`

Hash tersebut sama sebelum dan sesudah simulasi. Nomor telepon atau data pribadi tidak ditampilkan.

## 5. Review migration target

File yang diperiksa: `database/migrations/2026_10_25_171313_repair_missing_profile_fields_on_users_table.php`.

Method `up()` memeriksa tiap kolom dengan `Schema::hasColumn()` dan hanya menambahkan kolom yang belum ada. Definisi kolom semuanya nullable:

| Kolom | Definisi |
|---|---|
| `domicile_address` | `VARCHAR(255) NULL` |
| `province` | `VARCHAR(100) NULL` |
| `regency_city` | `VARCHAR(100) NULL` |
| `district` | `VARCHAR(100) NULL` |
| `village` | `VARCHAR(100) NULL` |
| `postal_code` | `VARCHAR(10) NULL` |
| `date_of_birth` | `DATE NULL` |
| `gender` | `VARCHAR(20) NULL` |

Migration tidak menjalankan `INSERT`, `UPDATE`, atau `DELETE` dan tidak mengubah kolom pengguna yang sudah ada. Karena kolom nullable tanpa default, penambahan skema aktual akan membuat nilai kolom baru `NULL` untuk record lama; nilai profil lama tidak ditimpa. Method `down()` sengaja tidak menghapus kolom atau data profil.

## 6. Hasil simulasi SQL

Perintah yang benar-benar dijalankan:

```powershell
php artisan migrate --pretend --database=mysql_staging --path=database/migrations/2026_10_25_171313_repair_missing_profile_fields_on_users_table.php --no-interaction
```

Exit code: **0**.

Laravel menampilkan pemeriksaan metadata `information_schema` dan tepat delapan operasi `ALTER TABLE users ADD ... NULL` sesuai definisi di atas. Tidak ada SQL untuk tabel lain, perubahan data, atau perubahan migration ledger. Pemeriksaan pasca-simulasi memastikan:

- Jumlah `users` tetap 5.
- Hash integritas `users` tetap sama.
- Delapan kolom tetap belum ada.
- Migration ledger tetap 18 baris dan target tetap belum tercatat.

Dengan demikian `--pretend` benar-benar berhenti pada pencatatan SQL yang akan dijalankan; tidak ada schema atau data yang berubah pada staging.

## 7. Pengujian dan kendala

- **PASS:** Identitas staging, versi, grant, konfigurasi Laravel, dan penolakan akses ke schema utama diverifikasi.
- **PASS:** `migrate --pretend` untuk satu path migration berhasil dengan exit code 0.
- **PASS:** Baseline dibandingkan ulang sesudah simulasi; schema, ledger, jumlah user, dan hash tetap sama.
- **PASS:** `php -l config/database.php` — tidak ada kesalahan sintaks.
- **PASS:** `vendor/bin/pint --dirty --format agent` — passed.
- **Tidak dijalankan:** suite tes aplikasi; perubahan ini berupa koneksi database dan simulasi migration, sementara verifikasi aktualnya dilakukan pada dedicated staging.
- Percobaan awal memakai Tinker terhenti karena PsySH tidak dapat menulis riwayat di folder profil Windows. Tidak ada query yang dijalankan oleh percobaan itu. Pemeriksaan read-only diulang melalui bootstrap Laravel PHP CLI dan berhasil.

## 8. Keamanan dan batas cakupan

- Tidak menjalankan migration aktual, rollback, `migrate:fresh`, atau `migrate:refresh`.
- Tidak mengubah database utama, `.env`, migration ledger, `users.phone`, atau nilai pengguna.
- Tidak menggunakan koneksi utama untuk simulasi. Koneksi Laravel dan opsi Artisan secara eksplisit menunjuk `mysql_staging`; akun staging juga ditolak saat mencoba membaca schema utama.
- Konfigurasi koneksi bernama kini tersedia untuk penggunaan eksplisit. Password tetap harus disuplai ke proses dari penyimpanan credential lokal terlindungi; tidak ada secret bawaan di repository.

## 9. Keputusan eksekusi aktual

**GO bersyarat — hanya pada MySQL dedicated staging `127.0.0.1:3307/sigap_bencana_staging`, setelah review laporan ini dan persetujuan pengguna.** Simulasi menunjukkan operasi skema terbatas pada delapan kolom nullable yang hilang, dan tidak mengubah data saat `--pretend`.

**NO-GO — database utama `127.0.0.1:3306/sigap_bencana`.** Tidak ada alasan atau otorisasi untuk menjalankan migration pada database tersebut dalam Phase 2.5D.

Pekerjaan berhenti setelah simulasi. Tidak ada migration aktual yang dijalankan.

## 10. Tindak lanjut database utama — 17 November 2026

Atas permintaan pengguna, perbaikan kemudian dijalankan pada database utama setelah checksum backup Phase 2.5A diverifikasi ulang. Target terverifikasi sebagai `127.0.0.1:3306/sigap_bencana`, MySQL 8.4.3.

| Migration | Hasil | Alasan |
|---|---|---|
| `2026_10_25_171313_repair_missing_profile_fields_on_users_table` | Dijalankan, batch 5 | Delapan kolom profil memang belum ada; seluruhnya ditambahkan nullable. |
| `2026_10_27_075433_add_is_simulation_to_news_table` | Dijalankan, batch 6 | Kolom belum ada dan dipakai model/API; tabel `news` kosong sehingga pembaruan klasifikasi tidak mengubah baris. |
| `2026_10_24_070712_restore_missing_columns_on_risk_zones_table` | Ditunda | `risk_zones` kosong dan tidak direferensikan kode runtime; belum dibutuhkan fitur aktif. |
| `2026_10_24_190235_create_early_warning_sources_table` | Dilewati | Tabel, kolom, indeks unik, dan 7 record sudah tersedia; migration juga tidak perlu mengubah data `news` karena tabel itu kosong. |
| `2026_10_25_084741_create_sos_request_idempotency_keys_table` | Dilewati | Tabel, kolom, indeks unik sudah tersedia; endpoint SOS menggunakannya. |
| `2026_10_25_181318_repair_sos_auto_increment_counters` | Dilewati | `sos_requests` dan tabel idempotency kosong, sehingga tidak ada ID maksimum yang perlu diperbaiki. |

Setelah migration, 8 kolom profil tersedia. Jumlah pengguna tetap 5; hash data pada kolom pengguna yang sudah ada tetap `b7a17182b34cbcf0d13dcf5839b8df07b381bcce972cfd0ac7a594ff21bd9bbd`, dan hash `users.phone` tetap `80abb66215317348bab96c5f45dce42092de7806f01d6b9dedf41b606517d916`. Tidak ada nomor telepon yang ditampilkan atau diubah. Ledger berisi 20 migration; kedua migration yang dijalankan tercatat.

Jumlah record `early_warnings` dan `early_warning_sources` tetap 7; `sos_requests` dan `sos_request_idempotency_keys` tetap 0. `news` tetap kosong dan kini memiliki `is_simulation`. Backup tetap utuh dengan SHA-256 `742CEAC085BDE8C87E80EF8A3EFF933AF1FE3C009CF9F36699C8B7C851176268`.

Pengujian terarah pada SQLite in-memory: **94 tes, 547 assertions lulus** untuk autentikasi, profil, laporan, SOS, peringatan dini, berita, peta risiko, dan endpoint GIS/LBS. Satu tes feed peringatan awalnya gagal karena dua feed kejadian lain tidak di-mock; tes diisolasi dengan mock BNPB dan gempa BMKG tanpa mengubah ekspektasi perilaku. Sesudahnya seluruh tes lulus. Database utama tidak digunakan oleh test suite.

Empat migration tetap pending sebagaimana alasan pada tabel di atas. Tidak ada tabel atau data yang dihapus. LBS Phase 2.4 kini tidak terhalang oleh kolom profil yang hilang; migration tambahan untuk tabel `risk_zones` tetap ditunda sampai fitur runtime membutuhkannya.
