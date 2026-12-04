# Phase 3.4C.7.3 — Proposal Update & Stale Snapshot Protection

## Ringkasan

Workflow perubahan lokasi evakuasi existing kini memakai proposal provenance. Form edit mengirim EER baru berstatus `pending_review`; post dan metadata target tidak disentuh sampai reviewer lain menyetujui proposal. Approval mengunci kandidat, target dan metadata dalam transaksi, memeriksa versi terbaru serta fingerprint baseline, lalu hanya menerapkan field yang diizinkan. Endpoint PATCH lama ditutup dengan HTTP 409 agar tidak lagi mengubah detail lokasi secara langsung.

**Status: IMPLEMENTED; automated tests pass.** Tidak ada migration, DDL, penulisan database live, atau perubahan public verification gate.

## File yang dibuat atau diubah

- `app/Services/EvacuationPostProposalService.php` — manifest field, snapshot, encoding canonical, fingerprint SHA-256, dan daftar perubahan.
- `app/Http/Controllers/Web/EvacuationPostManagementController.php` — formulir dan penyimpanan proposal; PATCH langsung ditolak.
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php` — tampilan proposal, validasi actor/head/target, stale protection, dan approval transaksional.
- `routes/web.php` — route POST proposal.
- `resources/views/operational-dashboard/evacuation-posts/form.blade.php` — form proposal tanpa field status operasional.
- `resources/views/operational-dashboard/evacuation-posts/index.blade.php` — aksi berlabel “Usulkan perubahan”, hanya untuk post dengan provenance terverifikasi.
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php` — perbandingan nilai baseline dan usulan, target, pengaju, serta informasi fingerprint.
- `tests/Feature/EvacuationPostProposalTest.php` — test workflow proposal.
- `tests/Feature/EvacuationPostManagementTest.php` — test manajemen post disesuaikan agar menguji proposal dan pemblokiran PATCH langsung.
- `docs/LBS_PHASE_3_4C_7_3_IMPLEMENTATION_REPORT.md` — laporan ini.

## Bentuk proposal dan fingerprint

EER memakai `proposal_target_evacuation_post_id` sebagai target tetap. `evacuation_post_id` tetap `NULL` sampai approval. Payload server-side menandai operasi sebagai `update_existing` dan menyimpan target, manifest schema, baseline snapshot, baseline fingerprint, proposed payload, dan proposed fingerprint.

Field diserialisasi melalui JSON canonical: key map disortir rekursif, koordinat dibulatkan ke tujuh digit desimal, kapasitas dinormalisasi menjadi integer, dan string dipangkas. Fingerprint menggunakan SHA-256. Manifest mengikuti schema aktual. Kolom `category` hanya masuk jika memang tersedia; pemeriksaan schema live sebelumnya menunjukkan kolom tersebut **tidak tersedia** pada tabel `evacuation_posts` yang aktif. Form dan approval karena itu tidak mengirim atau mencoba menerapkan kategori pada schema tersebut.

Field proposal yang diizinkan:

- Post: nama, deskripsi, alamat, latitude, longitude, kapasitas, fasilitas, kontak; kategori hanya jika tersedia.
- Metadata: kode/nama kabupaten-kota, nama provinsi, nama sumber, URL sumber, dokumen sumber, dan halaman sumber.

Field `status`, `current_occupancy`, target, `evacuation_post_id`, verification status, actor/reviewer, revision fields, record key, dan payload server-controlled ditolak dari request. Target hanya ditentukan dari route model binding. Post harus sudah memiliki setidaknya satu external record berstatus `verified` sebelum proposal dapat diajukan.

Token submission yang sama dengan target dan payload identik mengembalikan proposal lama, tanpa membuat EER ganda. Token yang sama untuk target atau payload lain ditolak.

## Approval dan stale protection

Approval mengunci root grup versi, EER, target post, lalu metadata dalam satu transaksi. Backend memastikan proposal masih `pending_review`, merupakan head terbaru, mempunyai actor, actor berbeda dari reviewer, dan target kolom tetap sama dengan target di payload.

Backend memverifikasi kembali manifest dan fingerprint payload, menghitung ulang baseline aktual, lalu membandingkannya dengan fingerprint saat proposal dibuat. Jika data baseline berbeda, approval menghasilkan **HTTP 409** sebelum perubahan apa pun; kandidat tetap pending dan post, metadata, serta riwayat review tidak berubah.

