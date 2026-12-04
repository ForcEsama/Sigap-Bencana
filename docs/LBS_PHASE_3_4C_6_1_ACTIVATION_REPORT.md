# Phase 3.4C.6.1 — Activation Report

## Hasil

**Status: FAILED BEFORE MIGRATION EXECUTION.** Perintah migration yang disetujui dijalankan satu kali, tetapi proses Artisan gagal saat membuka koneksi database sebelum dapat memeriksa ledger. Tidak ada retry dilakukan.

## Database dan pemeriksaan sebelum perintah

Koneksi Laravel Boost read-only sebelum eksekusi mengembalikan:

- Database: `sigap_bencana`
- Hostname: `DESKTOP-QLVHABN`
- Host/port: `127.0.0.1:3306`
- MySQL: `8.4.3`
- Target migration pada ledger: 0 record
- Foundation migration: 1 record, batch 12
- Lima kolom target belum tersedia
- Tujuh nama FK/index target tidak ditemukan
- `external_evacuation_records` memakai InnoDB
- Baseline EER: 0 record; aggregate fingerprint atas kolom lama = `0`

Pemeriksaan read-only ini berjalan melalui koneksi Boost; hasil tersebut tidak membuat koneksi PHP CLI Artisan berhasil.

## Perintah dan kegagalan

Perintah yang dijalankan tepat satu kali:

```text
php artisan migrate --database=mysql --path=database/migrations/2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records.php --no-interaction
```

Exit code: `1`.

Error aktual:

```text
SQLSTATE[HY000] [2002] An attempt was made to access a socket in a way forbidden by its access permissions
```

Stack trace menunjukkan Artisan gagal pada pemeriksaan keberadaan tabel `migrations` melalui `information_schema`, saat PDO membuka koneksi `mysql`. Dengan demikian migration tidak mencapai eksekusi DDL.

## Pemeriksaan pascakegagalan (read-only)

Koneksi Boost digunakan hanya untuk memeriksa metadata setelah kegagalan:

- Kelima kolom baru: tidak ada.
- Tujuh FK/index yang direncanakan: tidak ada.
- Target migration pada ledger: tetap 0 record.
- Foundation migration: tetap 1 record, batch 12.
- `external_evacuation_records`: tetap InnoDB dan row count tetap 0.
- FK dan kolom lama masih ada: `external_data_source_id` → `external_data_sources.id` (RESTRICT), `evacuation_post_id` → `evacuation_posts.id` (SET NULL), dan `reviewed_by` → `users.id` (SET NULL).

Karena row count baseline dan pascakegagalan sama-sama nol, tidak ada record lama pada EER yang berubah; metadata menunjukkan kolom, index, FK baru, dan entri ledger tidak terbentuk. Migration tidak mengubah `evacuation_post_id`.

## Tindakan yang tidak dilakukan

Tidak ada retry, rollback, migration alternatif, DDL manual, SQL tulis, seeder, staging, drop/recreate, perubahan source, atau perubahan konfigurasi. Error socket tidak ditangani dengan mengubah ACL/runtime. Sesuai instruksi, proses dihentikan setelah pemeriksaan read-only.

## Langkah berikutnya

Kendala yang menghalangi eksekusi adalah izin/ketersediaan koneksi socket dari proses PHP CLI, meskipun koneksi metadata read-only melalui Boost berhasil. Perlu penyelesaian terpisah pada konteks eksekusi/izin host agar Artisan dapat mengakses MySQL; jangan jalankan ulang migration sampai pengguna memberi instruksi/persetujuan setelah kendala tersebut ditangani. Backup `backup20-11.sql` sebelumnya dinyatakan **NOT VERIFIED** dan tidak berubah statusnya dalam aktivasi ini.
