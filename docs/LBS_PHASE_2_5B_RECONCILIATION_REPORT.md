# SIGAP BENCANA — Phase 2.5B Reconciliation Report

**Tanggal pemeriksaan:** 16 November 2026 (Asia/Jakarta)  
**Cakupan:** rekonsiliasi read-only kolom `users.phone`, evaluasi isolasi MySQL, dan status migration target.  
**Status:** Tidak ada data database atau konfigurasi server yang diubah.

## 1. Ringkasan

- Backup snapshot dibuat pada **16 November 2026 pukul 22:02:16 WIB**. SHA-256 backup pada laporan Phase 2.5A tetap menjadi identitas snapshot.
- Perbandingan berdasarkan `users.id` menemukan **satu akun berbeda: ID 1**. Hash isi kolom `phone` berbeda antara database aktif saat pemeriksaan dan staging hasil restore. Nilai telepon tidak ditampilkan.
- Akun ID 5, 6, 7, dan 8 memiliki isi `phone` yang sama pada kedua database.
- `created_at`, `updated_at`, dan `email_verified_at` cocok untuk seluruh akun setelah zona waktu koneksi dinormalisasi. Timestamp tidak memberi bukti kapan perbedaan telepon ID 1 terjadi.
- Database staging sekarang masih satu instance dengan database aktif. Port 3307 tidak digunakan. Binary MySQL 8.4.3 dan file konfigurasi instance Laragon ditemukan; instance terpisah dapat disiapkan dengan data directory dan konfigurasi sendiri, tetapi tindakan itu belum dilakukan.
- Migration target tersedia di repository dan belum tercatat pada ledger staging (18 baris ledger; target = 0). Migration maupun `--pretend` tidak dijalankan.
- **NO-GO** untuk migration simulation sampai selisih data dan rencana instance staging terpisah ditinjau.

## 2. Perbedaan users.phone berdasarkan ID

Perbandingan dilakukan dengan hash SHA-256 dari nilai kolom, bukan dengan menampilkan atau menyimpan nilai telepon pada laporan.

| users.id | Status phone aktif | Status phone snapshot staging | Perbandingan |
|---:|---|---|---|
| 1 | Terisi | Terisi | **Berbeda** |
| 5 | Terisi | Terisi | Sama |
| 6 | NULL | NULL | Sama |
| 7 | NULL | NULL | Sama |
| 8 | NULL | NULL | Sama |

Tidak ditemukan akun yang hanya ada pada salah satu sisi. Jumlah akun masing-masing database tetap 5 saat diperiksa.

### Timestamp akun

Timestamp dari Laravel Boost untuk database aktif menggunakan zona waktu sesi UTC, sedangkan koneksi MySQL staging menggunakan zona waktu server lokal WIB. Setelah offset tujuh jam dinormalisasi, timestamp berikut cocok untuk setiap ID 1, 5, 6, 7, dan 8:

- `created_at`
- `updated_at`
- `email_verified_at`

`email_verified_at` bernilai NULL pada akun yang diperiksa. Tidak ada perbedaan timestamp yang menunjukkan kapan `phone` ID 1 berubah. Hash per kolom sebelumnya mengidentifikasi `phone` sebagai satu-satunya kolom users yang berbeda.

## 3. Waktu snapshot dan kesimpulan perubahan

Bukti snapshot yang diverifikasi pada Phase 2.5A:

- File dump: `sigap_bencana_20261116_220215.sql`
- Waktu file: **2026-11-16 22:02:16.670 +07:00**
- SHA-256: `742CEAC085BDE8C87E80EF8A3EFF933AF1FE3C009CF9F36699C8B7C851176268`
- Staging dipulihkan dari dump tersebut dan sejak itu hanya diperiksa dengan query read-only.

Karena nilai hash `phone` ID 1 pada database aktif saat pemeriksaan berbeda dari snapshot staging, terdapat bukti bahwa isi aktif saat ini telah menyimpang dari isi snapshot. Namun, tidak ada bukti timestamp yang menentukan kapan penyimpangan terjadi. Perubahan langsung pada kolom tanpa memperbarui `updated_at`, atau kemungkinan lain, tidak dapat dibedakan dari bukti yang ada. **Penyebab dan waktu pasti tidak diketahui; laporan ini tidak menetapkan nilai mana yang benar.**

## 4. Rekomendasi menjaga kedua versi

1. Pertahankan file backup asli dan staging yang ada; jangan menyamakan kolom secara otomatis.
2. Perlakukan backup sebagai snapshot historis dan database aktif sebagai keadaan terkini yang belum sepenuhnya direkonsiliasi.
3. Jangan menghapus, menimpa, atau menyalin nomor telepon di antara keduanya sebelum pemilik data menentukan sumber kebenaran.
4. Jika perlu tindak lanjut, minta pemilik akun/data memverifikasi nomor yang benar di luar laporan, lalu catat keputusan dan waktu rekonsiliasinya. Jangan masukkan nomor telepon ke laporan atau Git.
5. Pertahankan akses backup dan credential staging yang sudah dibatasi. Jangan membuat salinan ekspor tambahan berisi data pribadi tanpa kebutuhan dan persetujuan yang jelas.

