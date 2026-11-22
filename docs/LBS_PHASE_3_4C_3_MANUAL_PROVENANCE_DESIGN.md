# Phase 3.4C.3 — Manual Evacuation Data Provenance Integration

**Tanggal analisis:** 20 November 2026  
**Tahap:** analisis dan rancangan saja; tidak ada source, schema, atau data yang diubah.

## 1. Kondisi CRUD manual saat ini

Jalur administrasi berada pada route `auth` + middleware `admin`:

- `GET /dashboard-operasional/tempat-evakuasi` menampilkan semua `EvacuationPost` beserta metadata.
- `GET /buat` menampilkan form input lokasi, sumber, wilayah, kapasitas/kontak, dan status operasional.
- `POST /` menjalankan `EvacuationPostManagementController::store()`.
- `GET /{evacuationPost}/edit` dan `PATCH /{evacuationPost}` mengedit post serta metadata.
- `DELETE /{evacuationPost}` sebenarnya hanya mengubah status menjadi `inactive`, tidak menghapus baris.

`store()` saat ini membuat `evacuation_posts` langsung dengan atribut form (dan occupancy awal 0), lalu membuat `evacuation_post_metadata` dalam transaksi yang sama. Ia tidak membuat `ExternalDataSource`, `ExternalEvacuationRecord`, atau `EvacuationPostReview`. Status operasional form dapat dipilih (`active`, `available`, `almost_full`, `full`, `inactive`), sehingga post baru dapat berstatus operasional aktif sebelum pernah melewati review provenance.

`update()` langsung mengubah atribut operasional serta melakukan `updateOrCreate()` metadata. Tidak dibuat kandidat baru maupun review history. `destroy()` hanya menonaktifkan post.

Jalur pembuatan `EvacuationPost` lain yang ditemukan adalah approval pada `EvacuationCandidateReviewController::approve()` dengan target `new`; jalur ini membuat post `inactive`, menautkan candidate sebagai verified, serta menyimpan review. Jalur approval target `existing` hanya menautkan record ke post dan tidak mengubah isi post.

Metadata live read-only pada saat analisis menunjukkan 0 `evacuation_posts`, 0 `external_data_sources`, 0 `external_evacuation_records`, dan 0 `evacuation_post_reviews`. Ini adalah jumlah saat pemeriksaan, bukan asumsi tentang data historis atau sumber CSV.

## 2. Jalur yang berpotensi melewati verifikasi

### Pembuatan

CRUD manual langsung menulis post operasional dan metadata tanpa record candidate. Public gate Phase 3.4C.1 tetap mencegah post tersebut tampil karena tidak ada external record verified yang tertaut. Jadi jalur ini **tidak melewati predicate public gate saat ini**, tetapi melewati antrean review provenance: entri langsung menjadi data operasional, status aktif bisa dipilih, dan tidak muncul di halaman kandidat untuk ditinjau.

### Perubahan data post

CRUD `update()` dapat langsung menimpa nama, alamat, koordinat, sumber metadata, kapasitas, fasilitas, kontak, dan status. Jika sebuah post telah memiliki external record verified, gate publik hanya memeriksa keberadaan record tersebut dan status operasional; ia tidak membandingkan isi verified record dengan nilai post yang baru. Akibatnya, edit langsung dapat mengubah data yang sedang dipublikasikan tanpa approval review atas perubahan.

Mengubah status menjadi aktif/tersedia juga dapat membuat post yang sudah memiliki record verified kembali terlihat. Status itu adalah status operasional terpisah dan tidak boleh digunakan untuk menandai verification. Untuk post tanpa verified record, perubahan status saja tetap tidak membuatnya publik.

### Jalur yang tidak menghapus riwayat

Route delete yang ditemukan melakukan soft deactivation (`status=inactive`). Tidak ditemukan jalur admin CRUD yang menghapus `evacuation_posts` atau review history.

## 3. Desain integrasi provenance manual

### Sumber kanal input manual

Gunakan satu row `external_data_sources` untuk kanal input admin, dibuat secara idempotent berdasarkan slug tetap, misalnya `sigap-manual-admin`:

