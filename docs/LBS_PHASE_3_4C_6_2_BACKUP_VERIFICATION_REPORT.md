# Phase 3.4C.6.2 — Backup Verification Report

## Ringkasan

File backup yang diminta ditemukan dan dapat dibaca. File tidak kosong, SHA-256 berhasil dihitung, dan dump menyebut database `sigap_bencana`. Pemeriksaan struktur dilakukan dengan memindai hanya nama database/tabel dan INSERT ledger; isi INSERT tabel operasional tidak ditampilkan atau diperiksa.

**Keputusan: NOT VERIFIED.** Dump tidak memuat tiga tabel provenance yang ada pada database live dan tidak mencatat migration foundation Phase 3.4B.3. Karena itu bukti dump menunjukkan snapshot ini belum mencakup kondisi setelah aktivasi Phase 3.4B.3.

## 1. Metadata file

| Properti | Hasil |
|---|---|
| Path | `C:\laragon\www\sigap-bencana\backup20-11.sql` |
| Ada sebagai file | Ya |
| Ukuran | 5,073,901 byte (5.074 MB desimal; 4.839 MiB) |
| Waktu pembuatan file | 2026-11-21 13:21:34 (waktu lokal file system) |
| Waktu modifikasi file | 2026-11-20 16:19:20 (waktu lokal file system) |
| Dapat dibaca | Ya; stream berhasil membaca 16 byte awal |
| Kosong | Tidak |
| SHA-256 | `3D0244674C32BC36D492A8E310575DA6355CCB462A3692349ADC601BAE3B9A29` |

Waktu file system menjelaskan waktu file pada mesin ini; itu sendiri bukan bukti waktu snapshot database.

## 2. Struktur dump

Pemeriksaan tanpa mencetak data pribadi menemukan:

- Nama database yang disebut (`USE`/header dump): `sigap_bencana`.
- 25 definisi tabel `CREATE TABLE`.
- Tabel `users`: **ada**.
- Tabel `evacuation_posts`: **ada**.
- Tabel `external_data_sources`: **tidak ada**.
- Tabel `external_evacuation_records`: **tidak ada**.
- Tabel `evacuation_post_reviews`: **tidak ada**.
- Tabel `migrations`: **ada**; terdapat 25 tuple migration yang dapat diparse dari INSERT ledger.

Tidak ada isi INSERT dari tabel pengguna, lokasi, atau tabel operasional yang ditampilkan.

## 3. Migration ledger pada dump

- `2026_11_20_120000_create_evacuation_provenance_foundation_tables`: **tidak ditemukan**; batch tidak tersedia.
- `2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records`: **tidak ditemukan**.

Ketiadaan target revision migration sesuai keadaan yang diharapkan sebelum aktivasi. Namun, ketiadaan foundation migration tidak sesuai dengan snapshot setelah Phase 3.4B.3.

## 4. Perbandingan dengan database live

Perbandingan memakai daftar nama tabel dan metadata ledger saja, melalui query read-only ke koneksi Laravel `mysql` (`sigap_bencana`, MySQL 8.4.3):

| Pemeriksaan | Dump `backup20-11.sql` | Database live | Hasil |
|---|---:|---:|---|
| Jumlah tabel dasar | 25 | 28 | Berbeda |
| `users` | Ada | Ada | Cocok |
| `evacuation_posts` | Ada | Ada | Cocok |
| `external_data_sources` | Tidak ada | Ada | Tidak cocok |
| `external_evacuation_records` | Tidak ada | Ada | Tidak cocok |
| `evacuation_post_reviews` | Tidak ada | Ada | Tidak cocok |
| Foundation migration | Tidak ada | Tercatat satu kali, batch 12 | Tidak cocok |
| Target revision migration | Tidak ada | Belum tercatat | Cocok |

Database live tidak diubah. Tidak dilakukan restore, import, atau SQL tulis.

## 5. Apakah dump sesudah Phase 3.4B.3?

**Tidak.** Bukti struktur dan ledger konsisten menunjukkan dump dibuat sebelum foundation Phase 3.4B.3 diaktifkan: ketiga tabel provenance tidak tercakup dan migration foundation tidak tercatat, sedangkan keduanya tersedia pada database live. Walaupun nama file berisi `20-11` dan waktu modifikasi bertanggal 20 November, bukti schema/ledger lebih menentukan daripada nama atau timestamp file.

## Keputusan

# NOT VERIFIED

File sehat secara dasar dan dapat dibaca, tetapi bukan backup yang mencakup kondisi database setelah Phase 3.4B.3. Jangan gunakan file ini sebagai backup terkini untuk aktivasi migration Phase 3.4C.6.1.

Laporan ini hanya memverifikasi backup. Keputusan preflight tidak otomatis berubah menjadi READY dan migration tetap tidak dijalankan. Aktivasi masih membutuhkan backup yang mencakup schema live terkini, evaluasi preflight, serta persetujuan eksplisit pengguna.

## Pemeriksaan lanjutan — Final Backup Verification

Pada pemeriksaan lanjutan, file yang diminta adalah `sigap_bencana_before_3_4C_6_1_20261121.sql`.

- File tidak ditemukan di root repository `C:\laragon\www\sigap-bencana`.
- File juga tidak ditemukan di folder backup terdokumentasi `C:\Users\Acer Nitro\AppData\Local\SIGAP-BENCANA\database-backups`.
- Pencarian nama persis di dalam project tidak menemukan file.
- Karena file tidak tersedia pada lokasi yang diperiksa, ukuran, waktu modifikasi, checksum, keterbacaan, database target, struktur dump, dan ledger dump tidak dapat diverifikasi.

Database live berhasil diperiksa ulang secara read-only pada koneksi Laravel `mysql`: `sigap_bencana`, host `DESKTOP-QLVHABN`, port `3306`, MySQL `8.4.3`. Lima tabel prasyarat (`users`, `evacuation_posts`, dan tiga tabel provenance) tersedia dan semuanya InnoDB. Foundation migration tercatat tepat satu kali pada batch 12; target revision migration belum tercatat. Ini hanya menggambarkan database live dan tidak membuktikan isi backup yang tidak ditemukan.

**Keputusan final verifikasi backup tetap NOT VERIFIED.** Perbandingan struktur/ledger backup dengan database live belum dapat dilakukan. Tidak ada backup dibuat/diubah, tidak ada restore/import atau SQL tulis, dan migration tidak dijalankan. Untuk melanjutkan verifikasi, file perlu tersedia pada salah satu lokasi tersebut atau pengguna perlu memberikan lokasi path yang dapat diakses.
