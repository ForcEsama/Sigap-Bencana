# Phase 3.5.3.2B — Padang CSV Evacuation Candidate Import Pipeline

## Ringkasan

Pipeline impor dua CSV TEA Padang telah dibuat sebagai jalur **kandidat review saja**. Kedua file direkonsiliasi memakai `location_code` yang sama persis; kandidat disimpan sebagai `pending_review`, tanpa membuat `evacuation_posts`, tanpa menautkan post/target, dan tanpa menyalin kapasitas rekomendasi ke kapasitas operasional.

Mode command default hanya preview. Mode yang menulis kandidat tersedia lewat opsi eksplisit `--apply`, tetapi **tidak dijalankan pada tahap ini**. Tidak ada migration atau DDL live, seeder, perubahan data operasional, perubahan public verification gate, atau provider fetch.

## Audit CSV dan hasil preview

| File | Baris data | Kolom penting | SHA-256 |
|---|---:|---|---|
| `docs/EVACUATION_PADANG_PDF_DRAFT.csv` | 12 | `location_code`, `name`, `address`, `description`, `capacity`, `evacuation_route`, `source_document`, `source_page`, `verification_status`, `manual_review_note` | `fe155a10ff779b165024a5a541a38bbe98e15df9ce84aaef2b9270d23adc68dd` |
| `docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv` | 12 | `location_code`, `latitude`, `longitude`, `coordinate_method`, `coordinate_error_m`, `coordinate_review_status`, `source_document`, `source_page`, `verification_status`, `manual_review_note` | `d86678de7ffd37728567a4693ac497bbcc8bc262ef89af95528796dcf5617b55` |

Preview aktual menemukan 12 baris pada setiap file; 12 kode berpasangan (`A1`, `A2`, `B1`, `B2`, `C1`, `D1`, `D2`, `E1`, `F1`, `G1`, `H1`, `I1`); tidak ada kode duplikat, koordinat yatim, konflik, atau baris malformed. Semua 12 kandidat koordinat yang ada ditandai di file sumber `digitized_unverified` dan `needs_manual_review`. Hasil ini hanya validasi struktur/referensi kode; bukan verifikasi lapangan atau bukti akurasi koordinat.

Checksum gabungan pasangan file: `dd6b65da84bd836d76f8d593d1654fb56b0d77fab7a522ac3f4595acb1e059cc`. Checksum dihitung dari hash SHA-256 masing-masing file dengan label berurutan draft dan coordinates.

## Struktur database dan kecukupan schema

Schema MySQL live diperiksa melalui Laravel Boost dalam mode metadata read-only. Terlihat:

- `external_data_sources`: kolom registry sumber termasuk `slug`, `source_type`, metadata pemilik/atribusi/lisensi, `is_active`, dan `config` JSON; unique index pada `slug`.
- `external_evacuation_records`: `external_data_source_id`, `external_record_id`, `import_file_checksum` CHAR(64), `import_location_code`, unique `(external_data_source_id, record_key)`, `normalized_payload` JSON, koordinat nullable, status verifikasi, serta kolom actor/revision/target yang nullable.
- Unique `(external_data_source_id, revision_group_key, revision_number)` dan FK revision tersedia untuk membuat versi kandidat tanpa mengubah parent.
- `evacuation_posts` dan tabel metadata sudah berdiri sendiri. Kandidat impor tidak perlu menulis ke salah satunya.

Schema yang tersedia cukup; **tidak diperlukan tabel batch atau migration baru** untuk kebutuhan tahap ini. Pemeriksaan ini membaca metadata schema saja, bukan data record live.

## Pemetaan field