- `source_type = manual`.
- Nama/provider menjelaskan bahwa record dimasukkan admin SIGAP BENCANA.
- `is_active = true` selama kanal penerimaan manual digunakan.
- Jangan menaruh URL dokumen tertentu pada source global; sumber bukti setiap lokasi disimpan pada record kandidat.

### Kandidat pembuatan lokasi baru

Submit form manual tidak membuat `EvacuationPost`. Dalam satu transaksi, sistem:

1. Mendapatkan/membuat source manual dengan slug stabil.
2. Membuat `ExternalEvacuationRecord` dengan source ID, `record_key` unik (UUID/idempotency token), nama, alamat, deskripsi, koordinat, `import_location_code` berisi kode kabupaten/kota tervalidasi, dan `verification_status = pending_review`.
3. Menyimpan data yang belum mempunyai kolom khusus ke `normalized_payload`, misalnya jenis permintaan, kode/nama kabupaten/kota dan provinsi, kategori, kapasitas, fasilitas, kontak, serta referensi bukti (nama sumber, URL/dokumen, halaman).
4. Tidak mengisi `evacuation_post_id` sampai approval mengaitkan candidate dengan post.
5. Tidak menyimpan status operasional aktif dari form kandidat. Verification dan operational status tetap merupakan dua keadaan terpisah.

Gunakan token submission yang sama untuk retry request yang sama dan unique key `(external_data_source_id, record_key)` agar pengiriman ulang tidak membuat duplikat. Token baru dipakai saat admin memulai submission baru.

### Kandidat perubahan atas lokasi existing

Edit isi post tidak boleh langsung mengubah post. Form menghasilkan candidate revision `pending_review` dengan snapshot nilai usulan dan target post di `normalized_payload`; `evacuation_post_id` pada record tetap berarti link provenance yang sudah disetujui dan baru diisi ketika review selesai. Jangan melakukan update pada `EvacuationPost` atau `EvacuationPostMetadata` saat submit.

Pada approval candidate revision, reviewer melihat nilai saat ini dibanding usulan, memilih target yang sama, dan menyetujui perubahan secara eksplisit. Di dalam satu transaksi, lock candidate dan target post, pastikan target belum berubah secara tak terduga, update hanya kolom data yang disetujui, pertahankan operational status, tautkan provenance, dan tulis `EvacuationPostReview.changes_snapshot` dengan nilai sebelum/sesudah. Jika post telah berubah sejak candidate dibuat, hentikan approval dan minta review ulang.

Candidate dari sumber eksternal lama yang tidak mempunyai penanda operasi tetap menggunakan perilaku sekarang: approve `existing` hanya menghubungkan record dan tidak menimpa isi post. Penerapan action `create`/`update` hanya untuk candidate yang dibuat melalui alur manual baru.

### Approval pembuatan baru

Untuk candidate action `create`, approval membuat post baru dari data yang telah ditinjau dengan `status = inactive`, occupancy default 0, dan tidak mengaktifkannya otomatis. Di transaksi yang sama:

- Buat `evacuation_post_metadata` dari wilayah serta referensi sumber yang telah disimpan di payload.
- Hubungkan candidate ke post, set `verification_status = verified`, reviewer dan waktu review.
- Tambahkan history `approved` dengan snapshot target, data yang dipindahkan, dan wilayah administrasi.

Admin kemudian mengelola status operasional melalui aksi operasional terpisah. Post baru tidak tampil ke publik sampai diverifikasi dan status operasionalnya bukan `inactive`.

### Rejection dan request revision

Gunakan workflow yang sudah tersedia: hanya candidate `pending_review`/`needs_revision` dapat diputuskan; rejection/revision memerlukan alasan dan menambahkan baris `evacuation_post_reviews`. Jangan menghapus candidate atau review lama ketika diulang. Resubmission sebaiknya membuat revision baru yang dapat ditelusuri atau memperbarui candidate hanya dengan snapshot perubahan; pilihan harus konsisten dan mempertahankan history.

## 4. Perubahan controller, model, route, dan view yang diperlukan

### `EvacuationPostManagementController`

