# Phase 3.4C.5 — Manual Provenance Revision & Existing Data Protection Design

**Jenis pekerjaan:** analisis dan rancangan saja  
**Tanggal:** 20 November 2026  
**Perubahan kode/database:** tidak ada  
**Status database live:** tidak diperiksa pada fase ini

## 1. Ringkasan

Pembuatan lokasi manual baru kini melalui `ExternalEvacuationRecord` berstatus `pending_review`; approval membuat `EvacuationPost` `inactive` dengan metadata sumber. Tetapi perubahan pada lokasi existing masih langsung menulis `EvacuationPost` dan `EvacuationPostMetadata` lewat endpoint `PATCH`. Form edit juga mengirim status operasional pada payload yang sama. Karena itu perubahan nama, koordinat, sumber, kapasitas, atau kontak pada post yang sudah terverifikasi dapat langsung memengaruhi data yang disajikan publik tanpa review perubahan.

Workflow review saat ini dapat menandai kandidat sebagai `needs_revision` dan menyimpan alasan ke `evacuation_post_reviews`. Kandidat kemudian dapat di-approve lagi dengan data yang sama, tetapi belum ada jalur pengaju memperbarui kandidat atau mengirim revisi. Rejection sudah terminal untuk record tersebut.

Rekomendasi utama:

1. Pertahankan record kandidat/review yang ada sebagai riwayat; jangan ubah history menjadi log pengajuan.
2. Untuk resubmission `needs_revision`, buat versi kandidat baru yang terkait dengan versi sebelumnya dan memakai token idempotensi baru; pertahankan versi sebelumnya dan semua keputusan review.
3. Untuk edit existing, buat proposal action `update` yang menunjuk ke post target tetap, membawa patch usulan dan snapshot dasar. Approval menerapkan patch terpilih secara transaksional hanya jika snapshot belum stale.
4. Pisahkan endpoint dan permission pengubahan status operasional dari proposal/review konten. Perubahan status tidak pernah mengubah `verification_status`.
5. Tambahkan atribusi pengaju secara additive sebelum kebijakan larangan self-approval diberlakukan.

## 2. Kondisi implementasi saat ini

### Candidate/review

- `ExternalEvacuationRecord` menyimpan source, data kandidat, payload JSON, status verifikasi, waktu/reviewer, dan nullable `evacuation_post_id`.
- `EvacuationPostReview` adalah history append-only dari tindakan reviewer; `reviewer_id` wajib, dan `changes_snapshot` JSON nullable. Decision yang digunakan meliputi `approved`, `rejected`, dan `needs_revision`.
- `EvacuationCandidateReviewController::decide()` menerima kandidat `pending_review` atau `needs_revision`, menulis status serta `reviewed_by`/`reviewed_at`, dan menambahkan review row. Ia tidak mengubah data kandidat.
- `approve()` menerima `pending_review` atau `needs_revision`. Untuk kandidat manual `create`, ia hanya membuat post baru `inactive`; untuk kandidat eksternal yang diarahkan ke post existing, ia hanya menghubungkan record dan tidak mengubah atribut post. Approval berjalan dalam transaksi dan mengunci candidate, lalu target post untuk link existing.
- Belum ada kolom atau relasi `submitted_by`, nomor/parent revisi, atau status operasional yang dikelola actor terpisah. `normalized_payload` dapat menampung JSON, tetapi tidak memberi constraint relasional untuk rantai revisi.

### CRUD lokasi existing

- `GET /dashboard-operasional/tempat-evakuasi/{evacuationPost}/edit` menampilkan form yang memuat identitas, lokasi, sumber metadata, kapasitas/fasilitas/kontak, **dan status**.
- `PATCH /dashboard-operasional/tempat-evakuasi/{evacuationPost}` memvalidasi semua field, lalu langsung menjalankan `$evacuationPost->update(...)` dan `metadata()->updateOrCreate(...)` di transaksi. Tidak ada candidate atau review history untuk perubahan tersebut.
- `DELETE /dashboard-operasional/tempat-evakuasi/{evacuationPost}` bukan hard delete; ia mengubah `status` menjadi `inactive` secara langsung. Aksi ini terpisah sebagai route, tetapi belum memiliki validasi transition khusus atau riwayat actor status.
- Route tersebut berada di grup `auth` + middleware `admin`. Tidak ditemukan jalur write EvacuationPost lain pada controller/API publik; API publik membaca data saja. Pembuatan post oleh candidate approval juga ditemukan dan membuat post baru `inactive`.

## 3. Jalur update yang ditemukan dan risiko

