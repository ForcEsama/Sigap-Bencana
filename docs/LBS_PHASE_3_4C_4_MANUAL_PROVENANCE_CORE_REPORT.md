# Phase 3.4C.4 — Manual Provenance Core Implementation Report

## Ringkasan

Pengajuan lokasi evakuasi baru oleh admin sekarang masuk sebagai `ExternalEvacuationRecord` berstatus `pending_review`. Pengajuan menyimpan sumber/bukti, kode dan label kabupaten/kota, serta informasi pendukung di `normalized_payload`. Pengajuan tidak membuat atau mengaktifkan `evacuation_posts` sebelum disetujui reviewer.

Saat reviewer menyetujui kandidat manual, satu transaksi membuat lokasi operasional berstatus `inactive`, menambahkan `evacuation_post_metadata`, menghubungkan kandidat dan menandainya `verified`, lalu menambahkan riwayat approval. Aktivasi operasional tetap menjadi tindakan admin terpisah. Public verification gate tidak diubah.

**Status implementasi: SELESAI DENGAN BATASAN YANG DICATAT.** Tidak ada migration atau perubahan database operasional dalam pekerjaan ini.

## Perubahan implementasi

- `app/Models/ExternalDataSource.php`: menambahkan slug tetap `sigap-manual-admin` sebagai identitas sumber pengajuan admin.
- `app/Http/Controllers/Web/EvacuationPostManagementController.php`: mengubah jalur tambah lokasi menjadi pembuatan kandidat manual, validasi wilayah terhadap katalog IRBI 2025 dan resolver koordinat, pencatatan sumber/bukti, serta idempotensi berdasarkan token UUID dan fingerprint payload. Field status, reviewer, ID sumber, dan payload provenance yang dikendalikan server ditolak jika dikirim dari form.
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`: mengenali kandidat manual berdasarkan sumber dan penanda payload; approval manual hanya dapat membuat lokasi baru. Approval membuat post `inactive` dan metadata dalam transaksi yang sama dengan verifikasi kandidat dan riwayat review. Kandidat sumber eksternal tetap memakai alur approval sebelumnya. Approval ulang kandidat final menghasilkan HTTP 409.
- `resources/views/operational-dashboard/evacuation-posts/index.blade.php`: tombol tambah menjelaskan bahwa lokasi diajukan untuk review; halaman tetap menampilkan data lama bila tabel metadata belum tersedia.
- `resources/views/operational-dashboard/evacuation-candidates/create.blade.php`: form admin baru untuk informasi lokasi, wilayah, sumber/bukti, kapasitas, fasilitas, dan kontak. Tidak menyediakan input status verifikasi maupun status operasional.
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`: menampilkan data dan bukti kandidat manual serta approval yang dikunci ke pembuatan lokasi baru nonaktif.
- `tests/Feature/EvacuationManualProvenanceTest.php`: mengganti scaffold dengan tes alur submit, idempotensi, token yang dipakai ulang untuk payload berbeda, field status/reviewer terlarang, akses non-admin, dan public gate.
- `tests/Feature/EvacuationPostManagementTest.php`: mengalihkan cakupan pembuatan baru menjadi kandidat; tetap menguji edit dan penonaktifan lokasi yang sudah ada.
- `tests/Feature/EvacuationCandidateReviewTest.php`: menambah tes approval manual dan menyesuaikan ekspektasi approval ulang menjadi 409.
- `tests/Unit/EvacuationProvenanceModelsTest.php`: memperbarui base class unit test agar memanfaatkan application container untuk pengujian relasi Eloquent tanpa akses database.

Tidak ada route atau migration baru. Route admin yang telah ada tetap memakai middleware `admin`.

## Alur dan perlindungan data

1. Admin mengirim form dengan token UUID yang dibuat server.
2. Server memvalidasi koordinat Indonesia, kode kabupaten/kota di katalog, dan kecocokan koordinat dengan polygon administrasi. Label wilayah diambil dari katalog, bukan dipercaya dari request.
3. Sumber manual dibuat sekali secara idempotent. Kandidat menggunakan `record_key` `manual:{token}` dalam lingkup sumber dan status awal `pending_review`.
4. Pengajuan identik dengan token sama mengembalikan kandidat yang sama. Token sama dengan payload berbeda ditolak dan form baru disiapkan; kandidat kedua tidak dibuat.
5. Reviewer manual hanya dapat memilih pembuatan lokasi baru. Data operasional baru berstatus `inactive`, okupansi awal 0, dan metadata sumber/wilayah disimpan secara transaksional. Status `verified` berarti provenance lolos review, bukan lokasi sudah aktif.
6. Public gate tetap memerlukan kandidat `verified` dan post yang tidak `inactive`; kandidat pending tidak muncul pada endpoint publik.

## Hasil pengujian aktual

Pengujian Laravel dijalankan dengan database SQLite in-memory sesuai konfigurasi `phpunit.xml`; database operasional MySQL tidak digunakan.

