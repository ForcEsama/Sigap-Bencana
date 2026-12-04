<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - SIGAP BENCANA</title>

    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        :root { --color-sigap: #D50032; --color-blush: #FFECEE; --color-ink: #1F2937; }
        body { font-family: Poppins, sans-serif; }
        ::selection { background: #D50032; color: #fff; }
        .hero-photo { clip-path: polygon(14% 0, 100% 0, 100% 100%, 0 100%); }
        .footer-wave { clip-path: polygon(0 22%, 100% 0, 100% 100%, 0 100%); }
        .home-map { min-height: 320px; }
        .leaflet-control-attribution { font-size: 12px !important; }
        .home-user-dot { width: 18px; height: 18px; border-radius: 50%; background: #1686e8; border: 3px solid #fff; box-shadow: 0 0 0 7px #1686e833; }
        .home-evacuation-pin { width: 24px; height: 24px; border: 2px solid #fff; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); background: #d50032; box-shadow: 0 1px 5px #0006; display: grid; place-items: center; }
        .home-evacuation-pin::after { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #fff; }
        :focus-visible { outline: 2px solid #D50032; outline-offset: 2px; }
    </style>
</head>

<body class="min-h-screen bg-white pt-16 font-poppins text-ink">
    <nav class="fixed inset-x-0 top-0 z-[1100] flex min-h-16 items-center justify-between gap-2 bg-white px-4 py-3 shadow-sm sm:gap-4 sm:px-8" aria-label="Navigasi utama">
        <a data-navigate-ignore href="{{ route('home') }}" class="flex shrink-0 items-center">
            <img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" class="h-8 w-auto object-contain sm:h-10">
        </a>

        <div class="hidden items-center gap-1 text-sm lg:flex">
            <a data-navigate-ignore href="{{ route('home') }}" class="flex items-center gap-1.5 rounded-full bg-sigap px-4 py-2 font-medium text-white"><i class="fa-solid fa-house text-xs" aria-hidden="true"></i>Beranda</a>
            <a data-navigate-ignore href="{{ route('risk-map.index') }}" class="flex items-center gap-1.5 rounded-full px-4 py-2 text-gray-600 transition-colors hover:text-sigap"><i class="fa-solid fa-location-dot text-xs" aria-hidden="true"></i>Peta Risiko</a>
            <a wire:navigate href="{{ route('news-education.index') }}" class="flex items-center gap-1.5 rounded-full px-4 py-2 text-gray-600 transition-colors hover:text-sigap"><i class="fa-regular fa-newspaper text-xs" aria-hidden="true"></i>Berita &amp; Edukasi</a>
            <details class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-full px-4 py-2 text-gray-600 hover:text-sigap">Menu <i class="fa-solid fa-chevron-down text-[10px]" aria-hidden="true"></i></summary>
                <div class="absolute right-0 top-full z-40 mt-2 w-56 rounded-xl border border-gray-100 bg-white py-2 shadow-lg">
                    <a wire:navigate href="{{ route('disaster-alerts.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Peringatan Bencana</a>
                    <a wire:navigate href="{{ route('news-education.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Berita &amp; Edukasi</a>
                    <a wire:navigate href="{{ route('reports.create') }}" class="block px-4 py-2 text-sm hover:bg-blush">Lapor Kejadian</a>
                    <a wire:navigate href="{{ route('sos.create') }}" class="block px-4 py-2 text-sm hover:bg-blush">SOS</a>
                    <a wire:navigate href="{{ route('reports.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Riwayat Laporan Saya</a>
                    <a wire:navigate href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm hover:bg-blush">Profil</a>
                    <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Tempat Evakuasi</a>
                    <a wire:navigate href="{{ route('emergency-contacts.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Kontak Darurat</a>
                    <a wire:navigate href="{{ route('notifications.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Notifikasi</a>
                </div>
            </details>
        </div>

        <div class="flex items-center gap-2 text-sm sm:gap-3">
            @auth
                <span class="hidden sm:inline-flex"><x-notification-bell /></span>
                <div class="hidden items-center gap-2 sm:flex">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-700 text-xs font-medium text-white" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="hidden max-w-32 truncate font-medium text-gray-700 xl:inline">{{ auth()->user()->name }}</span>
                    <i class="fa-solid fa-chevron-down hidden text-[10px] text-gray-400 xl:inline" aria-hidden="true"></i>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-rose-200 px-4 text-sm font-medium text-sigap transition-colors hover:bg-blush">Keluar</button>
                </form>
            @else
                <a wire:navigate href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-medium text-sigap hover:underline">Masuk</a>
                <a wire:navigate href="{{ route('register') }}" class="inline-flex min-h-11 items-center rounded-full bg-sigap px-4 text-sm font-medium text-white">Daftar</a>
            @endauth
            <details class="relative lg:hidden">
                <summary class="flex min-h-11 min-w-11 cursor-pointer list-none items-center justify-center gap-1 rounded-lg px-2 text-gray-600"><i class="fa-solid fa-bars" aria-hidden="true"></i></summary>
                <div class="absolute right-0 top-full z-40 mt-2 w-52 rounded-xl border border-gray-100 bg-white py-2 shadow-lg">
                    <a data-navigate-ignore href="{{ route('home') }}" class="block px-4 py-2 text-sm hover:bg-blush">Beranda</a>
                    <a data-navigate-ignore href="{{ route('risk-map.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Peta Risiko</a>
                    <a wire:navigate href="{{ route('news-education.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Berita &amp; Edukasi</a>
                    <a wire:navigate href="{{ route('disaster-alerts.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Peringatan Bencana</a>
                    <a wire:navigate href="{{ route('reports.create') }}" class="block px-4 py-2 text-sm hover:bg-blush">Lapor Kejadian</a>
                    <a wire:navigate href="{{ route('reports.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Riwayat Laporan Saya</a>
                    <a wire:navigate href="{{ route('sos.create') }}" class="block px-4 py-2 text-sm hover:bg-blush">SOS</a>
                    <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Tempat Evakuasi</a>
                    <a wire:navigate href="{{ route('emergency-contacts.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Kontak Darurat</a>
                    <a wire:navigate href="{{ route('notifications.index') }}" class="block px-4 py-2 text-sm hover:bg-blush">Notifikasi</a>
                    <a wire:navigate href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm hover:bg-blush">Profil</a>
                </div>
            </details>
        </div>
    </nav>

    @auth
        @if (in_array(auth()->user()->role, ['admin', 'petugas_lapangan'], true))
            @php($isAdmin = auth()->user()->role === 'admin')
            <section class="mx-auto mt-4 flex max-w-7xl flex-col gap-3 rounded-xl border border-rose-100 bg-white px-5 py-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-8" aria-label="Pintasan dashboard operasional">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blush text-base text-sigap"><i class="fa-solid {{ $isAdmin ? 'fa-user-shield' : 'fa-clipboard-check' }}" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="font-semibold">{{ $isAdmin ? 'Dashboard Admin' : 'Dashboard Petugas' }}</h2>
                        <p class="mt-0.5 text-sm text-gray-600">{{ $isAdmin ? 'Kelola laporan kejadian dan permintaan bantuan.' : 'Lihat tugas lapangan yang ditugaskan kepada Anda.' }}</p>
                    </div>
                </div>
                <a wire:navigate href="{{ route('operational.dashboard') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-sigap px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-red-800">Buka Dashboard <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i></a>
            </section>
        @endif
    @endauth

    <section class="relative overflow-hidden bg-white">
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <svg class="hero-contours absolute inset-0 h-full w-full" viewBox="0 0 800 600" preserveAspectRatio="xMidYMid slice" fill="none">
                <g stroke="#D50032" stroke-opacity="0.10" stroke-width="1.2">
                    <path d="M250 300 C250 235 300 190 365 190 C430 190 480 235 480 300 C480 365 430 410 365 410 C300 410 250 365 250 300 Z"/>
                    <path d="M190 300 C190 195 265 120 365 120 C465 120 545 195 545 300 C545 405 465 480 365 480 C265 480 190 405 190 300 Z"/>
                    <path d="M130 300 C130 150 235 50 365 50 C495 50 605 150 605 300 C605 450 495 550 365 550 C235 550 130 450 130 300 Z"/>
                </g>
                <g stroke="#1F2937" stroke-opacity="0.05" stroke-width="1">
                    <path d="M70 300 C70 105 210 -10 365 -10 C520 -10 665 105 665 300 C665 495 520 610 365 610 C210 610 70 495 70 300 Z"/>
                    <path d="M10 300 C10 60 180 -70 365 -70 C550 -70 725 60 725 300 C725 540 550 670 365 670 C180 670 10 540 10 300 Z"/>
                </g>
            </svg>
            <span class="home-evacuation-pin absolute left-[28%] top-[16%] hidden md:block"></span>
        </div>
        <div class="hero-photo absolute inset-y-0 right-0 hidden w-[58%] md:block">
            <img src="{{ asset('images/home-hero1.png') }}" alt="Wilayah pemukiman yang terendam banjir" class="h-full w-full object-cover object-center">
            <span id="home-location-label" class="absolute bottom-8 right-8 inline-flex max-w-[80%] items-center gap-2 rounded-full bg-white/90 px-3 py-1.5 text-xs font-medium text-gray-800"><i class="fa-solid fa-location-dot text-sigap" aria-hidden="true"></i><span id="home-location-text"></span></span>
        </div>
        <div class="relative z-10 mx-auto max-w-7xl px-6 py-14 sm:px-8 md:py-20 lg:py-24">
            <div class="max-w-xl">
                <span style="--enter-delay: 0ms" class="sigap-enter inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-sigap shadow-md"><i class="fa-solid fa-shield-heart" aria-hidden="true"></i>Bersama kita lebih siap</span>
                <h1 style="--enter-delay: 20ms" class="sigap-enter mt-6 text-5xl font-semibold leading-[1.02] tracking-tight sm:text-6xl lg:text-7xl">Kenali risiko.<br><span class="text-sigap">Siapkan diri.</span></h1>
                <p style="--enter-delay: 40ms" class="sigap-enter mt-6 max-w-md text-sm leading-relaxed text-gray-700 sm:text-base">Dapatkan informasi bencana terkini di wilayah Anda dan tingkatkan kesiapsiagaan untuk melindungi diri serta keluarga.</p>
                <div style="--enter-delay: 60ms" class="sigap-enter mt-8 flex flex-wrap gap-3">
                    <a data-navigate-ignore href="{{ route('risk-map.index') }}" class="inline-flex min-h-12 items-center gap-2 rounded-full bg-sigap px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-red-800">Jelajahi Peta Risiko <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i></a>
                    <a wire:navigate href="{{ route('news-education.index') }}" class="inline-flex min-h-12 items-center gap-2 rounded-full border border-rose-300 px-5 py-3 text-sm font-medium text-sigap transition-colors hover:bg-white">Lihat Panduan Keselamatan <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>
        <div class="relative z-10 md:hidden">
            <img src="{{ asset('images/home-hero1.png') }}" alt="Wilayah pemukiman yang terendam banjir" class="h-56 w-full object-cover object-center">
        </div>
    </section>

    <section class="bg-blush py-12" aria-labelledby="access-heading">
        <div class="mx-auto max-w-7xl px-4 pb-8 sm:px-6">
            <section style="--enter-delay: 80ms" class="sigap-enter flex flex-wrap items-center gap-x-4 gap-y-3 rounded-r-xl border border-l-4 border-rose-100 border-l-sigap bg-white px-4 py-4 shadow-sm" aria-label="Peringatan dini">
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sigap text-white"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold text-sigap">Peringatan Dini</p>
                        <span id="home-warning-badge" style="display: none" class="rounded-full bg-sigap px-2.5 py-1 text-xs font-semibold text-white">Waspada</span>
                    </div>
                    <div id="home-warning-list" class="mt-2 space-y-1" aria-live="polite">
                        <p class="text-sm text-gray-700">Periksa wilayah Anda untuk melihat peringatan yang relevan.</p>
                    </div>
                    <a wire:navigate href="{{ route('disaster-alerts.index') }}" class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-gray-500 transition-colors hover:text-sigap">Lihat semua peringatan <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
                <button id="home-banner-locate" type="button" class="home-locate-trigger inline-flex min-h-9 shrink-0 items-center gap-2 rounded-lg bg-sigap px-4 text-xs font-medium text-white transition-colors hover:bg-red-800">Periksa wilayah saya</button>
            </section>
        </div>
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div style="--enter-delay: 120ms" class="sigap-enter mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <span class="block h-6 w-1 rounded-full bg-sigap"></span>
                <h2 id="access-heading" class="mt-2 text-2xl font-semibold">Akses Cepat</h2>
                <p class="mt-1 text-sm text-gray-500">Fitur utama untuk keselamatan Anda</p>
            </div>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a wire:navigate href="{{ route('disaster-alerts.index') }}" style="--enter-delay: 140ms" class="sigap-enter flex flex-col items-center rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm transition-colors hover:border-rose-300">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FFF1F2] text-2xl text-sigap"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                <h3 class="mt-4 font-semibold">Peringatan Bencana</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">Informasi dan peringatan terkini di wilayah Anda</p>
                <span class="mt-5 flex h-7 w-7 items-center justify-center rounded-full bg-sigap text-xs text-white"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
            </a>
            <a wire:navigate href="{{ route('reports.create') }}" style="--enter-delay: 160ms" class="sigap-enter flex flex-col items-center rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm transition-colors hover:border-rose-300">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FFF7E8] text-2xl text-sigap"><i class="fa-solid fa-house-medical" aria-hidden="true"></i></span>
                <h3 class="mt-4 font-semibold">Lapor Kejadian</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">Laporkan kejadian bencana di sekitar Anda</p>
                <span class="mt-5 flex h-7 w-7 items-center justify-center rounded-full bg-sigap text-xs text-white"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
            </a>
            <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" style="--enter-delay: 180ms" class="sigap-enter flex flex-col items-center rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm transition-colors hover:border-rose-300">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#EDF9F2] text-2xl text-sigap"><i class="fa-solid fa-tent" aria-hidden="true"></i></span>
                <h3 class="mt-4 font-semibold">Tempat Evakuasi</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">Temukan lokasi tempat evakuasi terdekat</p>
                <span class="mt-5 flex h-7 w-7 items-center justify-center rounded-full bg-sigap text-xs text-white"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
            </a>
            <a wire:navigate href="{{ route('emergency-contacts.index') }}" style="--enter-delay: 200ms" class="sigap-enter flex flex-col items-center rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm transition-colors hover:border-rose-300">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#F6F0FB] text-2xl text-sigap"><i class="fa-solid fa-phone" aria-hidden="true"></i></span>
                <h3 class="mt-4 font-semibold">Kontak Darurat</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">Hubungi nomor penting saat darurat</p>
                <span class="mt-5 flex h-7 w-7 items-center justify-center rounded-full bg-sigap text-xs text-white"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
            </a>
        </div>
        </div>
    </section>

    <section style="--enter-delay: 220ms" class="sigap-enter mx-auto max-w-7xl px-4 py-12 sm:px-6" aria-labelledby="monitor-heading">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <span class="block h-6 w-1 rounded-full bg-sigap"></span>
                <h2 id="monitor-heading" class="mt-2 text-2xl font-semibold">Pantauan Wilayah</h2>
                <p id="home-map-status" class="mt-1 text-sm font-medium text-gray-600" role="status" aria-live="polite">Memuat peta…</p>
            </div>
            <a data-navigate-ignore href="{{ route('risk-map.index') }}" class="inline-flex items-center gap-1.5 rounded-full border bg-sigap px-4 py-2 text-xs font-medium text-white hover:bg-white hover:text-sigap transition-colors">Lihat Peta Lengkap <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
        </div>
        <div class="relative overflow-hidden rounded-2xl bg-[#123A72] shadow-sm ring-1 ring-black/5">
            <div id="home-map" class="home-map relative w-full" role="application" aria-label="Peta sebaran risiko dan titik evakuasi">
                <div id="home-map-skeleton" class="absolute inset-0 z-[450] flex items-center justify-center bg-white/90 p-6">
                    <div class="w-full max-w-xs"><x-skeleton :rows="3" /></div>
                </div>
            </div>
            <div class="absolute left-4 top-16 z-[500] w-44 rounded-xl bg-white/95 p-4 text-xs shadow-lg sm:left-6 sm:w-52 sm:p-5">
                <p class="font-semibold">Indeks Risiko Bencana</p>
                <ul class="mt-3 space-y-2 text-gray-700">
                    <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-red-500"></span>Tinggi</li>
                    <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>Sedang</li>
                    <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Rendah</li>
                </ul>
                <button id="home-locate-button" type="button" class="home-locate-trigger mt-4 flex w-full items-center justify-center gap-2 rounded-lg bg-sigap px-3 py-2 text-xs font-medium text-white">Lokasi saya</button>
            </div>
        </div>
        <p class="mt-4 max-w-3xl text-base leading-relaxed text-gray-600">Pantau gambaran tingkat risiko bencana di berbagai wilayah Indonesia melalui peta interaktif SIGAP BENCANA. Kenali sebaran wilayah berisiko dan titik evakuasi sebagai langkah awal meningkatkan kesiapsiagaan.</p>
    </section>

    <section class="w-full bg-blush" aria-labelledby="news-heading">
        <div style="--enter-delay: 240ms" class="sigap-enter mx-auto max-w-7xl px-4 pt-8 pb-12 sm:px-6">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <span class="block h-6 w-1 rounded-full bg-sigap"></span>
                    <h2 id="news-heading" class="mt-2 text-2xl font-semibold">
                        Berita &amp; Edukasi
                    </h2>
                </div>

                <a wire:navigate href="{{ route('news-education.index') }}"
                class="inline-flex items-center gap-1.5 rounded-full border bg-white px-4 py-2 text-xs font-medium text-sigap hover:bg-sigap hover:text-white transition-colors">
                    Lihat Semua Berita
                    <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                @forelse ($articles as $item)
                    <a wire:navigate href="{{ route('news-education.show', [$item['source_type'], $item['id']]) }}"
                    style="--enter-delay: {{ 260 + ($loop->index * 20) }}ms"
                    class="sigap-enter overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm transition-colors hover:border-rose-200">

                        <div class="relative h-44 overflow-hidden bg-gray-100">
                            @if ($item['image_url'])
                                <img src="{{ $item['image_url'] }}"
                                    alt="{{ $item['title'] }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover">
                            @endif

                            <span class="absolute bottom-3 left-3 rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-sigap">
                                {{ $item['category'] }}
                            </span>
                        </div>

                        <div class="p-4">
                            <h3 class="min-h-12 text-sm font-semibold leading-snug">
                                {{ $item['title'] }}
                            </h3>

                            <p class="mt-3 flex items-center gap-2 text-xs text-gray-500">
                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                {{ \Carbon\Carbon::parse($item['published_at'])->locale('id')->translatedFormat('d F Y') }}
                            </p>
                        </div>
                    </a>
                @empty
                    <div class="rounded-xl border border-dashed border-gray-300 bg-white p-6 md:col-span-3">
                        <p class="font-semibold">Belum ada berita atau panduan yang diterbitkan</p>
                        <p class="mt-1 text-sm text-gray-600">
                            Artikel akan muncul di sini setelah diterbitkan.
                        </p>
                        <a wire:navigate href="{{ route('news-education.index') }}"
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-sigap hover:underline">
                            Lihat Berita &amp; Edukasi
                            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                        </a>
                    </div>
                @endforelse
            </div>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-gray-700">Dapatkan informasi terkini seputar kejadian dan penanganan bencana, serta berbagai edukasi untuk meningkatkan pengetahuan dan kesiapsiagaan menghadapi situasi darurat. Tetap terinformasi agar lebih siap menghadapi berbagai kemungkinan bencana.</p>
        </div>
        
    </section>

    <section style="--enter-delay: 340ms" class="sigap-enter mx-auto max-w-7xl px-4 pt-12 pb-12 sm:px-6" aria-labelledby="sos-heading">
        <div class="flex flex-col gap-6 overflow-hidden rounded-2xl bg-[#B0001F] px-6 py-8 text-white sm:flex-row sm:items-center sm:justify-between sm:px-10">
            <div class="flex items-center gap-5">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-white/15 text-3xl"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
                <div>
                    <h2 id="sos-heading" class="text-2xl font-semibold sm:text-3xl">Butuh bantuan mendesak?</h2>
                    <p class="mt-1 text-sm text-white/90">Tekan tombol SOS untuk meminta bantuan.</p>
                </div>
            </div>
            <a wire:navigate href="{{ route('sos.create') }}" class="inline-flex min-h-14 shrink-0 flex-col items-center justify-center rounded-full bg-white px-8 py-3 text-sigap shadow-lg">
                <span class="inline-flex items-center gap-2 text-base font-semibold"><i class="fa-solid fa-phone" aria-hidden="true"></i>SOS</span>
            </a>
        </div>
    </section>

    <footer class="relative  bg-[#232B3A] text-white">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-6 py-12 sm:px-8 md:grid-cols-3">
            <div>
                <img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" class="h-10 w-auto">
                <p class="mt-3 text-sm text-white/70">Siap. Tangguh. Selamat.</p>
            </div>
            <div>
                <h3 class="text-sm font-semibold">Tautan Cepat</h3>
                <ul class="mt-3 space-y-2 text-sm text-white/70">
                    <li><a wire:navigate href="{{ route('disaster-alerts.index') }}" class="hover:text-white">Peringatan Bencana</a></li>
                    <li><a wire:navigate href="{{ route('news-education.index') }}" class="hover:text-white">Berita &amp; Edukasi</a></li>
                    <li><a wire:navigate href="{{ route('reports.create') }}" class="hover:text-white">Lapor Kejadian</a></li>
                    <li><a wire:navigate href="{{ route('sos.create') }}" class="hover:text-white">SOS</a></li>
                    <li><a wire:navigate href="{{ route('reports.index') }}" class="hover:text-white">Riwayat Laporan Saya</a></li>
                    <li><a wire:navigate href="{{ route('profile.edit') }}" class="hover:text-white">Profil</a></li>
                    <li><a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="hover:text-white">Tempat Evakuasi</a></li>
                    <li><a wire:navigate href="{{ route('emergency-contacts.index') }}" class="hover:text-white">Kontak Darurat</a></li>
                    <li><a wire:navigate href="{{ route('notifications.index') }}" class="hover:text-white">Notifikasi</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-sm font-semibold">Informasi</h3>
                <ul class="mt-3 space-y-2 text-sm text-white/70">
                    <li><a data-navigate-ignore href="{{ route('home') }}" class="hover:text-white">Beranda</a></li>
                    <li><a data-navigate-ignore href="{{ route('risk-map.index') }}" class="hover:text-white">Peta Risiko</a></li>
                    <li><a wire:navigate href="{{ route('about.index') }}" class="hover:text-white">Tentang Kami</a></li>
                    <li><a wire:navigate href="{{ route('help.index') }}" class="hover:text-white">Pusat Bantuan</a></li>
                </ul>
                <p class="mt-6 text-xs text-white/50">© 2026 SIGAP Bencana. Bersama untuk Indonesia yang lebih aman.</p>
            </div>
        </div>
        <div class="footer-wave h-10 bg-sigap"></div>
        <div class="h-6 bg-red-500"></div>
    </footer>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(() => {
    const elements = [...document.querySelectorAll('.sigap-enter')];
    if (elements.length === 0) return;

    if (! ('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-visible'));
        return;
    }

    const syncVisibility = () => {
        elements.forEach((element) => {
            const rect = element.getBoundingClientRect();
            element.classList.toggle(
                'is-visible',
                rect.top < window.innerHeight * 0.95 && rect.bottom > 0,
            );
        });
    };

    syncVisibility();

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            entry.target.classList.toggle('is-visible', entry.isIntersecting);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });

    elements.forEach((element) => observer.observe(element));
    document.addEventListener('livewire:navigating', () => observer.disconnect(), { once: true });
})();

(() => {
    const mapElement = document.getElementById('home-map');
    const statusEl = document.getElementById('home-map-status');
    const mapSkeleton = document.getElementById('home-map-skeleton');
    const locateTriggers = document.querySelectorAll('.home-locate-trigger');
    const warningList = document.getElementById('home-warning-list');
    const warningBadge = document.getElementById('home-warning-badge');
    const locationText = document.getElementById('home-location-text');
    if (!mapElement || typeof L === 'undefined') {
        mapSkeleton?.remove();
        statusEl.textContent = 'Peta tidak dapat dimuat pada browser ini.';
        return;
    }

    const STORAGE_KEY = 'sigap.home.location';
    const DENIED_KEY = 'sigap.home.location.denied';
    let locationCheckActive = false;

    const urls = {
        irbi: @js(route('api.v1.map.irbi-districts.index')),
        evacuation: @js(route('api.v1.evacuation-posts.index')),
        analysis: @js(route('api.v1.location-analysis')),
        warnings: @js(route('api.v1.mobile.warnings.index')),
    };
    const map = L.map(mapElement, { scrollWheelZoom: false, preferCanvas: true }).setView([-2, 118], 4);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a wire:navigate href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);
    L.control.scale({ imperial: false }).addTo(map);

    let userMarker = null;

    function setStatus(message, isError = false) {
        statusEl.textContent = message;
        statusEl.className = isError
            ? 'mt-1 text-sm font-medium text-rose-700'
            : 'mt-1 text-sm font-medium text-gray-600';
    }

    async function fetchJson(url) {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.json();
    }

    function riskColor(properties) {
        const scores = properties.irbi_2025?.scores || properties.irbi_2024?.scores || {};
        const entry = scores.multi_bahaya || Object.values(scores)[0] || {};
        const riskClass = String(entry.risk_class || '').toLowerCase();
        if (riskClass.includes('tinggi') || riskClass.includes('high')) return '#ef4444';
        if (riskClass.includes('sedang') || riskClass.includes('medium')) return '#fbbf24';
        if (riskClass.includes('rendah') || riskClass.includes('low')) return '#10b981';
        return '#cbd5e1';
    }

    async function loadIrbi() {
        const payload = await fetchJson(urls.irbi + '?year=2025');
        L.geoJSON(payload, {
            style: (feature) => ({
                color: '#ffffff', weight: 1,
                fillColor: riskColor(feature.properties || {}), fillOpacity: 0.65,
            }),
            onEachFeature: (feature, layer) => {
                const props = feature.properties || {};
                layer.bindPopup('<strong>' + (props.district_name || 'Wilayah') + '</strong>' + (props.province_name ? '<br>' + props.province_name : ''));
            },
        }).addTo(map);
        return payload.features?.length || 0;
    }

    async function loadEvacuation() {
        const payload = await fetchJson(urls.evacuation);
        let count = 0;
        (payload.data || []).forEach((post) => {
            const latitude = Number(post.latitude);
            const longitude = Number(post.longitude);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
            L.marker([latitude, longitude], {
                icon: L.divIcon({
                    className: '',
                    html: '<div class="home-evacuation-pin" role="img" aria-label="Lokasi evakuasi"></div>',
                    iconSize: [26, 32],
                    iconAnchor: [13, 30],
                    popupAnchor: [0, -28],
                }),
            }).bindPopup(post.name || 'Titik evakuasi').addTo(map);
            count += 1;
        });
        return count;
    }

    function severityLabel(value) {
        const key = String(value || '').toLowerCase();
        if (key === 'extreme') return 'Awas';
        if (key === 'high' || key === 'severe') return 'Siaga';
        return 'Waspada';
    }

    function severityRank(value) {
        const key = String(value || '').toLowerCase();
        if (key === 'extreme') return 3;
        if (key === 'high' || key === 'severe') return 2;
        return 1;
    }

    function setWarningMessages(messages) {
        warningList.replaceChildren();
        messages.slice(0, 3).forEach((message) => {
            const row = document.createElement('p');
            row.className = 'flex items-start gap-2 text-sm text-gray-700';
            const dot = document.createElement('span');
            dot.className = 'mt-1.5 h-2 w-2 shrink-0 rounded-full bg-sigap';
            dot.setAttribute('aria-hidden', 'true');
            const text = document.createElement('span');
            text.textContent = message;
            row.append(dot, text);
            warningList.appendChild(row);
        });
    }

    async function applyLocationAnalysis(data) {
        const area = data.administrative_area || {};
        const district = area.district?.name || '';
        const province = area.province?.name || '';
        if (district || province) {
            locationText.textContent = [district, province].filter(Boolean).join(', ');
        }

        const terms = [district, province]
            .filter(Boolean)
            .map((value) => String(value).toLowerCase());
        let items = [];
        let warningFeedAvailable = false;
        try {
            const response = await fetch(urls.warnings, { headers: { Accept: 'application/json' } });
            if (response.ok) {
                warningFeedAvailable = true;
                const payload = await response.json();
                const all = Array.isArray(payload.data) ? payload.data : [];
                items = all.filter((item) => {
                    if (item.kind !== 'warning') return false;
                    const text = String(item.affected_area || '').toLowerCase();
                    return terms.some((term) => term && text.includes(term));
                });
            }
        } catch (error) {
            // Banner uses the feed-error message when the feed cannot be read.
        }

        if (terms.length === 0) {
            setWarningMessages(['Wilayah lokasi belum ditemukan; peringatan tidak dapat dicocokkan.']);
            warningBadge.style.display = 'none';
            return;
        }

        if (! warningFeedAvailable) {
            setWarningMessages(['Peringatan belum dapat diperiksa. Coba lagi nanti.']);
            warningBadge.style.display = 'none';
            return;
        }

        if (items.length > 0) {
            setWarningMessages(items.map((item) => item.title + ' · ' + (item.source || 'Peringatan aktif')));
            const highest = items.reduce((best, item) => (
                severityRank(item.severity) > severityRank(best.severity) ? item : best
            ), items[0]);
            warningBadge.textContent = severityLabel(highest.severity);
            warningBadge.style.display = '';
            return;
        }

        setWarningMessages(['Tidak ada peringatan aktif di ' + (district || province) + '.']);
        warningBadge.style.display = 'none';
    }

    async function analyzePosition(latitude, longitude) {
        locationCheckActive = true;
        setStatus('Mencari wilayah dan peringatan sekitar…');
        try {
            const response = await fetch(urls.analysis, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ latitude, longitude, year: 2025 }),
            });
            if (! response.ok) throw new Error('HTTP ' + response.status);
            const payload = await response.json();
            await applyLocationAnalysis(payload.data || {});
            setStatus('Wilayah dan peringatan sekitar berhasil diperiksa.');
        } catch (error) {
            setStatus('Analisis lokasi gagal. Titik tetap ditampilkan pada peta.', true);
        } finally {
            locationCheckActive = false;
        }
    }

    function showUserLocation(latitude, longitude, accuracy = 50) {
        const positionValue = [latitude, longitude];
        if (userMarker) map.removeLayer(userMarker);
        userMarker = L.marker(positionValue, {
            icon: L.divIcon({
                className: '',
                html: '<div class="home-user-dot" role="img" aria-label="Lokasi Anda"></div>',
                iconSize: [18, 18],
                iconAnchor: [9, 9],
            }),
        }).addTo(map).bindPopup('Lokasi Anda');
        L.circle(positionValue, {
            radius: accuracy || 50,
            color: '#1686e8', fillColor: '#1686e8', fillOpacity: 0.1, weight: 1,
        }).addTo(map);
        map.setView(positionValue, 10);
    }

    function detectLocation(auto = false) {
        if (! navigator.geolocation) {
            setStatus('Browser ini tidak mendukung deteksi lokasi.', true);
            return;
        }
        if (auto) {
            try {
                const deniedAt = Number(localStorage.getItem(DENIED_KEY) || 0);
                if (deniedAt && Date.now() - deniedAt < 86400000) {
                    setStatus('Izin lokasi ditolak. Gunakan tombol Periksa wilayah saya untuk mencoba lagi.', true);
                    return;
                }
            } catch (error) {
                // Storage unavailable, continue with browser prompt.
            }
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;
                const accuracy = position.coords.accuracy || 50;
                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify({
                        latitude, longitude, accuracy, captured_at: Date.now(),
                    }));
                    localStorage.removeItem(DENIED_KEY);
                } catch (error) {
                    // Location still works for this session without persistence.
                }
                showUserLocation(latitude, longitude, accuracy);
                analyzePosition(latitude, longitude);
            },
            (error) => {
                if (error.code === 1) {
                    try { localStorage.setItem(DENIED_KEY, String(Date.now())); } catch (ignored) {}
                }
                setStatus('Lokasi tidak dapat dideteksi. Periksa izin lokasi browser.', true);
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 },
        );
    }

    locateTriggers.forEach((button) => {
        button.addEventListener('click', () => detectLocation(false));
    });

    function restoreSavedLocation() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (! raw) return false;
            const saved = JSON.parse(raw);
            const latitude = Number(saved.latitude);
            const longitude = Number(saved.longitude);
            if (! Number.isFinite(latitude) || ! Number.isFinite(longitude)) return false;
            showUserLocation(latitude, longitude, saved.accuracy);
            analyzePosition(latitude, longitude);
            return true;
        } catch (error) {
            return false;
        }
    }

    if (! restoreSavedLocation()) detectLocation(true);

    Promise.allSettled([loadIrbi(), loadEvacuation()]).then((results) => {
        mapSkeleton?.remove();
        const districts = results[0].status === 'fulfilled' ? results[0].value : 0;
        const shelters = results[1].status === 'fulfilled' ? results[1].value : 0;
        if (! locationCheckActive) {
            setStatus(districts > 0
                ? districts + ' wilayah IRBI dan ' + shelters + ' titik evakuasi ditampilkan.'
                : 'Data peta belum dapat dimuat. Basemap tetap tersedia.', districts === 0);
        }
    });
})();
</script>
</body>
</html>
