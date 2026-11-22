# Phase 3.4C.6.4 — Post-Migration Verification Report

## Ringkasan

Pemeriksaan read-only pada 21 November 2026 mengonfirmasi migration target tercatat dan struktur live sesuai definisi. Tidak ada migration yang dijalankan dalam tahap verifikasi ini.

**Keputusan: PASS.** Seluruh pemeriksaan schema dan ledger yang diminta berhasil. Tabel `external_evacuation_records` memiliki 0 record baik pada baseline sebelum eksekusi maupun saat verifikasi setelahnya, sehingga tidak ada data EER lama yang dapat berubah atau kolom baru pada record lama yang perlu dibandingkan.

## Identitas database

| Pemeriksaan | Hasil |
|---|---|
| Database | `sigap_bencana` |
| Hostname | `DESKTOP-QLVHABN` |
| Host/port | `127.0.0.1:3306` |
| Versi MySQL | `8.4.3` |
| Engine EER | InnoDB |

## Kolom

Seluruh kolom baru tersedia, bertipe dan nullable sesuai migration, tanpa default:

| Kolom | Tipe live | Nullable | Default |
|---|---|---:|---|
| `submitted_by` | `bigint unsigned` | Ya | `NULL` |
| `revision_of_record_id` | `bigint unsigned` | Ya | `NULL` |
| `revision_group_key` | `char(36)` | Ya | `NULL` |
| `revision_number` | `smallint unsigned` | Ya | `NULL` |
| `proposal_target_evacuation_post_id` | `bigint unsigned` | Ya | `NULL` |

## Foreign key

| Constraint | Kolom → referensi | On delete | Hasil |
|---|---|---|---|
| `eer_submitter_fk` | `submitted_by` → `users.id` | SET NULL | Sesuai |
| `eer_revision_parent_fk` | `revision_of_record_id` → `external_evacuation_records.id` | RESTRICT | Sesuai |
| `eer_proposal_target_fk` | `proposal_target_evacuation_post_id` → `evacuation_posts.id` | RESTRICT | Sesuai |

## Index dan unique

- `eer_submitter_idx`: index biasa pada `submitted_by`.
- `eer_revision_parent_idx`: index biasa pada `revision_of_record_id`.
- `eer_proposal_target_idx`: index biasa pada `proposal_target_evacuation_post_id`.
- `eer_source_revision_uq`: unique dengan urutan kolom persis `external_data_source_id`, `revision_group_key`, `revision_number`.

Semua nama dan kolom index cocok dengan migration.

## Migration ledger

- Foundation `2026_11_20_120000_create_evacuation_provenance_foundation_tables`: tercatat tepat sekali, batch 12.
- Target `2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records`: tercatat tepat sekali, batch 13.
- Isi batch 13: hanya migration target di atas; tidak ada migration tambahan pada batch tersebut.

## Integritas data dan relasi lama

- Baseline read-only sebelum aktivasi mencatat 0 record EER; jumlah live setelah aktivasi juga 0.
- Tidak ada record EER lama. Dengan demikian jumlah record tetap dan tidak ada record lama yang perlu diuji nilai NULL kolom tambahannya.
- `evacuation_post_id` tetap `bigint unsigned`, nullable, dan tetap memiliki FK `eer_post_fk` ke `evacuation_posts.id` dengan `ON DELETE SET NULL`.
- FK lama `eer_source_fk` dan `eer_reviewer_fk` tetap ada dengan referensi dan aturan penghapusan sebelumnya.
- Query hanya membaca metadata dan jumlah/agregat; tidak ada data pribadi atau payload yang dibaca/ditampilkan.

## Batas pemeriksaan

Output Artisan `DONE` berasal dari konfirmasi pengguna dan dicatat sebagai konteks eksekusi. Verifikasi pascamigrasi pada laporan ini dilakukan terpisah lewat koneksi read-only Laravel Boost. Tidak ada perintah migration, DDL, SQL tulis, rollback, seeder, atau perubahan source/config yang dijalankan pada tahap ini.