| Jalur | Atribut yang dapat berubah | Review? | Risiko |
|---|---|---:|---|
| `EvacuationPostManagementController::update()` | Nama, kategori, deskripsi, alamat, koordinat, kapasitas, fasilitas, kontak, status, serta metadata wilayah/sumber | Tidak | Data verified dapat berubah langsung; content dan operational status bercampur dalam satu PATCH; tidak ada lock/stale check/history |
| `EvacuationPostManagementController::destroy()` | Status menjadi `inactive` | Tidak | Aksi operasional terpisah tetapi perubahan status tidak memiliki actor/history khusus |
| `EvacuationCandidateReviewController::approve()` ke post existing untuk candidate eksternal | Link candidate ke post; atribut post tidak berubah | Ya, link-only | Perilaku aman saat ini dan harus dipertahankan; jangan ditafsirkan sebagai persetujuan perubahan konten |
| `EvacuationCandidateReviewController::approve()` target new | Membuat post baru `inactive` | Ya | Sesuai alur; status harus tetap terpisah dari verification |

`EvacuationPost::scopePubliclyAvailable()` saat ini mensyaratkan post bukan `inactive` dan setidaknya satu external record `verified`. Gate tidak mengecek bahwa nilai post cocok dengan snapshot yang diverifikasi. Karena itu edit langsung pada post verified tetap dapat muncul pada endpoint publik setelah edit.

## 4. Desain candidate revision dan resubmission

### Perbedaan status

- `needs_revision`: keputusan sementara; reviewer menyebut data/bukti yang perlu diperbaiki. Kandidat lama tetap tersedia untuk dibaca dan diperbaiki.
- `rejected`: keputusan final terhadap record/case saat itu. Record tidak dapat diubah lalu disetujui ulang. Pengajuan baru, bila masih dibutuhkan, dibuat sebagai case baru dengan token baru dan relasi “terkait pengajuan sebelumnya” yang dapat ditelusuri.
- `pending_review`: versi yang sudah diajukan kembali dan menunggu reviewer.
- `verified`: versi provenance yang telah disetujui; bukan status operasional.

### Strategi penyimpanan yang direkomendasikan: kandidat versi baru

Untuk menjaga submission yang pernah diperiksa tidak berubah diam-diam, jangan menimpa row `needs_revision`. Setiap resubmission membuat `ExternalEvacuationRecord` baru berstatus `pending_review`, dengan data kandidat terbaru; versi terdahulu tetap dengan status dan payload asalnya, dan review lama tetap tersimpan.

Tambahkan relasi versi/case secara additive. Pilihan minimum yang disarankan adalah `revision_of_record_id` nullable self-FK ke versi yang diperbaiki, disertai `revision_group_key` stabil (atau root record ID yang ditetapkan dan tidak berubah). Record key tetap unik `(external_data_source_id, record_key)` dan memasukkan UUID token versi, sehingga retry token + payload sama mengembalikan versi yang sama; token sama dengan payload berbeda ditolak. Index/constraint mencegah nomor versi ganda dalam satu case jika nomor versi dipakai.

Sebelum menerima resubmission, server harus mengunci akar/versi terakhir dan memastikan:

- sumber adalah kanal manual yang benar;
- record induk masih `needs_revision`;
- bukan `rejected` atau `verified`;
- pengajuannya berasal dari case yang sama;
- tidak ada resubmission lain yang sudah menjadi versi aktif/menunggu review untuk case itu;
- token idempotensi belum dipakai untuk payload berbeda.

Versi lama tidak dihapus atau diubah ke status final baru hanya untuk menyembunyikannya. UI mengelompokkan record berdasarkan case dan menonjolkan versi terbaru; reviewer tetap dapat membuka seluruh versi dan review-nya. Jika diperlukan status `superseded`, tetapkan transisi dan auditnya secara eksplisit dalam desain schema/workflow, jangan memakai status arbitrer tanpa kontrak.

### Mengapa tidak menimpa satu row

Mengubah kolom candidate dan JSON payload pada row yang sudah mempunyai `needs_revision` history membuat bukti yang dilihat reviewer lama tidak lagi identik dengan data row. Walaupun review row append-only, review saat ini tidak memiliki snapshot lengkap pada setiap tindakan. Versi baru menjaga relasi yang jelas antara isi yang diputuskan dahulu dan pengajuan berikutnya.

### Resubmission UI

Pada halaman detail kandidat `needs_revision`, tampilkan alasan reviewer, payload terdahulu read-only, dan tombol/permalink “Buat revisi”. Form diisi dari versi sebelumnya, tetapi mengirim token versi baru dan membuat candidate baru. Pengajuan lama tidak menerima update langsung. Kandidat `rejected`/`verified` tidak menampilkan tombol resubmit pada record tersebut.

