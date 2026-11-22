# Phase 3.4C.6.2 — Activation Preflight Report

Pemeriksaan dilakukan read-only pada 21 November 2026. Tidak ada source code atau migration yang diubah. Tidak ada migration, rollback, DDL, SQL tulis, seeder, staging, atau perubahan backup yang dilakukan.

## 1. Hasil pemeriksaan migration

Target: `2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records.php`.

Pemeriksaan source mengonfirmasi `up()` menambah lima kolom nullable tanpa default/backfill, tiga index kolom tunggal, unique gabungan `eer_source_revision_uq`, dan tiga FK eksplisit. Kolom FK menggunakan unsigned BIGINT agar sesuai dengan ID tabel yang dirujuk. Urutannya adalah kolom, index/unique, lalu FK. Semantik `evacuation_post_id` tidak berubah.

`down()` melepas FK sebelum index/unique lalu kolom. Rollback akan menghapus schema tambahan, sehingga bukan bagian dari aktivasi ini dan tidak boleh dijalankan tanpa keputusan serta rencana tersendiri. Migration belum dijalankan. DDL MySQL tetap memiliki risiko operasional dari insiden MySQL 3958/SDI terdahulu.

## 2. Hasil koneksi dan identitas database

| Pemeriksaan | Hasil |
|---|---|
| Koneksi Laravel `mysql` | Berhasil |
| Database aktif | `sigap_bencana` |
| Hostname MySQL | `DESKTOP-QLVHABN` |
| Host/port koneksi | `127.0.0.1:3306` |
| Versi MySQL | `8.4.3` |

Identitas diperoleh lewat query `SELECT DATABASE(), @@hostname, @@port, VERSION()` pada koneksi Laravel `mysql`.

## 3. Tabel, engine, struktur dan foreign key live

Kelima tabel ada dan seluruhnya memakai InnoDB: `users`, `evacuation_posts`, `external_data_sources`, `external_evacuation_records`, dan `evacuation_post_reviews`.

Metadata kolom memperlihatkan seluruh primary key dan kolom relasi terkait bertipe `bigint unsigned`. Pada EER, kolom dasar yang relevan adalah `id`, `external_data_source_id`, `evacuation_post_id`, dan `reviewed_by`; lima kolom baru (`submitted_by`, `revision_of_record_id`, `revision_group_key`, `revision_number`, `proposal_target_evacuation_post_id`) belum ada.

Foreign key EER yang saat ini ada:

| FK | Kolom → referensi | On delete |
|---|---|---|
| `eer_source_fk` | `external_data_source_id` → `external_data_sources.id` | RESTRICT |
| `eer_post_fk` | `evacuation_post_id` → `evacuation_posts.id` | SET NULL |
| `eer_reviewer_fk` | `reviewed_by` → `users.id` | SET NULL |

Tabel review saat ini memiliki `epr_record_fk` (`external_evacuation_record_id` → EER `id`, RESTRICT) dan `epr_reviewer_fk` (`reviewer_id` → `users.id`, RESTRICT). Semua kolom ID referensi tersebut bertipe unsigned BIGINT. Metadata juga memperlihatkan `users.id` dan `evacuation_posts.id` sebagai unsigned BIGINT primary key.

## 4. Konflik nama constraint/index

Pencarian di `information_schema.TABLE_CONSTRAINTS` dan `information_schema.STATISTICS` pada database aktif tidak menemukan pemakaian nama berikut. Dengan demikian tidak ada konflik nama yang teramati:

| Nama | Status |
|---|---|
| `eer_submitter_fk` | Tidak ditemukan |
| `eer_submitter_idx` | Tidak ditemukan |
| `eer_revision_parent_fk` | Tidak ditemukan |
| `eer_revision_parent_idx` | Tidak ditemukan |
| `eer_source_revision_uq` | Tidak ditemukan |
| `eer_proposal_target_fk` | Tidak ditemukan |
| `eer_proposal_target_idx` | Tidak ditemukan |

## 5. Migration ledger

Query read-only ke tabel `migrations` menunjukkan:

- Foundation `2026_11_20_120000_create_evacuation_provenance_foundation_tables`: **tercatat 1 kali**, batch 12.
- Target `2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records`: **tercatat 0 kali**.

Tidak ada perubahan ledger.

## 6. Kompatibilitas model dan public gate

Pemeriksaan source statis mengonfirmasi relasi baru tetap sesuai nama kolom yang dirancang. Kelima field server-controlled tidak terdapat pada `$fillable` `ExternalEvacuationRecord`.

Public gate masih menggunakan relasi `externalRecords()` yang menghubungkan melalui `evacuation_post_id`, mensyaratkan `verification_status = verified`, dan mempertahankan filter status operasional bukan `inactive`. Endpoint publik yang diperiksa tetap menggunakan scope tersebut. `proposalRecords()` hanya relasi model; tidak ditemukan workflow revisi atau proposal update baru yang aktif sebelum kolom tersedia.

## 7. Status backup terbaru

Tidak ada backup dibuat atau diubah. Folder backup yang terdokumentasi dapat dibaca dan berisi dump SQL:

- File: `C:\Users\Acer Nitro\AppData\Local\SIGAP-BENCANA\database-backups\sigap_bencana_20261116_220215.sql`
- Ukuran: 5,012,714 byte
- Waktu modifikasi: 2026-11-16 22:02:16 (waktu lokal)
- SHA-256 terhitung saat preflight: `742CEAC085BDE8C87E80EF8A3EFF933AF1FE3C009CF9F36699C8B7C851176268`

File ini cocok dengan backup yang didokumentasikan sebelumnya, tetapi tanggalnya 16 November. Tidak ditemukan dump SQL yang lebih baru di folder backup tersebut. Backup baru yang disebut dibuat manual oleh pengguna tidak dapat ditemukan/diverifikasi dari lokasi yang tersedia dalam pemeriksaan ini; karena itu dump lama **tidak dianggap backup terbaru**.

## 8. Risiko MySQL 3958/SDI

Walaupun metadata live, tipe ID, engine, ledger, dan konflik nama lolos, migration ini tetap menjalankan DDL pada `external_evacuation_records`. Riwayat MySQL 3958/SDI berarti keberhasilan DDL tidak dapat dijamin oleh preflight metadata. Jika aktivasi kelak menghasilkan error 3958 atau error DDL lainnya, hentikan tindakan, jangan retry atau rollback, jangan drop/recreate, serta jangan memanipulasi SDI/tablespace. Serahkan evaluasi kepada DBA dengan backup terkini yang telah diverifikasi.

## 9. Keputusan akhir

# BLOCKED

Prasyarat schema dan migration ledger telah terverifikasi, tetapi **backup terbaru belum terverifikasi**. Satu-satunya dump yang ditemukan berusia lima hari dan tidak dapat dianggap snapshot terkini untuk perubahan operasional sesudahnya. Karena itu status tidak memenuhi syarat `READY FOR EXPLICIT APPROVAL`.

Sebelum preflight dapat dinyatakan siap, backup terbaru perlu ditunjukkan atau ditempatkan di lokasi backup terdokumentasi, lalu diverifikasi keberadaan, ukuran, waktu, dan checksum secara read-only. Tidak ada migration yang dijalankan pada tahap ini. Setelah prasyarat backup terpenuhi, keputusan aktivasi tetap memerlukan persetujuan eksplisit terpisah dari pengguna.
