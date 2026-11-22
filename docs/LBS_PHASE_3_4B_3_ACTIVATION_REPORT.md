# Phase 3.4B.3 — Foundation Migration Activation Report

**Tanggal:** 20 November 2026  
**Status akhir:** **SUCCESS**

## Ringkasan eksekusi

Migration fondasi provenance berhasil dijalankan pada database utama setelah final safety check lulus. Hanya migration berikut yang dieksekusi:

```text
php artisan migrate --database=mysql --path=database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php --no-interaction
```

Percobaan pertama dari sandbox berhenti sebelum koneksi database/DDL karena akses socket localhost ditolak (`SQLSTATE[HY000] [2002]`). Pemeriksaan read-only saat itu mengonfirmasi belum ada tabel target dan migration belum tercatat. Dengan izin akses koneksi lokal, perintah yang sama dijalankan kembali dan berhasil:

```text
2026_11_20_120000_create_evacuation_provenance_foundation_tables .. DONE
Exit code: 0
```

Tidak ada retry setelah DDL dimulai, tidak ada rollback, dan tidak ada migration lain yang dijalankan.

## Identitas database

| Item | Hasil |
|---|---|
| Laravel connection | `mysql` |
| Configured host | `127.0.0.1` |
| Configured port | `3306` |
| Configured database | `sigap_bencana` |
| `DATABASE()` | `sigap_bencana` |
| `@@hostname` | `DESKTOP-QLVHABN` |
| `@@port` | `3306` |
| MySQL version | `8.4.3` |

## Migration source

File: `database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php`  
SHA-256 sebelum eksekusi: `4D0BCC0DA9772B145A9A4F609579BDED2CE27FE12F27B727553C52E73BAF0F3B`  
SHA-256 pada final preflight sesuai checksum yang disetujui.

## Verifikasi tabel dan row count

Metadata read-only sesudah migration menunjukkan ketiga tabel tersedia, memakai InnoDB/Dynamic, dan masih kosong:

| Tabel | Engine | Row count awal |
|---|---|---:|
| `external_data_sources` | InnoDB | 0 |
| `external_evacuation_records` | InnoDB | 0 |
| `evacuation_post_reviews` | InnoDB | 0 |

Tabel prasyarat `users` dan `evacuation_posts` tetap tersedia. ID keduanya tetap bertipe `bigint unsigned`.

## Verifikasi kolom

Semua nama kolom, tipe, nullability, dan default yang ditentukan migration cocok dengan `information_schema.COLUMNS` sesudah eksekusi.

| Tabel | Kolom dan tipe terverifikasi |
|---|---|
| `external_data_sources` | `id bigint unsigned`; `name varchar(255)`; `slug varchar(100)`; `source_type varchar(30)`; `provider_name varchar(255) NULL`; `base_url varchar(2048) NULL`; `attribution varchar(500) NULL`; `license_name varchar(255) NULL`; `owner_name varchar(255) NULL`; `is_active tinyint(1) NOT NULL DEFAULT 1`; `config json NULL`; `created_at timestamp NULL`; `updated_at timestamp NULL` |
| `external_evacuation_records` | `id bigint unsigned`; `external_data_source_id bigint unsigned`; `evacuation_post_id bigint unsigned NULL`; `external_record_id varchar(191) NULL`; `import_file_checksum char(64) NULL`; `import_location_code varchar(50) NULL`; `record_key varchar(191)`; `name varchar(255)`; `address text NULL`; `description text NULL`; `latitude decimal(10,7) NULL`; `longitude decimal(10,7) NULL`; `normalized_payload json NULL`; `source_observed_at timestamp NULL`; `first_seen_at timestamp NULL`; `last_seen_at timestamp NULL`; `verification_status varchar(24) NOT NULL DEFAULT 'pending_review'`; `reviewed_at timestamp NULL`; `reviewed_by bigint unsigned NULL`; `created_at timestamp NULL`; `updated_at timestamp NULL` |
| `evacuation_post_reviews` | `id bigint unsigned`; `external_evacuation_record_id bigint unsigned`; `reviewer_id bigint unsigned`; `decision varchar(24)`; `reason text NULL`; `changes_snapshot json NULL`; `reviewed_at timestamp`; `created_at timestamp NULL`; `updated_at timestamp NULL` |

