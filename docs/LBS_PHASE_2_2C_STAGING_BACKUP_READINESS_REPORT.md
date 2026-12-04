# LBS Phase 2.2C — Staging Clone & Backup-Restore Readiness

**Tanggal pemeriksaan:** 16 November 2026 (Asia/Jakarta)  
**Cakupan:** audit read-only database aktif dan rancangan keselamatan staging.  
**Batasan:** tidak menjalankan SQL tulis, migration, backup, restore, atau membuat database.

## 1. Executive Summary

| Area | Status | Temuan |
|---|---|---|
| Identitas koneksi aktif | NEEDS REVIEW | Laravel memakai APP_ENV=local, MySQL 127.0.0.1:3306, database sigap_bencana, server MySQL Community 8.4.3. Konteks penggunaan data tidak dapat dipastikan dari nilai tersebut. |
| Klasifikasi lingkungan | BLOCKED | Harus diperlakukan UNKNOWN; belum ada bukti bahwa database ini hanya berisi data development. |
| Kondisi migration/schema | NEEDS REVIEW | Terdapat 6 migration pending. Migration profil historis tercatat Ran, tetapi file sumbernya belum terverifikasi dan delapan kolom yang dikaitkan dengannya tidak ada. |
| Backup dan restore | NOT TESTED | Tidak ada backup atau restore yang dibuat/diverifikasi pada pekerjaan ini. Arsip .ibd yang disebut laporan terdahulu bukan bukti logical backup yang dapat dipulihkan. |
| Isolasi staging | BLOCKED | Belum ada staging clone terisolasi. Migration tidak boleh dicoba sebelum clone dibuat dan restore diverifikasi. |
| Simulasi migration profil | NOT TESTED | Migration target belum dijalankan. Kode up() menambah delapan kolom nullable yang saat ini tidak ada; down() tidak menghapus kolom. |

Kesimpulan: **belum GO** untuk migrasi maupun implementasi LBS yang mengubah schema. Langkah berikutnya adalah menyepakati lingkungan staging terisolasi, membuat backup dengan persetujuan, lalu membuktikan restore pada staging sebelum simulasi.

## 2. Current Database Environment

### Identitas koneksi

Pemeriksaan menggunakan konfigurasi Laravel dan query metadata read-only:

| Properti | Nilai terverifikasi |
|---|---|
| Laravel environment | local |
| Default connection | mysql |
| Database | sigap_bencana |
| Host / port | 127.0.0.1:3306 |
| Hostname server | DESKTOP-QLVHABN |
| Server | MySQL Community Server 8.4.3 |
| Charset / collation database | utf8mb4 / utf8mb4_unicode_ci |

> APP_ENV=local menunjukkan mode aplikasi Laravel, bukan klasifikasi isi database. Host localhost dan nama database juga tidak membuktikan database aman untuk eksperimen. Klasifikasi data: **UNKNOWN**.

Tidak ada password, token, atau nilai kredensial yang dimasukkan ke laporan. Konfigurasi diperiksa tanpa menampilkan rahasia.

### Status migration dan ledger

php artisan migrate:status --no-interaction menunjukkan enam migration pending:

1. 2026_10_24_070712_restore_missing_columns_on_risk_zones_table
2. 2026_10_24_190235_create_early_warning_sources_table
3. 2026_10_25_084741_create_sos_request_idempotency_keys_table
4. 2026_10_25_171313_repair_missing_profile_fields_on_users_table
5. 2026_10_25_181318_repair_sos_auto_increment_counters
6. 2026_10_27_075433_add_is_simulation_to_news_table

Tabel migrations memiliki 18 baris aktual (COUNT(*)).
Baris 2026_10_24_000000_add_additional_profile_fields_to_users_table tercatat pada batch 2, walau file migration itu tidak tersedia di checkout dan provenance kandidatnya belum terverifikasi menurut laporan Phase 2.2B. Status ledger tersebut tidak membuktikan bahwa perubahan kolomnya masih ada saat ini.

### Schema dan jumlah data terkini

Jumlah berikut berasal dari COUNT(*) pada database aktif saat audit; ini bukan snapshot historis dan dapat berubah setelah waktu pemeriksaan.

