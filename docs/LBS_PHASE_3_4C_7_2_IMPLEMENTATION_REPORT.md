# Phase 3.4C.7.2 — Implementation Report

## Ringkasan

Tahap A telah diimplementasikan pada workflow pengajuan lokasi manual: pengajuan baru memiliki actor dan revision root, resubmission membuat record versi baru, dan approval manual memeriksa pemisahan pengaju/reviewer serta status versi terbaru di dalam transaksi. Data post operasional tidak dibuat saat pengajuan atau resubmission; approval baru tetap membuat post `inactive` sesuai perilaku sebelumnya.

**Status implementasi: SELESAI DENGAN VERIFIKASI OTOMATIS TERBATAS.** PHPUnit berhenti sebelum memuat suite karena bootstrap `vendor/autoload.php` tidak dapat dibuka oleh proses PHP CLI. Pint juga tidak dapat menulis file sesuai kendala filesystem yang sudah diketahui. Karena itu automated tests belum terbukti lulus dan Phase ini belum dapat dinyatakan fully verified.

## File yang dibuat atau diubah

- `app/Http/Controllers/Web/EvacuationPostManagementController.php`
- `app/Http/Controllers/Web/EvacuationCandidateReviewController.php`
- `routes/web.php`
- `resources/views/operational-dashboard/evacuation-candidates/create.blade.php`
- `resources/views/operational-dashboard/evacuation-candidates/show.blade.php`
- `tests/Feature/EvacuationManualProvenanceTest.php`
- `tests/Feature/EvacuationCandidateReviewTest.php`
- `docs/LBS_PHASE_3_4C_7_2_IMPLEMENTATION_REPORT.md`

Tidak ada perubahan model, migration, schema, database, API publik, atau konfigurasi runtime.

## Perilaku yang diimplementasikan

### Pengajuan awal

Pada saat EER baru dibuat, backend mengisi `submitted_by` dari user terautentikasi, membuat `revision_group_key` UUID, menetapkan `revision_number=1`, dan mengosongkan `revision_of_record_id`, `proposal_target_evacuation_post_id`, serta `evacuation_post_id`. Status tetap `pending_review`. Field server-controlled revision ditolak jika dikirim melalui request. Retry token dan payload yang cocok tetap mengembalikan kandidat yang sama tanpa menulis ulang data yang telah ada.

### Resubmission

Route GET/POST resubmission berada dalam grup route admin. Hanya pengaju awal yang boleh mengirim ulang; admin lain tidak didelegasikan sebagai pengaju pengganti. Pengaju harus merupakan admin aktif melalui middleware yang sudah berlaku. Kandidat harus manual, versi terbaru, dan berstatus `needs_revision`; versi `rejected`, `verified`, atau versi lama ditolak.

Setiap resubmission membuat EER baru dengan record key berdasarkan token baru, fingerprint payload, parent ke versi sebelumnya, group yang sama, dan revision number berikutnya. Root dan versi terbaru dikunci dalam transaksi. Rantai parent, source, group, dan penomoran diperiksa sebelum insert; unique constraint migration tetap menjadi proteksi tambahan. Token sama dengan payload sama bersifat idempotent, sedangkan token sama dengan payload berbeda menghasilkan validation error. Record dan review history versi lama tidak dimutasi.

Form revisi menggunakan form manual yang ada, menampilkan alasan reviewer terbaru, dan mengisi nilai awal dari snapshot kandidat. Tombol resubmit hanya ditampilkan kepada pengaju root pada versi terbaru yang berstatus `needs_revision`.

### Approval dan review history

Untuk kandidat manual berversi, transaksi mengunci root group lalu EER sebelum memeriksa actor dan status. Approval ditolak dengan HTTP 403 bila submitter sama dengan reviewer. Approval ditahan dengan HTTP 409 jika actor tidak tercatat, informasi versi tidak lengkap, versi bukan head, versi sudah memiliki child, atau status bukan `pending_review`. Keputusan review pada versi manual yang bukan head juga ditolak. Setiap versi menampilkan group, nomor versi, submitter, parent, status, dan riwayat review per versi.

Kandidat manual legacy yang tidak memiliki `submitted_by` atau data versi tidak otomatis diisi dan tidak dapat di-approve atau di-resubmit; UI menjelaskan bahwa identitas/versi perlu direkonsiliasi. Workflow kandidat eksternal yang tidak memakai sumber slug manual admin tetap mengikuti alur approval sebelumnya, termasuk dukungan sumber eksternal tanpa human submitter.