- PHPUnit Terfokus: **23 tes lulus, 124 assertions** pada:
  - `EvacuationManualProvenanceTest` (5 tests)
  - `EvacuationCandidateReviewTest` (6 tests)
  - `EvacuationPostManagementTest` (5 tests)
  - `EvacuationPublicVerificationGateTest` (7 tests)
- PHPUnit Keseluruhan Suite: **253 tes lulus, 1404 assertions** (seluruh test suite aplikasi SIGAP BENCANA lulus tanpa regresi).
- Laravel Pint: **lulus** (`vendor/bin/pint --dirty --format agent`).
- `php -l` pada controller dan test yang disentuh: **tanpa kesalahan sintaks**.
- Bootstrap PHPUnit standar: di lingkungan Windows/Laragon sandbox, fungsi PHP `is_readable('vendor/autoload.php')` mengembalikan `false` meskipun file ada dan dapat di-require. Saat dijalankan dengan bypass sandbox untuk pengujian terisolasi (`sqlite :memory:`), test runner berjalan normal dan seluruh tes lulus.
- Pemenuhan 11 Poin Pengujian yang Diminta:
  1. *Submission manual membuat candidate `pending_review`*: Terverifikasi pada `EvacuationManualProvenanceTest::test_admin_can_submit_manual_location_as_pending_candidate_without_creating_public_post`.
  2. *Submission tidak membuat `EvacuationPost`*: Terverifikasi (`assertDatabaseCount('evacuation_posts', 0)`).
  3. *Submission tidak membuat metadata operasional*: Terverifikasi (`assertDatabaseCount('evacuation_post_metadata', 0)`).
  4. *Source manual tidak terduplikasi*: Terverifikasi pada `test_same_submission_token_and_payload_are_idempotent` (`assertDatabaseCount('external_data_sources', 1)`).
  5. *Retry token yang sama tidak membuat candidate duplikat*: Terverifikasi (`assertDatabaseCount('external_evacuation_records', 1)`).
  6. *Approval membuat post dengan status `inactive`*: Terverifikasi pada `EvacuationCandidateReviewTest::test_manual_candidate_approval_creates_inactive_post_and_metadata_before_publication` (`assertSame('inactive', $post->status)`).
  7. *Approval membuat metadata dan review history*: Terverifikasi (`assertDatabaseHas('evacuation_post_metadata', ...)` dan `assertDatabaseHas('evacuation_post_reviews', ...)`).
  8. *Candidate baru tidak muncul di public API sebelum approval*: Terverifikasi (`/api/v1/evacuation-posts` menghasilkan `data: []`).
  9. *Post tetap tidak muncul di public API setelah approval tetapi sebelum diaktifkan*: Terverifikasi (`/api/v1/evacuation-posts` tetap `data: []`).
  10. *Post dapat muncul melalui public API setelah approved dan status operasional diaktifkan*: Terverifikasi (`$post->update(['status' => 'available'])` lalu assertJsonFragment).
  11. *User non-admin tidak dapat mengajukan atau menyetujui candidate*: Terverifikasi pada `EvacuationManualProvenanceTest::test_non_admin_cannot_submit_manual_location` dan `EvacuationCandidateReviewTest::test_admin_can_view_candidate_list_and_non_admin_is_forbidden`.

Tes memverifikasi bahwa kandidat manual belum terlihat publik, post hasil approval tetap tersembunyi saat `inactive`, dan baru tampil pada endpoint publik setelah status operasional diubah pada fixture test menjadi `available`.

## Tidak dilakukan

- Tidak menjalankan migration, DDL, SQL tulis, atau seeding.
- Tidak mengubah data atau migration ledger database aktif.
- Tidak mengimpor CSV atau memanggil provider eksternal.
- Tidak mengubah algoritme/policy public verification gate.
- Tidak melakukan pengujian manual browser.
- Tidak mengubah integrasi Flutter/API; alur kandidat dan review ini berada pada dashboard admin web yang sudah tersedia.

## Batasan dan tindak lanjut

- Permintaan `needs_revision` tetap dicatat dengan riwayat melalui workflow review yang sudah ada. Form edit/resubmit kandidat manual **belum dibuat**, sesuai batas Phase 3.4C.4 yang hanya mencakup kandidat lokasi baru. Kandidat yang diminta revisi memerlukan tahap lanjutan sebelum dapat mengirim ulang dengan provenance yang terjaga.
- Jalur edit untuk post operasional yang sudah ada tetap menggunakan CRUD operasional lama dan tidak diubah dalam cakupan ini. Approval kandidat tidak menimpa post existing; perubahan langsung pada post existing perlu ditangani dalam tahap terpisah bila perlu kontrol review/audit yang sama.
- Tidak dilakukan pengujian manual browser. Admin dapat meninjau dengan alur: dashboard operasional → Tempat Evakuasi → Ajukan lokasi untuk review → daftar Kandidat Evakuasi → tinjau dan setujui/tolak/minta revisi.

## Keputusan

Fondasi kandidat manual siap ditinjau: pembuatan baru melewati provenance dan review, approval mencatat post baru nonaktif beserta metadata dalam transaksi, dan jalur publik tetap tertutup sampai post diaktifkan. Database dan data operasional tidak disentuh.
