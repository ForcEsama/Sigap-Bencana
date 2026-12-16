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
        .home-map { min-height: 320px; }
        .leaflet-control-attribution { font-size: 12px !important; }
        @media (pointer: coarse) {
            .leaflet-touch .leaflet-bar a { width: 44px; height: 44px; line-height: 44px; }
        }
        .home-user-dot { width: 18px; height: 18px; border-radius: 50%; background: #1686e8; border: 3px solid #fff; box-shadow: 0 0 0 7px #1686e833; }
        .home-evacuation-pin { width: 24px; height: 24px; border: 2px solid #fff; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); background: #d50032; box-shadow: 0 1px 5px #0006; display: grid; place-items: center; }
        .home-evacuation-pin::after { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #fff; }
        :focus-visible { outline: 2px solid #D50032; outline-offset: 2px; }
        .home-editorial-dark :focus-visible { outline-color: #ffffff; }
    </style>
</head>

<body class="min-h-screen bg-white pt-16 font-poppins text-ink">
    @if (session('post_login_welcome'))
        <x-post-login-transition :name="auth()->user()->name" />
    @endif

    <header>
    <nav class="fixed inset-x-0 top-0 z-[1100] flex min-h-16 items-center justify-between gap-2 border-b-2 border-sigap bg-white px-4 py-3 shadow-sm sm:gap-4 sm:px-8" aria-label="Navigasi utama">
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
            <x-theme-toggle />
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
    </header>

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

    <main id="konten">
    <section id="home-hero-section" class="home-hero-section sigap-graticule-canvas relative overflow-hidden bg-white" aria-labelledby="hero-heading">
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <svg class="hero-contours hero-contours-drift absolute inset-0 h-full w-full" viewBox="0 0 800 600" preserveAspectRatio="xMidYMid slice" fill="none">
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
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-14">
            <div class="grid gap-10 md:grid-cols-12 md:items-center lg:gap-12">
                <div class="flex flex-col justify-center md:col-span-6 lg:col-span-5">
                    <div>
                        <div class="relative pt-4 text-xs font-medium">
                            <span class="home-rule-draw absolute inset-x-0 top-0 block h-px bg-ink/15" aria-hidden="true"></span>
                            <div style="--reveal-delay: 40ms" class="home-fade-rise flex items-center gap-3">
                                <span class="tabular-nums text-sigap" aria-hidden="true">00</span>
                                <span class="text-gray-600">Kesiapsiagaan Bencana</span>
                                <span class="relative ml-auto inline-flex h-2 w-2 items-center justify-center" aria-hidden="true">
                                    <span class="hero-pin-beacon absolute inline-flex h-full w-full rounded-full bg-sigap"></span>
                                    <span class="relative inline-flex h-2 w-2 rounded-full bg-sigap"></span>
                                </span>
                            </div>
                        </div>
                        <h1 id="hero-heading" class="relative mt-6 text-4xl font-semibold leading-[1.04] tracking-tight sm:text-5xl lg:text-6xl">
                            <span class="invisible block select-none" aria-hidden="true">Kenali risiko.<br>Siapkan diri.</span>
                            <span class="sr-only">Kenali risiko. Siapkan diri.</span>
                            <span class="absolute inset-0 block" aria-hidden="true">
                                <span class="block"><span id="home-hero-type-line1">Kenali risiko.</span></span>
                                <span class="block text-sigap"><span id="home-hero-type-line2">Siapkan diri.</span><span id="home-hero-type-cursor" class="home-type-cursor"></span></span>
                            </span>
                        </h1>
                        <p style="--reveal-delay: 330ms" class="home-fade-rise mt-5 max-w-md text-sm leading-relaxed text-gray-700 sm:text-base">Dapatkan informasi bencana terkini di wilayah Anda dan tingkatkan kesiapsiagaan untuk melindungi diri serta keluarga.</p>

                        <div style="--reveal-delay: 430ms" class="home-fade-rise mt-7 flex flex-wrap items-center gap-x-6 gap-y-3">
                            <a data-navigate-ignore href="{{ route('risk-map.index') }}" class="inline-flex min-h-12 items-center justify-center bg-sigap px-6 py-3 text-sm font-medium text-white transition-colors hover:bg-red-800 active:bg-red-900">Jelajahi Peta Risiko</a>
                            <a wire:navigate href="{{ route('news-education.index') }}" class="inline-flex min-h-12 items-center gap-2 border-b border-sigap text-sm font-medium text-sigap transition-colors hover:border-ink hover:text-ink">Lihat Panduan Keselamatan <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                        </div>
                    </div>

                    <dl style="--reveal-delay: 520ms" class="home-fade-rise mt-10 grid grid-cols-3 border-t border-ink/15 pt-5 text-xs">
                        <div class="pr-3">
                            <dt class="tabular-nums font-semibold text-ink">BMKG · BNPB</dt>
                            <dd class="mt-1 leading-snug text-gray-600">Peringatan dini resmi</dd>
                        </div>
                        <div class="border-l border-ink/15 px-3">
                            <dt class="tabular-nums font-semibold text-ink">IRBI 2025</dt>
                            <dd class="mt-1 leading-snug text-gray-600">Peta indeks risiko</dd>
                        </div>
                        <div class="border-l border-ink/15 pl-3">
                            <dt>
                                <a wire:navigate href="{{ route('sos.create') }}" class="inline-flex items-center gap-1 font-semibold text-sigap hover:underline underline-offset-4">
                                    <span>SOS 112</span>
                                    <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i>
                                </a>
                            </dt>
                            <dd class="mt-1 leading-snug text-gray-600">Bantuan darurat</dd>
                        </div>
                    </dl>
                </div>

                <figure style="--enter-delay: 50ms" class="sigap-enter flex flex-col md:col-span-6 lg:col-span-7">
                    <div id="home-hero-stage"
                         role="region"
                         aria-roledescription="carousel"
                         aria-label="Galeri interaktif layanan SIGAP BENCANA"
                         class="home-morph-stage relative flex flex-1 flex-col items-center justify-center overflow-x-clip px-1 pb-6 pt-4 select-none sm:px-2">

                        {{-- Interactive Infinite Stage --}}
                        <div id="home-morph-interactive"
                             class="relative flex h-[496px] w-full cursor-grab items-center justify-center sm:h-[552px] lg:h-[600px]">

                            {{-- Infinite Scrolling Background Card Strip --}}
                            <div class="absolute inset-0 overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_12%,black_88%,transparent)]">
                                {{-- BG Slide 0: Peringatan Dini --}}
                                <button type="button" data-morph-bg="0" aria-label="Fokus ke Peringatan Dini"
                                        class="home-morph-bg-card absolute left-1/2 top-1/2 h-[346px] w-[178px] cursor-pointer overflow-hidden rounded-xl border border-black/15 bg-[#151821] text-left shadow-[0_18px_40px_-14px_rgba(0,0,0,0.34)] will-change-transform focus:outline-none sm:h-[388px] sm:w-[202px] lg:h-[424px] lg:w-[222px]">
                                    <img src="{{ asset('images/home-hero1.png') }}" alt="" draggable="false" class="h-full w-full object-cover grayscale contrast-125 opacity-60">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#111318] via-[#111318]/45 to-sigap/25"></div>
                                    <div class="absolute inset-x-3.5 bottom-4 text-white">
                                        <span class="block text-[10px] font-semibold tracking-wider text-[#FF6B85]">01 · BMKG</span>
                                        <span class="mt-0.5 block text-sm font-semibold leading-tight">Peringatan Dini</span>
                                    </div>
                                </button>

                                {{-- BG Slide 1: Peta Risiko IRBI --}}
                                <button type="button" data-morph-bg="1" aria-label="Fokus ke Peta Risiko IRBI"
                                        class="home-morph-bg-card absolute left-1/2 top-1/2 h-[346px] w-[178px] cursor-pointer overflow-hidden rounded-xl border border-black/15 bg-[#1a202c] text-left shadow-[0_18px_40px_-14px_rgba(0,0,0,0.34)] will-change-transform focus:outline-none sm:h-[388px] sm:w-[202px] lg:h-[424px] lg:w-[222px]">
                                    <svg class="h-full w-full" viewBox="0 0 180 310" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                        <rect width="180" height="310" fill="#1e2432"/>
                                        <g stroke="#ffffff" stroke-opacity="0.18" stroke-width="1">
                                            <path d="M10,16 L120,10 L166,70 L98,118 L24,96 Z" fill="#15803d" fill-opacity="0.72"/>
                                            <path d="M24,96 L98,118 L112,186 L18,198 Z" fill="#eab308" fill-opacity="0.76"/>
                                            <path d="M98,118 L166,70 L174,194 L112,186 Z" fill="#dc2626" fill-opacity="0.86"/>
                                            <path d="M18,198 L112,186 L160,292 L24,296 Z" fill="#f97316" fill-opacity="0.78"/>
                                        </g>
                                    </svg>
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#111318] via-transparent to-transparent"></div>
                                    <div class="absolute inset-x-3.5 bottom-4 text-white">
                                        <span class="block text-[10px] font-semibold tracking-wider text-amber-300">02 · IRBI 2025</span>
                                        <span class="mt-0.5 block text-sm font-semibold leading-tight">Peta Risiko</span>
                                    </div>
                                </button>

                                {{-- BG Slide 2: Darurat SOS 112 --}}
                                <button type="button" data-morph-bg="2" aria-label="Fokus ke Darurat SOS 112"
                                        class="home-morph-bg-card absolute left-1/2 top-1/2 h-[346px] w-[178px] cursor-pointer overflow-hidden rounded-xl border border-sigap/40 bg-sigap text-left shadow-[0_18px_40px_-14px_rgba(213,0,50,0.42)] will-change-transform focus:outline-none sm:h-[388px] sm:w-[202px] lg:h-[424px] lg:w-[222px]">
                                    <div class="absolute inset-0 bg-gradient-to-b from-black/10 via-transparent to-black/55"></div>
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="flex h-20 w-20 items-center justify-center rounded-full border-2 border-white/60 bg-white/15 text-lg font-bold tracking-wider text-white">112</span>
                                    </div>
                                    <div class="absolute inset-x-3.5 bottom-4 text-white">
                                        <span class="block text-[10px] font-semibold tracking-wider text-white/80">03 · DARURAT</span>
                                        <span class="mt-0.5 block text-sm font-semibold leading-tight">Sinyal SOS 112</span>
                                    </div>
                                </button>

                                {{-- BG Slide 3: Lapor Kejadian --}}
                                <button type="button" data-morph-bg="3" aria-label="Fokus ke Lapor Kejadian"
                                        class="home-morph-bg-card absolute left-1/2 top-1/2 h-[346px] w-[178px] cursor-pointer overflow-hidden rounded-xl border border-black/15 bg-[#151821] text-left shadow-[0_18px_40px_-14px_rgba(0,0,0,0.34)] will-change-transform focus:outline-none sm:h-[388px] sm:w-[202px] lg:h-[424px] lg:w-[222px]">
                                    <img src="{{ asset('images/home-hero.png') }}" alt="" draggable="false" class="h-full w-full object-cover object-right grayscale contrast-125 opacity-60">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#111318] via-[#111318]/45 to-amber-500/20"></div>
                                    <div class="absolute inset-x-3.5 bottom-4 text-white">
                                        <span class="block text-[10px] font-semibold tracking-wider text-amber-300">04 · GPS + FOTO</span>
                                        <span class="mt-0.5 block text-sm font-semibold leading-tight">Lapor Kejadian</span>
                                    </div>
                                </button>

                                {{-- BG Slide 4: Tempat Evakuasi --}}
                                <button type="button" data-morph-bg="4" aria-label="Fokus ke Tempat Evakuasi"
                                        class="home-morph-bg-card absolute left-1/2 top-1/2 h-[346px] w-[178px] cursor-pointer overflow-hidden rounded-xl border border-black/15 bg-[#11201c] text-left shadow-[0_18px_40px_-14px_rgba(0,0,0,0.34)] will-change-transform focus:outline-none sm:h-[388px] sm:w-[202px] lg:h-[424px] lg:w-[222px]">
                                    <svg class="h-full w-full" viewBox="0 0 180 310" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                        <rect width="180" height="310" fill="#131c1e"/>
                                        <path d="M32 230 C 62 180, 118 165, 138 92" stroke="#10B981" stroke-width="2.5" stroke-dasharray="5 5" fill="none"/>
                                        <circle cx="32" cy="230" r="6" fill="#3B82F6" stroke="#fff" stroke-width="2"/>
                                        <circle cx="138" cy="92" r="8" fill="#D50032" stroke="#fff" stroke-width="2"/>
                                    </svg>
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#111318] via-transparent to-transparent"></div>
                                    <div class="absolute inset-x-3.5 bottom-4 text-white">
                                        <span class="block text-[10px] font-semibold tracking-wider text-emerald-300">05 · RUTE AMAN</span>
                                        <span class="mt-0.5 block text-sm font-semibold leading-tight">Tempat Evakuasi</span>
                                    </div>
                                </button>
                            </div>

                            {{-- Static Centered iPhone Hardware Frame --}}
                            <div class="pointer-events-none relative z-20 aspect-[9/19.2] w-[218px] rounded-[40px] bg-[#161922] p-[8px] shadow-[0_18px_36px_-12px_rgba(0,0,0,0.40)] ring-1 ring-black/25 sm:w-[244px] sm:rounded-[44px] sm:p-[9px] lg:w-[266px] lg:rounded-[48px] lg:p-[10px]">
                                {{-- Side Hardware Buttons --}}
                                <span aria-hidden="true" class="absolute -left-[2.5px] top-[20%] h-7 w-[2.5px] rounded-l bg-[#272B38]"></span>
                                <span aria-hidden="true" class="absolute -left-[2.5px] top-[31%] h-10 w-[2.5px] rounded-l bg-[#272B38]"></span>
                                <span aria-hidden="true" class="absolute -right-[2.5px] top-[27%] h-12 w-[2.5px] rounded-r bg-[#272B38]"></span>

                                {{-- Static Screen Viewport (smoothly morphs centered slide) --}}
                                <div class="relative h-full w-full overflow-hidden rounded-[32px] bg-[#0F1117] sm:rounded-[35px] lg:rounded-[38px]">

                                    {{-- Screen 0: Peringatan Dini (Live-wired) --}}
                                    <div data-morph-screen="0" class="home-morph-screen absolute inset-0 flex flex-col justify-between overflow-hidden bg-[#141720] p-4 pt-12 text-white will-change-transform">
                                        <img src="{{ asset('images/home-hero1.png') }}" alt="" draggable="false" class="pointer-events-none absolute inset-0 h-full w-full object-cover grayscale contrast-125 opacity-35">
                                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#111318]/75 via-[#111318]/65 to-[#111318]/95"></div>

                                        <div class="relative z-10">
                                            <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold tracking-wider text-[#FF6B85]">
                                                <span class="h-1.5 w-1.5 rounded-full bg-[#FF5C7A]"></span>01 · PERINGATAN DINI
                                            </span>
                                            <p id="home-deck-area" class="mt-2.5 text-[11px] text-white/65">Wilayah belum diperiksa</p>
                                            <h3 id="home-hero-phone-warning" class="mt-1 line-clamp-3 text-base font-semibold leading-snug text-white">Pantau peringatan di wilayah Anda</h3>
                                        </div>

                                        <div class="relative z-10 space-y-2.5 pb-4">
                                            <span id="home-deck-status-badge" class="inline-flex items-center gap-1.5 border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-medium text-white/90">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                                <span>Menunggu Lokasi</span>
                                            </span>
                                            <a wire:navigate href="{{ route('disaster-alerts.index') }}"
                                               class="pointer-events-auto flex min-h-10 w-full items-center justify-between bg-sigap px-3 text-xs font-semibold text-white transition-colors hover:bg-red-800">
                                                <span>Buka Peringatan</span>
                                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>

                                    {{-- Screen 1: Peta Risiko IRBI --}}
                                    <div data-morph-screen="1" class="home-morph-screen absolute inset-0 flex flex-col justify-between overflow-hidden bg-[#1a202c] p-4 pt-12 text-white will-change-transform">
                                        <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 200 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                            <rect width="200" height="400" fill="#1b212e"/>
                                            <g stroke="#ffffff" stroke-opacity="0.18" stroke-width="1">
                                                <path d="M12,24 L132,18 L186,92 L108,148 L26,120 Z" fill="#15803d" fill-opacity="0.72"/>
                                                <path d="M26,120 L108,148 L124,234 L18,248 Z" fill="#eab308" fill-opacity="0.76"/>
                                                <path d="M108,148 L186,92 L194,244 L124,234 Z" fill="#dc2626" fill-opacity="0.88"/>
                                                <path d="M18,248 L124,234 L178,370 L24,376 Z" fill="#f97316" fill-opacity="0.8"/>
                                            </g>
                                            <circle cx="136" cy="186" r="8" fill="#D50032" stroke="#fff" stroke-width="2.5"/>
                                        </svg>
                                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#111318]/80 via-transparent to-[#111318]/95"></div>

                                        <div class="relative z-10">
                                            <span class="text-[10px] font-semibold tracking-wider text-amber-300">02 · PETA RISIKO</span>
                                            <h3 class="mt-1.5 text-base font-semibold leading-snug text-white">Indeks Risiko IRBI 2025</h3>
                                        </div>

                                        <div class="relative z-10 space-y-2.5 pb-4">
                                            <div class="flex items-center justify-between bg-[#111318]/85 px-2.5 py-1.5 text-[10px] text-white/80">
                                                <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>Tinggi</span>
                                                <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>Sedang</span>
                                                <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Rendah</span>
                                            </div>
                                            <a data-navigate-ignore href="{{ route('risk-map.index') }}"
                                               class="pointer-events-auto flex min-h-10 w-full items-center justify-between bg-white px-3 text-xs font-semibold text-ink transition-colors hover:bg-blush">
                                                <span>Jelajahi Peta</span>
                                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>

                                    {{-- Screen 2: Darurat SOS 112 --}}
                                    <div data-morph-screen="2" class="home-morph-screen absolute inset-0 flex flex-col justify-between overflow-hidden bg-sigap p-4 pt-12 text-white will-change-transform">
                                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/15 via-transparent to-black/45"></div>

                                        <div class="relative z-10">
                                            <span class="text-[10px] font-semibold tracking-wider text-white/85">03 · DARURAT SOS</span>
                                            <h3 class="mt-1.5 text-base font-semibold leading-snug text-white">Bantuan Cepat 112</h3>
                                        </div>

                                        <div class="relative z-10 my-auto flex flex-col items-center">
                                            <span class="flex h-24 w-24 items-center justify-center rounded-full border-2 border-white/75 bg-white/15 text-xl font-bold tracking-wider text-white ring-8 ring-white/10">SOS</span>
                                            <p class="mt-3 text-center text-[11px] leading-relaxed text-white/85">Kirim koordinat lokasi langsung ke petugas siaga.</p>
                                        </div>

                                        <div class="relative z-10 pb-4">
                                            <a wire:navigate href="{{ route('sos.create') }}"
                                               class="pointer-events-auto flex min-h-10 w-full items-center justify-between bg-white px-3 text-xs font-semibold text-sigap transition-colors hover:bg-blush">
                                                <span>Aktifkan SOS</span>
                                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>

                                    {{-- Screen 3: Lapor Kejadian --}}
                                    <div data-morph-screen="3" class="home-morph-screen absolute inset-0 flex flex-col justify-between overflow-hidden bg-[#141720] p-4 pt-12 text-white will-change-transform">
                                        <img src="{{ asset('images/home-hero.png') }}" alt="" draggable="false" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right grayscale contrast-125 opacity-40">
                                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#111318]/80 via-[#111318]/55 to-[#111318]/95"></div>

                                        <div class="relative z-10">
                                            <span class="text-[10px] font-semibold tracking-wider text-amber-300">04 · LAPOR KEJADIAN</span>
                                            <h3 class="mt-1.5 text-base font-semibold leading-snug text-white">Laporkan Kondisi Lapangan</h3>
                                            <p class="mt-2 text-[11px] leading-relaxed text-white/75">Lampirkan foto &amp; titik GPS agar petugas cepat merespon.</p>
                                        </div>

                                        <div class="relative z-10 pb-4">
                                            <a wire:navigate href="{{ route('reports.create') }}"
                                               class="pointer-events-auto flex min-h-10 w-full items-center justify-between bg-sigap px-3 text-xs font-semibold text-white transition-colors hover:bg-red-800">
                                                <span>Buat Laporan</span>
                                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>

                                    {{-- Screen 4: Tempat Evakuasi --}}
                                    <div data-morph-screen="4" class="home-morph-screen absolute inset-0 flex flex-col justify-between overflow-hidden bg-[#121b1d] p-4 pt-12 text-white will-change-transform">
                                        <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 200 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                            <rect width="200" height="400" fill="#121b1d"/>
                                            <path d="M36 286 C 72 225, 134 205, 152 126" stroke="#10B981" stroke-width="3" stroke-dasharray="6 6" fill="none"/>
                                            <circle cx="36" cy="286" r="7" fill="#3B82F6" stroke="#fff" stroke-width="2.5"/>
                                            <circle cx="152" cy="126" r="9" fill="#D50032" stroke="#fff" stroke-width="2.5"/>
                                        </svg>
                                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#111318]/80 via-transparent to-[#111318]/95"></div>

                                        <div class="relative z-10">
                                            <span class="text-[10px] font-semibold tracking-wider text-emerald-300">05 · EVAKUASI</span>
                                            <h3 class="mt-1.5 text-base font-semibold leading-snug text-white">Titik Evakuasi Terdekat</h3>
                                        </div>

                                        <div class="relative z-10 pb-4">
                                            <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}"
                                               class="pointer-events-auto flex min-h-10 w-full items-center justify-between bg-emerald-500 px-3 text-xs font-semibold text-[#0b1410] transition-colors hover:bg-emerald-400">
                                                <span>Cari Posko Aman</span>
                                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>

                                    {{-- Subtle Halftone Texture Overlay --}}
                                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-10 opacity-15 mix-blend-overlay bg-[radial-gradient(#000_0.75px,transparent_0.75px)] [background-size:3px_3px]"></div>

                                    {{-- Dynamic Island Pill --}}
                                    <div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-3 z-20 flex h-[20px] w-[72px] -translate-x-1/2 items-center justify-end rounded-full bg-[#090A0E] px-2 shadow-inner sm:h-[22px] sm:w-[80px]">
                                        <span class="h-2 w-2 rounded-full bg-[#1C2438] ring-1 ring-white/10 sm:h-2.5 sm:w-2.5"></span>
                                    </div>

                                    {{-- Home Indicator --}}
                                    <div aria-hidden="true" class="pointer-events-none absolute bottom-2 left-1/2 z-20 h-[3.5px] w-24 -translate-x-1/2 rounded-full bg-white/85"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Interactive Slide Indicator Dots --}}
                        <div class="mt-3 flex items-center gap-1.5" role="tablist" aria-label="Pilih layar fitur">
                            <button type="button" data-morph-dot="0" role="tab" aria-selected="true" aria-label="Fokus Peringatan Dini" class="home-morph-dot h-1.5 w-1.5 cursor-pointer rounded-full transition-all duration-200 hover:opacity-80 focus:outline-none"></button>
                            <button type="button" data-morph-dot="1" role="tab" aria-selected="false" aria-label="Fokus Peta Risiko" class="home-morph-dot h-1.5 w-1.5 cursor-pointer rounded-full transition-all duration-200 hover:opacity-80 focus:outline-none"></button>
                            <button type="button" data-morph-dot="2" role="tab" aria-selected="false" aria-label="Fokus Darurat SOS" class="home-morph-dot h-1.5 w-1.5 cursor-pointer rounded-full transition-all duration-200 hover:opacity-80 focus:outline-none"></button>
                            <button type="button" data-morph-dot="3" role="tab" aria-selected="false" aria-label="Fokus Lapor Kejadian" class="home-morph-dot h-1.5 w-1.5 cursor-pointer rounded-full transition-all duration-200 hover:opacity-80 focus:outline-none"></button>
                            <button type="button" data-morph-dot="4" role="tab" aria-selected="false" aria-label="Fokus Tempat Evakuasi" class="home-morph-dot h-1.5 w-1.5 cursor-pointer rounded-full transition-all duration-200 hover:opacity-80 focus:outline-none"></button>
                        </div>
                    </div>

                    <figcaption class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-ink/15 pt-3 text-xs">
                        <span id="home-location-label" class="inline-flex min-w-0 items-center gap-2 font-medium text-ink">
                            <i class="fa-solid fa-location-dot shrink-0 text-sigap" aria-hidden="true"></i>
                            <span id="home-location-text" class="truncate">Indonesia</span>
                        </span>
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-gray-500">
                            <span id="home-morph-caption" class="mr-1 hidden text-[11px] sm:inline">Scroll atau geser</span>
                            <button id="home-morph-prev" type="button" aria-label="Slide sebelumnya" title="Slide sebelumnya" class="inline-flex h-8 w-8 items-center justify-center border border-ink/15 text-ink transition-colors hover:border-sigap hover:text-sigap">
                                <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i>
                            </button>
                            <button id="home-morph-next" type="button" aria-label="Slide berikutnya" title="Slide berikutnya" class="inline-flex h-8 w-8 items-center justify-center border border-ink/15 text-ink transition-colors hover:border-sigap hover:text-sigap">
                                <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                            </button>
                            <button id="home-hero-motion-toggle" type="button" aria-pressed="false" aria-label="Jeda animasi" title="Jeda animasi" class="inline-flex h-8 w-8 items-center justify-center border border-ink/15 text-ink transition-colors hover:border-sigap hover:text-sigap">
                                <i class="fa-solid fa-pause text-[10px]" aria-hidden="true"></i>
                            </button>
                        </span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    @php($mappedHazardLabels = collect(config('risk_map.hazard_layers', []))->pluck('label'))
    @php($listedHazards = $mappedHazardLabels->take(3))

    @if ($listedHazards->isNotEmpty())

        <section style="--enter-delay: 70ms" class="sigap-enter home-editorial-dark bg-sigap text-white" aria-labelledby="hazard-band-heading">
            <div class="mx-auto flex max-w-7xl flex-nowrap items-center justify-between gap-2.5 overflow-x-auto px-3 py-3 sm:gap-6 sm:px-6 sm:py-4 lg:gap-10 lg:px-8 lg:py-5">
                <h2 id="hazard-band-heading" class="sr-only">Bahaya yang dipetakan</h2>

                <ul class="flex min-w-0 flex-1 flex-nowrap items-center justify-between gap-x-2 sm:gap-x-5 lg:gap-x-6">
                    @foreach ($listedHazards as $hazard)
                        <li class="flex shrink-0 items-center whitespace-nowrap text-xs font-semibold tracking-tight sm:text-lg lg:text-2xl">
                            {{ $hazard }}
                        </li>

                        @if (!$loop->last)
                            <li class="flex shrink-0 items-center justify-center" aria-hidden="true">
                                <svg class="h-3.5 w-3.5 sm:h-6 sm:w-6 lg:h-9 lg:w-9"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2">
                                    <path d="M12 1v22M1 12h22M4.2 4.2l15.6 15.6M4.2 19.8 19.8 4.2"/>
                                </svg>
                            </li>
                        @endif
                    @endforeach
                </ul>

                <a data-navigate-ignore href="{{ route('risk-map.index') }}" class="group inline-flex min-h-10 shrink-0 items-center gap-1.5 border-l border-white/25 pl-2.5 sm:min-h-11 sm:gap-3 sm:border-l-0 sm:pl-0">
                    <span class="whitespace-nowrap text-[11px] font-medium sm:hidden">Peta</span>
                    <span class="hidden max-w-36 text-xs font-medium leading-snug sm:inline">
                        {{ $mappedHazardLabels->count() }} jenis bahaya.<br>
                        Lihat peta risiko.
                    </span>

                    <svg class="h-4 w-4 shrink-0 motion-safe:transition-transform motion-safe:group-hover:-translate-y-0.5 motion-safe:group-hover:translate-x-0.5 sm:h-5 sm:w-5 lg:h-6 lg:w-6"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true">
                        <path d="M7 17 17 7M7 7h10v10"/>
                    </svg>
                </a>
            </div>
        </section>

    @endif

    <section class="sigap-graticule-canvas bg-white" aria-labelledby="access-heading">
        <div class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
            <section id="home-warning" data-state="idle" aria-busy="false" style="--enter-delay: 80ms" class="group sigap-enter grid border border-ink/15 bg-white md:grid-cols-12" aria-labelledby="home-warning-heading">
                <div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 sm:py-6 md:col-span-8">
                    <div class="flex items-start gap-4">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center bg-blush text-sigap transition-colors group-data-[state=active]:bg-sigap group-data-[state=active]:text-white">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 id="home-warning-heading" class="text-lg font-semibold tracking-tight text-ink sm:text-xl">Peringatan dini</h2>
                            <p class="mt-0.5 flex items-center gap-1.5 text-sm text-gray-600">
                                <i class="fa-solid fa-location-dot text-xs text-sigap" aria-hidden="true"></i>
                                <span id="home-warning-area" class="truncate">Wilayah belum diperiksa</span>
                            </p>
                        </div>
                    </div>

                    <ul id="home-warning-list" class="divide-y divide-ink/10 border-y border-ink/10" aria-live="polite">
                        <li class="py-3 text-sm text-gray-700">Periksa wilayah Anda untuk melihat peringatan yang berlaku di sekitar lokasi.</li>
                    </ul>

                    <a wire:navigate href="{{ route('disaster-alerts.index') }}" class="inline-flex min-h-11 items-center gap-2 self-start border-b border-sigap text-sm font-medium text-sigap transition-colors hover:border-ink hover:text-ink">Lihat semua peringatan <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>

                <div class="flex flex-col justify-between gap-6 border-t border-ink/15 bg-blush px-4 py-5 sm:px-6 sm:py-6 md:col-span-4 md:border-l md:border-t-0">
                    <div>
                        <p class="text-xs font-medium text-gray-600">Tingkat peringatan</p>
                        <p id="home-warning-level" class="mt-1 text-2xl font-semibold tracking-tight text-ink group-data-[state=active]:text-sigap">Belum diperiksa</p>
                        <ol class="mt-4 grid grid-cols-3 gap-1" aria-hidden="true">
                            @foreach (['Waspada', 'Siaga', 'Awas'] as $warningLevel)
                                <li>
                                    <span data-warning-segment="{{ $loop->iteration }}" class="block h-1.5 bg-ink/10 transition-colors"></span>
                                    <span class="mt-1.5 block text-xs text-gray-600">{{ $warningLevel }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    <button id="home-banner-locate" type="button" class="home-locate-trigger inline-flex min-h-12 w-full items-center justify-center gap-2 bg-sigap px-5 text-sm font-medium text-white transition-colors hover:bg-red-800 active:bg-red-900 disabled:bg-sigap/70">
                        <span id="home-banner-locate-label">Periksa wilayah saya</span>
                        <i class="fa-solid fa-location-crosshairs text-xs" aria-hidden="true"></i>
                    </button>
                </div>
            </section>
        </div>

        <div class="mx-auto max-w-7xl px-4 pb-14 pt-14 sm:px-6 lg:px-8 lg:pb-20 lg:pt-20">
            <div style="--enter-delay: 120ms" class="sigap-enter grid gap-x-6 gap-y-3 border-t border-ink/15 pt-6 md:grid-cols-12">
                <p class="text-xs font-medium tabular-nums text-sigap md:col-span-1 md:pt-2" aria-hidden="true">01</p>
                <div class="md:col-span-7">
                    <h2 id="access-heading" class="text-3xl font-semibold tracking-tight sm:text-4xl lg:text-5xl">
                        <span class="home-type-mask"><span data-typo-anim class="typo-anim-mask block">Akses Cepat</span></span>
                    </h2>
                </div>
                <p class="max-w-sm text-sm leading-relaxed text-gray-600 md:col-span-4 md:col-start-9 md:pt-2">Fitur utama untuk keselamatan Anda. Pilih layanan yang paling dibutuhkan saat ini.</p>
            </div>

            <div style="--enter-delay: 140ms" class="sigap-enter mt-8 grid border-t border-ink/15 sm:grid-cols-2">
                <a wire:navigate href="{{ route('disaster-alerts.index') }}" class="group flex min-h-36 items-start gap-4 border-b border-ink/15 py-6 sm:pr-8">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center border border-ink/15 text-sm text-sigap transition-colors group-hover:border-sigap group-hover:bg-sigap group-hover:text-white"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <h3 class="text-lg font-medium text-ink transition-colors group-hover:text-sigap">Peringatan Bencana</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Informasi dan peringatan terkini di wilayah Anda.</p>
                    </div>
                </a>
                <a wire:navigate href="{{ route('reports.create') }}" class="group flex min-h-36 items-start gap-4 border-b border-ink/15 py-6 sm:border-l sm:border-ink/15 sm:pl-8">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center border border-ink/15 text-sm text-sigap transition-colors group-hover:border-sigap group-hover:bg-sigap group-hover:text-white"><i class="fa-solid fa-house-medical" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <h3 class="text-lg font-medium text-ink transition-colors group-hover:text-sigap">Lapor Kejadian</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Laporkan kejadian bencana di sekitar Anda.</p>
                    </div>
                </a>
                <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="group flex min-h-36 items-start gap-4 border-b border-ink/15 py-6 sm:pr-8">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center border border-ink/15 text-sm text-sigap transition-colors group-hover:border-sigap group-hover:bg-sigap group-hover:text-white"><i class="fa-solid fa-tent" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <h3 class="text-lg font-medium text-ink transition-colors group-hover:text-sigap">Tempat Evakuasi</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Temukan lokasi tempat evakuasi terdekat.</p>
                    </div>
                </a>
                <a wire:navigate href="{{ route('emergency-contacts.index') }}" class="group flex min-h-36 items-start gap-4 border-b border-ink/15 py-6 sm:border-l sm:border-ink/15 sm:pl-8">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center border border-ink/15 text-sm text-sigap transition-colors group-hover:border-sigap group-hover:bg-sigap group-hover:text-white"><i class="fa-solid fa-phone" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <h3 class="text-lg font-medium text-ink transition-colors group-hover:text-sigap">Kontak Darurat</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Hubungi nomor penting saat darurat.</p>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <section class="sigap-graticule-blush bg-blush" aria-labelledby="monitor-heading">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
            <div style="--enter-delay: 220ms" class="sigap-enter grid gap-x-6 gap-y-3 border-t border-ink/15 pt-6 md:grid-cols-12">
                <p class="text-xs font-medium tabular-nums text-sigap md:col-span-1 md:pt-2" aria-hidden="true">02</p>
                <div class="md:col-span-7">
                    <h2 id="monitor-heading" data-typo-anim class="typo-anim-wipe inline-block text-3xl font-semibold tracking-tight sm:text-4xl lg:text-5xl">Pantauan Wilayah</h2>
                    <div class="mt-3">
                        <p id="home-map-status" class="text-sm font-medium text-gray-600" role="status" aria-live="polite">Memuat peta…</p>
                    </div>
                </div>
                <div class="md:col-span-4 md:col-start-9 md:pt-2">
                    <a data-navigate-ignore href="{{ route('risk-map.index') }}" class="inline-flex min-h-11 items-center gap-2 border-b border-sigap text-sm font-medium text-sigap transition-colors hover:border-ink hover:text-ink">Lihat peta lengkap <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
            </div>

            <div style="--enter-delay: 260ms" class="sigap-enter mt-8">
                <div class="border border-ink/15 bg-white">
                    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-b border-ink/15 px-4 py-3 sm:px-5">
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-gray-700">
                            <p class="font-semibold text-ink">Indeks Risiko Bencana</p>
                            <ul class="flex flex-wrap items-center gap-x-5 gap-y-2">
                                <li class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-500" aria-hidden="true"></span>Tinggi</li>
                                <li class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-400" aria-hidden="true"></span>Sedang</li>
                                <li class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500" aria-hidden="true"></span>Rendah</li>
                            </ul>
                        </div>
                        <button id="home-locate-button" type="button" class="home-locate-trigger inline-flex min-h-11 w-full items-center justify-center gap-2 bg-sigap px-4 text-xs font-medium text-white transition-colors hover:bg-red-800 sm:w-auto"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>Lokasi saya</button>
                    </div>
                    <div class="p-2 sm:p-3">
                        <div class="relative overflow-hidden">
                            <div id="home-map" class="home-map relative h-[400px] w-full sm:h-[460px] lg:h-[520px]" role="application" aria-label="Peta sebaran risiko dan titik evakuasi">
                                <div id="home-map-skeleton" class="absolute inset-0 z-[450] flex items-center justify-center bg-white/90 p-6">
                                    <div class="w-full max-w-xs"><x-skeleton :rows="3" /></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="mt-5 max-w-2xl text-sm leading-relaxed text-gray-600 sm:text-base">Pantau gambaran tingkat risiko bencana di berbagai wilayah Indonesia melalui peta interaktif SIGAP BENCANA. Kenali sebaran wilayah berisiko dan titik evakuasi sebagai langkah awal meningkatkan kesiapsiagaan.</p>
            </div>
        </div>
    </section>

    <section class="sigap-graticule-canvas bg-white" aria-labelledby="news-heading">
        @php($featured = $articles[0] ?? null)
        <div style="--enter-delay: 300ms" class="sigap-enter mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
            <div class="grid gap-x-6 gap-y-3 border-t border-ink/15 pt-6 md:grid-cols-12">
                <p class="text-xs font-medium tabular-nums text-sigap md:col-span-1 md:pt-2" aria-hidden="true">03</p>
                <div class="md:col-span-7">
                    <h2 id="news-heading" data-typo-anim class="typo-anim-track text-3xl font-semibold tracking-tight sm:text-4xl lg:text-5xl">Berita &amp; Edukasi</h2>
                    <p class="mt-4 max-w-xl text-sm leading-relaxed text-gray-600">Dapatkan informasi terkini seputar kejadian dan penanganan bencana, serta berbagai edukasi untuk meningkatkan pengetahuan dan kesiapsiagaan menghadapi situasi darurat. Tetap terinformasi agar lebih siap menghadapi berbagai kemungkinan bencana.</p>
                </div>
                <div class="md:col-span-4 md:col-start-9 md:pt-2">
                    <a wire:navigate href="{{ route('news-education.index') }}" class="inline-flex min-h-11 items-center gap-2 border-b border-sigap text-sm font-medium text-sigap transition-colors hover:border-ink hover:text-ink">Lihat semua berita <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
            </div>

            @if ($featured)
                <div class="mt-8 grid gap-10 lg:grid-cols-12">
                    <a wire:navigate href="{{ route('news-education.show', [$featured['source_type'], $featured['id']]) }}" class="group lg:col-span-8">
                        @if ($featured['image_url'])
                            <div class="aspect-[16/10] overflow-hidden bg-gray-100">
                                <img src="{{ $featured['image_url'] }}" alt="{{ $featured['title'] }}" width="1200" height="750" loading="lazy" decoding="async" class="h-full w-full object-cover">
                            </div>
                        @endif
                        <div class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                            <span class="font-medium text-sigap">{{ $featured['category'] }}</span>
                            @if (! empty($featured['published_at']))
                                <span class="text-gray-400" aria-hidden="true">/</span>
                                <span class="inline-flex items-center gap-1.5 text-gray-500">
                                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                    {{ \Carbon\Carbon::parse($featured['published_at'])->locale('id')->translatedFormat('d F Y') }}
                                </span>
                            @endif
                        </div>
                        <h3 class="mt-3 max-w-2xl text-2xl font-semibold leading-snug tracking-tight transition-colors group-hover:text-sigap sm:text-3xl">{{ $featured['title'] }}</h3>
                    </a>

                    @if (count($articles) > 1)
                        <div class="flex flex-col lg:col-span-4">
                            @foreach (array_slice($articles, 1) as $item)
                                <a wire:navigate href="{{ route('news-education.show', [$item['source_type'], $item['id']]) }}" class="group flex gap-4 border-t border-ink/15 py-5 first:border-t-0 first:pt-0">
                                    @if ($item['image_url'])
                                        <div class="aspect-square w-24 shrink-0 overflow-hidden bg-gray-100 sm:w-28">
                                            <img src="{{ $item['image_url'] }}" alt="{{ $item['title'] }}" width="400" height="400" loading="lazy" decoding="async" class="h-full w-full object-cover">
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-medium text-sigap">{{ $item['category'] }}</p>
                                        <h3 class="mt-1.5 text-base font-medium leading-snug text-ink transition-colors group-hover:text-sigap">{{ $item['title'] }}</h3>
                                        @if (! empty($item['published_at']))
                                            <p class="mt-2 inline-flex items-center gap-1.5 text-xs text-gray-500">
                                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                                {{ \Carbon\Carbon::parse($item['published_at'])->locale('id')->translatedFormat('d F Y') }}
                                            </p>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="mt-8 border-t border-ink/15 pt-8">
                    <p class="text-lg font-medium">Belum ada berita atau panduan yang diterbitkan.</p>
                    <p class="mt-2 text-sm text-gray-600">Artikel akan muncul di sini setelah diterbitkan.</p>
                    <a wire:navigate href="{{ route('news-education.index') }}" class="mt-4 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-sigap hover:underline">
                        Lihat Berita &amp; Edukasi
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </div>
    </section>

    <section style="--enter-delay: 340ms" class="sigap-enter home-editorial-dark bg-sigap text-white" aria-labelledby="sos-heading">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-14 sm:px-6 md:grid-cols-12 md:items-center lg:px-8 lg:py-20">
            <div class="md:col-span-8">
                <p class="text-xs font-medium tabular-nums text-white" aria-hidden="true">04</p>
                <h2 id="sos-heading" data-typo-anim class="typo-anim-stamp mt-3 max-w-xl text-3xl font-semibold tracking-tight sm:text-5xl">Butuh bantuan mendesak?</h2>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-white sm:text-base">Tekan tombol SOS untuk meminta bantuan. Permintaan dikirim bersama lokasi Anda agar tim dapat menemukan titik kejadian.</p>
            </div>
            <div class="md:col-span-4 md:justify-self-end">
                <a wire:navigate href="{{ route('sos.create') }}" class="inline-flex min-h-16 w-full items-center justify-center gap-3 rounded-full bg-white px-8 py-4 text-base font-semibold text-sigap transition-colors hover:bg-blush focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:w-auto">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i> SOS
                </a>
            </div>
        </div>
    </section>
    </main>

    <footer class="home-editorial-dark bg-ink text-white">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-12">
                <div class="md:col-span-2 lg:col-span-4">
                    <span class="inline-flex bg-white px-3 py-2">
                        <img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" width="160" height="40" class="h-10 w-auto">
                    </span>
                    <p class="mt-6 text-2xl font-medium leading-snug tracking-tight">Siap. Tangguh. Selamat.</p>
                    <p class="mt-3 max-w-xs text-sm leading-relaxed text-white/70">SIGAP BENCANA membantu masyarakat memantau risiko, melaporkan kejadian, dan menemukan bantuan saat darurat.</p>
                </div>
                <nav class="lg:col-span-5" aria-labelledby="footer-layanan-heading">
                    <h3 id="footer-layanan-heading" class="text-sm font-semibold">Layanan</h3>
                    <ul class="mt-2 grid grid-cols-1 gap-x-5 text-sm text-white/70 min-[360px]:grid-cols-2">
                        <li><a wire:navigate href="{{ route('disaster-alerts.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Peringatan Bencana</a></li>
                        <li><a wire:navigate href="{{ route('news-education.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Berita &amp; Edukasi</a></li>
                        <li><a wire:navigate href="{{ route('reports.create') }}" class="inline-flex min-h-11 items-center hover:text-white">Lapor Kejadian</a></li>
                        <li><a wire:navigate href="{{ route('sos.create') }}" class="inline-flex min-h-11 items-center hover:text-white">SOS</a></li>
                        <li><a wire:navigate href="{{ route('reports.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Riwayat Laporan Saya</a></li>
                        <li><a wire:navigate href="{{ route('profile.edit') }}" class="inline-flex min-h-11 items-center hover:text-white">Profil</a></li>
                        <li><a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Tempat Evakuasi</a></li>
                        <li><a wire:navigate href="{{ route('emergency-contacts.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Kontak Darurat</a></li>
                        <li><a wire:navigate href="{{ route('notifications.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Notifikasi</a></li>
                    </ul>
                </nav>
                <nav class="lg:col-span-3" aria-labelledby="footer-informasi-heading">
                    <h3 id="footer-informasi-heading" class="text-sm font-semibold">Informasi</h3>
                    <ul class="mt-2 text-sm text-white/70">
                        <li><a data-navigate-ignore href="{{ route('home') }}" class="inline-flex min-h-11 items-center hover:text-white">Beranda</a></li>
                        <li><a data-navigate-ignore href="{{ route('risk-map.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Peta Risiko</a></li>
                        <li><a wire:navigate href="{{ route('about.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Tentang Kami</a></li>
                        <li><a wire:navigate href="{{ route('help.index') }}" class="inline-flex min-h-11 items-center hover:text-white">Pusat Bantuan</a></li>
                    </ul>
                </nav>
            </div>
            <div class="mt-10 flex flex-col gap-2 border-t border-white/15 pt-6 text-xs text-white/70 sm:flex-row sm:items-center sm:justify-between">
                <p>© 2026 SIGAP Bencana. Bersama untuk Indonesia yang lebih aman.</p>
                <p>Sumber peta: IRBI 2025 dan data tempat evakuasi SIGAP Bencana.</p>
            </div>
        </div>
    </footer>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(() => {
    const line1El = document.getElementById('home-hero-type-line1');
    const line2El = document.getElementById('home-hero-type-line2');
    const cursorEl = document.getElementById('home-hero-type-cursor');
    if (!line1El || !line2El || !cursorEl) return;

    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) return;

    const line1Text = 'Kenali risiko.';
    const line2Text = 'Siapkan diri.';
    line1El.textContent = '';
    line2El.textContent = '';
    line1El.after(cursorEl);

    let i = 0;
    let j = 0;
    let timerId = null;

    const typeLine2 = () => {
        if (j < line2Text.length) {
            line2El.textContent += line2Text.charAt(j++);
            timerId = window.setTimeout(typeLine2, 58);
        }
    };

    const typeLine1 = () => {
        if (i < line1Text.length) {
            line1El.textContent += line1Text.charAt(i++);
            timerId = window.setTimeout(typeLine1, 55);
        } else {
            line2El.after(cursorEl);
            timerId = window.setTimeout(typeLine2, 220);
        }
    };

    timerId = window.setTimeout(typeLine1, 140);
    document.addEventListener('livewire:navigating', () => {
        if (timerId) window.clearTimeout(timerId);
    }, { once: true });
})();

(() => {
    const headings = [...document.querySelectorAll('[data-typo-anim]')];
    if (headings.length === 0) return;

    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion || ! ('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-animated');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.2 });

    headings.forEach((el) => observer.observe(el));
    document.addEventListener('livewire:navigating', () => observer.disconnect(), { once: true });
})();

(() => {
    const heroSection = document.getElementById('home-hero-section');
    const heroStage = document.getElementById('home-hero-stage');
    const motionToggle = document.getElementById('home-hero-motion-toggle');
    if (heroStage && motionToggle) {
        motionToggle.addEventListener('click', () => {
            const paused = heroStage.classList.toggle('is-paused');
            if (heroSection) {
                heroSection.classList.toggle('is-paused', paused);
            }
            motionToggle.setAttribute('aria-pressed', String(paused));
            const label = paused ? 'Putar animasi' : 'Jeda animasi';
            motionToggle.setAttribute('aria-label', label);
            motionToggle.setAttribute('title', label);
            const icon = motionToggle.querySelector('i');
            if (icon) {
                icon.className = paused ? 'fa-solid fa-play text-[10px]' : 'fa-solid fa-pause text-[10px]';
            }
        });
    }

    const morphInteractive = document.getElementById('home-morph-interactive');
    const bgCards = [...document.querySelectorAll('[data-morph-bg]')];
    const screenSlides = [...document.querySelectorAll('[data-morph-screen]')];
    const morphDots = [...document.querySelectorAll('[data-morph-dot]')];
    const morphPrev = document.getElementById('home-morph-prev');
    const morphNext = document.getElementById('home-morph-next');

    if (morphInteractive && bgCards.length > 0 && screenSlides.length === bgCards.length) {
        const total = bgCards.length;
        const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let containerWidth = morphInteractive.clientWidth || 640;
        let targetOffset = 0;
        let smoothOffset = 0;
        let rafId = null;
        let snapTimer = null;
        let autoTimer = null;
        let resizeObserver = null;
        let isDragging = false;
        let isHovered = false;
        let dragStartX = 0;
        let dragStartTarget = 0;
        let hasDragged = false;
        let touchStartX = 0;
        let touchStartY = 0;

        const resetAutoAdvance = () => {
            if (autoTimer !== null) {
                window.clearInterval(autoTimer);
                autoTimer = null;
            }
            if (reducedMotion) return;
            autoTimer = window.setInterval(() => {
                if (
                    document.hidden ||
                    isDragging ||
                    isHovered ||
                    heroStage?.classList.contains('is-paused')
                ) {
                    return;
                }
                targetOffset = Math.round(targetOffset) + 1;
                startLerpLoop();
            }, 3400);
        };

        const getCardStepPx = () => {
            if (containerWidth < 460) return 118;
            if (containerWidth < 680) return 150;
            return 178;
        };

        const getWrappedOffset = (idx) => {
            const raw = (((idx - smoothOffset) % total) + total) % total;
            return raw > total / 2 ? raw - total : raw;
        };

        const renderMorph = () => {
            const stepPx = getCardStepPx();
            const activeIdx = ((Math.round(smoothOffset) % total) + total) % total;

            bgCards.forEach((card, idx) => {
                const offset = getWrappedOffset(idx);
                const absOffset = Math.abs(offset);
                const spread = offset * stepPx + Math.sign(offset) * Math.min(absOffset, 1) * 26;
                const scale = Math.max(0.68, 1 - absOffset * 0.12);
                const opacity = absOffset > 2.4 ? 0 : Math.max(0.16, 1 - Math.max(0, absOffset - 1.0) * 0.42);
                const blurPx = absOffset > 1.45 ? (absOffset - 1.45) * 1.15 : 0;

                card.style.transform = `translate3d(calc(-50% + ${spread.toFixed(1)}px), -50%, 0) scale(${scale.toFixed(3)})`;
                card.style.opacity = opacity.toFixed(3);
                card.style.filter = blurPx > 0.1 ? `blur(${blurPx.toFixed(1)}px)` : '';
                card.style.zIndex = String(Math.round(15 - absOffset * 2));
                card.style.pointerEvents = absOffset > 2.3 ? 'none' : 'auto';
            });

            screenSlides.forEach((screen, idx) => {
                const offset = getWrappedOffset(idx);
                const absOffset = Math.abs(offset);
                const t = Math.max(0, 1 - absOffset);
                const eased = t * t * (3 - 2 * t);
                const translateX = offset * 14;
                const scale = 1.07 - eased * 0.07;
                const blurPx = (1 - eased) * 4.5;

                screen.style.transform = `translate3d(${translateX.toFixed(2)}%, 0, 0) scale(${scale.toFixed(3)})`;
                screen.style.opacity = eased.toFixed(3);
                screen.style.filter = blurPx > 0.1 ? `blur(${blurPx.toFixed(1)}px)` : '';
                screen.style.zIndex = absOffset < 0.5 ? '2' : '1';
                screen.style.pointerEvents = absOffset < 0.35 ? 'auto' : 'none';
            });

            morphDots.forEach((dot, idx) => {
                dot.setAttribute('aria-selected', String(idx === activeIdx));
            });
        };

        const startLerpLoop = () => {
            if (reducedMotion) {
                smoothOffset = targetOffset;
                renderMorph();
                return;
            }
            if (rafId !== null) return;
            const tick = () => {
                const diff = targetOffset - smoothOffset;
                if (Math.abs(diff) < 0.0008) {
                    smoothOffset = targetOffset;
                    renderMorph();
                    rafId = null;
                    return;
                }
                smoothOffset += diff * 0.11;
                renderMorph();
                rafId = window.requestAnimationFrame(tick);
            };
            rafId = window.requestAnimationFrame(tick);
        };

        const scheduleSnap = () => {
            if (snapTimer !== null) window.clearTimeout(snapTimer);
            snapTimer = window.setTimeout(() => {
                snapTimer = null;
                if (!isDragging) {
                    targetOffset = Math.round(targetOffset);
                    startLerpLoop();
                }
            }, 130);
        };

        const jumpToIndex = (idx) => {
            if (hasDragged) return;
            if (snapTimer !== null) {
                window.clearTimeout(snapTimer);
                snapTimer = null;
            }
            const currentMod = ((Math.round(targetOffset) % total) + total) % total;
            let delta = idx - currentMod;
            if (delta > total / 2) delta -= total;
            if (delta < -total / 2) delta += total;
            targetOffset = Math.round(targetOffset) + delta;
            startLerpLoop();
            resetAutoAdvance();
        };

        bgCards.forEach((card, idx) => {
            card.addEventListener('click', () => jumpToIndex(idx));
        });

        morphDots.forEach((dot, idx) => {
            dot.addEventListener('click', () => jumpToIndex(idx));
        });

        morphPrev?.addEventListener('click', () => {
            if (snapTimer !== null) window.clearTimeout(snapTimer);
            targetOffset = Math.round(targetOffset) - 1;
            startLerpLoop();
            resetAutoAdvance();
        });

        morphNext?.addEventListener('click', () => {
            if (snapTimer !== null) window.clearTimeout(snapTimer);
            targetOffset = Math.round(targetOffset) + 1;
            startLerpLoop();
            resetAutoAdvance();
        });

        morphInteractive.addEventListener('pointerenter', () => {
            isHovered = true;
        });

        morphInteractive.addEventListener('pointerleave', () => {
            isHovered = false;
        });

        morphInteractive.addEventListener('wheel', (event) => {
            const delta = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY;
            if (Math.abs(delta) < 0.5) return;
            event.preventDefault();
            targetOffset += delta / 360;
            startLerpLoop();
            scheduleSnap();
            resetAutoAdvance();
        }, { passive: false });

        morphInteractive.addEventListener('touchstart', (event) => {
            if (snapTimer !== null) {
                window.clearTimeout(snapTimer);
                snapTimer = null;
            }
            const touch = event.touches[0];
            if (touch) {
                touchStartX = touch.clientX;
                touchStartY = touch.clientY;
            }
        }, { passive: true });

        morphInteractive.addEventListener('touchmove', (event) => {
            const touch = event.touches[0];
            if (!touch) return;
            const dx = touchStartX - touch.clientX;
            const dy = touchStartY - touch.clientY;
            touchStartX = touch.clientX;
            touchStartY = touch.clientY;
            if (Math.abs(dx) < Math.abs(dy) || Math.abs(dx) < 0.5) return;
            event.preventDefault();
            targetOffset += dx / 200;
            startLerpLoop();
            scheduleSnap();
        }, { passive: false });

        morphInteractive.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 || event.pointerType !== 'mouse') return;
            if (event.target instanceof Element && event.target.closest('a')) return;
            if (snapTimer !== null) {
                window.clearTimeout(snapTimer);
                snapTimer = null;
            }
            isDragging = true;
            hasDragged = false;
            dragStartX = event.clientX;
            dragStartTarget = targetOffset;
            morphInteractive.classList.add('cursor-grabbing');
            morphInteractive.classList.remove('cursor-grab');
        });

        morphInteractive.addEventListener('pointermove', (event) => {
            if (!isDragging) return;
            const dx = event.clientX - dragStartX;
            if (Math.abs(dx) > 5) hasDragged = true;
            targetOffset = dragStartTarget - dx / getCardStepPx();
            startLerpLoop();
        });

        const endPointerDrag = () => {
            if (!isDragging) return;
            isDragging = false;
            morphInteractive.classList.remove('cursor-grabbing');
            morphInteractive.classList.add('cursor-grab');
            targetOffset = Math.round(targetOffset);
            startLerpLoop();
            window.setTimeout(() => {
                hasDragged = false;
            }, 40);
        };

        morphInteractive.addEventListener('pointerup', endPointerDrag);
        morphInteractive.addEventListener('pointercancel', endPointerDrag);
        morphInteractive.addEventListener('pointerleave', endPointerDrag);

        if ('ResizeObserver' in window) {
            resizeObserver = new ResizeObserver((entries) => {
                const entry = entries[0];
                if (entry) {
                    containerWidth = entry.contentRect.width;
                    renderMorph();
                }
            });
            resizeObserver.observe(morphInteractive);
        }

        renderMorph();
        resetAutoAdvance();

        document.addEventListener('livewire:navigating', () => {
            if (rafId !== null) window.cancelAnimationFrame(rafId);
            if (snapTimer !== null) window.clearTimeout(snapTimer);
            if (autoTimer !== null) window.clearInterval(autoTimer);
            resizeObserver?.disconnect();
        }, { once: true });
    }
})();

(() => {
    const mapElement = document.getElementById('home-map');
    const statusEl = document.getElementById('home-map-status');
    const mapSkeleton = document.getElementById('home-map-skeleton');
    const locateTriggers = document.querySelectorAll('.home-locate-trigger');
    const warningSection = document.getElementById('home-warning');
    const warningList = document.getElementById('home-warning-list');
    const warningArea = document.getElementById('home-warning-area');
    const warningLevel = document.getElementById('home-warning-level');
    const warningSegments = document.querySelectorAll('[data-warning-segment]');
    const warningLocateButton = document.getElementById('home-banner-locate');
    const warningLocateLabel = document.getElementById('home-banner-locate-label');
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

    const MAX_VISIBLE_WARNINGS = 3;

    /**
     * Sync the early-warning widget: state hook, level label, severity scale and locate button.
     * States: idle | loading | clear | active | error.
     */
    function setWarningState(state, levelText, rank = 0) {
        const isLoading = state === 'loading';
        warningSection.dataset.state = state;
        warningSection.setAttribute('aria-busy', String(isLoading));
        warningLevel.textContent = levelText;
        warningSegments.forEach((segment) => {
            const isFilled = Number(segment.dataset.warningSegment) <= rank;
            segment.classList.toggle('bg-sigap', isFilled);
            segment.classList.toggle('bg-ink/10', ! isFilled);
        });
        warningLocateButton.disabled = isLoading;
        warningLocateLabel.textContent = isLoading ? 'Memeriksa wilayah…' : 'Periksa wilayah saya';
    }

    function renderWarningNote(message) {
        const row = document.createElement('li');
        row.className = 'py-3 text-sm text-gray-700';
        row.textContent = message;
        warningList.replaceChildren(row);
    }

    function renderWarnings(items) {
        const rows = items.slice(0, MAX_VISIBLE_WARNINGS).map((item) => {
            const row = document.createElement('li');
            row.className = 'flex flex-col gap-1 py-3 sm:flex-row sm:items-baseline sm:justify-between sm:gap-6';
            const title = document.createElement('p');
            title.className = 'text-sm font-medium text-ink';
            title.textContent = item.title;
            const meta = document.createElement('p');
            meta.className = 'shrink-0 text-xs text-gray-600';
            meta.textContent = severityLabel(item.severity) + ' · ' + (item.source || 'Peringatan aktif');
            row.append(title, meta);
            return row;
        });

        const hiddenCount = items.length - MAX_VISIBLE_WARNINGS;
        if (hiddenCount > 0) {
            const more = document.createElement('li');
            more.className = 'py-3 text-xs text-gray-600';
            more.textContent = hiddenCount + ' peringatan lain tersedia di halaman semua peringatan.';
            rows.push(more);
        }

        warningList.replaceChildren(...rows);
    }

    async function applyLocationAnalysis(data) {
        const area = data.administrative_area || {};
        const district = area.district?.name || '';
        const province = area.province?.name || '';
        const deckArea = document.getElementById('home-deck-area');
        const deckStatusBadge = document.getElementById('home-deck-status-badge');
        if (district || province) {
            locationText.textContent = [district, province].filter(Boolean).join(', ');
            warningArea.textContent = locationText.textContent;
            if (deckArea) {
                deckArea.textContent = locationText.textContent;
            }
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
            renderWarningNote('Wilayah lokasi belum ditemukan, jadi peringatan tidak dapat dicocokkan.');
            setWarningState('error', 'Tidak diketahui');
            return;
        }

        if (! warningFeedAvailable) {
            renderWarningNote('Peringatan belum dapat diperiksa. Coba lagi nanti.');
            setWarningState('error', 'Tidak diketahui');
            return;
        }

        if (items.length > 0) {
            const sortedItems = [...items].sort((a, b) => severityRank(b.severity) - severityRank(a.severity));
            const highest = sortedItems[0];
            renderWarnings(sortedItems);
            setWarningState('active', severityLabel(highest.severity), severityRank(highest.severity));
            const phoneWarning = document.getElementById('home-hero-phone-warning');
            if (phoneWarning) {
                phoneWarning.textContent = highest.title;
            }
            if (deckStatusBadge) {
                deckStatusBadge.className = 'inline-flex items-center gap-1.5 border border-sigap bg-sigap px-2.5 py-1 text-[10px] font-semibold tracking-wide text-white';
                deckStatusBadge.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-white" aria-hidden="true"></span><span>' + severityLabel(highest.severity) + '</span>';
            }
            return;
        }

        const clearMessage = 'Tidak ada peringatan aktif di ' + (district || province) + '.';
        renderWarningNote(clearMessage);
        setWarningState('clear', 'Tidak ada');
        const phoneWarning = document.getElementById('home-hero-phone-warning');
        if (phoneWarning) {
            phoneWarning.textContent = clearMessage;
        }
        if (deckStatusBadge) {
            deckStatusBadge.className = 'inline-flex items-center gap-1.5 border border-emerald-400/40 bg-emerald-500/20 px-2.5 py-1 text-[10px] font-semibold tracking-wide text-emerald-200';
            deckStatusBadge.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span><span>Wilayah Aman</span>';
        }
    }

    async function analyzePosition(latitude, longitude) {
        locationCheckActive = true;
        setStatus('Mencari wilayah dan peringatan sekitar…');
        renderWarningNote('Mencari peringatan di sekitar lokasi Anda…');
        setWarningState('loading', 'Memeriksa…');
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
            renderWarningNote('Wilayah belum dapat dianalisis. Tekan Periksa wilayah saya untuk mencoba lagi.');
            setWarningState('error', 'Tidak diketahui');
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
                renderWarningNote('Lokasi tidak dapat dideteksi. Izinkan akses lokasi di browser, lalu coba lagi.');
                setWarningState('error', 'Tidak diketahui');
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