## 5. Desain proposal perubahan post existing

### Scope proposal

Proposal memuat patch untuk kolom yang dapat direview:

- `evacuation_posts`: nama, kategori bila kolom tersedia, alamat, latitude/longitude, deskripsi, kapasitas, fasilitas, kontak person, kontak telepon.
- `evacuation_post_metadata`: kode/nama kabupaten/kota, provinsi, nama sumber, URL/dokumen/halaman.

Jangan masukkan `status` atau `current_occupancy` ke patch perubahan konten. `verification_status`, reviewer, dan actor ID juga tidak boleh menjadi input proposal.

### Target dan snapshot

Proposal dibuat sebagai `ExternalEvacuationRecord` dengan action eksplisit `update`, source manual, dan target post yang tetap. Untuk menjaga constraint target dan memastikan tidak dapat dialihkan, gunakan FK `evacuation_post_id` sebagai target proposal sejak pembuatan, lalu backend hanya mengizinkan approval pada ID tersebut. Status kandidat tetap `pending_review`, jadi target tidak memperoleh verifikasi dari proposal yang pending. Bila makna kolom saat ini dianggap hanya “record yang sudah terhubung”, tambahkan kolom FK target proposal tersendiri secara additive, jangan simpan ID saja sebagai angka bebas di JSON.

Payload menyimpan:

- action `update` dan ID target;
- snapshot dasar (“before”) field yang dicakup, termasuk metadata;
- fingerprint snapshot hasil normalisasi deterministik;
- patch yang diminta (“proposed”);
- daftar field yang dapat dipilih reviewer;
- bukti sumber perubahan;
- idempotency token dan fingerprint submission.

Gunakan nilai kanonis untuk perbandingan: decimal koordinat pada presisi kolom, string trim sesuai aturan yang ditetapkan, null dibedakan dari string kosong, dan kode administrasi string agar leading zero tidak hilang.

### Proteksi submitter/reviewer

Submission hanya menyimpan proposal; ia tidak menulis `EvacuationPost` atau metadata. Saat resubmit proposal `needs_revision`, buat versi candidate baru yang terikat pada target dan snapshot baseline baru hanya setelah submitter melihat perubahan dasar terkini. Candidate `verified` tidak dapat diedit sebagai proposal yang sama.

## 6. Desain approval dan stale snapshot detection

Approval proposal `update` harus mengikuti satu transaksi database:

1. Validasi bahwa keputusan hanya dapat dilakukan oleh reviewer berwenang dan candidate masih `pending_review` (atau versi resubmission terbaru yang berstatus demikian).
2. Lock candidate dengan `lockForUpdate()`; validasi action/target dari server, bukan dari ID target yang dikirim ulang browser.
3. Lock target `EvacuationPost` dan metadata-nya dalam urutan yang konsisten.
4. Baca ulang snapshot terkini dan bandingkan seluruh field baseline yang dicakup. Jika fingerprint berbeda, tolak dengan konflik (HTTP 409 atau pesan UI setara); jangan menerapkan patch, jangan mengganti baseline diam-diam. Reviewer meminta pengajuan baru/revisi setelah nilai aktual ditinjau.
5. Reviewer memilih field patch yang disetujui dari allowlist server. Jangan menerima nama kolom arbitrary.
6. Terapkan hanya nilai yang disetujui ke kolom konten post/metadata. Jangan menyertakan `status`, `current_occupancy`, `verification_status`, atau reviewer dalam mass assignment patch.
7. Simpan `changes_snapshot` berisi target, baseline fingerprint, nilai before/after yang benar-benar diterapkan, daftar field yang ditolak/tidak diterapkan bila workflow mendukung partial approval, bukti, serta ID record versi.
8. Hubungkan candidate ke target, set candidate verified/reviewer/waktu, dan append `approved` review row.
9. Commit bersamaan; jika pembuatan review/history gagal, seluruh update post dan metadata ikut rollback.

Jika reviewer menyetujui sebagian field, sisa patch tidak boleh dianggap sudah diterapkan. Pilihan yang paling sederhana untuk tahap minimal adalah approval seluruh patch sebagai satu kesatuan. Bila perlu approval per field, simpan keputusan/patch yang disetujui secara eksplisit dan buat candidate revisi untuk sisa perubahan.

### Link-only candidate eksternal

