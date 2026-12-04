# Phase 3.4C.7.6 — Operational Audit Migration Activation Report

## 1. Identitas database dan koneksi

Pemeriksaan melalui Laravel Boost dan PHP Artisan Windows/Laragon menunjukkan:

| Properti | Hasil |
|---|---|
| Database | `sigap_bencana` |
| Host | `127.0.0.1` |
| Hostname MySQL | `DESKTOP-QLVHABN` |
| Port | `3306` |
| Versi MySQL | `8.4.3` |
| PHP CLI Artisan | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` |
| Koneksi Artisan host | Berhasil; `migrate:status` read-only menampilkan ledger live |

Target terbukti berada pada instance Laragon/Windows yang dimaksud. Pemeriksaan dan perintah Artisan dilakukan melalui terminal host dengan akses koneksi normal.

## 2. Final preflight

- File migration target ditemukan tepat satu kali.
- SHA-256 file: `5E9C90D11347CBDA6267C950B39A6092BE27AC2849484422B575E21D3875F8C2`.
- Migration target sebelum eksekusi: belum tercatat; `migrate:status` menunjukkan `Pending`.
- Tabel `evacuation_post_operational_events` sebelum eksekusi: belum ada.
- Nama FK dan index yang direncanakan tidak memiliki konflik.
- `users`, `evacuation_posts`, dan `external_evacuation_records` menggunakan InnoDB.
- PK ketiganya adalah `BIGINT UNSIGNED NOT NULL`, cocok dengan kolom FK migration.
- Review source memastikan `up()` hanya membuat satu tabel baru. Tidak ada ALTER, DROP, atau operasi penghapusan pada tabel existing.

## 3. Verifikasi backup

**Status backup: NOT VERIFIED untuk kondisi database live terkini.**

Pencarian pada folder Laragon menemukan `C:\laragon\www\sigap-bencana\backup20-11.sql` sebagai dump terbaru yang tersedia. Laporan [verifikasi backup sebelumnya](LBS_PHASE_3_4C_6_2_BACKUP_VERIFICATION_REPORT.md) mencatat file berukuran 5,073,901 byte dengan SHA-256 `3D0244674C32BC36D492A8E310575DA6355CCB462A3692349ADC601BAE3B9A29`, tetapi dump tidak memuat tabel provenance dan tidak mencatat foundation migration. File tersebut tidak mewakili schema live terkini. Dump lain pada `C:\laragon\backup\mysql` lebih lama (terbaru 17 November 2026). Backup `sigap_bencana_before_3_4C_6_1_20261121.sql` juga tidak ditemukan pada lokasi yang diperiksa dalam laporan terdahulu.

Backup tidak diklaim verified. Sesuai persetujuan eksplisit pengguna dan sifat migration yang hanya membuat tabel baru tanpa memodifikasi data existing, eksekusi dilanjutkan setelah keterbatasan ini disampaikan.

## 4. Migration yang dijalankan

Hanya perintah berikut dijalankan melalui PHP Artisan host:

```text
php artisan migrate --database=mysql --path=database/migrations/2026_11_21_120000_create_evacuation_post_operational_events_table.php --no-interaction
```

Output aktual:

```text
INFO Running migrations.
2026_11_21_120000_create_evacuation_post_operational_events_table .. 710.32ms DONE
```

Exit code: `0`.

Tidak ada retry, rollback, seeder, DDL manual, atau migration lain yang dijalankan.

## 5. Verifikasi tabel baru

Tabel `evacuation_post_operational_events` tersedia dan menggunakan InnoDB. Struktur live:

| Kolom | Tipe | Nullable | Default |
|---|---|---:|---|
| id | bigint unsigned, auto increment | Tidak | — |
| evacuation_post_id | bigint unsigned | Tidak | — |
| actor_id | bigint unsigned | Ya | NULL |
| action_type | varchar(40) | Tidak | — |
| before_values | json | Tidak | — |
| after_values | json | Tidak | — |
| reason | text | Ya | NULL |
| source_channel | varchar(32) | Ya | NULL |
| source_proposal_record_id | bigint unsigned | Ya | NULL |
| request_uuid | char(36) | Ya | NULL |
| occurred_at | timestamp | Tidak | — |
| created_at | timestamp | Ya | NULL |

Jumlah row awal: **0**. Tidak ada insert percobaan.

## 6. Foreign key dan index

| Nama | Kolom / tujuan | ON DELETE | Hasil |
|---|---|---|---|
| `eps_event_post_fk` | `evacuation_post_id → evacuation_posts.id` | RESTRICT | Sesuai |
| `eps_event_actor_fk` | `actor_id → users.id` | SET NULL | Sesuai |
| `eps_event_proposal_fk` | `source_proposal_record_id → external_evacuation_records.id` | RESTRICT | Sesuai |
| `eps_event_post_time_idx` | `evacuation_post_id, occurred_at` | — | Sesuai |
| `eps_event_actor_time_idx` | `actor_id, occurred_at` | — | Sesuai |
| `eps_event_request_uuid_uq` | unique `request_uuid` nullable | — | Sesuai |

MySQL juga membuat ordinary index untuk kolom FK `source_proposal_record_id` bernama `eps_event_proposal_fk`; tidak ada konflik dan index mendukung foreign key tersebut.

## 7. Migration ledger

- Foundation `2026_11_20_120000_create_evacuation_provenance_foundation_tables`: tepat satu entri, batch 12.
- Revision schema `2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records`: tepat satu entri, batch 13.
- Audit migration `2026_11_21_120000_create_evacuation_post_operational_events_table`: tepat satu entri, batch 14.
- Jumlah row ledger: 27 sebelum, 28 sesudah; selisih satu adalah target migration ini.
- `migrate:status` setelah eksekusi menunjukkan target `Ran`. Dua migration lama yang tidak terkait tetap `Pending`: risk-zones restore dan kategori evacuation posts. Tidak ada migration lain yang berubah status.

## 8. Jumlah record existing sebelum dan sesudah

Semua tabel existing mempertahankan jumlah record. Satu-satunya perubahan adalah migration ledger yang bertambah satu entri, seperti yang diharapkan.

| Tabel existing | Sebelum | Sesudah |
|---|---:|---:|
| cache | 41 | 41 |
| cache_locks | 0 | 0 |
| disaster_report_assignments | 2 | 2 |
| disaster_reports | 3 | 3 |
| early_warning_affected_districts | 19 | 19 |
| early_warning_sources | 7 | 7 |
| early_warnings | 7 | 7 |
| emergency_contacts | 6 | 6 |
| evacuation_post_metadata | 0 | 0 |
| evacuation_post_reviews | 0 | 0 |
| evacuation_posts | 0 | 0 |
| external_data_sources | 0 | 0 |
| external_evacuation_records | 0 | 0 |
| failed_jobs | 0 | 0 |
| incident_histories | 9 | 9 |
| job_batches | 0 | 0 |
| jobs | 0 | 0 |
| migrations | 27 | 28 |
| news | 0 | 0 |
| notifications | 19 | 19 |
| password_reset_tokens | 0 | 0 |
| personal_access_tokens | 11 | 11 |
| risk_zones | 0 | 0 |
| safety_guides | 0 | 0 |
| sessions | 2 | 2 |
| sos_request_idempotency_keys | 0 | 0 |
| sos_requests | 0 | 0 |
| users | 5 | 5 |

Tabel baru `evacuation_post_operational_events` dibuat dengan 0 row.

## 9. Perubahan database

Tidak ada tabel existing, record operasional, atau data pengguna yang diubah atau dihapus. Satu tabel audit baru dibuat dan satu entri migration ditambahkan ke ledger. Tidak ada migration lain dijalankan.

## 10. Status akhir

**PASS.** Migration target berhasil dijalankan sekali dan verifikasi metadata, FK, index, ledger, serta jumlah row lulus.

**Catatan backup:** backup terbaru yang dapat ditemukan tetap **NOT VERIFIED** terhadap schema live. Status ini dicatat apa adanya; tidak ada klaim bahwa backup terkini sudah diverifikasi.
