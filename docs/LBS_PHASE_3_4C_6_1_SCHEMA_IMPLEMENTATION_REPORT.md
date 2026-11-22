# Phase 3.4C.6.1 — Schema Implementation Report

## Ringkasan

Migration additive untuk actor, revision versioning, dan target proposal telah dibuat. Relasi Eloquent yang diminta ditambahkan, tanpa membuat workflow revisi. Field server-controlled tetap tidak dimasukkan ke `$fillable`.

Migration **belum dijalankan**. Tidak ada DDL, SQL tulis, perubahan data, atau perubahan migration ledger dalam fase ini.

## File dibuat dan diubah

- Dibuat: `database/migrations/2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records.php`
- Diubah: `app/Models/ExternalEvacuationRecord.php`
- Diubah: `app/Models/EvacuationPost.php`
- Diubah: `tests/Unit/EvacuationProvenanceModelsTest.php`
- Dibuat: `docs/LBS_PHASE_3_4C_6_1_SCHEMA_IMPLEMENTATION_REPORT.md`

## Struktur migration

Menambahkan kolom nullable tanpa default atau backfill:

| Kolom | Tipe | Relasi/perilaku |
|---|---|---|
| `submitted_by` | unsigned BIGINT | FK `eer_submitter_fk` ke `users.id`, `ON DELETE SET NULL`; index `eer_submitter_idx` |
| `revision_of_record_id` | unsigned BIGINT | Self-FK `eer_revision_parent_fk`, `ON DELETE RESTRICT`; index `eer_revision_parent_idx` |
| `revision_group_key` | CHAR(36) | Nullable |
| `revision_number` | unsigned SMALLINT | Nullable |
| `proposal_target_evacuation_post_id` | unsigned BIGINT | FK `eer_proposal_target_fk` ke `evacuation_posts.id`, `ON DELETE RESTRICT`; index `eer_proposal_target_idx` |

Unique `eer_source_revision_uq` mencakup `(external_data_source_id, revision_group_key, revision_number)`. Sesuai perilaku MySQL dan SQLite, nilai `NULL` pada bagian key tidak saling berbenturan; karena itu data legacy yang kolom tambahannya tetap `NULL` tidak membutuhkan backfill dan tidak mendapat nomor revisi otomatis.

Semantik `evacuation_post_id` tidak berubah. `down()` melepas foreign key terlebih dahulu, kemudian unique/index, lalu kolom. Untuk MySQL, foreign key dilepas dengan nama constraint eksplisit; cabang SQLite menggunakan daftar kolom karena grammar SQLite Laravel tidak dapat melepas foreign key dengan nama. Nama FK/index pada `up()` tetap eksplisit. Pemeriksaan konflik nama terhadap schema live **belum dapat dilakukan** karena koneksi Laravel ke `127.0.0.1:3306` ditolak saat pemeriksaan read-only.

## Relasi model

`ExternalEvacuationRecord` kini menyediakan:

- `submittedBy(): BelongsTo`
- `revisionOf(): BelongsTo`
- `revisions(): HasMany`
- `proposalTargetEvacuationPost(): BelongsTo`

`EvacuationPost` kini menyediakan `proposalRecords(): HasMany`, memakai foreign key `proposal_target_evacuation_post_id`. Kolom baru tidak ditambahkan ke `$fillable`; pengisian kelak harus dilakukan secara internal oleh workflow tepercaya.

## Pemeriksaan aktual

- PHP syntax lint pada migration, dua model, dan test: **LULUS**.
- Laravel Pint check (`--test`) untuk empat file PHP: **LULUS** setelah merapikan urutan import.
- Automated test `tests/Unit/EvacuationProvenanceModelsTest.php`: **BELUM TERVERIFIKASI**. `php artisan test --compact ...` berhenti sebelum menjalankan test karena PHPUnit tidak dapat membuka `vendor/autoload.php` (`Cannot open bootstrap script`). Tidak ada migration yang dijalankan oleh upaya test ini.
- Uji SQLite in-memory: **TIDAK DIJALANKAN**. Menjalankan test Laravel yang tersedia tidak dapat melewati bootstrap PHPUnit, dan migration tidak boleh dieksekusi pada database mana pun pada fase ini.
- Verifikasi schema live/konflik nama: **BELUM TERVERIFIKASI**. Koneksi read-only ke MySQL `127.0.0.1:3306` ditolak.

## Risiko dan aktivasi selanjutnya

- Kompatibilitas tipe FK yang dirujuk didasarkan pada inspeksi migration foundation sebelumnya; kondisi schema live terkini tidak berhasil dibaca pada pemeriksaan ini.
- MySQL error 3958/SDI pernah terjadi pada project. Buat dan verifikasi backup terkini serta lakukan preflight konflik schema sebelum aktivasi. Jangan retry DDL jika error 3958 muncul.
- Unique composite ini mengatur pasangan group/version hanya saat kedua nilai tersedia. Aturan satu revisi aktif per grup perlu validasi transaksional pada workflow kelak; workflow tersebut tidak termasuk implementasi ini.
- Aktifkan schema hanya setelah koneksi database pulih, schema live dan nama constraint diperiksa read-only, serta pengguna memberi persetujuan eksplisit. Jangan menjalankan migration berdasarkan laporan ini saja.

## Status

Implementasi file selesai; aktivasi schema **belum dilakukan dan belum disetujui**.
