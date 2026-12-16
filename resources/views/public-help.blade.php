<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panduan penggunaan SIGAP BENCANA dan jawaban atas pertanyaan yang sering diajukan.">
    <title>Pusat Bantuan - SIGAP BENCANA</title>
    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: Poppins, sans-serif; }
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        @media (max-width: 1023px) {
            #sidebar { display: none; }
            #sidebar.open { display: flex; position: fixed; inset: 0 auto 0 0; z-index: 50; width: min(270px, 86vw); overflow-y: auto; box-shadow: 10px 0 30px #0002; }
        }
        .faq-chevron { transition: transform .18s ease; }
        details[open] .faq-chevron { transform: rotate(180deg); }
        @media (prefers-reduced-motion: reduce) {
            .faq-chevron { transition: none; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#fff8f8] font-poppins text-gray-900">
    @auth
        <div class="min-h-screen lg:flex">
            <x-information-sidebar active="help" />
            <div class="min-w-0 flex-1">
                <header class="help-mobile-header flex items-center justify-between gap-3 bg-white px-5 py-4 shadow-sm lg:hidden">
                    <div class="flex items-center gap-3">
                        <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg hover:bg-rose-50 text-xl" onclick="toggleMenu()" aria-label="Buka menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                        <span class="font-semibold">Pusat Bantuan</span>
                    </div>
                    <span class="help-muted min-w-0 truncate text-right text-sm text-gray-600">{{ auth()->user()->name }}</span>
                </header>
    @else
        <div class="min-h-screen lg:flex">
            <x-guest-sidebar active="help" />
            <div class="min-w-0 flex-1">
                <header class="help-mobile-header flex items-center justify-between gap-3 bg-white px-5 py-4 shadow-sm lg:hidden">
                    <div class="flex items-center gap-3">
                        <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg hover:bg-rose-50 text-xl" onclick="toggleMenu()" aria-label="Buka menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                        <span class="font-semibold">Pusat Bantuan</span>
                    </div>
                    <a wire:navigate href="{{ route('login') }}" class="help-accent-text inline-flex min-h-11 items-center text-sm font-medium text-sigap">Masuk</a>
                </header>
    @endauth

    <main wire:transition.navigate>
        <x-context-bar :title="'Pusat Bantuan'" flush />
        <section class="bg-gradient-to-br from-[#ffeced] via-white to-rose-50">
            <div class="mx-auto max-w-7xl px-6 py-10 sm:py-16 md:px-12 lg:px-16 lg:pt-24">
                <p class="mb-3 text-sm font-semibold uppercase tracking-[.16em] text-sigap">Panduan Pengguna</p>
                <h1 class="text-3xl font-bold leading-tight tracking-tight sm:text-5xl">Pusat Bantuan</h1>
                <p class="mt-4 max-w-3xl text-sm leading-7 text-gray-700 sm:text-lg">Temukan panduan penggunaan SIGAP BENCANA dan jawaban atas pertanyaan yang sering diajukan.</p>
            </div>
        </section>

        @php
            $categories = [
                'umum' => 'Pertanyaan Umum',
                'peta' => 'Peta Risiko',
                'laporan' => 'Laporan Bencana',
                'sos' => 'SOS dan Keadaan Darurat',
                'kontak' => 'Kontak Darurat',
                'evakuasi' => 'Tempat Evakuasi',
                'akun' => 'Akun dan Privasi',
            ];
            $faqs = [
                ['category' => 'umum', 'question' => 'Apa itu SIGAP BENCANA?', 'answer' => 'SIGAP BENCANA adalah platform informasi dan kesiapsiagaan kebencanaan yang menyajikan peringatan dini BMKG dan BNPB, peta risiko IRBI, lokasi tempat evakuasi, berita dan edukasi, kontak darurat, serta layanan pelaporan kejadian dan SOS.'],
                ['category' => 'umum', 'question' => 'Apakah saya harus login untuk membaca informasi di SIGAP BENCANA?', 'answer' => 'Tidak. Pengunjung tanpa login (Guest) dapat mengakses Peringatan Bencana, Peta Risiko, Tempat Evakuasi, Berita & Edukasi, Kontak Darurat, Tentang, dan Pusat Bantuan. Login hanya diperlukan untuk Beranda personal, Lapor Kejadian, SOS, Riwayat Laporan Saya, Notifikasi, Profil, dan Dashboard Operasional.'],
                ['category' => 'umum', 'question' => 'Bagaimana cara membuat akun?', 'answer' => 'Pilih tombol Daftar Akun pada halaman utama atau menu samping, lalu isi nama, email, nomor telepon (opsional), kata sandi beserta konfirmasinya, dan setujui ketentuan yang ditampilkan. Setelah berhasil, Anda dapat langsung masuk menggunakan akun tersebut.'],
                ['category' => 'umum', 'question' => 'Bagaimana cara masuk ke akun?', 'answer' => 'Pilih tombol Masuk pada halaman utama atau menu samping, lalu masukkan email atau nomor telepon beserta kata sandi Anda pada formulir login.'],
                ['category' => 'umum', 'question' => 'Apakah informasi pada platform selalu real-time?', 'answer' => 'Peringatan dini cuaca dan gempa dari BMKG serta berita dari BNPB diperbarui secara berkala melalui sinkronisasi otomatis. Jika sumber resmi sedang mengalami gangguan, sistem menampilkan salinan cache terakhir lengkap dengan waktu pembaruannya. Untuk keputusan darurat, tetap ikuti arahan resmi instansi berwenang.'],
                ['category' => 'peta', 'question' => 'Bagaimana cara menggunakan Peta Risiko?', 'answer' => 'Buka menu Peta Risiko lalu pilih salah satu dari tiga tab: IRBI Kabupaten/Kota (dengan filter tahun dan jenis bencana), Kajian Bahaya & Kerentanan (layer InaRISK BNPB), atau Peta Terpadu. Anda juga dapat menekan Gunakan lokasi saya untuk melihat analisis risiko di posisi saat ini tanpa menyimpan koordinat.'],
                ['category' => 'peta', 'question' => 'Apakah peta risiko dapat dijadikan satu-satunya acuan evakuasi?', 'answer' => 'Tidak. Peta risiko IRBI dan layer InaRISK berfungsi untuk membantu memahami potensi bahaya dan kerentanan wilayah, bukan pengganti instruksi evakuasi resmi. Selalu utamakan arahan petugas dan pemerintah setempat saat bencana terjadi.'],
                ['category' => 'peta', 'question' => 'Mengapa informasi atau legenda peta tertentu mungkin tidak tersedia?', 'answer' => 'Ketersediaan layer dan legenda bergantung pada data yang diterbitkan oleh server GIS InaRISK BNPB untuk jenis bahaya dan tahun terpilih. Jika server sumber tidak merespons, aplikasi menampilkan keterangan status secara transparan dan tidak menampilkan data yang belum terverifikasi.'],
                ['category' => 'laporan', 'question' => 'Bagaimana cara membuat laporan bencana?', 'answer' => 'Masuk ke akun, buka Lapor Kejadian, pilih jenis bencana, isi judul, alamat, dan titik koordinat (dapat dipilih pada peta atau dari lokasi Anda), jelaskan kronologi dan waktu kejadian, lalu kirim formulir. Unggahan foto JPG atau PNG bersifat opsional.'],
                ['category' => 'laporan', 'question' => 'Apakah semua laporan langsung diverifikasi petugas?', 'answer' => 'Tidak. Status awal laporan adalah menunggu verifikasi. Admin meninjau dan memverifikasi laporan melalui Dashboard Operasional, lalu dapat menugaskan petugas lapangan untuk memperbarui progres penanganan. Status terbaru dapat dipantau di Riwayat Laporan Saya atau Notifikasi.'],
                ['category' => 'laporan', 'question' => 'Di mana saya dapat melihat laporan yang sudah dibuat?', 'answer' => 'Masuk ke akun, lalu buka menu Riwayat Laporan Saya. Halaman tersebut menampilkan seluruh laporan kejadian yang dikirim dari akun Anda beserta status verifikasi dan penanganannya.'],
                ['category' => 'sos', 'question' => 'Apa fungsi tombol SOS?', 'answer' => 'Tombol SOS menjalankan alur pencatatan permintaan bantuan darurat lengkap dengan jenis keadaan darurat dan titik lokasi Anda. Permintaan yang terkirim akan tampil pada Dashboard Operasional admin agar dapat ditindaklanjuti dan ditugaskan ke petugas lapangan.'],
                ['category' => 'sos', 'question' => 'Apakah mengirim SOS menjamin petugas akan langsung tiba di lokasi?', 'answer' => 'Tidak. Pengiriman SOS mencatat permintaan bantuan di aplikasi dan menampilkan status penanganannya, tetapi bukan pengganti panggilan darurat resmi. Dalam kondisi mengancam jiwa, segera hubungi layanan darurat resmi (seperti 112, 119, Basarnas 115, atau Damkar 113).'],
                ['category' => 'sos', 'question' => 'Bagaimana cara melihat riwayat SOS?', 'answer' => 'Masuk ke akun, buka Riwayat Laporan Saya, lalu pilih tab Riwayat SOS. Anda dapat melihat daftar permintaan bantuan darurat yang tercatat beserta status terkininya.'],
                ['category' => 'sos', 'question' => 'Apa yang harus dilakukan ketika terjadi keadaan darurat nyata?', 'answer' => 'Segera amankan diri ke tempat yang lebih aman, ikuti instruksi petugas di lapangan, dan hubungi nomor darurat resmi yang berlaku di wilayah Anda. Jangan menunda mencari pertolongan nyata hanya untuk mengisi formulir di aplikasi.'],
                ['category' => 'kontak', 'question' => 'Di mana saya dapat menemukan nomor darurat?', 'answer' => 'Buka halaman Kontak Darurat langsung dari menu samping (tersedia baik tanpa login maupun setelah masuk) untuk melihat daftar nomor telepon layanan darurat dan tautan resmi instansi terkait.'],
                ['category' => 'kontak', 'question' => 'Apakah nomor dan ketersediaan layanan berlaku di semua wilayah?', 'answer' => 'Tidak selalu. Sebagian layanan bersifat nasional dan sebagian lainnya bergantung pada wilayah serta kondisi jaringan lokal. Periksa keterangan cakupan pada setiap kontak sebelum menghubungi.'],
                ['category' => 'evakuasi', 'question' => 'Bagaimana cara melihat lokasi evakuasi?', 'answer' => 'Buka menu Tempat Evakuasi (dapat diakses tanpa login) untuk melihat peta interaktif, daftar lokasi evakuasi, filter pencarian, status operasional, serta detail informasi masing-masing titik evakuasi.'],
                ['category' => 'evakuasi', 'question' => 'Apakah semua lokasi yang ditampilkan sudah diverifikasi?', 'answer' => 'Setiap titik evakuasi menampilkan sumber data dan status verifikasinya. Kandidat lokasi dari dokumen perencanaan atau sumber eksternal melalui proses peninjauan dan verifikasi koordinat oleh admin di Dashboard Operasional sebelum ditetapkan sebagai lokasi terverifikasi.'],
                ['category' => 'evakuasi', 'question' => 'Apa yang harus dilakukan jika informasi lokasi berbeda dengan kondisi di lapangan?', 'answer' => 'Utamakan keselamatan dan ikuti arahan petugas atau aparat pemerintah setempat. Jangan mengandalkan koordinat yang belum terverifikasi sebagai satu-satunya panduan menuju tempat evakuasi.'],
                ['category' => 'akun', 'question' => 'Mengapa beberapa fitur meminta saya login?', 'answer' => 'Informasi publik bebas diakses tanpa akun, sedangkan fitur personal dan operasional seperti Beranda, Lapor Kejadian, SOS, Riwayat Laporan Saya, Notifikasi, Profil, dan Dashboard Operasional memerlukan login agar data serta aktivitas tercatat pada pemilik akun yang tepat.'],
                ['category' => 'akun', 'question' => 'Bagaimana cara melihat riwayat aktivitas dan notifikasi saya?', 'answer' => 'Masuk ke akun, lalu buka Riwayat Laporan Saya untuk memantau laporan kejadian dan SOS. Untuk pembaruan status terbaru dan peringatan penting, buka halaman Notifikasi atau tekan ikon lonceng di pojok kanan atas.'],
                ['category' => 'akun', 'question' => 'Apa yang harus dilakukan jika mengalami masalah saat menggunakan aplikasi?', 'answer' => 'Periksa koneksi internet, muat ulang halaman, dan pastikan izin lokasi browser aktif bila menggunakan fitur deteksi wilayah. Anda juga dapat beralih antara mode terang dan mode gelap melalui tombol ikon bulan/matahari di pojok kanan atas untuk kenyamanan membaca.'],
            ];
        @endphp

        <section class="mx-auto grid max-w-7xl items-start gap-4 px-6 py-8 sm:py-10 md:px-12 lg:grid-cols-3 lg:px-16" aria-label="Pertanyaan dan informasi bantuan">
            <div class="help-card rounded-2xl border border-transparent bg-white p-5 shadow-sm sm:p-8 lg:col-span-2">
                <div class="mb-6">
                    <h2 id="faq-heading" class="text-xl font-bold sm:text-2xl">Pertanyaan yang sering diajukan</h2>
                    <p class="help-muted mt-2 text-sm text-gray-600">Pilih kategori atau cari kata di pertanyaan dan jawaban.</p>
                </div>

                <div class="mb-6 grid gap-3 sm:grid-cols-[minmax(0,1fr)_240px]">
                    <label class="sr-only" for="faq-search">Cari pertanyaan</label>
                    <div class="help-input-wrap flex min-h-12 items-center gap-3 rounded-lg border border-gray-300 px-4 focus-within:border-sigap focus-within:ring-2 focus-within:ring-rose-100">
                        <i class="help-muted fa-solid fa-magnifying-glass text-gray-500" aria-hidden="true"></i>
                        <input id="faq-search" type="search" autocomplete="off" placeholder="Cari pertanyaan atau kata kunci" class="min-w-0 flex-1 bg-transparent text-sm outline-none">
                    </div>
                    <label class="sr-only" for="faq-category">Pilih kategori FAQ</label>
                    <select id="faq-category" class="help-select min-h-12 rounded-lg border border-gray-300 bg-white px-3 text-sm focus:border-sigap focus:outline-none focus:ring-2 focus:ring-rose-100">
                        <option value="all">Semua kategori</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <p id="faq-result-status" class="help-muted mb-3 text-sm text-gray-600" role="status" aria-live="polite">{{ count($faqs) }} pertanyaan tersedia.</p>
                <div id="faq-empty" class="help-empty help-muted mb-4 hidden rounded-lg border border-dashed border-rose-200 bg-[#fffafa] px-4 py-8 text-center text-sm text-gray-600" role="status">Tidak ada pertanyaan yang cocok. Coba kata kunci atau kategori lain.</div>

                <div id="faq-list" class="space-y-3">
                    @foreach ($faqs as $faq)
                        @php($searchText = mb_strtolower($faq['question'].' '.$faq['answer']))
                        <details class="faq-item group rounded-lg border border-rose-100 bg-[#fffafa] px-4 sm:px-5" data-category="{{ $faq['category'] }}" data-search="{{ $searchText }}">
                            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 py-4 font-medium focus-visible:rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap [&::-webkit-details-marker]:hidden">
                                <span class="flex items-start gap-3"><span class="help-icon-badge mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#ffeced] text-xs font-semibold text-sigap">{{ $loop->iteration }}</span><span>{{ $faq['question'] }}</span></span>
                                <i class="faq-chevron help-accent-text fa-solid fa-chevron-down shrink-0 text-sm text-sigap" aria-hidden="true"></i>
                            </summary>
                            <div class="help-faq-body border-t border-rose-100 pb-4 pt-3 pl-9 text-sm leading-7 text-gray-700">{{ $faq['answer'] }}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        <aside class="space-y-4 lg:col-span-1" aria-label="Informasi tambahan">

            <div class="help-card rounded-xl border border-rose-100 bg-white p-5 shadow-sm sm:p-7">
                <div class="flex items-start gap-4">
                    <span class="help-icon-badge flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[#ffeced] text-lg text-sigap"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="font-semibold">Dalam keadaan darurat</h2>
                        <p class="help-muted mt-2 text-sm leading-6 text-gray-600">Utamakan keselamatan dan hubungi layanan darurat resmi yang berlaku di lokasi Anda. Jangan menunda menghubungi bantuan nyata untuk mengisi aplikasi. Nomor dan cakupan layanan dapat berbeda menurut wilayah.</p>
                    </div>
                </div>
                @if (! auth()->check() || auth()->user()->role === 'masyarakat')
                    <a wire:navigate href="{{ route('emergency-contacts.index') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-md bg-sigap px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap focus-visible:ring-offset-2">Buka Kontak Darurat</a>
                @endif
            </div>
            <div class="help-card rounded-xl border border-rose-100 bg-white p-5 shadow-sm sm:p-7">
                <h2 class="font-semibold">Masih ingin mengenal aplikasi?</h2>
                <p class="help-muted mt-2 text-sm leading-6 text-gray-600">Baca penjelasan fitur, tujuan, dan batasan informasi SIGAP BENCANA sebelum menggunakan aplikasi.</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a wire:navigate href="{{ route('about.index') }}" class="help-outline-btn inline-flex min-h-11 items-center justify-center rounded-md border border-sigap px-5 py-2.5 text-sm font-semibold text-sigap transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap">Tentang SIGAP BENCANA</a>
                    @guest
                        <a wire:navigate href="{{ route('register') }}" class="help-ghost-btn inline-flex min-h-11 items-center justify-center rounded-md px-4 py-2.5 text-sm font-semibold text-gray-800 transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap">Daftar Akun</a>
                    @endguest
                </div>
            </div>
        </aside>
    </section>

    </main>
<footer class="help-footer help-muted border-t border-rose-100 bg-white px-6 py-5 text-center text-xs text-gray-600 sm:text-sm">SIGAP BENCANA &copy; 2026 — Siaga, Tanggap, Selamat.</footer>
            </div>
        </div>

    <script>
        function toggleMenu() {
            document.getElementById('sidebar')?.classList.toggle('open');
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.getElementById('sidebar')?.classList.remove('open');
            }
        });

        (() => {
            const search = document.getElementById('faq-search');
            const category = document.getElementById('faq-category');
            const items = Array.from(document.querySelectorAll('.faq-item'));
            const emptyState = document.getElementById('faq-empty');
            const resultStatus = document.getElementById('faq-result-status');
            if (!search || !category || !emptyState || !resultStatus) return;

            const filterFaqs = () => {
                const query = search.value.trim().toLocaleLowerCase('id-ID');
                const selectedCategory = category.value;
                let shown = 0;

                items.forEach((item) => {
                    const categoryMatches = selectedCategory === 'all' || item.dataset.category === selectedCategory;
                    const textMatches = query === '' || (item.dataset.search || '').includes(query);
                    const visible = categoryMatches && textMatches;
                    item.hidden = !visible;
                    if (visible) shown += 1;
                });

                emptyState.classList.toggle('hidden', shown > 0);
                resultStatus.textContent = shown === 0
                    ? 'Tidak ada pertanyaan yang cocok.'
                    : `${shown} dari ${items.length} pertanyaan ditampilkan.`;
            };

            search.addEventListener('input', filterFaqs);
            category.addEventListener('change', filterFaqs);
        })();
    </script>
</body>
</html>
