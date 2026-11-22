# Phase 3.4B.1 — Database Activation Readiness

**Tanggal pemeriksaan:** 20 November 2026  
**Cakupan:** pemeriksaan preflight read-only; tidak ada migration, DDL, backup baru, atau perubahan file operasional.

## 1. Executive Summary

**Status akhir: NOT READY.** Migration Phase 3.4B kompatibel dengan prasyarat schema yang diperiksa dan tabel target belum ada. Namun backup terbaru yang ditemukan di lokasi backup terdokumentasi dibuat pada 16 November 2026, sekitar empat hari sebelum pemeriksaan, serta mendahului perubahan database utama yang tercatat setelah snapshot tersebut. Backup baru dan verifikasi koneksi/akses runtime harus dilakukan sebelum aktivasi.

Kendala MySQL 3958 sebelumnya tercatat pada operasi DDL tabel `risk_zones`. Migration Phase 3.4B tidak menyentuh tabel tersebut; ia membuat tiga tabel baru dengan foreign key ke `users` dan `evacuation_posts`. Riwayat error 3958 tetap menjadi alasan untuk menghentikan proses pada error DDL pertama dan tidak mencoba ulang sebelum memeriksa kemungkinan tabel yang sempat tercipta sebagian.

Semua query database pada pemeriksaan ini read-only. Database aktif teridentifikasi sebagai `sigap_bencana` di `127.0.0.1:3306`, MySQL `8.4.3`.

## 2. Backup Readiness

Lokasi yang tercatat pada laporan Phase 2.5A/2.5C diperiksa: `C:\Users\Acer Nitro\AppData\Local\SIGAP-BENCANA\database-backups`.

| Pemeriksaan | Hasil |
| --- | --- |
| Dump SQL yang ditemukan di direktori backup tersebut | 1 file; tidak ditemukan dump yang lebih baru di direktori itu |
| File | `sigap_bencana_20261116_220215.sql` |
| Lokasi | `C:\Users\Acer Nitro\AppData\Local\SIGAP-BENCANA\database-backups\sigap_bencana_20261116_220215.sql` |
| Waktu modifikasi file | 16 November 2026 22:02:16.670 WIB |
| Ukuran | 5.012.714 byte; tidak kosong |
| SHA-256 yang dihitung ulang | `742CEAC085BDE8C87E80EF8A3EFF933AF1FE3C009CF9F36699C8B7C851176268` |
| Kecocokan dengan laporan Phase 2.5A | Cocok |

Tidak ditemukan file dump di dalam repository. Pemeriksaan ini membatasi pencarian pada direktori backup yang tercatat dan repository; ini bukan inventarisasi seluruh disk pengguna. Backup tersebut membuktikan snapshot 16 November tersedia dan checksum-nya masih cocok, tetapi **bukan backup terbaru yang memuat perubahan database setelah snapshot**. Tidak ada backup baru yang dibuat.

**Rekomendasi backup sebelum aktivasi:** setelah menyetujui langkah aktivasi, buat logical dump baru untuk database yang identitasnya sudah diverifikasi, simpan di direktori terbatas di luar repository/webroot, gunakan file opsi MySQL yang terlindungi (bukan password pada command line), dan sertakan data serta struktur, triggers, routines, dan events. Untuk tabel InnoDB gunakan snapshot konsisten seperti `--single-transaction --quick`. Catat exit code, ukuran, waktu, dan SHA-256; pastikan dump memuat tabel/data yang diharapkan. Backup logis membantu pemulihan SQL, tetapi tidak memperbaiki metadata SDI InnoDB. Karena pernah terjadi error SDI, DBA perlu menentukan apakah snapshot/backup fisik konsisten juga diperlukan sebelum DDL.

## 3. Migration Compatibility

Migration yang dibaca: `database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php`. Model yang dibaca: `ExternalDataSource`, `ExternalEvacuationRecord`, dan `EvacuationPostReview`.

### Struktur, indeks, dan nullability