| Tabel | Baris | Catatan relevan |
|---|---:|---|
| users | 5 | Delapan kolom profil tambahan belum ada. |
| migrations | 18 | Ledger berbeda dari file yang tersedia; enam file yang tersedia berstatus pending. |
| risk_zones | 0 | Hanya id, created_at, updated_at; migration pemulihan kolom pending. |
| early_warnings | 7 | Peringatan mempunyai wilayah teks dan koordinat opsional. |
| early_warning_sources | 7 | Tabel tersedia, tetapi migration create table masih pending di ledger. |
| evacuation_posts | 0 | Tabel ada, tetapi belum berisi lokasi evakuasi. |
| disaster_reports | 3 | Memiliki koordinat desimal. |
| sos_requests | 0 | Tabel tersedia. |
| news | 0 | Kolom is_simulation belum ada. |
| notifications | 19 | Tabel notifikasi aplikasi. |
| sos_request_idempotency_keys | 0 | Tabel tersedia, migration create table masih pending. |

Semua tabel yang diperiksa menggunakan InnoDB. Pemeriksaan tidak mengubah data. risk_zones kosong dan skemanya tidak cocok dengan model penggunaan zona risiko yang dirancang; jangan menganggap tabel tersebut sebagai sumber data spasial LBS yang siap dipakai.

### Struktur pengguna dan ledger

Kolom users saat ini mencakup id, name, email, email_verified_at, password, remember_token, timestamps, role, phone, dan is_active. Delapan kolom yang tidak ditemukan:

- domicile_address
- province
- regency_city
- district
- village
- postal_code
- date_of_birth
- gender

Tabel migrations memiliki primary key id auto-increment, migration varchar(255), dan batch integer. Perbedaan antara ledger (migration profil tanggal 24 tercatat Ran) dan schema aktual (kolom tidak ada) adalah **schema drift** yang perlu dipulihkan secara terkontrol.

## 3. Database Safety Assessment

**Status: BLOCKED untuk perubahan schema pada database aktif.**

- Lingkungan dan klasifikasi data belum diketahui; jangan menyimpulkan database lokal aman.
- Ledger menyatakan migration profil historis Ran, tetapi kolom terkait tidak ada dan file aslinya belum terbukti. Jangan mengedit ledger atau memulihkan kandidat yang tidak terverifikasi.
- Ada enam migration pending, bukan hanya migration profil. Perintah migrate tanpa pembatas dapat mencoba semuanya.
- Laporan rekonsiliasi sebelumnya mencatat kegagalan MySQL 8.4.3 dengan error 3958 saat operasi DDL pada risk_zones dan users. Error itu tidak direproduksi dalam audit ini.
- early_warning_sources dan sos_request_idempotency_keys sudah ada beserta baris data/skema yang cocok dengan migration create-table terkait, tetapi ledger masih pending. Ini alasan tambahan untuk tidak menjalankan seluruh antrean migration.
- Tidak ada operasi backup/restore yang dapat dibuktikan sudah berhasil. File tablespace .ibd yang pernah disebut tidak setara dengan logical dump terverifikasi.

## 4. Staging Clone Architecture

### Rancangan yang disarankan

1. Gunakan instance MySQL 8.4.3 khusus staging pada VM/container atau mesin terpisah, dengan data directory dan port tersendiri (contoh port 3307). Pilihan ini lebih aman daripada schema staging pada instance aktif yang sama.
2. Gunakan database disposable bernama sigap_bencana_staging dan akun database khusus staging dengan hak hanya pada database tersebut. Jangan memberikan grant ke sigap_bencana.
3. Jalankan aplikasi dari salinan/worktree staging terpisah. Jangan memakai proses atau file konfigurasi aplikasi aktif untuk perintah staging.
4. Simpan konfigurasi rahasia staging di luar repository dan batasi ACL file. Jangan menyalin kredensial production atau rahasia .env ke laporan/repository.
5. Batasi egress jaringan staging. Nonaktifkan scheduler dan worker; jangan jalankan perintah sync BMKG/berita atau callback eksternal. Arahkan mail/notifikasi ke sink lokal/log, dan jangan gunakan kredensial SMS, WhatsApp, push, atau provider eksternal sungguhan.

### Variabel environment dan pemeriksaan koneksi

Laravel mendukung opsi --env=staging untuk memuat .env.staging jika berkas itu ada; bila tidak ada, Laravel dapat kembali menggunakan .env standar. Cache konfigurasi juga dapat membuat nilai .env tidak dibaca saat command berjalan. Karena itu:

- Pastikan salinan aplikasi staging memiliki file environment yang memang dimaksud sebelum menjalankan Artisan. Jangan membuat atau mengubahnya dalam Phase ini.
- Pastikan tidak ada config cache hasil salinan yang mengarah ke host/database aktif; konfigurasi cache staging harus dibangun hanya di clone staging.
- Sebelum command migration, tampilkan hanya nilai nonrahasia (app.env, database.default, host, port, database), lalu cocokkan dengan target yang disetujui.
- Verifikasi dari koneksi staging: SELECT DATABASE(), @@hostname, @@port, VERSION(); nama database, hostname, dan port harus cocok dengan manifest staging.
- Gunakan akun staging yang secara teknis tidak memiliki grant ke database aktif sebagai pengaman tambahan.
- Perintah status yang direncanakan: php artisan migrate:status --env=staging --database=mysql --no-interaction.

Jangan membuat database, file environment, config cache, atau akun staging dalam pekerjaan ini.

## 5. Backup Strategy

### Metode yang direkomendasikan

Gunakan logical dump dari MySQL 8.4.3 dengan mysqldump versi yang sama, --single-transaction untuk konsistensi snapshot InnoDB, serta --result-file pada Windows agar penulisan newline SQL tidak rusak. Bekukan perubahan DDL selama dump. Opsi --no-tablespaces menghindari kebutuhan privilege PROCESS.

Perintah berikut **rancangan saja dan tidak dijalankan**:

    mysqldump --defaults-extra-file="C:\secure\sigap-backup.cnf" --host=127.0.0.1 --port=3306 --single-transaction --routines --events --triggers --hex-blob --no-tablespaces --default-character-set=utf8mb4 --result-file="E:\secure-backups\sigap_bencana_YYYYMMDD_HHMMSS.sql" sigap_bencana

--defaults-extra-file harus diletakkan di awal opsi. File client option berisi kredensial harus disimpan di luar repository dengan ACL terbatas; jangan menaruh password di command line, .env yang dikomit, atau laporan. Gunakan nama database biasa sebagai argumen (tanpa --databases) agar dump single-database tidak otomatis menyertakan CREATE DATABASE/USE untuk database sumber.

Dump SQL adalah salinan penuh data sensitif dalam plaintext. Simpan di volume/tujuan backup yang disetujui, terenkripsi at rest, batasi akses, tetapkan retensi, dan jangan simpan di repository. Periksa exit code, ukuran file bukan nol, lalu buat checksum SHA-256. Checksum hanya mendeteksi perubahan file; itu **tidak** membuktikan dump dapat dipulihkan.

Sebelum restore, inspeksi dump pada lingkungan aman untuk memastikan tidak ada directive yang mengarahkan restore ke database lain, serta tinjau DEFINER, CREATE DATABASE, USE, ALTER DATABASE, dan GTID yang mungkin ada. Restore hanya ke instance/database staging. Jangan pernah menguji restore ke database sumber.