Kolom primary key bertanda `auto_increment`. Kolom wajib dan nullable sesuai source migration.

## Verifikasi index

Metadata read-only menunjukkan seluruh index yang diharapkan:

| Tabel | Index | Definisi |
|---|---|---|
| `external_data_sources` | `PRIMARY` | `id` unique |
|  | `eds_slug_uq` | `slug` unique |
|  | `eds_type_idx` | `source_type` |
|  | `eds_active_idx` | `is_active` |
| `external_evacuation_records` | `PRIMARY` | `id` unique |
|  | `eer_source_record_uq` | `(external_data_source_id, record_key)` unique |
|  | `eer_import_identity_idx` | `(import_file_checksum, import_location_code)` |
|  | `eer_post_idx` | `evacuation_post_id` |
|  | `eer_status_idx` | `verification_status` |
|  | `eer_reviewer_fk` | `reviewed_by` |
| `evacuation_post_reviews` | `PRIMARY` | `id` unique |
|  | `epr_record_reviewed_idx` | `(external_evacuation_record_id, reviewed_at)` |
|  | `epr_reviewer_fk` | `reviewer_id` |

Index pada kolom foreign key reviewer yang tidak dideklarasikan sebagai index eksplisit dibuat/tercatat oleh MySQL untuk mendukung foreign key.

## Verifikasi foreign key

Kolom referensi, tujuan, dan aturan `ON DELETE` cocok dengan migration:

| Constraint | Relasi | `ON DELETE` |
|---|---|---|
| `eer_source_fk` | `external_evacuation_records.external_data_source_id` → `external_data_sources.id` | `RESTRICT` |
| `eer_post_fk` | `external_evacuation_records.evacuation_post_id` → `evacuation_posts.id` | `SET NULL` |
| `eer_reviewer_fk` | `external_evacuation_records.reviewed_by` → `users.id` | `SET NULL` |
| `epr_record_fk` | `evacuation_post_reviews.external_evacuation_record_id` → `external_evacuation_records.id` | `RESTRICT` |
| `epr_reviewer_fk` | `evacuation_post_reviews.reviewer_id` → `users.id` | `RESTRICT` |

Semua aturan `ON UPDATE` teramati sebagai `NO ACTION`, sesuai default MySQL untuk definisi migration ini.

## Migration ledger dan integritas data

Query ledger read-only menghasilkan tepat satu record untuk migration tersebut, pada batch `12`. Query ini menggunakan nama migration dan hasilnya hanya satu baris.

Ketiga tabel baru memiliki row count `0`, sehingga migration tidak memasukkan data. Tabel `users` dan `evacuation_posts` tetap ada; tidak ada operasi yang mengubah data di dalamnya. Migration tidak menghapus atau mengubah tabel operasional.

## Error dan tindakan yang tidak dilakukan

- Tidak ada error DDL pada eksekusi yang berhasil.
- Tidak ada error MySQL 3958/SDI.
- Percobaan pertama gagal pada koneksi socket sebelum Laravel dapat memeriksa ledger; metadata sesudah percobaan itu menunjukkan tidak ada tabel parsial.
- Tidak menjalankan test suite, import CSV, provider eksternal, migration lain, rollback, atau operasi pengisian data.

## Hasil akhir

**SUCCESS** — satu migration yang disetujui berhasil dijalankan dan seluruh tabel, kolom, index, foreign key, engine, row count, serta migration ledger diverifikasi secara read-only. Pekerjaan berhenti di sini; Phase 3.4D tidak dimulai.