| Tabel | Struktur utama | Indeks dan nullability |
| --- | --- | --- |
| `external_data_sources` | ID bigint unsigned, nama, slug, tipe sumber, penyedia, URL, atribusi, lisensi, pemilik, aktif, config JSON, timestamps | `slug` unique `eds_slug_uq`; index tipe `eds_type_idx`; index aktif `eds_active_idx`; provider/URL/atribusi/lisensi/pemilik/config nullable |
| `external_evacuation_records` | ID, source ID, post ID nullable, external ID, checksum, location code, record key, nama/alamat/deskripsi, koordinat, payload JSON, waktu observasi/first/last seen, verification status default `pending_review`, waktu/reviewer, timestamps | Unique `(external_data_source_id, record_key)` `eer_source_record_uq`; ordinary index status, checksum+location code, dan post ID. External ID/checksum/location code/alamat/deskripsi/koordinat/payload/waktu/reviewer nullable; source, record key, name, dan status tidak nullable |
| `evacuation_post_reviews` | ID, candidate ID, reviewer ID, decision, reason, changes JSON, reviewed_at, timestamps | Index `(external_evacuation_record_id, reviewed_at)`; reason dan snapshot nullable; candidate, reviewer, decision, reviewed_at wajib |

Nama seluruh index dan foreign key yang didefinisikan berada di bawah batas 64 karakter MySQL. Pemeriksaan `information_schema` tidak menemukan tabel target, nama constraint foreign key, atau nama index tersebut sudah digunakan pada database aktif.

### Foreign key dan perilaku hapus

- Source ID pada record: `unsignedBigInteger` ke `external_data_sources.id`; `RESTRICT` saat source dihapus.
- Post ID pada record: `unsignedBigInteger` nullable ke `evacuation_posts.id`; `SET NULL` saat post dihapus.
- `reviewed_by`: `unsignedBigInteger` nullable ke `users.id`; `SET NULL` saat reviewer dihapus.
- Review candidate ID: `unsignedBigInteger` ke record; `RESTRICT` saat candidate dihapus agar riwayat tidak ikut hilang.
- Review reviewer ID: `unsignedBigInteger` ke users; `RESTRICT` saat reviewer dihapus.
- Tidak ada cascade delete yang menghapus review atau record provenance.

Tipe referensi cocok: `users.id` dan `evacuation_posts.id` pada database aktif adalah `bigint unsigned`, sama dengan kolom foreign key migration. Kedua tabel prasyarat memakai InnoDB dengan row format Dynamic.

### Kompatibilitas MySQL 8.4.3 dan model

Sintaks migration Laravel `Schema::create`, JSON, index, dan foreign key kompatibel dengan MySQL 8.4.3. Server menggunakan charset `utf8mb4`, row format default `DYNAMIC`, dan kedua tabel referensi memakai InnoDB. Panjang unique key gabungan source ID + `record_key` (191 karakter) aman di bawah batas key InnoDB Dynamic yang digunakan server. `slug` sepanjang 100 karakter juga berada di bawah batas indeks.

Model menggunakan tabel/foreign key konvensional, casts JSON/boolean/datetime/decimal, dan relasi Eloquent yang sesuai. `record_key` wajib dan unique bersama source ID, sehingga uniqueness tetap terdefinisi sekalipun `external_record_id` nullable. Keputusan workflow seperti `needs_revision` muat pada kolom `verification_status` varchar(24); migration tidak membatasi enum status.

Migration menggunakan `Schema::create` tanpa guard `hasTable`. Ini tepat ketika semua target belum ada, seperti kondisi sekarang, tetapi migration **tidak idempotent terhadap partial DDL**. MySQL dapat melakukan implicit commit untuk DDL. Jika tabel pertama/dua berhasil lalu tabel berikutnya gagal, migration ledger dapat tetap kosong sementara sebagian tabel sudah ada. Karena itu jangan mengulang migration otomatis setelah error; periksa metadata dan minta tinjauan DBA sebelum tindakan lanjut.

## 4. Database Prerequisite Status

Pemeriksaan menggunakan koneksi default Laravel/Boost, seluruhnya SELECT/metadata:

| Prasyarat | Hasil |
| --- | --- |
| Database, host, port, versi | `sigap_bencana`, `DESKTOP-QLVHABN` (`127.0.0.1`), `3306`, MySQL `8.4.3` |
| `users` | Ada; primary key `id bigint unsigned NOT NULL`; InnoDB/Dynamic |
| `evacuation_posts` | Ada; primary key `id bigint unsigned NOT NULL`; InnoDB/Dynamic |
| `external_data_sources` | Belum ada |
| `external_evacuation_records` | Belum ada |
| `evacuation_post_reviews` | Belum ada |
| Migration ledger untuk migration Phase 3.4B | Tidak ada baris; migration belum tercatat sebagai Ran |
| Konflik index/constraint bernama eksplisit dari migration | Tidak ditemukan |