Approval candidate eksternal yang memilih post existing tetap hanya menetapkan hubungan provenance dan review history. Ia tidak membawa `action=update` yang dipercaya dari sumber luar, tidak mengubah nilai post/metadata, dan tidak memerlukan snapshot update. Pemisahan action harus dilakukan berdasarkan marker/source yang ditetapkan server; jangan menganggap semua candidate dengan `evacuation_post_id` adalah proposal update.

## 7. Pengelolaan status operasional

Pindahkan status dari form edit identitas ke endpoint/action operasional tersendiri dengan input allowlist hanya:

- `active`
- `available`
- `almost_full`
- `full`
- `inactive`

Endpoint status tidak menyentuh `verification_status`, payload kandidat, metadata sumber, atau review history konten. Demikian pula approval konten tidak menulis status maupun okupansi. Validasi actor permission/status transition dan proteksi concurrency berlaku terpisah dari stale snapshot konten.

Saat ini `destroy()` hanya menonaktifkan post dan merupakan operasi status sendiri, tetapi form `PATCH update` tetap dapat mengganti status bersama data konten. Role semuanya masih dilindungi middleware `admin`; tidak terlihat pemisahan permission pengaju, reviewer, dan pengelola operasi. Rekomendasi permission names konseptual: `evacuation-posts.propose`, `evacuation-candidates.review`, `evacuation-posts.operate`. Semua tetap berada pada backend Laravel yang sama; Flutter tidak menyalin workflow.

Jika audit siapa yang mengubah status operasional diperlukan, buat riwayat status terpisah (`evacuation_post_status_history`) atau mekanisme audit setara. Jangan memakai `evacuation_post_reviews` untuk mencatat status karena itu mencampur approval provenance dengan operasi lapangan.

## 8. Pengaju, reviewer, dan kebutuhan migration

### Atribusi aktor

`reviewed_by` pada `external_evacuation_records` dan `reviewer_id` pada `evacuation_post_reviews` mengidentifikasi reviewer; belum ada kolom pengaju. `created_at` tidak dapat dipakai untuk mengetahui akun pengaju. Untuk audit dan aturan self-approval yang dapat ditegakkan, rekomendasikan kolom `submitted_by` nullable unsigned bigint FK ke `users.id` dengan `ON DELETE SET NULL`, plus index. Pertimbangkan kebijakan retensi nama actor bila akun dihapus; jangan menyimpan email/nama duplikat tanpa kebutuhan privasi dan retensi yang jelas.

Sebelum kolom tersedia, larangan self-approval tidak dapat dibuktikan dengan andal. Setelah migration additive, backend dapat membandingkan `submitted_by` dengan reviewer ID pada approval dan menolak self-approval. Sediakan reviewer berbeda atau jalur exception formal yang tercatat; jangan diam-diam melewati aturan.

### Set migration minimum

Implementasi penuh revisi/proposal membutuhkan schema additive berikut:

1. `submitted_by` nullable FK pada `external_evacuation_records`.
2. Relasi versi/case kandidat: minimal self-FK `revision_of_record_id` (dan indeks); tambahkan `revision_group_key`/nomor revisi bila query untuk versi terbaru membutuhkan identitas stabil dan constraint unik.
3. Bila target post tidak boleh direpresentasikan oleh `evacuation_post_id` sebelum approval, kolom nullable FK `proposal_target_evacuation_post_id` sebagai target proposal terpisah. Putuskan semantik ini sebelum implementasi; jangan membuat dua sumber target yang dapat berselisih.
4. Opsional: tabel riwayat perubahan status operasional jika audit actor/status historis harus lengkap.

Tidak perlu tabel review baru untuk keputusan reviewer: `evacuation_post_reviews` sudah menyediakan reviewer, decision, alasan, timestamp, dan JSON snapshot. Kolom/table baru harus menggunakan forward additive migration; migration historis dan public gate jangan diedit.

### Kompatibilitas MySQL 8.4.3 dan SQLite

- Gunakan migration Laravel yang additive; FK actor/revision harus cocok dengan unsigned bigint `id` yang sudah dipakai skema.
- Uji foreign key, nullable, delete action, indeks, lock/concurrency behavior, dan serialisasi JSON pada MySQL 8.4.3 serta SQLite test. Jangan mengandalkan SQLite untuk membuktikan locking InnoDB/MySQL.
- Hindari migration yang drop/rename/backfill destruktif. Tambahkan nullable column terlebih dahulu; deploy kode yang toleran terhadap null, lalu backfill aktor hanya bila ada sumber terpercaya. Aktor historis yang tidak diketahui tetap null.
- SQLite memakai sintaks/semantik yang berbeda untuk FK, `ALTER TABLE`, dan row locking; test fungsional SQLite perlu dilengkapi verifikasi migration pada MySQL staging yang terisolasi sebelum produksi.
- Riwayat error SDI/MySQL 3958 pada tabel lain berarti setiap migration perlu backup verified dan pengujian terpisah; masalah tersebut tidak boleh “diperbaiki” dengan drop/recreate tabel.