| Sumber CSV | Tujuan kandidat | Aturan |
|---|---|---|
| Draft `location_code` | `external_record_id`, `import_location_code`, payload | Kunci pasangan dan identitas eksternal; pencocokan persis, bukan nama fuzzy |
| Draft `name`, `address`, `description` | Kolom kandidat EER | Informasi kandidat yang dapat ditinjau admin |
| Draft `capacity` | `normalized_payload.planning_recommendation.capacity_value` | Tetap sebagai teks/nilai rekomendasi dengan semantik `planning_recommendation_not_operational_capacity`; tidak pernah dipetakan ke `evacuation_posts.capacity` |
| Draft `source_document`, `source_page`, `evacuation_route`, `manual_review_note` | `normalized_payload` | Menjaga asal-usul dokumen dan catatan perencanaan untuk review |
| Coordinates `latitude`, `longitude` | Kolom EER nullable dan payload raw | Disimpan hanya bila format dan rentang geografis valid serta identitas lintas CSV konsisten; tetap belum terverifikasi |
| Coordinates `coordinate_method` | Payload | Harus bernilai `manual_visual_digitization_from_geographic_graticule` |
| Coordinates `coordinate_error_m`, `coordinate_review_status`, `verification_status`, `manual_review_note` | Payload | Akurasi kosong tetap unknown; status kandidat koordinat tetap memerlukan review manual |
| Nama file dan checksum kedua CSV | Payload `source_files`; checksum gabungan di `import_file_checksum` | Provenance merekam nama file, SHA-256 masing-masing, dokumen/halaman, dan hash pasangan |
| `current_occupancy`, `status` dari CSV | Tidak diimpor | Tidak menjadi status operasional maupun jumlah penghuni |

Sumber diregistrasikan menggunakan slug `padang-tea-planning-csv`, tipe `csv`, dan nonaktif. Atribusi mencatat bahwa nama dokumen sumber disimpan per kandidat; lisensi/pemilik tidak dikarang. Tidak ada provider BNPB/PU atau sinkronisasi eksternal yang diaktifkan.

## Pipeline, status, dan keselamatan data

1. Importer membaca isi kedua file satu kali, memeriksa header, menghitung checksum dari byte yang sama dengan data yang diparse, lalu mengelompokkan baris berdasarkan `location_code`.
2. Kode draft duplikat dikeluarkan dari batch agar tidak memilih salah satu baris secara arbitrer. Kode koordinat duplikat tidak dipasangkan; kandidat draft tetap dapat dibuat tanpa koordinat. Kode koordinat yatim dilaporkan dan tidak dicocokkan dengan nama.
3. Koordinat kosong tetap menghasilkan kandidat tanpa latitude/longitude. Koordinat parsial/tidak valid atau identitas sumber yang tidak konsisten ditahan dari kolom koordinat dan diberi flag konflik/review.
4. Semua record baru berstatus `pending_review`, `evacuation_post_id=NULL`, dan `proposal_target_evacuation_post_id=NULL`. `submitted_by` tidak ditebak untuk impor berkas.
5. `record_key` deterministik menggabungkan hash pasangan berkas dan `location_code`; unique index source+record key yang sudah ada menjadi perlindungan duplikasi.
6. Impor ulang pasangan identik menjadi no-op dan tidak mengubah kandidat maupun waktu/isi yang tersimpan.
7. Pasangan dengan checksum berbeda membuat EER child baru dengan group sama, nomor versi berikutnya, dan parent versi sebelumnya. Parent, payload, serta review history lama tidak ditimpa. Kandidat CSV tidak menambahkan fingerprint terpisah; checksum file menjadi identitas konten impor. Jika rantai lama tidak konsisten, belum berversi, bercabang, atau terkait target proposal, baris ditandai konflik dan tidak dibuat otomatis.
8. Seluruh impor persisten berada dalam transaksi. Row lock pada sumber serialisasi eksekusi importer untuk sumber yang sudah tersedia; unique index melindungi record key dan versi. Pengujian SQLite tidak membuktikan perilaku concurrency MySQL/InnoDB.

Halaman detail kandidat admin kini menampilkan warning bahwa kandidat berasal dari perencanaan, status/metode koordinat, rekomendasi kapasitas dengan label non-operasional, nama file, checksum, dokumen/halaman, dan catatan sumber. Mekanisme approval tidak diubah. Public verification gate tidak diubah; EER pending tanpa hubungan post tetap tidak memenuhi gate publik.