Dokumentasi MySQL menjelaskan sifat --single-transaction, batasannya terhadap DDL serentak/non-InnoDB, perilaku dump database tunggal, dan penggunaan --result-file di Windows: [mysqldump MySQL 8.4](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html), [reload SQL-format dumps](https://dev.mysql.com/doc/refman/8.4/en/reloading-sql-format-dumps.html).

### Status aktual

mysqldump.exe dan mysql.exe MySQL 8.4.3 tersedia pada instalasi Laragon. Hanya versi executable yang diperiksa. **Tidak ada dump dibuat, tidak ada checksum dihitung, dan tidak ada backup yang diverifikasi**.

## 6. Restore Verification Procedure

Langkah yang direncanakan—belum dijalankan:

1. Siapkan instance staging MySQL 8.4.3 terisolasi dan database sigap_bencana_staging dengan charset/collation yang cocok (utf8mb4 / utf8mb4_unicode_ci). Gunakan akun staging terbatas.
2. Verifikasi hostname, port, versi, dan SELECT DATABASE() staging sebelum restore. Tolak proses jika hasil menunjuk ke server/database aktif.
3. Cocokkan SHA-256 file dump dengan manifest, pastikan ukuran tidak nol, dan gunakan dump hasil pemeriksaan. Pertahankan backup asli sebagai read-only.
4. Restore melalui MySQL client dengan kredensial staging saja dan database tujuan dinyatakan eksplisit, misalnya --database=sigap_bencana_staging. Pada Windows, gunakan cara pemanggilan file SQL yang sesuai untuk shell yang dipakai; jangan mengandalkan sintaks redirect Bash di PowerShell.
5. Periksa exit code dan log error restore. Jangan meneruskan bila ada error, objek hilang, atau nama database/host tidak cocok.
6. Jalankan pemeriksaan read-only pada clone: bandingkan daftar tabel, definisi kolom dan indeks penting, migration ledger, serta COUNT(*) tabel yang dicatat di bagian 2 dengan manifest sumber yang diambil pada waktu backup.
7. Pastikan aplikasi staging hanya terhubung ke clone dan tidak ada egress eksternal/worker/scheduler yang aktif.

**Kriteria restore lulus:** restore selesai tanpa error; versi/target server benar; daftar objek dan schema cocok; row counts sama dengan manifest pada snapshot yang sama; checksum cocok; koneksi aplikasi staging terbukti tidak dapat menulis ke database aktif. Hanya setelah seluruh bukti ini tersedia staging dapat dianggap siap.

**Status: NOT TESTED.** Tidak ada database staging, backup, restore, atau verifikasi pasca-restore dilakukan.

## 7. Migration Simulation Plan

Target: 2026_10_25_171313_repair_missing_profile_fields_on_users_table.

### Penilaian kode dan keadaan sebelum simulasi

- File target tersedia dan saat ini berstatus Pending.
- up() memeriksa tiap kolom lalu menambahkan kolom yang belum ada sebagai nullable. Delapan kolom tersebut semuanya belum ditemukan pada users aktif.
- down() tidak menghapus kolom; rollback tidak membatalkan perubahan schema. Setelah migration berhasil, kolom akan tetap ada saat rollback standar.
- Dengan kondisi schema yang teramati, perubahan yang diharapkan adalah menambah delapan kolom nullable dan tidak mengubah lima baris users; tidak ada backfill di migration. Ini penilaian statis, bukan bukti operasi berhasil.
- Jika sebagian kolom sudah ada pada snapshot clone, migration melewatinya satu per satu. Jika proses DDL gagal di tengah, beberapa kolom mungkin telah dibuat sementara migration belum tercatat Ran; pemeriksaan schema sebelum retry menjadi wajib.
- Migration historis tanggal 24 tetap tercatat Ran di ledger clone, tetapi file/sumber asli belum terverifikasi. Migration target memiliki nama berbeda dan status Pending; jangan mengubah ledger atau memasukkan kandidat historis dalam simulasi.
- Error MySQL 8.4.3 code 3958 yang dilaporkan sebelumnya mungkin dapat diuji ulang pada clone dengan server versi yang sama. Audit ini tidak mencoba mereproduksinya.

### Urutan simulasi yang disarankan

Semua command berikut hanya untuk **setelah** backup/restore staging lulus dan persetujuan perubahan diberikan. Belum dijalankan.

1. Pastikan target manifest menunjukkan server/port/database staging; gunakan akun tanpa grant pada database aktif.
2. Ambil baseline read-only: schema users, kedelapan kolom profil, migration status/ledger, COUNT(*) users, dan checksum/manifest restore.
3. Tinjau command migration tanpa eksekusi melalui --pretend dan path file tunggal:

    php artisan migrate --env=staging --database=mysql --path=database/migrations/2026_10_25_171313_repair_missing_profile_fields_on_users_table.php --pretend --no-interaction

4. Tinjau SQL yang dihasilkan dan pastikan hanya perubahan yang diharapkan pada users. Hentikan jika koneksi atau SQL tidak sesuai.
5. Setelah otorisasi terpisah, jalankan hanya file target pada clone staging dengan konfigurasi dan pembatas database yang sama (hapus --pretend). Jangan menjalankan semua migration pending.
6. Verifikasi delapan kolom ada dan nullable, migration target tercatat Ran, migration historis tetap tidak berubah, row count users tidak berubah, dan aplikasi/profile test relevan lulus pada clone.
7. Catat MySQL error/log dan apakah error 3958 terulang. Jika gagal parsial, jangan rollback atau retry otomatis; inventarisasi kolom dan ledger clone dahulu.

Laravel menyediakan opsi --env, --database, --path, dan --pretend pada command migrate; opsi tersebut diperiksa dengan php artisan migrate --help. Command simulasi tidak dijalankan dalam phase ini.

## 8. Risks and Blockers

| Risiko / blocker | Status | Mitigasi sebelum lanjut |
|---|---|---|
| Data aktif belum terklasifikasi sebagai development/staging/production | BLOCKED | Konfirmasi pemilik data dan klasifikasi; tetap perlakukan sebagai data penting. |
| Tidak ada staging clone yang dibuktikan terisolasi | BLOCKED | Sediakan instance/VM terpisah, kredensial terbatas, dan egress terkendali. |
| Backup dan restore belum diuji | BLOCKED | Buat backup atas persetujuan, checksum, lalu restore ke clone dan cocokkan manifest. |
| Schema drift users dan ledger migration historis | NEEDS REVIEW | Pertahankan ledger; review dengan provenance report dan pemilik schema sebelum perbaikan. |
| Enam migration lain pending, beberapa tabel sudah ada | NEEDS REVIEW | Jangan jalankan migrate tanpa --path; audit setiap migration satu per satu di clone. |
| Error MySQL 8.4.3 code 3958 sebelumnya | NEEDS REVIEW | Reproduksi hanya di clone dengan versi dan schema hasil restore yang sesuai. |
| Dump dapat berisi data sensitif/definer/statement database | NEEDS REVIEW | Enkripsi, kontrol akses, inspeksi dump, restore hanya ke target eksplisit yang terisolasi. |
| Data evakuasi kosong dan risk_zones kosong | NEEDS REVIEW | LBS belum boleh mengasumsikan tabel tersebut berisi coverage nasional. |

## 9. Go/No-Go Checklist

| Pemeriksaan | Status sekarang | Syarat GO |
|---|---|---|
| Database aktif diklasifikasikan dan disetujui pemiliknya | BLOCKED | Ada konfirmasi tertulis development/staging/production dan otorisasi backup. |
| Target staging terisolasi dan akun dibatasi | BLOCKED | Host/port/database terpisah terverifikasi; akun tidak dapat mengakses DB aktif. |
| Backup logical dibuat dengan MySQL 8.4.3 | NOT TESTED | Exit code sukses, file nonkosong, disimpan aman, checksum tercatat. |
| Restore berhasil pada clone | NOT TESTED | Schema, ledger, dan row counts cocok dengan manifest snapshot. |
| Proteksi egress/queue/scheduler staging | NOT TESTED | Worker/scheduler berhenti, provider eksternal nonaktif, egress dibatasi. |
| Kolom users dan ledger pada hasil restore diverifikasi | NEEDS REVIEW | Baseline clone menunjukkan keadaan konsisten dengan manifest. |
| Simulasi migration target --pretend | NOT TESTED | SQL hanya menambah delapan nullable columns pada clone. |
| Migration target benar-benar diuji pada clone | NOT TESTED | Persetujuan terpisah, hanya migration target, verifikasi pasca-run lengkap. |
| Database aktif tidak berubah selama Phase 2.2C | PASS | Tidak ada SQL tulis, migration, backup, atau restore dijalankan. |

**Keputusan saat ini: NO-GO** untuk migration atau implementasi LBS yang membutuhkan perubahan schema. Persiapan berlanjut setelah blocker isolasi dan restore terselesaikan.

## 10. Recommended Next Phase

1. Minta pemilik sistem mengonfirmasi klasifikasi dan otorisasi backup untuk sigap_bencana.
2. Siapkan instance staging MySQL 8.4.3 yang terpisah, salinan aplikasi staging, akun terbatas, dan kebijakan egress tanpa provider eksternal.
3. Buat logical backup hanya setelah disetujui; catat waktu, versi, checksum, dan manifest hitungan pada snapshot.
4. Restore ke sigap_bencana_staging; buktikan kecocokan schema, ledger, serta jumlah record sebelum menyebut clone siap.
5. Minta review atas schema drift/provenance migration historis; jangan menganggap kandidat 24 Oktober sebagai file asli.
6. Setelah persetujuan eksplisit, simulasi dan uji hanya migration perbaikan profil pada clone, lalu dokumentasikan hasil dan keputusan pemulihan.
7. Baru setelah prosedur ini lulus, lanjutkan keputusan Phase 2 berikutnya untuk rekonsiliasi schema/LBS. Tidak ada pekerjaan LBS yang diimplementasikan dalam Phase 2.2C.

### Bukti pemeriksaan dan batasan

- Perintah read-only yang dijalankan: php artisan --version, php artisan config:show untuk nilai koneksi nonrahasia, php artisan migrate:status --no-interaction, query metadata/schema/count read-only melalui Laravel Boost, php artisan migrate --help, dan pemeriksaan file migration target.
- Versi mysqldump.exe/mysql.exe MySQL 8.4.3 diperiksa; tool tidak digunakan untuk backup, restore, atau koneksi tulis.
- Tidak menjalankan migration, rollback, migrate:fresh, migrate:refresh, SQL tulis, test, backup, atau restore.
- Status dan jumlah data adalah kondisi saat audit, bukan jaminan kondisi tetap setelah audit.