- Ubah fungsi form `create/store` menjadi submission candidate manual; jangan membuat post langsung.
- Pisahkan form pengajuan manual dari edit operasional. Form pengajuan tidak menawarkan status aktif.
- Ubah edit data identitas/lokasi post menjadi pengajuan revision, bukan update langsung.
- Pertahankan aksi nonaktifkan/status operasional sebagai fungsi operasional terpisah yang tidak mengubah verification status.
- Untuk `updateOrCreate()` metadata, hentikan pemakaian langsung pada post yang sudah verified; metadata baru ditulis saat candidate disetujui.

### `EvacuationCandidateReviewController`

- Pertahankan list, filter, detail, authorization admin, status lock, transaksi, dan history yang ada.
- Tampilkan jenis candidate (manual/external dan create/update), bukti sumber, wilayah, serta perbandingan nilai existing/usulan.
- Pada `create`, buat post inactive dan metadata; pada `update`, terapkan hanya patch yang direview serta simpan snapshot perubahan.
- Jangan mengubah post existing pada alur link biasa.

### Model dan services

- Relasi model yang ada mencukupi untuk source → records → reviews → post.
- Tambahkan helper/service untuk mendapatkan source manual dan membuat candidate secara atomik/idempotent; hindari duplikasi logika antara controller.
- `ExternalEvacuationRecord` mengisi status awal pending melalui default model/schema; endpoint manual tidak boleh menerima `verification_status=verified` dari request.
- Pertimbangkan cast/struktur payload yang konsisten; jangan membuat scope global yang menyembunyikan candidate dari administrasi.

### Route dan view

- Route manual tetap hanya untuk admin aktif melalui middleware `auth` + `admin`.
- Arah tombol “Tambah lokasi” ke alur “Ajukan lokasi untuk review”.
- Admin list post operasional dan candidate review menjadi dua daftar berbeda: satu untuk pengelolaan operasional, satu untuk data yang menunggu/verdict review.
- Form edit post menampilkan aksi status operasional terpisah dari form pengajuan perubahan lokasi/data.

## 5. Dampak terhadap admin review

Manual candidates dapat memakai daftar dan detail kandidat yang sudah tersedia; source relasi menampilkan source kanal `SIGAP BENCANA — Input Admin`, sedangkan payload menampilkan dokumen/tautan bukti lokasi.

UI review perlu menampilkan action dan diff. Pada create, reviewer memilih membuat lokasi baru (default inactive). Pada update, reviewer melihat target post dan perbedaan nilai; tidak boleh mengalihkan candidate revision ke post lain. Rejection/revision tetap memakai reason wajib dan history append-only.

Perlu keputusan apakah admin yang memasukkan candidate boleh menyetujui submission sendiri. Database saat ini tidak menyimpan submitter pada kolom relasional khusus, sehingga kebijakan pemisahan tugas sulit ditegakkan secara andal tanpa field actor.

## 6. Dampak terhadap public API dan Flutter

- Public gate tidak dilonggarkan: record harus `verified` dan operational status harus bukan `inactive`.
- Candidate pending/rejected/needs_revision tidak diserialisasi endpoint public dan tidak ikut hasil nearby.
- Flutter menggunakan endpoint Laravel yang sama; tidak perlu menyalin algoritma provenance/review ke mobile.
- Setelah approval candidate create, post tetap inactive sehingga API website/mobile tetap menyembunyikannya hingga status operasional diubah secara sengaja.
- Approval candidate update dapat mengubah payload yang dibaca website dan Flutter, tetapi hanya setelah persetujuan admin dan transaction berhasil.
- Kondisi database yang diperiksa saat ini: total post dan ketiga tabel provenance/review masing-masing 0. Karena itu tidak ada record aktif untuk menguji perilaku endpoint dari data nyata pada tahap desain ini.

## 7. Kebutuhan migration

### Core flow

**Tidak perlu tabel baru atau perubahan kolom untuk mengimplementasikan submission/review dasar.** `external_data_sources`, `external_evacuation_records`, `evacuation_post_reviews`, serta `normalized_payload` JSON sudah menyediakan source, isi candidate, status verifikasi, link post setelah approval, dan review history. `evacuation_post_metadata` dapat diisi saat candidate create disetujui.

### Actor submission (rekomendasi additive)

