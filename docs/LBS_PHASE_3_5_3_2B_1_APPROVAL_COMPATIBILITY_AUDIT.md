# Phase 3.5.3.2B.1 — CSV Imported Candidate Approval Compatibility Audit

## Ringkasan keputusan

**Status rekomendasi: NO-GO untuk menjalankan impor CSV ke database live sebelum alur approval khusus kandidat CSV diperketat.** Kandidat CSV dapat masuk ke daftar dan halaman detail admin. Namun, controller saat ini memperlakukan kandidat tersebut sebagai kandidat eksternal generik: `submitted_by=NULL` tidak memblokir approval dan tidak ada pemeriksaan versi terbaru untuk revision chain CSV. Karena itu self-approval oleh operator impor tidak dapat dibandingkan/dibuktikan, dan versi lama dapat disetujui setelah importer membuat child revision.

Audit ini hanya membaca source code, route, view, dan test yang sudah ada. Tidak ada query atau perubahan database, source code, schema, atau migration. Command `evacuation:import-padang-tea --apply` tidak dijalankan. Jumlah kandidat yang mungkin sudah berada di database live tidak diperiksa.

## 1. Temuan implementasi aktual

### Importer dan provenance

`app/Services/PadangTeaCsvCandidateImporter.php:70-86` membuat/mengambil source `padang-tea-planning-csv`, bertipe `csv` dan nonaktif. `:159-168` mengisi EER `pending_review`, mengosongkan `evacuation_post_id` dan `proposal_target_evacuation_post_id`, membiarkan `submitted_by` NULL, serta mengisi revision parent/group/number. Parent baru menjadi versi 1; pasangan file/checksum berbeda membuat child dengan nomor berikutnya (`:128-168`). Payload menyimpan nama file, checksum, dan metadata dokumen (`:397-431`).

Test `tests/Feature/PadangTeaCsvCandidateImporterTest.php:29-66` memastikan kandidat tetap pending, tidak terhubung ke post, actor kosong, dan revision root tersedia. Test `:88-112` membuktikan file berubah menghasilkan child dan parent tidak dimutasi. Tidak ada test pada suite importer yang mengirim kandidat CSV hasil tersebut melalui endpoint approval.

`submitted_by=NULL` sesuai implementasi saat ini karena command CLI tidak berjalan dalam konteks pengguna Laravel yang terautentikasi. Source/payload mengidentifikasi proses dan file sumber, tetapi tidak menyimpan identitas manusia yang memulai impor.

### Daftar dan detail admin

- `routes/web.php:86-90` menempatkan list, detail, approval, dan keputusan review di grup middleware `admin`.
- `app/Http/Middleware/EnsureAdmin.php:17-24` membatasi route kepada akun aktif dengan role admin.
- `EvacuationCandidateReviewController::index()` (`app/Http/Controllers/Web/EvacuationCandidateReviewController.php:23-48`) mengambil seluruh EER, eager-load source, filter status/search generik, dan tidak menyaring `source.is_active`. View list menampilkan nama, sumber, status, jumlah review, dan tautan detail (`resources/views/operational-dashboard/evacuation-candidates/index.blade.php:15`). Maka source nonaktif tidak menghalangi kandidat CSV tampil.
- `show()` (`EvacuationCandidateReviewController.php:50-58`) mengenali payload CSV untuk panel provenance. View detail menampilkan dokumen, checksums, rekomendasi kapasitas dan peringatan koordinat (`resources/views/operational-dashboard/evacuation-candidates/show.blade.php:24-60`). Kandidat dapat dibuka oleh admin.
- Namun, `show()` hanya mengisi `revisionVersions` dan menghitung `$isLatestVersion` untuk manual create/proposal update (`:63-74`). CSV tidak termasuk dua jenis tersebut, sehingga setiap versi CSV diperlakukan seolah-olah versi terbaru; panel rantai revisinya juga tidak disiapkan seperti workflow manual/proposal.

### Approval, actor, dan revision chain

`approve()` memisahkan proposal update dan manual create dari kandidat generik (`EvacuationCandidateReviewController.php:155-175`). Kandidat CSV bukan manual create karena source slug berbeda dan payload-nya bukan `manual_submission.action=create`; ia juga bukan proposal update. Dengan demikian:

- Form approval tampil untuk setiap kandidat pending CSV karena `$canApprove` tetap nilai generik dari status (`show()` `:77-98`).
- Tidak ada validasi `submitted_by` atau larangan actor yang sama untuk kandidat CSV. `assertManualApprovalAllowed()` menolak submitter NULL, self-approval, dan versi non-head (`:359-366`), tetapi hanya dipanggil untuk manual create (`approve()` `:223-232`).
- Approval generik tidak mensyaratkan `submitted_by` terisi dan tidak memeriksa `revision_group_key`, `revision_number`, `revision_of_record_id`, atau apakah EER memiliki child (`approve()` `:223-233`). Ia hanya mengunci EER yang dipilih. Karena itu versi lama CSV masih dapat disetujui sesudah child dibuat.
- `decide()` hanya memeriksa head untuk manual create dan proposal update (`:313-333`). Versi CSV yang lama juga masih dapat ditolak/diminta revisi.
- Tes `EvacuationCandidateReviewTest::test_manual_submitter_cannot_approve_but_a_different_reviewer_can` dan `::test_previous_manual_revision_cannot_be_approved_after_child_revision_exists` membuktikan proteksi untuk jalur manual. Tes tersebut tidak mencakup source CSV. Tes importer tidak mengisi `submitted_by` dan tidak menguji approval.

**Risiko material:** bila versi lama CSV dan child sama-sama pending, admin dapat menyetujui versi lama lebih dahulu. Approval generik dapat membuat post baru; child masih pending dan jalur generiknya juga dapat membuat post baru. Hal ini berpotensi membuat dua post dari satu kode TEA/revision group karena head-only guard tidak berlaku untuk CSV.

### Perbedaan jalur kandidat

| Jenis kandidat | Identifikasi controller | Submitter wajib | Self-approval | Head/revision check | Perilaku approval |
|---|---|---:|---|---|---|
| Manual create | Slug `sigap-manual-admin`, source `manual`, payload `manual_submission.action=create` | Ya | Ditolak backend | Ya, termasuk transaksi approval | Post baru dibuat `inactive`; metadata manual dicatat |
| Proposal update | Slug manual dan payload `operation=update_existing` | Ya | Ditolak backend | Ya; target/baseline diperiksa | Update target existing melalui proposal service |
| Eksternal generik, termasuk CSV Padang | Semua selain dua klasifikasi di atas | Tidak | Tidak dibandingkan/diblokir | Tidak untuk CSV | Bisa menautkan post existing atau membuat post baru `inactive` |

`ExternalDataSource::is_active=false` tidak menghambat list/detail/approve/decide: controller review tidak memeriksa flag tersebut. Flag itu hanya menjadi syarat konfigurasi impor dalam `PadangTeaCsvCandidateImporter.php:84-86`. Ini tepat untuk visibilitas review; source nonaktif tidak berarti kandidat tidak dapat direview.

## 2. Apakah approval membuat lokasi operasional?

Importer sendiri hanya membuat registry source dan EER; tidak memanggil `EvacuationPost::create()` (`PadangTeaCsvCandidateImporter.php:59-177`). Kandidat root/child tetap pending serta tidak punya FK post/target.

Setelah reviewer menyetujui kandidat generik dengan target `new`, controller membuat post baru dengan status `inactive` dan occupancy 0 (`EvacuationCandidateReviewController.php:239-284`), lalu menautkan EER dan menandainya verified. Aktivasi status adalah langkah operasional terpisah; service operasional memeriksa admin aktif dan menulis audit event (`app/Services/EvacuationPostOperationalService.php:16-45`). Public gate tetap memerlukan provenance verified yang tertaut dan mengecualikan status `inactive` (`app/Models/EvacuationPost.php:54-78`). Jadi post baru dari jalur ini belum tampil publik sampai aktivasi terpisah.

Pilihan `existing` hanya menautkan provenance ke post terpilih tanpa mengubah data post (`approve()` `:235-238`, `:278-291`). Jika post target sudah aktif/publik, statusnya memang tidak berubah; audit tidak menganggap tindakan tautan itu sebagai aktivasi post baru. CSV payload tetap berada pada EER yang tertaut, tetapi metadata khusus post hanya dibuat untuk manual create.

**Catatan koordinat:** approval generik hanya memvalidasi koordinat non-null/rentang Indonesia dan kecocokan administratif resolver (`:189-198`). Controller tidak membaca `coordinate_candidate.review_status=needs_manual_review` atau meminta konfirmasi eksplisit bahwa digitasi visual telah diverifikasi. Admin melihat warning di detail, tetapi warning belum menjadi backend gate. Maka approval dapat menandai EER verified dan membuat post inactive meskipun koordinat CSV masih berstatus preliminary; aktivasi berikutnya tidak mempunyai pemeriksaan flag koordinat tersebut.

