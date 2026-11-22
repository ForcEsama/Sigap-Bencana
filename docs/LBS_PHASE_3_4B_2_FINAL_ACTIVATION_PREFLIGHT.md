# Phase 3.4B.2 — Final Migration Activation Preflight

**Tanggal pemeriksaan:** 20 November 2026  
**Cakupan:** preflight metadata read-only untuk migration fondasi provenance. Tidak ada DDL, migration, atau perubahan database/file operasional.

## Kesimpulan

# READY FOR EXPLICIT ACTIVATION APPROVAL

Status ini hanya menyatakan pemeriksaan prasyarat yang diminta lulus. **Status ini bukan izin untuk menjalankan migration.** Aktivasi tetap memerlukan persetujuan eksplisit pengguna pada langkah terpisah.

## 1. Identitas database aktif

Koneksi default Laravel/Boost teridentifikasi sebagai `mysql`. Nilai konfigurasi Laravel yang dibaca tanpa credential:

| Konfigurasi | Nilai |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `sigap_bencana` |

Query identitas read-only terhadap server mengembalikan:

| `DATABASE()` | `@@hostname` | `@@port` | `VERSION()` |
|---|---|---:|---|
| `sigap_bencana` | `DESKTOP-QLVHABN` | `3306` | `8.4.3` |

Konfigurasi host/port/database dan identitas server sama-sama sesuai target.

## 2. Status tabel target dan migration ledger

Pemeriksaan `information_schema.TABLES` pada database aktif hanya menemukan tabel prasyarat dan ledger berikut; ketiga tabel target tidak muncul:

| Tabel | Hasil | Engine / row format jika tersedia |
|---|---|---|
| `external_data_sources` | Belum ada | — |
| `external_evacuation_records` | Belum ada | — |
| `evacuation_post_reviews` | Belum ada | — |
| `users` | Ada | InnoDB / Dynamic |
| `evacuation_posts` | Ada | InnoDB / Dynamic |
| `migrations` | Ada | InnoDB / Dynamic |

Query `SELECT migration, batch FROM migrations ...` untuk `2026_11_20_120000_create_evacuation_provenance_foundation_tables` menghasilkan nol baris. Migration belum tercatat pada ledger.

## 3. Tabel prasyarat dan foreign key

Pemeriksaan metadata kolom menemukan:

| Tabel | Kolom | Tipe aktual | Nullability | Key |
|---|---|---|---|---|
| `users` | `id` | `bigint unsigned` | `NO` | `PRI` |
| `evacuation_posts` | `id` | `bigint unsigned` | `NO` | `PRI` |

Tipe tersebut cocok dengan kolom foreign key `unsignedBigInteger` dalam migration. Kedua tabel memakai InnoDB, sehingga sesuai untuk foreign key InnoDB. Hasil ini hanya memverifikasi tabel/kolom prasyarat yang dipakai migration; tidak menguji DDL aktual.

## 4. Konflik nama index dan foreign key

`information_schema.STATISTICS` tidak menemukan nama index berikut sudah digunakan pada database aktif:

- `eds_slug_uq`, `eds_type_idx`, `eds_active_idx`
- `eer_source_record_uq`, `eer_import_identity_idx`, `eer_post_idx`, `eer_status_idx`
- `epr_record_reviewed_idx`

`information_schema.TABLE_CONSTRAINTS` juga tidak menemukan nama foreign key:

- `eer_source_fk`, `eer_post_fk`, `eer_reviewer_fk`
- `epr_record_fk`, `epr_reviewer_fk`

Nama index dan constraint itu bebas dari konflik yang dapat dideteksi melalui metadata database saat ini.

## 5. Pemeriksaan migration source

File yang diperiksa:

`database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php`

SHA-256 file saat pemeriksaan:

`4D0BCC0DA9772B145A9A4F609579BDED2CE27FE12F27B727553C52E73BAF0F3B`

Source aktual membuat tabel secara berurutan `external_data_sources`, `external_evacuation_records`, lalu `evacuation_post_reviews`. Relasi dan aturan penghapusan yang terdefinisi:

- `external_data_source_id` → `external_data_sources.id`, `RESTRICT`.
- `evacuation_post_id` nullable → `evacuation_posts.id`, `SET NULL`.
- `reviewed_by` nullable → `users.id`, `SET NULL`.
- `external_evacuation_record_id` → `external_evacuation_records.id`, `RESTRICT`.
- `reviewer_id` → `users.id`, `RESTRICT`.

Migration source sesuai dengan uraian struktur, nullability, index, dan relasi yang tercantum pada `docs/LBS_PHASE_3_4B_1_READINESS_REPORT.md`. Laporan sebelumnya tidak mencatat checksum migration, sehingga kesesuaian terhadap pemeriksaan sebelumnya hanya dapat dipastikan melalui perbandingan isi/kontrak yang didokumentasikan, bukan perbandingan hash historis. Hash di atas menjadi baseline checksum yang tercatat untuk pemeriksaan ini.

Migration memakai `Schema::create` tanpa guard untuk tabel yang sudah ada. Saat ini ketiga target tidak ada, sehingga tidak terdeteksi konflik tabel awal. Namun MySQL DDL dapat commit perintah secara implisit: jika migration berhenti setelah satu atau dua tabel tercipta, migration ledger dapat tetap kosong sementara sebagian tabel sudah ada. Jika nanti terjadi error, hentikan dan jangan ulangi migration; verifikasi metadata read-only dan minta review DBA sebelum tindakan lanjutan.

## 6. Backup

Pengguna mengonfirmasi bahwa backup database terbaru sudah dibuat secara manual. Ketersediaan dan integritas backup tersebut **tidak diverifikasi oleh Codex dalam pemeriksaan ini**. Tidak ada backup baru yang dibuat dan tidak ada permintaan untuk mengulanginya.

## 7. Batas dan tindakan yang tidak dilakukan

- Seluruh pemeriksaan database menggunakan query identitas atau metadata `SELECT`.
- Tidak menjalankan migration, DDL, staging, PHPUnit, atau perbaikan PHP/ACL.
- Tidak mengubah migration ledger, database, source migration, konfigurasi, atau file operasional.
- Hasil READY tidak menggantikan persetujuan eksplisit untuk aktivasi dan bukan klaim bahwa DDL sudah berhasil.

## Rekomendasi

Preflight saat ini **READY FOR EXPLICIT ACTIVATION APPROVAL**. Tunggu persetujuan eksplisit sebelum menjalankan satu migration target. Setelah ada persetujuan, gunakan perintah migration dengan `--database=mysql` dan `--path` spesifik untuk file di atas; jangan menjalankan seluruh migration pending. Jika terjadi error DDL/3958 atau terbentuk sebagian tabel, hentikan eksekusi dan jangan melakukan retry, rollback, drop, atau cleanup otomatis.
