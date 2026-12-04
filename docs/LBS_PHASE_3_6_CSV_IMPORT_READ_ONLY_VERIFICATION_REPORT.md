# Phase 3.6 — Verifikasi Read-Only Import CSV Padang

## Ringkasan

Pemeriksaan dilakukan secara read-only pada database `sigap_bencana` di `127.0.0.1:3306`, MySQL `8.4.3`, serta pembacaan dua CSV sumber. Tidak ada importer, migration, DDL, approval, verifikasi koordinat, aktivasi, atau SQL tulis yang dijalankan.

**Hasil data import: sesuai dengan kondisi yang diharapkan.** Satu sumber CSV ditemukan dengan 12 kandidat; seluruh kandidat `pending_review`, belum memiliki submitter maupun hubungan post, dan tidak ada review/post/event operasional yang tercatat.

**Catatan checksum: hash aktual file dan combined checksum konsisten dengan payload dan database.** Nilai hash draft yang diberikan sebagai acuan hanya memiliki 63 karakter dan tidak valid sebagai SHA-256. Nilai hash file aktual yang berjumlah 64 karakter tersimpan pada payload kandidat.

## 1. Identitas dan metode

- Database: `sigap_bencana`
- Host/port: `127.0.0.1:3306`
- Hostname server: `DESKTOP-QLVHABN`
- MySQL: `8.4.3`
- Database diperiksa melalui metadata schema Laravel Boost dan query `SELECT` read-only.
- CSV diperiksa dengan membaca header, jumlah baris, kode lokasi, serta hash file. Isi pribadi tidak ditampilkan.

## 2. Schema aktual yang diperiksa

| Tabel | Kolom/struktur relevan yang teramati |
|---|---|
| `external_data_sources` | `id`, `slug`, `name`, `source_type`, `is_active`, metadata sumber, `config`; unique index `eds_slug_uq` |
| `external_evacuation_records` | Source FK, `evacuation_post_id` nullable, `import_file_checksum` (`CHAR(64)`), `import_location_code`, `normalized_payload` JSON, `verification_status`, `submitted_by` nullable, revision fields, proposal target nullable; indeks dan FK provenance/revision tersedia |
| `evacuation_post_reviews` | Record FK, `reviewer_id`, `decision`, `reason`, `changes_snapshot`, `reviewed_at` |
| `evacuation_posts` | Informasi operasional termasuk nama, alamat, koordinat, kapasitas, okupansi, fasilitas, kontak, dan status |
| `evacuation_post_metadata` | Relasi post dan metadata wilayah/sumber |
| `evacuation_post_operational_events` | Relasi post, actor, action, before/after JSON, reason, channel, proposal reference, request UUID, waktu kejadian |

Semua enam tabel dapat diperiksa pada schema live. Pemeriksaan ini tidak mengubah schema.

## 3. Sumber dan kandidat

Source `padang-tea-planning-csv` ditemukan tepat satu kali:

- ID: `1`
- Jenis: `csv`
- Nama: `Dokumen perencanaan TEA Kota Padang (CSV)`
- `is_active`: `0`

Jumlah baris CSV masing-masing 12. Kedua file mempunyai kode unik yang sama: `A1`, `A2`, `B1`, `B2`, `C1`, `D1`, `D2`, `E1`, `F1`, `G1`, `H1`, `I1`. Tidak ditemukan kode duplikat dalam masing-masing file.

| Pemeriksaan EER untuk source | Hasil aktual |
|---|---:|
| Total kandidat | 12 |
| `pending_review` | 12 |
| Status lain (`verified`, `rejected`, `needs_revision`) | 0 |
| `submitted_by IS NULL` | 12 |
| `evacuation_post_id IS NULL` | 12 |
| `proposal_target_evacuation_post_id IS NULL` | 12 |
| Root records (`revision_of_record_id IS NULL`) | 12 |
| Revision groups | 12 |
| Revision number | seluruhnya 1 |
| Kode lokasi unik pada EER | 12 dari 12 yang diharapkan |

Semua 12 EER memiliki `import_file_checksum` yang sama dan panjangnya 64 karakter. Tidak ada data pribadi yang dibaca atau dimasukkan dalam laporan.

## 4. Post, review, dan operational event

| Tabel | Jumlah record saat pemeriksaan |
|---|---:|
| `external_data_sources` | 1 |
| `external_evacuation_records` | 12 |
| `evacuation_post_reviews` | 0 |
| `evacuation_posts` | 0 |
| `evacuation_post_metadata` | 0 |
| `evacuation_post_operational_events` | 0 |

Join read-only juga menemukan **0 review** untuk 12 EER source tersebut dan **0 operational event** yang merujuk EER tersebut. Seluruh EER masih tidak tertaut ke post. Dengan demikian, pada snapshot pemeriksaan tidak ada post operasional yang dibuat oleh import, tidak ada approval, dan tidak ada event operasional hasil import.

## 5. Pemeriksaan checksum

| Item | SHA-256 acuan | SHA-256 file/payload/database | Hasil |
|---|---|---|---|
| Draft CSV | Nilai yang diberikan: `fe155a10ff779b165024a5a54138bbe98e15df9ce84aaef2b9270d23adc68dd` (63 karakter) | File: `fe155a10ff779b165024a5a541a38bbe98e15df9ce84aaef2b9270d23adc68dd` (64 karakter); payload memuat nilai 64 karakter yang sama | Acuan yang diberikan tidak cocok; nilai aktual file valid dan cocok dengan payload |
| Coordinates CSV | `d86678de7ffd37728567a4693ac497bbcc8bc262ef89af95528796dcf5617b55` | File dan payload: `d86678de7ffd37728567a4693ac497bbcc8bc262ef89af95528796dcf5617b55` | Cocok |
| Combined | `dd6b65da84bd836d76f8d593d1654fb56b0d77fab7a522ac3f4595acb1e059cc` | Dihitung ulang dari hash file aktual dengan format `draft:<sha256>\ncoordinates:<sha256>`; nilai EER pada 12 record sama dengan hasil tersebut | Cocok |

Nilai acuan draft yang dicantumkan tidak dapat menjadi SHA-256 utuh karena panjangnya 63 karakter. Hash aktual file draft dihitung ulang secara lokal dan payload impor mencatat hash aktual 64 karakter yang sama. Combined checksum yang diminta cocok dengan hash file aktual, dan nilai combined dalam database cocok pada seluruh EER.

## 6. Kesimpulan

- Import menghasilkan tepat 12 kandidat untuk 12 kode lokasi yang diharapkan.
- Semua kandidat masih `pending_review`, tanpa submitter, post target, atau post operasional.
- Tidak ada review atau operational event terkait kandidat CSV.
- Dua CSV sama-sama berisi 12 baris dan kode lokasinya konsisten serta tidak duplikat.
- Hash coordinates dan combined checksum terverifikasi cocok.
- Hash draft aktual pada file dan payload cocok, tetapi nilai draft yang diberikan sebagai acuan tidak cocok dan panjangnya 63 karakter. Perbarui/konfirmasi nilai acuan tersebut sebelum menggunakannya sebagai checksum pembanding.
- Source CSV saat ini `is_active=0`; pemeriksaan ini tidak mengubah status tersebut.

**Status verifikasi: PASS WITH CHECKSUM REFERENCE DISCREPANCY.** Kondisi data hasil import sesuai harapan; satu nilai acuan SHA-256 draft perlu dikonfirmasi. Tidak ada perubahan database atau file CSV.