Jika baseline cocok, backend menerapkan payload yang sudah disaring ulang ke allowlist. Persetujuan menautkan EER proposal ke target yang sama, mengubah status verifikasi EER menjadi `verified`, dan menambahkan review berisi snapshot before/after serta field yang berubah. `status` operasional dan `current_occupancy` tidak termasuk manifest sehingga tetap terjaga. Kegagalan insert review membatalkan seluruh transaksi.

Proposal dapat ditolak dan review rejection tercatat. Pilihan `needs_revision` sengaja tidak ditawarkan untuk proposal pada implementasi ini karena alur resubmission khusus proposal belum tersedia; ini mencegah kandidat masuk status yang tidak dapat dikirim ulang.

## Kompatibilitas dan perlindungan

- Workflow external candidate link-only tetap berada di jalur approval lama.
- Approval manual create tetap membuat post baru berstatus `inactive`.
- Revision chain manual Phase 3.4C.7.2 tidak diubah.
- Public verification gate tidak diubah; proposal pending tetap memiliki `evacuation_post_id=NULL` dan tidak dapat menjadi provenance publik.
- Jalur PATCH lama tetap terdaftar untuk kompatibilitas route, tetapi sekarang selalu menolak perubahan dengan HTTP 409.
- Aksi nonaktifkan post tetap merupakan aksi operasional terpisah.
- Form proposal hanya tersedia untuk post dengan provenance terverifikasi; data lama tanpa provenance tidak dimutasi dan tidak dapat diedit melalui jalur ini sampai direkonsiliasi.

## Hasil pengujian aktual

Automated tests menggunakan SQLite in-memory sesuai `phpunit.xml` dan `RefreshDatabase`.

| Pemeriksaan | Hasil |
|---|---|
| Focused tests: proposal, management, candidate review, public verification gate | **31 passed, 197 assertions** |
| Full PHPUnit suite setelah formatting | **270 passed, 1,563 assertions** |
| PHP syntax lint untuk enam file PHP yang berubah | **LULUS**, semua melaporkan tidak ada syntax error |
| Laravel Pint untuk enam file PHP yang berubah | **LULUS**; pemeriksaan ulang berstatus `passed` |
| Migration/DDL/database live write | **Tidak dijalankan** |
| Browser/Android manual smoke test | **Belum dilakukan** |

SQLite membuktikan perilaku transaksi dalam test suite, tetapi tidak membuktikan semantik row lock atau kompetisi request pada MySQL/InnoDB.

## Keterbatasan dan risiko tersisa

1. Belum ada resubmission/versioning UI khusus proposal. Proposal yang ditolak berakhir final; permintaan revisi tidak diaktifkan.
2. Tidak ada pengujian konkurensi MySQL/InnoDB atau deadlock. Aktivasi operasional perlu smoke test pada MySQL dengan backup dan prosedur terpisah.
3. Post lama tanpa external record verified tidak dapat memakai proposal sampai provenance-nya direkonsiliasi. Ini disengaja untuk menjaga target sebagai data terverifikasi.
4. Belum dilakukan uji browser manual. Test view memastikan halaman dapat dirender melalui HTTP test, bukan interaksi visual penuh.
5. Jika schema berubah setelah proposal dibuat (misalnya kategori ditambahkan), manifest berbeda dan approval ditahan dengan 409; proposal perlu diajukan ulang setelah alur revisi proposal tersedia.

## Rekomendasi Phase 3.4C.7.4

- Tambahkan resubmission proposal sebagai EER child yang immutable, dengan parent/group/version dan actor tercatat; jangan mengubah EER lama.
- Tambahkan aksi admin operasional yang terpisah untuk perubahan status dan occupancy dengan audit actor/history.
- Lakukan browser smoke test untuk submitter → reviewer → approval, rejection, dan stale baseline.
- Rencanakan concurrency test MySQL/InnoDB terisolasi sebelum mengandalkan row locking pada produksi.

Tidak ada migration atau penyesuaian schema yang dibutuhkan untuk implementasi ini. Tidak ada migration yang dijalankan dan database live tidak ditulis.