Schema `external_evacuation_records` tidak memiliki `submitted_by`; `created_at` menyimpan waktu, tetapi tidak menunjukkan admin penginput. Jika audit trail harus membuktikan siapa penginput dan memungkinkan aturan “tidak menyetujui candidate sendiri”, tambahkan migration additive yang menambah `submitted_by BIGINT UNSIGNED NULL` dengan FK ke `users.id` dan `ON DELETE SET NULL`. Kolom nullable menjaga kompatibilitas record lama dan mempertahankan candidate/history jika akun penginput dihapus. Jangan menaruh actor ID hanya di JSON bila relasi akuntabilitas dibutuhkan.

Migration actor ini **tidak diperlukan untuk fungsi teknis antrean review**, tetapi direkomendasikan sebelum penggunaan manual rutin; perubahan schema harus ditinjau dan disetujui terpisah sebelum dibuat/dijalankan. Tidak ada migration yang dijalankan pada fase ini.

## 8. Rencana implementasi bertahap

1. **Batas aman CRUD:** putus jalur `store()` langsung ke post; submission menghasilkan candidate pending. Pastikan status operasional tidak ikut candidate.
2. **Source dan payload manual:** buat source manual secara idempotent; validasi kode wilayah/koordinat; simpan bukti dan detail tambahan pada payload; gunakan request idempotency key.
3. **Review create:** tampilkan manual candidate pada UI existing; saat approve buat post inactive + metadata dan review snapshot secara transaksional.
4. **Review update:** ubah edit konten menjadi proposal, tampilkan diff, dan terapkan hanya setelah reviewer menyetujui; link-only approval untuk kandidat existing tetap tidak mengubah post.
5. **Pemisahan status operasional:** pertahankan aksi status/nonaktifkan terpisah; tidak ada transisi operasional yang mengubah verification status.
6. **Actor attribution:** setelah persetujuan schema, tambahkan `submitted_by` nullable FK secara additive. Bila kebijakan pemisahan tugas dipilih, validasi reviewer berbeda dari submitter.
7. **Tes terarah:** feature test untuk submission membuat EER pending tanpa membuat post; source manual tidak duplikat; retry idempotent; tidak ada public result sebelum verified; create approval membuat post inactive+metadata; update proposal tidak mengubah post sebelum approval; approval update menulis snapshot dan mempertahankan status operasional; rejection/revision append history; akun non-admin ditolak. Jalankan hanya pada database test.

## Rekomendasi desain final

Jadikan `ExternalEvacuationRecord` satu-satunya pintu masuk untuk input lokasi manual. CRUD `EvacuationPost` tetap menjadi pengelolaan operasional dan tidak lagi menjadi jalur pembuatan/ubah data dasar secara langsung. Candidate create/update selalu pending; approval menghubungkan atau memperbarui secara eksplisit di dalam transaksi, menyimpan snapshot, dan untuk post baru menetapkan status awal `inactive`. Public gate tetap utuh. Core workflow tidak memerlukan tabel baru; tambah `submitted_by` hanya melalui migration additive setelah persetujuan bila audit actor/self-approval policy diwajibkan.

### File yang diperiksa

- `app/Http/Controllers/Web/EvacuationPostManagementController.php`
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `app/Models/EvacuationPost.php`
- `app/Models/EvacuationPostMetadata.php`
- `app/Models/ExternalDataSource.php`
- `app/Models/ExternalEvacuationRecord.php`
- `app/Models/EvacuationPostReview.php`
- `routes/web.php`, `routes/api.php`, `bootstrap/app.php`
- `resources/views/operational-dashboard/evacuation-posts/index.blade.php`
- `resources/views/operational-dashboard/evacuation-posts/form.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/index.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`
- `tests/Feature/EvacuationPostManagementTest.php`
- `tests/Feature/EvacuationCandidateReviewTest.php`
- `tests/Feature/EvacuationPostApiTest.php`
- `app/Http/Controllers/Api/EvacuationPostController.php`
- `app/Http/Controllers/Web/EvacuationPostController.php`
- `app/Services/EvacuationNearbyService.php`
- `app/Http/Resources/EvacuationPostResource.php`