## 9. Dampak kompatibilitas

- **Public verification gate:** tidak dilonggarkan. Kandidat update pending tidak menjadi verifikasi; approval mempertahankan verified provenance dan status operasional tetap dikelola terpisah.
- **API Flutter:** kontrak endpoint publik tidak berubah. Flutter tetap membaca post yang lolos backend gate; kandidat/review admin tidak perlu diduplikasi di Flutter.
- **External candidates:** approval existing tetap link-only; sumber eksternal tidak memperoleh aksi update hanya karena field metadata JSON tersedia.
- **Review history:** setiap keputusan tetap append-only. Resubmission membuat versi/kandidat baru; tidak menghapus atau mengganti history.
- **API/model:** serialisasi lokasi publik tetap memakai nilai `EvacuationPost` yang telah disetujui dan gate yang ada. Proposal pending tidak diserialisasi sebagai lokasi operasional.

## 10. Rencana implementasi minimal dan urutan pengujian

1. **Schema reviewed:** setujui semantik target post, rantai revisi, `submitted_by`, self-approval, dan audit status. Buat migration additive setelah backup/staging tersedia; jangan aktivasi sebelum review schema.
2. **Actor + resubmit `needs_revision`:** simpan `submitted_by`; tampilkan tombol revisi hanya untuk case yang memang berstatus `needs_revision`; buat version row pending dengan idempotency token; rejection tetap terminal. Tes: role, self-approval, resubmit hanya untuk needs_revision, rejected/final ditolak, retry identik, token/payload mismatch, history tidak berubah.
3. **Proposal perubahan existing:** pisahkan operasi `update` dari `create`/link-only external; tampilkan before/proposed diff termasuk metadata; target tidak dapat dipindah. Tes bahwa submit proposal tidak menulis post/metadata.
4. **Approval update:** transaksi lock candidate/target/metadata, stale fingerprint, field allowlist, patch approved only, before/after snapshot, rollback penuh. Tes perubahan post di antara submit dan approve menyebabkan 409 tanpa write; approval tidak mengubah status/occupancy.
5. **Operasi status:** keluarkan status dari form content edit dan pindahkan ke endpoint/status action terpisah dengan permission operasional. Tes seluruh enum status, data status invalid, status change tidak memodifikasi verification/review, dan approval content mempertahankan status terkini.
6. **Regresi publik dan integrasi:** jalankan test gate untuk list/detail/nearby/directions/location-analysis; pastikan candidate pending dan post inactive tersembunyi, verified + active/available terlihat, external link-only approval tidak menimpa post. Jalankan feature test dengan SQLite; verifikasi locking dan migration pada MySQL staging secara khusus.

Tidak ada test yang dijalankan untuk laporan rancangan ini. Daftar di atas adalah rencana, bukan hasil pengujian.

## 11. File yang diperiksa

- `app/Http/Controllers/Web/EvacuationPostManagementController.php`
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `app/Http/Controllers/Web/EvacuationPostController.php`
- `app/Http/Controllers/Api/EvacuationPostController.php`
- `app/Models/EvacuationPost.php`
- `app/Models/EvacuationPostMetadata.php`
- `app/Models/ExternalEvacuationRecord.php`
- `app/Models/ExternalDataSource.php`
- `app/Models/EvacuationPostReview.php`
- `app/Services/EvacuationNearbyService.php`
- `routes/web.php`
- `routes/api.php`
- `resources/views/operational-dashboard/evacuation-posts/form.blade.php`
- `resources/views/operational-dashboard/evacuation-posts/index.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/index.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/create.blade.php`
- `database/migrations/2026_10_21_092628_create_evacuation_posts_table.php`
- `database/migrations/2026_11_17_115555_create_evacuation_post_metadata_table.php`
- `database/migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php`
- `tests/Feature/EvacuationCandidateReviewTest.php`
- `tests/Feature/EvacuationManualProvenanceTest.php`
- `tests/Feature/EvacuationPostManagementTest.php`
- `tests/Feature/EvacuationPublicVerificationGateTest.php`
- `docs/LBS_PHASE_3_4C_3_MANUAL_PROVENANCE_DESIGN.md`
- `docs/LBS_PHASE_3_4C_4_MANUAL_PROVENANCE_CORE_REPORT.md`