## 3. Rancangan perbaikan minimal

Jangan mengubah jalur kandidat manual atau proposal update. Tambahkan klasifikasi eksplisit khusus CSV Padang berdasarkan source slug **dan** marker payload, lalu batasi perubahan hanya pada jenis tersebut:

1. **Identitas pengimpor:** jangan mengisi `submitted_by` dengan tebakan. Pertahankan identitas proses/file sebagai provenance. Jika kebijakan mensyaratkan reviewer berbeda dari manusia yang menjalankan impor, sediakan identitas actor impor yang dapat diverifikasi (misalnya jalur impor admin terautentikasi atau audit import-run additive). CLI saat ini tidak memiliki actor login, jadi `submitted_by` NULL tidak membuktikan actor berbeda. Jangan menggunakan `--submitted-by` bebas tanpa validasi authorization/audit sebagai pengganti identitas tepercaya.
2. **Policy untuk NULL yang eksplisit:** untuk kandidat CSV, definisikan apakah proses impor dianggap actor non-manusia sehingga reviewer aktif mana pun boleh mereview, atau wajib ada actor manusia tercatat. Sampai kebijakan disepakati dan identitas dapat dibuktikan, tahan approval CSV; keputusan reject/needs revision tetap dapat dicatat oleh admin dan actor review terekam. Jangan mengubah aturan legacy manual yang mewajibkan submitter.
3. **Head guard dalam transaksi:** untuk source CSV, kunci root/group dan candidate, validasi chain root/parent/version/group dan target null, pastikan candidate merupakan head terbaru dengan status `pending_review`, dan tolak approval/decision atas versi non-head. Terapkan guard pada POST backend, bukan hanya tombol view. Ini menjaga parent tidak dapat disetujui setelah child dibuat.
4. **UI rantai CSV:** tampilkan semua versi dan review history berdasarkan `revision_group_key`, serta tandai versi lama dan sembunyikan aksi approval/keputusan yang tidak berlaku. UI hanya cerminan; backend tetap sumber enforcement.
5. **Koordinat preliminary:** sebelum approval mengubah candidate menjadi verified, minta reviewer melakukan verifikasi koordinat dan simpan keputusan/hasilnya dalam review snapshot (atau gunakan proses manual verifikasi yang sudah disetujui). Validasi harus memeriksa flag payload; angka yang sekadar lolos rentang dan point-in-polygon tidak membuktikan hasil digitasi benar. Jangan melonggarkan public gate.
6. **Tetap pisahkan approval dan operasional:** post baru hasil approval harus tetap `inactive`; status operasional hanya dapat diubah oleh service operasional admin aktif dan tercatat dalam audit. Jangan memindahkan kapasitas rekomendasi CSV ke post.

Implementasi paling kecil yang menutup risiko utama ialah source-specific actor policy + transactional head guard pada `approve()` dan `decide()`, diikuti tampilan versi CSV. Kebutuhan actor manusia dan verifikasi koordinat perlu diputuskan sebelum mengizinkan persetujuan kandidat dari impor live.

## 4. Keputusan impor live

**NO-GO saat ini.** List/detail dan kontrol admin tersedia, source nonaktif tidak menghalangi review, dan post baru dari approval memang inactive. Namun, belum ada bukti actor impor untuk memenuhi aturan reviewer berbeda; head guard tidak diterapkan ke revision chain CSV; dan koordinat preliminary belum dijadikan gate backend. Karena `--apply` belum dijalankan, perbaikan dapat dilakukan sebelum data live masuk tanpa menyentuh data operasional.

## 5. File yang diperiksa

- `app/Services/PadangTeaCsvCandidateImporter.php`
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `app/Models/ExternalEvacuationRecord.php`
- `app/Models/ExternalDataSource.php`
- `app/Models/EvacuationPost.php`
- `app/Services/EvacuationPostOperationalService.php`
- `app/Http/Middleware/EnsureAdmin.php`
- `routes/web.php`
- `resources/views/operational-dashboard/evacuation-candidates/index.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`
- `tests/Feature/EvacuationCandidateReviewTest.php`
- `tests/Feature/PadangTeaCsvCandidateImporterTest.php`