## 5. Evaluasi isolasi MySQL staging

### Kondisi yang terverifikasi

| Item | Hasil |
|---|---|
| Binary MySQL 8.4.3 tersedia | PASS — `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe` |
| Konfigurasi instance Laragon saat ini | `C:\laragon\bin\mysql\mysql-8.4.3-winx64\my.ini` |
| Data directory aktif | `C:/laragon/data/mysql-8.4` |
| Port aktif | 3306 |
| Listener pada 3307 saat pemeriksaan | Tidak ditemukan |
| Perubahan konfigurasi/service utama | Tidak dilakukan |

### Rencana instance terpisah

Binary yang tersedia dapat digunakan untuk instance lokal kedua tanpa mengganti file `my.ini` utama, dengan konfigurasi eksplisit dan terpisah. Rancangan aman yang disarankan:

- Data directory baru, misalnya `C:\laragon\data\mysql-8.4-staging`, berbeda dari `C:\laragon\data\mysql-8.4`.
- File konfigurasi staging tersendiri di luar repository.
- Port TCP **3307**, bind hanya ke `127.0.0.1`; nonaktifkan MySQL X Protocol atau tetapkan port dan jalur socket/PID/log terpisah.
- `basedir` boleh menunjuk ke instalasi binary 8.4.3 yang sama; `datadir`, file log, PID, dan konfigurasi harus unik.
- Inisialisasi hanya data directory staging baru. Setelah instance hidup, verifikasi `SELECT DATABASE(), @@hostname, @@port, VERSION()` sebelum restore.
- Buat akun khusus pada instance kedua yang hanya dapat mengakses database staging. Database aktif tidak berada pada instance tersebut, sehingga privilege isolation didukung oleh pemisahan instance.
- Restore ulang snapshot backup ke instance baru, lalu cocokkan tabel, schema, ledger, jumlah baris, dan checksum. Jangan menghapus staging lama sebelum salinan baru diverifikasi.
- Pastikan instance staging tidak didaftarkan untuk mengganti atau menghentikan service Laragon utama.

**Belum dilakukan:** membuat data directory, menginisialisasi instance, membuka listener 3307, membuat user/database instance kedua, atau merestore backup ke instance tersebut. Tindakan itu memodifikasi file dan menjalankan server tambahan. Sesuai batas Phase 2.5B, saya berhenti sebelum melakukannya; perlu persetujuan untuk melanjutkan setup tersebut.

## 6. Status migration target

| Pemeriksaan | Hasil |
|---|---|
| File `database/migrations/2026_10_25_171313_repair_missing_profile_fields_on_users_table.php` tersedia | PASS — ditemukan, ukuran 417 byte |
| Baris migration target pada ledger staging | 0 |
| Jumlah baris migration ledger staging | 18 |
| Ledger staging berubah pada pemeriksaan ini | Tidak |
| Migration dijalankan | Tidak |
| `--pretend` dijalankan | Tidak |

Status 0 berarti migration target belum tercatat sebagai selesai pada staging. Ini tidak mengubah temuan bahwa ada migration historis profil berbeda yang tercatat pada ledger dan sumber aslinya belum terverifikasi.

## 7. Keputusan GO / NO-GO

| Aktivitas | Keputusan |
|---|---|
| Mempertahankan backup dan staging snapshot saat ini | **GO** — jangan diubah atau dihapus |
| Menyimpulkan nomor telepon yang benar | **NO-GO** — bukti tidak menentukan sumber kebenaran |
| Membuat instance MySQL terpisah | **BELUM DILAKUKAN** — perlu persetujuan untuk inisialisasi data directory dan menjalankan server kedua |
| Menjalankan migration atau `--pretend` | **NO-GO** — tunggu review selisih data dan isolasi staging |
| Mengubah database aktif atau staging lama | **NO-GO** — tidak diperlukan untuk audit ini |

## 8. Bukti pemeriksaan

Pemeriksaan read-only yang dilakukan:

- Query database aktif melalui Laravel Boost untuk ID, status NULL/terisi, hash SHA-256 nilai `phone`, dan timestamp akun. Nilai telepon maupun hash tidak dimasukkan ke laporan.
- Query akun staging menggunakan credential khusus staging; output berisi status dan hash yang hanya dibandingkan di proses pemeriksaan.
- Perbandingan timestamp setelah normalisasi zona waktu sesi.
- Pemeriksaan waktu, ukuran, dan SHA-256 backup Phase 2.5A.
- Pemeriksaan binary MySQL, `my.ini`, data directory aktif, dan listener port 3306/3307.
- Pemeriksaan keberadaan file migration dan status migration pada ledger staging.

Tidak ada query INSERT, UPDATE, DELETE, ALTER, DROP, atau TRUNCATE. Tidak ada migration, `--pretend`, perubahan service, perubahan `.env`, atau perubahan konfigurasi MySQL.