Approval kandidat manual terbaru tetap membuat post berstatus `inactive` dan metadata sumber seperti sebelumnya. Public verification gate tidak diubah dan hanya menggunakan relasi provenance yang telah diverifikasi melalui `evacuation_post_id`.

## Test yang ditambahkan atau diperbarui

Test mencakup root fields dan penolakan spoofing pada submission awal; tidak membuat post sebelum approval; resubmission membuat child immutable dengan parent/group/version yang tepat; review history tetap tersimpan; retry idempotent dan token/payload mismatch ditolak; pengaju lain dan non-admin ditolak; versi lama tidak dapat dikirim ulang atau di-approve; status rejected/verified tidak dapat diresubmit; self-approval ditolak; reviewer berbeda dapat approve dan hasil post tetap inactive; serta legacy manual tanpa submitter ditahan.

Test eksternal yang sudah ada tetap ada untuk menjaga kompatibilitas workflow candidate non-manual. `phpunit.xml` menetapkan `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:` untuk suite.

## Hasil verifikasi aktual

| Pemeriksaan | Hasil |
|---|---|
| Focused PHPUnit: `EvacuationManualProvenanceTest` dan `EvacuationCandidateReviewTest` | **BELUM TERVERIFIKASI** — PHPUnit berhenti sebelum test berjalan: `Cannot open bootstrap script "C:\laragon\www\sigap-bencana\vendor\autoload.php"`. Tidak ada assertion yang dijalankan. |
| Full PHPUnit suite | **TIDAK DIJALANKAN** — focused tests belum dapat dimulai. |
| PHP syntax lint untuk kedua controller, route, dan dua file test | **LULUS** — tidak ada syntax errors. |
| Laravel Pint `vendor/bin/pint --dirty --format agent` | **TERHALANG** — percobaan terakhir berhenti pada `tests/Feature/EvacuationCandidateReviewTest.php` dengan pesan file tidak writable. Percobaan awal juga melaporkan controller tidak writable. Pint tidak menyelesaikan seluruh kumpulan file; format seluruh perubahan belum terverifikasi. Tidak ada ACL, permission, PHP, vendor, atau konfigurasi yang diubah. |
| Browser/Android manual test | **TIDAK DIJALANKAN**. |
| MySQL concurrency/row-lock test | **TIDAK DIJALANKAN**. SQLite in-memory, bila suite dapat berjalan, tetap tidak membuktikan konkurensi InnoDB. |
| Migration/DDL/database live write | **TIDAK DIJALANKAN**. |

## Keterbatasan dan risiko tersisa

- PHPUnit/Pint runtime filesystem issue masih menghalangi bukti test otomatis dan formatting tool.
- Belum ada test MySQL terisolasi untuk membuktikan lock, unique race protection, atau deadlock behavior. Implementasi mengunci root dan head dalam transaksi; validasi runtime pada InnoDB tetap diperlukan sebelum mengandalkan konkurensi produksi.
- Admin lain tidak dapat membantu resubmission; hanya pengaju root yang diizinkan. Ini keputusan otorisasi eksplisit agar jejak actor tidak ambigu.
- Kandidat manual legacy dengan actor/version NULL memerlukan rekonsiliasi manusia. Sistem sengaja tidak menebak identitasnya.
- Approval manual hanya dapat dilakukan pada versi terbaru berstatus `pending_review`. Approval tidak mengubah status operasional dari `inactive`.
- Phase ini tidak menutup jalur edit operasional lama dan tidak mengimplementasikan proposal perubahan existing post; keduanya berada di luar ruang lingkup yang diminta.

## Rekomendasi Phase 3.4C.7.3

Sebelum tahap berikutnya, pulihkan kemampuan PHP CLI untuk membaca bootstrap dan kemampuan Pint menulis file melalui prosedur host yang disetujui, tanpa perubahan spekulatif dari workflow ini. Setelah itu jalankan dua focused test di atas pada SQLite in-memory; jika lulus, jalankan full suite. Lakukan smoke test browser pengaju → reviewer meminta revisi → pengaju resubmit → reviewer berbeda menyetujui. Untuk jaminan konkurensi, siapkan pengujian khusus pada MySQL/InnoDB terisolasi. Jangan mulai proposal update existing post sampai hasil verifikasi Tahap A ditinjau.