Koneksi database berfungsi untuk query metadata read-only. Tidak ada DDL atau operasi tulis yang dijalankan.

## 5. PHP Runtime Diagnosis

| Pemeriksaan | Hasil aktual |
| --- | --- |
| Perintah `php` yang dipilih shell | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` |
| CLI version dan `PHP_BINARY` | PHP 8.3.33; `PHP_BINARY` sama dengan path CLI di atas |
| `php --ini` | Loaded ini: `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.ini`; tidak ada tambahan `.ini` yang dilaporkan |
| PHP-CGI | `php-cgi.exe` berada di folder versi yang sama dan `-v` melaporkan PHP 8.3.33 CGI/FastCGI |
| Folder versi Laragon yang terpasang | Hanya folder PHP 8.3.33 yang ditemukan |
| Identitas Windows shell | `desktop-qlvhabn\dirga` |
| `get_current_user()` dari `php -r` | String kosong; fungsi ini menunjukkan pemilik script PHP, bukan identitas akun Windows proses. Mode `-r` tidak menunjuk file script biasa |
| `is_readable()` / `is_writable()` | `false` untuk root project, `vendor/autoload.php`, runner PHPUnit, Pint, dan satu file model |
| File ada? | Ya untuk file-file yang diperiksa |
| Stream read PHP | `file_get_contents()` dan `fopen()` berhasil membaca `vendor/autoload.php`, `vendor/bin/phpunit`, dan model |
| ACL Windows yang terlihat | Owner `DESKTOP-QLVHABN\Dirga`; ACL file/direktori memberi Modify kepada Authenticated Users serta Read/Execute kepada Users |

Temuan `is_readable()` yang false memang terulang, tetapi bertentangan dengan `file_get_contents()`/`fopen()` yang sukses dan ACL yang terlihat memberi akses. Jadi bukti saat ini **tidak menunjukkan file hilang atau Composer dependency tidak terpasang**; bukti menunjukkan perbedaan perilaku pemeriksaan akses PHP dibanding pembukaan stream Windows pada konteks eksekusi ini. Penyebab final—effective token/proses, pembatasan lingkungan eksekusi, atau pemeriksaan akses PHP—belum dapat dipastikan tanpa akses diagnostik yang lebih tinggi. `is_writable()` juga false, sehingga Pint menolak menulis file. Tidak dicoba menulis file untuk menguji hipotesis.

PHP-CGI menggunakan binary versi yang sama, tetapi proses/config PHP yang sedang melayani Laragon tidak dapat dipastikan: pemeriksaan proses Windows ditolak oleh lingkungan, dan konfigurasi aktif web server tidak teridentifikasi dari file konfigurasi yang diperiksa. Karena itu jangan menyamakan bukti CLI dengan bukti runtime request web. PHPUnit/Pint tidak dijalankan pada fase read-only ini; laporan sebelumnya mencatat error PHPUnit `Cannot open bootstrap script ... vendor/autoload.php` dan Pint `file ... is not writable`. Tidak ada perubahan ACL, dependency, vendor, atau konfigurasi PHP.

## 6. Risk Assessment

| Risiko | Penilaian |
| --- | --- |
| Backup saat ini tertinggal dari database | **Tinggi untuk aktivasi**: snapshot 16 November mendahului perubahan database berikutnya yang tercatat pada laporan Phase 2.5D; checksum utuh tidak menjadikannya backup terkini |
| Konflik FK/prasyarat | **Rendah berdasarkan pemeriksaan**: tabel, tipe ID, InnoDB, dan row format cocok |
| Error 3958/SDI | **Terbatas namun perlu diwaspadai**: error tercatat saat perubahan `risk_zones`; migration ini tidak menyentuh risk_zones, tetapi semua DDL harus berhenti pada error pertama |
| Partial DDL dan retry | **Sedang**: MySQL DDL tidak dijamin rollback bersama seluruh migration; `Schema::create` akan gagal bila tabel parsial sudah tertinggal |
| PHPUnit/Pint filesystem check | **Belum terdiagnosis tuntas**: stream read berhasil tetapi API access check PHP false; jangan memperbaiki ACL/dependency secara spekulatif |
| Risiko menghapus data oleh migration | **Rendah dari `up()` yang ditinjau**: migration membuat tabel/index/FK baru dan tidak mengubah tabel lama; `down()` menjatuhkan tiga tabel dan tidak boleh dipakai sebagai pemulihan otomatis |

Error 3958 historis terjadi pada migration `risk_zones` yang mencoba mengubah tabel dengan ketidaksesuaian SDI/data dictionary. Laporan `FINAL_DATABASE_MIGRATION_FIX_REPORT.md` mencatat percobaan itu gagal tanpa perubahan parsial dan tabel target masih menjadi blocker. Migration Phase 3.4B terpisah dari `risk_zones`; jangan menjalankan migration `risk_zones` sebagai bagian dari fase ini.

## 7. Safe Migration Execution Plan

Rencana berikut belum dieksekusi:

1. Buat backup logical **terbaru** database `sigap_bencana` ke lokasi terlindungi di luar repository/webroot. Gunakan credential file aman; jangan menaruh password pada command line. Pastikan dump exit code 0, ukuran bukan nol, SHA-256 dicatat, dan konten mencakup struktur/data yang dibutuhkan. Karena sejarah SDI, DBA menilai apakah perlu backup fisik konsisten tambahan; jangan menganggap dump SQL memperbaiki SDI.
2. Tepat sebelum aktivasi, verifikasi ulang dengan SELECT bahwa target adalah `sigap_bencana` pada host/port/versi yang benar. Pastikan sesi tidak memakai `mysql_staging`/port 3307.
3. Baca ulang metadata prasyarat: users dan evacuation_posts InnoDB; ID FK masih unsigned bigint; tiga tabel target belum ada; nama index/constraint belum bertabrakan; migration belum tercatat. Jika salah satu target table sudah muncul parsial, **stop** dan jangan jalankan migration.
4. Tinjau ulang migration file yang sama, hash/versi repository, dan status backup. Jangan mengedit migration historis atau menyentuh ledger manual.
5. Setelah persetujuan aktivasi eksplisit dan backup lolos, jalankan hanya file tersebut, misalnya: `php artisan migrate --database=mysql --path=database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php --no-interaction`. Jangan menjalankan `migrate:fresh`, `refresh`, `rollback`, atau seluruh migration pending.
6. Setelah berhasil, verifikasi via read-only `migrate:status` dan `information_schema`: migration tercatat sekali; tiga tabel, kolom, index, foreign key, engines, serta nullability sesuai migration. Pastikan row counts awal tabel baru nol dan tabel operasional `users`/`evacuation_posts` tetap ada serta tidak berubah.
7. Jika error 3958 atau error DDL apa pun terjadi: hentikan proses; jangan retry, rollback, drop, atau membuat ulang tabel. Catat error log dan periksa `information_schema.TABLES`, columns, indexes, foreign keys, serta ledger read-only. Jika ada objek parsial atau gejala SDI, berhenti dan serahkan kepada DBA untuk menentukan pemulihan setelah backup diverifikasi.

## 8. Final Recommendation

**NOT READY untuk aktivasi saat ini.** Migration dan prasyarat teknis kompatibel berdasarkan bukti read-only, tetapi backup terbaru yang ditemukan berusia sekitar empat hari dan mendahului pekerjaan database sesudah snapshot. Buat/verifikasi backup terkini terlebih dahulu. Sebelum aktivasi juga selesaikan/terima penjelasan operasional atas ketidaksesuaian `is_readable()`/`is_writable()` PHP dan pastikan konteks CLI yang menjalankan Artisan benar-benar menargetkan MySQL utama.

### Batas pemeriksaan

- Tidak menjalankan migration, `migrate:status`, PHPUnit, Pint, atau SQL tulis.
- Tidak membuat backup, staging, atau file konfigurasi.
- Tidak mengubah file project, database, ledger, ACL, izin, dependency, atau data.
- Latest-backup check dibatasi pada folder backup terdokumentasi dan pencarian file dump di repository; tidak dilakukan scan seluruh disk.