## Command operasional

```text
php artisan evacuation:import-padang-tea
php artisan evacuation:import-padang-tea --apply
```

Tanpa `--apply`, command hanya memvalidasi dan menampilkan preview. `--apply` menulis registry sumber dan EER kandidat dalam transaksi; command ini **belum dijalankan**. Pengguna perlu memberikan persetujuan operasional terpisah sebelum menjalankannya terhadap database utama.

## File dibuat/diubah

- Dibuat: `app/Services/PadangTeaCsvCandidateImporter.php`.
- Dibuat: `app/Console/Commands/ImportPadangTeaCandidates.php`.
- Diubah: `app/Http/Controllers/Web/EvacuationCandidateReviewController.php` untuk menandai payload impor Padang pada detail kandidat.
- Diubah: `resources/views/operational-dashboard/evacuation-candidates/show.blade.php` untuk menampilkan provenance dan batasan data perencanaan.
- Dibuat: `tests/Feature/PadangTeaCsvCandidateImporterTest.php`.
- Dibuat: dokumen laporan ini.

CSV asli tidak diubah. Tidak ada migration dibuat atau dijalankan terhadap database live. Tidak ada write ke database live. Test feature menjalankan schema melalui `RefreshDatabase` pada SQLite in-memory sebagaimana `phpunit.xml`; file variasi untuk test dibuat sementara di direktori temp dan dibersihkan.

## Hasil verifikasi

| Pemeriksaan | Hasil aktual |
|---|---|
| Preview command default | 12 lokasi; 0 konflik; 0 duplicate draft/coordinates; 0 orphan coordinate code; 0 baris malformed |
| Focused PHPUnit | LULUS — 8 tests, 86 assertions; SQLite in-memory |
| Full PHPUnit | LULUS — 285 tests, 1,708 assertions; SQLite in-memory |
| PHP syntax lint | LULUS — seluruh empat file PHP yang dibuat/diubah |
| Laravel Pint | LULUS — dijalankan hanya pada empat file PHP lingkup tugas; formatter memperbaiki style pada importer dan command |
| Migration / DDL live | Tidak dijalankan |
| Seeder / provider fetch / impor persisten | Tidak dijalankan |
| Browser atau perangkat Android smoke test | Tidak dilakukan; bukan bagian dari pipeline server-side ini |

## Risiko dan pekerjaan lanjutan

- Koordinat digitasi visual belum terbukti akurat dan tetap memerlukan review terhadap peta/sumber lapangan sebelum diperlakukan sebagai posisi operasional.
- Kapasitas di CSV adalah rekomendasi perencanaan, bukan kapasitas aktual; admin harus memverifikasi melalui sumber/inspeksi yang sesuai.
- CSV tidak mencantumkan koordinat administratif terverifikasi atau metadata status operasi; importer tidak mengarangnya.
- Belum ada migration/import batch ledger. Jika audit batch formal, identitas file lintas impor, atau retry yang dapat dipulihkan setelah proses crash diperlukan, kebutuhan tersebut harus ditinjau terpisah sebelum menambah schema.
- Admin masih menggunakan workflow review EER yang sudah ada. Status kandidat menjadi verified hanya melalui keputusan reviewer; aktivasi operasional tetap langkah terpisah.
- Belum ada lokasi yang diimpor ke database live. Laporan ini tidak mengklaim kandidat sudah tersedia pada UI aplikasi saat ini.

## Kesimpulan

Pipeline kandidat CSV Padang selesai diimplementasikan dan diuji pada SQLite in-memory. Sumber CSV lolos pemeriksaan struktur/pasangan kode untuk 12 lokasi. Implementasi siap ditinjau, tetapi impor persisten belum dilakukan; diperlukan persetujuan eksplisit terpisah sebelum menjalankan command dengan `--apply` pada database live.
