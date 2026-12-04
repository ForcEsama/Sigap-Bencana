# Phase 3.5.3 — CSV Approval Safety, Admin Review Integration & UI Refinement

## Ringkasan

Workflow review kandidat CSV TEA Padang sekarang mengenali sumber melalui slug `padang-tea-planning-csv` sekaligus marker payload `padang_tea_planning_candidate`. Importer tetap merupakan proses sistem; `submitted_by` dibiarkan `NULL` dan UI menjelaskannya tanpa menebak akun pengaju.

Review penolakan atau permintaan revisi hanya dapat dicatat untuk head revision CSV yang masih `pending_review`. Validasi rantai dilakukan di dalam transaksi setelah mengunci sumber dan seluruh versi kandidat. Versi lama tetap dapat dibuka untuk audit, tetapi tidak dapat menerima keputusan baru. Approval CSV ditahan di UI dan backend karena koordinat hasil digitasi berstatus `needs_manual_review` dan belum tersedia mekanisme verifikasi koordinat yang merekam bukti serta reviewer.

## File yang dibuat atau diubah

- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `resources/views/operational-dashboard/evacuation-candidates/index.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`
- `resources/views/components/information-sidebar.blade.php`
- `tests/Feature/PadangTeaCsvCandidateImporterTest.php`
- `docs/LBS_PHASE_3_5_3_CSV_APPROVAL_ADMIN_REVIEW_INTEGRATION_REPORT.md`

Tidak ada migration atau perubahan schema.

## Keamanan approval dan revision chain CSV

- Pengenalan kandidat mensyaratkan source slug dan payload marker yang diharapkan.
- Pada keputusan CSV, backend mengunci baris sumber dan semua EER dalam kelompok revisi, memeriksa urutan versi, parent, source/group, location code, dan memastikan kandidat yang diproses adalah head.
- Hanya head berstatus `pending_review` yang dapat menerima `rejected` atau `needs_revision`. Versi superseded, versi yang sudah diputuskan, atau rantai yang tidak konsisten ditolak dengan HTTP 409 tanpa membuat review baru.
- Reviewer aktif ber-role admin diwajibkan oleh middleware route `EnsureAdmin`. Actor disimpan pada `external_evacuation_records.reviewed_by` dan `evacuation_post_reviews.reviewer_id`.
- Importer CSV tetap beridentitas sebagai proses sistem. `submitted_by=NULL` bukan dianggap sebagai identitas manusia dan tidak digunakan untuk mengira-ngira self-approval.
- Tidak ada kandidat CSV yang dapat disetujui menjadi `verified` melalui workflow saat ini. Gate berlaku di backend juga, sehingga request langsung tidak dapat melewatinya. Koordinat `needs_manual_review` menghasilkan alasan eksplisit. Bahkan jika marker berubah tanpa adanya proses verifikasi yang dapat diaudit, backend tetap menahan approval.
- Tidak ada `evacuation_posts` dibuat atau ditautkan oleh percobaan approval CSV yang ditolak. Public verification gate tidak diubah.

Keterbatasan yang disengaja: agar kandidat CSV dapat dipublikasikan kelak, dibutuhkan workflow verifikasi koordinat yang mencatat bukti sumber/hasil pemeriksaan dan reviewer secara dapat diaudit. Tidak ada status verifikasi palsu atau perubahan schema yang ditambahkan pada pekerjaan ini.

## Admin review UI

- Daftar kandidat menggunakan kartu yang responsif untuk layar sempit dan lebar. Kandidat CSV memperlihatkan source, kode lokasi, nomor versi, dan penanda head/superseded.
- Detail CSV menampilkan grup revisi, setiap versi, status, waktu pengajuan, parent, identitas proses import, checksum file/pasangan, dokumen sumber, dan review history per versi.
- Halaman membedakan head terbaru dari versi lama. Alasan approval diblokir selalu ditampilkan. Kontrol review keputusan hanya muncul untuk head yang valid dan masih `pending_review`.
- Padding, jarak antarbagian, dan pembungkus teks diperbaiki untuk tampilan responsif.
- Dua ikon sidebar yang dilaporkan hilang diganti dengan SVG inline untuk menu **Kelola Tempat Evakuasi** dan **Review Kandidat Evakuasi**, sehingga tidak bergantung pada glyph Font Awesome yang sebelumnya tidak tampil.

## Pengujian

`phpunit.xml` menetapkan `APP_ENV=testing`, `DB_CONNECTION=sqlite`, dan `DB_DATABASE=:memory:`. Seluruh operasi tulis dari automated tests berada pada SQLite in-memory; tidak ada akses tulis ke database live.

- Focused `PadangTeaCsvCandidateImporterTest`: **10 tes, 130 assertion, lulus**. Mencakup CSV root/child, approval tertahan untuk koordinat preliminary maupun marker `verified` tanpa proses/bukti, approval dan keputusan versi lama ditolak, head dapat menerima keputusan admin dengan actor tercatat, riwayat chain di halaman detail/daftar, serta tidak ada post operasional yang dibuat.
- Focused `EvacuationCandidateReviewTest`: **10 tes, 76 assertion, lulus**. Mencakup kompatibilitas kandidat eksternal/manual, self-approval, serta post baru tetap `inactive`.
- Focused `EvacuationPostProposalTest`: **11 tes, 100 assertion, lulus**. Proposal update dan resubmission tetap berjalan.
- Full PHPUnit suite setelah perubahan akhir: **287 tes, 1.752 assertion, lulus**.
- PHP syntax lint untuk controller dan test yang diubah: **lulus**.
- Laravel Pint pada file PHP yang diubah: **lulus**; Pint menerapkan format pada controller.
- Test feature merender daftar dan detail Blade. **Pengujian browser manual tidak dilakukan**; hasil feature test bukan klaim smoke test browser.

SQLite menguji perilaku workflow, tetapi tidak membuktikan konkurensi atau semantik row locking InnoDB/MySQL.

## Batasan dan pekerjaan tersisa

- Approval CSV tetap **BLOCKED** sampai tersedia proses verifikasi koordinat yang bisa diaudit. Kandidat dapat ditinjau dan ditolak/diminta revisi oleh admin pada head versi terbaru.
- Tidak ada verifikasi koordinat oleh browser/admin atau bukti lapangan yang ditambahkan pada fase ini.
- Tidak ada perubahan pada workflow manual create, proposal update, importer, public gate, data operasional, atau kontrak API.
- Browser visual dan perangkat nyata belum diuji.

## Konfirmasi keselamatan

- `evacuation:import-padang-tea --apply`: **tidak dijalankan**.
- Migration, DDL, dan perubahan schema: **tidak dilakukan**.
- Database live: **tidak ditulis**.
- Perubahan status/occupancy operasional: **tidak dilakukan**.
- Review/approval kandidat live: **tidak dilakukan**.
- Public verification gate: **tidak diubah**.
