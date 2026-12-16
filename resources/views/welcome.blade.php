<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGAP BENCANA | Bersama Lebih Siap</title>

    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        :focus-visible { outline: 2px solid #D2002F; outline-offset: 2px; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-white font-poppins text-ink">
    <header class="sticky top-0 z-[1100] border-b-2 border-sigap bg-white">
        <div class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a wire:navigate href="/" class="flex shrink-0 items-center">
                <img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="Logo SIGAP BENCANA" width="144" height="36" class="h-8 w-auto object-contain sm:h-9">
            </a>

            <nav class="hidden items-center gap-6 text-sm md:flex" aria-label="Navigasi utama">
                <a wire:navigate href="/" aria-current="page" class="inline-flex min-h-11 items-center border-b-2 border-sigap font-semibold text-ink">Beranda</a>
                <a wire:navigate href="{{ route('about.index') }}" class="inline-flex min-h-11 items-center font-medium text-gray-600 transition-colors hover:text-sigap">Tentang</a>
                <a wire:navigate href="{{ route('help.index') }}" class="inline-flex min-h-11 items-center font-medium text-gray-600 transition-colors hover:text-sigap">Bantuan</a>
            </nav>

            <div class="flex items-center gap-2">
                <x-theme-toggle />
                <button id="menuButton"
                    type="button"
                    aria-label="Buka menu"
                    aria-expanded="false"
                    aria-controls="mobileMenu"
                    class="inline-flex h-11 w-11 items-center justify-center border border-ink/15 bg-white text-ink transition-colors hover:border-sigap hover:text-sigap md:hidden">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <nav id="mobileMenu" class="hidden border-t border-ink/15 bg-white px-4 py-3 sm:px-6 md:hidden" aria-label="Navigasi mobile">
            <div class="flex flex-col divide-y divide-ink/10 text-sm">
                <a wire:navigate href="/" aria-current="page" class="inline-flex min-h-11 items-center font-semibold text-sigap">Beranda</a>
                <a wire:navigate href="{{ route('about.index') }}" class="inline-flex min-h-11 items-center font-medium text-ink transition-colors hover:text-sigap">Tentang</a>
                <a wire:navigate href="{{ route('help.index') }}" class="inline-flex min-h-11 items-center font-medium text-ink transition-colors hover:text-sigap">Bantuan</a>
            </div>
        </nav>
    </header>

    <main id="welcome-hero-section" wire:transition.navigate class="home-hero-section sigap-graticule-canvas relative flex-1 overflow-hidden bg-white">
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <svg class="hero-contours hero-contours-drift absolute inset-0 h-full w-full" viewBox="0 0 800 600" preserveAspectRatio="xMidYMid slice" fill="none">
                <g stroke="#D50032" stroke-opacity="0.09" stroke-width="1.2">
                    <path d="M250 300 C250 235 300 190 365 190 C430 190 480 235 480 300 C480 365 430 410 365 410 C300 410 250 365 250 300 Z"/>
                    <path d="M190 300 C190 195 265 120 365 120 C465 120 545 195 545 300 C545 405 465 480 365 480 C265 480 190 405 190 300 Z"/>
                    <path d="M130 300 C130 150 235 50 365 50 C495 50 605 150 605 300 C605 450 495 550 365 550 C235 550 130 450 130 300 Z"/>
                </g>
            </svg>
        </div>

        <section class="relative z-10 mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8 lg:py-20" aria-labelledby="landing-heading">
            <div class="grid gap-8 md:grid-cols-12 md:items-stretch lg:gap-12">
                <div class="flex flex-col justify-between md:col-span-6 lg:col-span-5">
                    <div>
                        <div class="relative pt-4 text-xs font-medium">
                            <span class="home-rule-draw absolute inset-x-0 top-0 block h-px bg-ink/15" aria-hidden="true"></span>
                            <div style="--reveal-delay: 40ms" class="home-fade-rise flex items-center gap-3">
                                <span class="tabular-nums text-sigap" aria-hidden="true">00</span>
                                <span class="text-gray-600">Sistem Informasi Kebencanaan</span>
                                <span class="relative ml-auto inline-flex h-2 w-2 items-center justify-center" aria-hidden="true">
                                    <span class="hero-pin-beacon absolute inline-flex h-full w-full rounded-full bg-sigap"></span>
                                    <span class="relative inline-flex h-2 w-2 rounded-full bg-sigap"></span>
                                </span>
                            </div>
                        </div>

                        <h1 id="landing-heading" class="relative mt-6 text-4xl font-semibold leading-[1.04] tracking-tight text-ink sm:text-5xl lg:text-6xl">
                            <span class="invisible block select-none" aria-hidden="true">Bersama<br>Lebih Siap<br>hadapi bencana.</span>
                            <span class="sr-only">Bersama Lebih Siap hadapi bencana.</span>
                            <span class="absolute inset-0 block" aria-hidden="true">
                                <span class="block"><span id="welcome-hero-type-line1">Bersama</span></span>
                                <span class="block"><span id="welcome-hero-type-line2">Lebih Siap</span></span>
                                <span class="block text-sigap"><span id="welcome-hero-type-line3">hadapi bencana.</span><span id="welcome-hero-type-cursor" class="home-type-cursor"></span></span>
                            </span>
                        </h1>

                        <p id="tentang" style="--reveal-delay: 320ms" class="home-fade-rise mt-5 max-w-md text-sm leading-relaxed text-gray-700 sm:text-base">
                            Platform informasi, pemantauan, dan pelaporan bencana demi masyarakat yang lebih tangguh.
                        </p>
                    </div>

                    <div class="mt-8">
                        <div style="--reveal-delay: 420ms" class="home-fade-rise flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <a wire:navigate href="/login" class="inline-flex min-h-12 items-center justify-center bg-sigap px-7 py-3 text-sm font-medium text-white transition-colors hover:bg-red-800 active:bg-red-900">
                                Masuk
                            </a>
                            <a wire:navigate href="/register" class="inline-flex min-h-12 items-center justify-center border border-ink/15 bg-white px-7 py-3 text-sm font-medium text-ink transition-colors hover:border-sigap hover:text-sigap">
                                Daftar Akun
                            </a>
                        </div>

                        <div style="--reveal-delay: 500ms" class="home-fade-rise mt-6 border-t border-ink/15 pt-4">
                            <a wire:navigate href="{{ route('disaster-alerts.index') }}"
                               class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-gray-700 transition-colors hover:text-sigap"
                               aria-label="Masuk sebagai Guest untuk melihat informasi publik">
                                <span>Masuk sebagai <span class="font-semibold text-sigap underline decoration-sigap/60 underline-offset-4">Guest</span></span>
                                <svg class="h-3.5 w-3.5 shrink-0 text-sigap" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                <figure class="flex flex-col md:col-span-6 lg:col-span-7">
                    <div id="welcome-hero-stage"
                         role="region"
                         aria-roledescription="carousel"
                         aria-label="Fitur utama SIGAP BENCANA"
                         class="hero-showcase-stage relative flex flex-1 flex-col items-center justify-center overflow-hidden px-1 py-2 sm:min-h-[410px] sm:px-2 lg:min-h-[452px]">
                        {{-- Subtle concentric radar rings floating directly over the graticule canvas --}}
                        <svg class="hero-radar-sweep pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 640 460" fill="none" aria-hidden="true">
                            <g stroke="#D50032" stroke-opacity="0.16" stroke-width="1">
                                <circle cx="320" cy="230" r="118"/>
                                <circle cx="320" cy="230" r="180" stroke-dasharray="4 6"/>
                                <circle cx="320" cy="230" r="242" stroke-opacity="0.10"/>
                            </g>
                        </svg>

                        {{-- Top Swiss editorial telemetry bar --}}
                        <div class="pointer-events-none relative z-30 flex w-full items-center justify-between border-t border-ink/15 pt-4 text-[11px] font-medium tracking-wide text-gray-600">
                            <span class="inline-flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-sigap" aria-hidden="true"></span>
                                <span id="welcome-orbit-counter" class="tabular-nums text-ink">01 / 04</span>
                                <span class="hidden sm:inline text-gray-500">· Modul Siaga</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-gray-500">
                                <svg class="h-3.5 w-3.5 text-sigap" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 5v14M7 14l5 5 5-5"/>
                                </svg>
                                <span>Scroll untuk memutar</span>
                            </span>
                        </div>

                        {{-- Scroll-Reactive 3D Orbital Carousel --}}
                        <div id="welcome-orbit-track" class="relative z-20 mt-2 h-[330px] w-full select-none sm:h-[348px]">
                            {{-- Card 01: Peta Risiko IRBI --}}
                            <article data-orbit-card="0" data-orbit-state="front" class="home-editorial-dark welcome-orbit-card overflow-hidden border border-white/15 bg-[#171B24]/95 text-white backdrop-blur-md">
                                <div class="h-1 w-full bg-sigap" aria-hidden="true"></div>
                                <div class="p-4 sm:p-5">
                                    <div class="flex items-center justify-between text-[11px] font-medium">
                                        <span class="tabular-nums text-[#FF6B85]">01 · PETA RISIKO</span>
                                        <span class="border border-white/15 bg-white/5 px-2 py-0.5 text-[10px] text-white/80">IRBI 2025</span>
                                    </div>
                                    <h3 class="mt-2.5 text-lg font-semibold leading-tight tracking-tight text-white">Peta Risiko Multi-Bahaya</h3>
                                    <p class="mt-1.5 text-xs leading-relaxed text-white/70">Lihat indeks risiko banjir, gempa, dan longsor hingga tingkat kabupaten &amp; kota.</p>

                                    {{-- Mini choropleth preview --}}
                                    <div class="mt-3.5 overflow-hidden border border-white/10 bg-[#11151E]">
                                        <svg class="h-24 w-full" viewBox="0 0 260 96" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                            <rect width="260" height="96" fill="#1b212e"/>
                                            <g stroke="#ffffff" stroke-opacity="0.16" stroke-width="1">
                                                <path d="M10,12 L88,8 L104,48 L42,60 L8,42 Z" fill="#15803d" fill-opacity="0.72"/>
                                                <path d="M88,8 L168,14 L154,58 L104,48 Z" fill="#eab308" fill-opacity="0.78"/>
                                                <path d="M168,14 L248,10 L252,66 L154,58 Z" fill="#dc2626" fill-opacity="0.86"/>
                                                <path d="M42,60 L132,54 L148,92 L34,90 Z" fill="#f97316" fill-opacity="0.8"/>
                                                <path d="M132,54 L236,64 L244,92 L148,92 Z" fill="#b91c1c" fill-opacity="0.76"/>
                                            </g>
                                            <circle cx="196" cy="40" r="6" fill="#D50032" stroke="#ffffff" stroke-width="2"/>
                                        </svg>
                                        <div class="flex items-center justify-between border-t border-white/10 px-3 py-1.5 text-[10px] text-white/75">
                                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-red-500"></span>Tinggi</span>
                                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-400"></span>Sedang</span>
                                            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Rendah</span>
                                        </div>
                                    </div>

                                    <a data-navigate-ignore href="{{ route('risk-map.index') }}"
                                       class="mt-4 inline-flex min-h-10 w-full items-center justify-between border border-white/15 bg-white/5 px-3.5 text-xs font-medium text-white transition-colors hover:border-sigap hover:bg-sigap">
                                        <span>Buka Peta Risiko</span>
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 12h14M13 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </article>

                            {{-- Card 02: Peringatan Dini --}}
                            <article data-orbit-card="1" data-orbit-state="side" class="home-editorial-dark welcome-orbit-card overflow-hidden border border-white/15 bg-[#171B24]/95 text-white backdrop-blur-md">
                                <div class="h-1 w-full bg-[#F59E0B]" aria-hidden="true"></div>
                                <div class="p-4 sm:p-5">
                                    <div class="flex items-center justify-between text-[11px] font-medium">
                                        <span class="tabular-nums text-[#FBBF24]">02 · PERINGATAN DINI</span>
                                        <span class="inline-flex items-center gap-1.5 border border-amber-400/30 bg-amber-400/10 px-2 py-0.5 text-[10px] text-amber-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>BMKG · BNPB
                                        </span>
                                    </div>
                                    <h3 class="mt-2.5 text-lg font-semibold leading-tight tracking-tight text-white">Peringatan Cuaca &amp; Gempa</h3>
                                    <p class="mt-1.5 text-xs leading-relaxed text-white/70">Pantau status kewaspadaan resmi secara langsung sesuai wilayah lokasi Anda.</p>

                                    {{-- Swiss severity meter preview --}}
                                    <div class="mt-3.5 border border-white/10 bg-[#11151E] p-3">
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="text-white/60">Skala Status</span>
                                            <span class="font-semibold text-amber-300">Waspada → Awas</span>
                                        </div>
                                        <div class="mt-2.5 grid grid-cols-3 gap-1.5" aria-hidden="true">
                                            <div>
                                                <span class="block h-1.5 bg-amber-400"></span>
                                                <span class="mt-1 block text-[10px] text-white/75">Waspada</span>
                                            </div>
                                            <div>
                                                <span class="block h-1.5 bg-orange-500"></span>
                                                <span class="mt-1 block text-[10px] text-white/75">Siaga</span>
                                            </div>
                                            <div>
                                                <span class="block h-1.5 bg-sigap"></span>
                                                <span class="mt-1 block text-[10px] text-white/75">Awas</span>
                                            </div>
                                        </div>
                                        <p class="mt-2.5 border-t border-white/10 pt-2 text-[11px] text-white/65">Pembaruan otomatis dari kanal resmi kebencanaan.</p>
                                    </div>

                                    <a wire:navigate href="{{ route('disaster-alerts.index') }}"
                                       class="mt-4 inline-flex min-h-10 w-full items-center justify-between border border-white/15 bg-white/5 px-3.5 text-xs font-medium text-white transition-colors hover:border-sigap hover:bg-sigap">
                                        <span>Pantau Peringatan</span>
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 12h14M13 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </article>

                            {{-- Card 03: Tempat Evakuasi --}}
                            <article data-orbit-card="2" data-orbit-state="back" class="home-editorial-dark welcome-orbit-card overflow-hidden border border-white/15 bg-[#171B24]/95 text-white backdrop-blur-md">
                                <div class="h-1 w-full bg-[#10B981]" aria-hidden="true"></div>
                                <div class="p-4 sm:p-5">
                                    <div class="flex items-center justify-between text-[11px] font-medium">
                                        <span class="tabular-nums text-emerald-400">03 · EVAKUASI</span>
                                        <span class="border border-emerald-400/25 bg-emerald-400/10 px-2 py-0.5 text-[10px] text-emerald-200">Rute Aman</span>
                                    </div>
                                    <h3 class="mt-2.5 text-lg font-semibold leading-tight tracking-tight text-white">Tempat Evakuasi Terdekat</h3>
                                    <p class="mt-1.5 text-xs leading-relaxed text-white/70">Temukan posko pengungsian, kapasitas, dan panduan arah aman dari lokasi Anda.</p>

                                    {{-- Minimal route graphic --}}
                                    <div class="mt-3.5 border border-white/10 bg-[#11151E] p-3">
                                        <svg class="h-16 w-full" viewBox="0 0 240 64" fill="none" aria-hidden="true">
                                            <path d="M24 46 C 72 46, 86 18, 134 24 S 184 36, 212 18" stroke="#10B981" stroke-width="2" stroke-dasharray="4 4"/>
                                            <circle cx="24" cy="46" r="5" fill="#3B82F6" stroke="#FFFFFF" stroke-width="2"/>
                                            <circle cx="212" cy="18" r="7" fill="#D50032" stroke="#FFFFFF" stroke-width="2"/>
                                        </svg>
                                        <div class="mt-1 flex items-center justify-between border-t border-white/10 pt-2 text-[10px] text-white/70">
                                            <span>Lokasi Anda</span>
                                            <span class="font-medium text-emerald-300">Posko Terverifikasi</span>
                                        </div>
                                    </div>

                                    <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}"
                                       class="mt-4 inline-flex min-h-10 w-full items-center justify-between border border-white/15 bg-white/5 px-3.5 text-xs font-medium text-white transition-colors hover:border-sigap hover:bg-sigap">
                                        <span>Cari Titik Evakuasi</span>
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 12h14M13 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </article>

                            {{-- Card 04: Lapor Kejadian & SOS 112 --}}
                            <article data-orbit-card="3" data-orbit-state="side" class="home-editorial-dark welcome-orbit-card overflow-hidden border border-white/15 bg-[#171B24]/95 text-white backdrop-blur-md">
                                <div class="h-1 w-full bg-sigap" aria-hidden="true"></div>
                                <div class="p-4 sm:p-5">
                                    <div class="flex items-center justify-between text-[11px] font-medium">
                                        <span class="tabular-nums text-[#FF6B85]">04 · TANGGAP DARURAT</span>
                                        <span class="bg-sigap px-2 py-0.5 text-[10px] font-semibold text-white">SOS 112</span>
                                    </div>
                                    <h3 class="mt-2.5 text-lg font-semibold leading-tight tracking-tight text-white">Lapor Kejadian &amp; SOS</h3>
                                    <p class="mt-1.5 text-xs leading-relaxed text-white/70">Kirim laporan kejadian disertai koordinat GPS atau aktifkan sinyal SOS ke petugas.</p>

                                    {{-- SOS dispatch preview --}}
                                    <div class="mt-3.5 flex items-center gap-3 border border-sigap/35 bg-sigap/15 p-3">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-sigap text-xs font-bold tracking-wider text-white ring-4 ring-sigap/30">SOS</span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-white">Respon Cepat Petugas</p>
                                            <p class="mt-0.5 text-[11px] leading-snug text-white/75">Terhubung dengan BPBD &amp; tim lapangan saat darurat.</p>
                                        </div>
                                    </div>

                                    <a wire:navigate href="/login"
                                       class="mt-4 inline-flex min-h-10 w-full items-center justify-between bg-sigap px-3.5 text-xs font-medium text-white transition-colors hover:bg-red-800">
                                        <span>Masuk untuk Melapor</span>
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 12h14M13 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </article>
                        </div>

                        {{-- Bottom index dots --}}
                        <div class="relative z-30 mt-2 flex items-center gap-2" role="tablist" aria-label="Pilih kartu fitur">
                            <button type="button" data-orbit-dot="0" role="tab" aria-selected="true" aria-label="Kartu 1: Peta Risiko IRBI" class="welcome-orbit-dot h-1.5 w-1.5 rounded-full transition-all duration-300 hover:opacity-80"></button>
                            <button type="button" data-orbit-dot="1" role="tab" aria-selected="false" aria-label="Kartu 2: Peringatan Dini" class="welcome-orbit-dot h-1.5 w-1.5 rounded-full transition-all duration-300 hover:opacity-80"></button>
                            <button type="button" data-orbit-dot="2" role="tab" aria-selected="false" aria-label="Kartu 3: Tempat Evakuasi" class="welcome-orbit-dot h-1.5 w-1.5 rounded-full transition-all duration-300 hover:opacity-80"></button>
                            <button type="button" data-orbit-dot="3" role="tab" aria-selected="false" aria-label="Kartu 4: Lapor Kejadian & SOS" class="welcome-orbit-dot h-1.5 w-1.5 rounded-full transition-all duration-300 hover:opacity-80"></button>
                        </div>
                    </div>

                    <figcaption class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-ink/15 pt-3 text-xs">
                        <span id="welcome-orbit-caption" class="font-medium text-ink">01 · Peta Risiko Multi-Bahaya</span>
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-gray-500">
                            <button id="welcome-orbit-prev"
                                    type="button"
                                    aria-label="Kartu sebelumnya"
                                    title="Kartu sebelumnya"
                                    class="inline-flex h-8 w-8 items-center justify-center border border-ink/15 text-ink transition-colors hover:border-sigap hover:text-sigap">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M15 18l-6-6 6-6"/>
                                </svg>
                            </button>
                            <button id="welcome-orbit-next"
                                    type="button"
                                    aria-label="Kartu berikutnya"
                                    title="Kartu berikutnya"
                                    class="inline-flex h-8 w-8 items-center justify-center border border-ink/15 text-ink transition-colors hover:border-sigap hover:text-sigap">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 18l6-6-6-6"/>
                                </svg>
                            </button>
                            <button id="welcome-hero-motion-toggle"
                                    type="button"
                                    aria-pressed="false"
                                    aria-label="Jeda animasi"
                                    title="Jeda animasi"
                                    class="inline-flex h-8 w-8 items-center justify-center border border-ink/15 text-ink transition-colors hover:border-sigap hover:text-sigap">
                                <svg data-motion-icon="pause" class="h-3 w-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <rect x="6" y="4" width="4" height="16"/>
                                    <rect x="14" y="4" width="4" height="16"/>
                                </svg>
                                <svg data-motion-icon="play" class="hidden h-3 w-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <polygon points="6,4 20,12 6,20"/>
                                </svg>
                            </button>
                        </span>
                    </figcaption>
                </figure>
            </div>

            <div class="mt-12 grid border-t border-ink/15 sm:grid-cols-3 lg:mt-16" aria-label="Akses informasi publik">
                <a wire:navigate href="{{ route('disaster-alerts.index') }}" class="group flex flex-col justify-between gap-2 border-b border-ink/15 py-5 sm:border-b-0 sm:pr-6">
                    <span class="text-xs font-medium tabular-nums text-sigap" aria-hidden="true">01</span>
                    <div>
                        <h2 class="text-base font-semibold text-ink transition-colors group-hover:text-sigap">
                            <span class="home-type-mask"><span data-typo-anim class="typo-anim-mask block">Peringatan Dini</span></span>
                        </h2>
                        <p class="mt-1 text-sm leading-relaxed text-gray-600">Pantau peringatan cuaca, gempa, dan perkembangan resmi.</p>
                    </div>
                </a>
                <a data-navigate-ignore href="{{ route('risk-map.index') }}" class="group flex flex-col justify-between gap-2 border-b border-ink/15 py-5 sm:border-b-0 sm:border-l sm:border-ink/15 sm:px-6">
                    <span class="text-xs font-medium tabular-nums text-sigap" aria-hidden="true">02</span>
                    <div>
                        <h2 data-typo-anim class="typo-anim-wipe inline-block text-base font-semibold text-ink transition-colors group-hover:text-sigap">Peta Risiko</h2>
                        <p class="mt-1 text-sm leading-relaxed text-gray-600">Lihat indeks risiko bencana IRBI di tingkat kabupaten dan kota.</p>
                    </div>
                </a>
                <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="group flex flex-col justify-between gap-2 py-5 sm:border-l sm:border-ink/15 sm:pl-6">
                    <span class="text-xs font-medium tabular-nums text-sigap" aria-hidden="true">03</span>
                    <div>
                        <h2 data-typo-anim class="typo-anim-track inline-block text-base font-semibold text-ink transition-colors group-hover:text-sigap">Tempat Evakuasi</h2>
                        <p class="mt-1 text-sm leading-relaxed text-gray-600">Temukan lokasi evakuasi terdekat sebagai langkah kesiapsiagaan.</p>
                    </div>
                </a>
            </div>
        </section>
    </main>

    <footer id="bantuan" class="border-t border-ink/15 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-gray-600 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>SIGAP BENCANA &copy; 2026. Siaga, Tanggap, Selamat.</p>
            <div class="flex flex-wrap items-center gap-5">
                <a wire:navigate href="{{ route('about.index') }}" class="inline-flex min-h-11 items-center hover:text-sigap">Tentang</a>
                <a wire:navigate href="{{ route('help.index') }}" class="inline-flex min-h-11 items-center hover:text-sigap">Pusat Bantuan</a>
            </div>
        </div>
    </footer>

    <script>
        (() => {
            const menuButton = document.getElementById('menuButton');
            const mobileMenu = document.getElementById('mobileMenu');

            if (menuButton && mobileMenu) {
                const closeMenu = () => {
                    mobileMenu.classList.add('hidden');
                    menuButton.setAttribute('aria-expanded', 'false');
                };

                menuButton.addEventListener('click', () => {
                    const isHidden = mobileMenu.classList.toggle('hidden');
                    menuButton.setAttribute('aria-expanded', String(!isHidden));
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeMenu();
                    }
                });
            }

            const heroSection = document.getElementById('welcome-hero-section');
            const heroStage = document.getElementById('welcome-hero-stage');
            const motionToggle = document.getElementById('welcome-hero-motion-toggle');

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
                    motionToggle.querySelector('[data-motion-icon="pause"]')?.classList.toggle('hidden', paused);
                    motionToggle.querySelector('[data-motion-icon="play"]')?.classList.toggle('hidden', !paused);
                });
            }

            const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const line1El = document.getElementById('welcome-hero-type-line1');
            const line2El = document.getElementById('welcome-hero-type-line2');
            const line3El = document.getElementById('welcome-hero-type-line3');
            const cursorEl = document.getElementById('welcome-hero-type-cursor');

            if (line1El && line2El && line3El && cursorEl && !reducedMotion) {
                const lines = [
                    { el: line1El, text: 'Bersama', speed: 52, pauseAfter: 140 },
                    { el: line2El, text: 'Lebih Siap', speed: 50, pauseAfter: 160 },
                    { el: line3El, text: 'hadapi bencana.', speed: 52, pauseAfter: 0 },
                ];

                lines.forEach(({ el }) => {
                    el.textContent = '';
                });
                line1El.after(cursorEl);

                let lineIndex = 0;
                let charIndex = 0;
                let typeTimerId = null;

                const stepType = () => {
                    const current = lines[lineIndex];
                    if (!current) return;

                    if (charIndex < current.text.length) {
                        current.el.textContent += current.text.charAt(charIndex++);
                        typeTimerId = window.setTimeout(stepType, current.speed);
                    } else if (lineIndex < lines.length - 1) {
                        lineIndex++;
                        charIndex = 0;
                        lines[lineIndex].el.after(cursorEl);
                        typeTimerId = window.setTimeout(stepType, current.pauseAfter);
                    }
                };

                typeTimerId = window.setTimeout(stepType, 140);
                document.addEventListener('livewire:navigating', () => {
                    if (typeTimerId) window.clearTimeout(typeTimerId);
                }, { once: true });
            }

            const headings = [...document.querySelectorAll('[data-typo-anim]')];
            if (headings.length > 0 && !reducedMotion && 'IntersectionObserver' in window) {
                const typoObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-animated');
                            typoObserver.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.2 });

                headings.forEach((el) => typoObserver.observe(el));
                document.addEventListener('livewire:navigating', () => typoObserver.disconnect(), { once: true });
            }

            const orbitTrack = document.getElementById('welcome-orbit-track');
            const orbitCards = orbitTrack ? [...orbitTrack.querySelectorAll('[data-orbit-card]')] : [];
            const orbitDots = [...document.querySelectorAll('[data-orbit-dot]')];
            const orbitCounter = document.getElementById('welcome-orbit-counter');
            const orbitCaption = document.getElementById('welcome-orbit-caption');
            const orbitPrev = document.getElementById('welcome-orbit-prev');
            const orbitNext = document.getElementById('welcome-orbit-next');

            if (orbitTrack && orbitCards.length > 0) {
                const captions = [
                    '01 · Peta Risiko Multi-Bahaya',
                    '02 · Peringatan Cuaca & Gempa',
                    '03 · Tempat Evakuasi Terdekat',
                    '04 · Lapor Kejadian & SOS 112',
                ];
                const stepDeg = 360 / orbitCards.length;
                let currentAngle = 0;
                let targetAngle = 0;
                let rafId = null;
                let snapTimerId = null;
                let lastScrollY = window.scrollY;
                let lastWheelAt = 0;
                let touchStartX = null;

                const normalizeShortest = (deg) => ((deg % 360) + 540) % 360 - 180;

                const updateActiveIndicators = () => {
                    const snappedIndex = ((Math.round(targetAngle / stepDeg) % orbitCards.length) + orbitCards.length) % orbitCards.length;
                    if (orbitCounter) {
                        orbitCounter.textContent = String(snappedIndex + 1).padStart(2, '0') + ' / 0' + orbitCards.length;
                    }
                    if (orbitCaption) {
                        orbitCaption.textContent = captions[snappedIndex] || '';
                    }
                    orbitDots.forEach((dot, idx) => {
                        dot.setAttribute('aria-selected', String(idx === snappedIndex));
                    });
                };

                const renderOrbit = () => {
                    const width = orbitTrack.clientWidth || 520;
                    const radiusX = Math.min(185, Math.max(96, width * 0.32));

                    orbitCards.forEach((card, index) => {
                        const relDeg = normalizeShortest(index * stepDeg - currentAngle);
                        const rad = (relDeg * Math.PI) / 180;
                        const depth = Math.cos(rad);
                        const x = Math.sin(rad) * radiusX;
                        const y = (1 - depth) * 14;
                        const scale = 0.72 + ((depth + 1) / 2) * 0.28;
                        const rotateY = -Math.sin(rad) * 26;
                        const opacity = depth < -0.35 ? 0.14 : 0.42 + ((depth + 1) / 2) * 0.58;
                        const zIndex = Math.round((depth + 1) * 15) + 5;
                        const state = Math.abs(relDeg) < 35 ? 'front' : (depth < -0.35 ? 'back' : 'side');

                        card.dataset.orbitState = state;
                        card.style.zIndex = String(zIndex);
                        card.style.opacity = opacity.toFixed(3);
                        card.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) perspective(1000px) rotateY(${rotateY.toFixed(1)}deg) scale(${scale.toFixed(3)})`;
                    });
                };

                const animateOrbit = () => {
                    const diff = targetAngle - currentAngle;
                    if (reducedMotion || Math.abs(diff) < 0.08) {
                        currentAngle = targetAngle;
                        renderOrbit();
                        rafId = null;
                        return;
                    }

                    currentAngle += diff * 0.14;
                    renderOrbit();
                    rafId = window.requestAnimationFrame(animateOrbit);
                };

                const requestOrbitRender = () => {
                    updateActiveIndicators();
                    if (reducedMotion) {
                        currentAngle = targetAngle;
                        renderOrbit();
                        return;
                    }
                    if (!rafId) {
                        rafId = window.requestAnimationFrame(animateOrbit);
                    }
                };

                const scheduleMagneticSnap = (delay = 170) => {
                    window.clearTimeout(snapTimerId);
                    snapTimerId = window.setTimeout(() => {
                        targetAngle = Math.round(targetAngle / stepDeg) * stepDeg;
                        requestOrbitRender();
                    }, delay);
                };

                const rotateToIndex = (index) => {
                    window.clearTimeout(snapTimerId);
                    const currentMod = ((targetAngle % 360) + 360) % 360;
                    const desired = index * stepDeg;
                    const delta = normalizeShortest(desired - currentMod);
                    targetAngle += delta;
                    requestOrbitRender();
                };

                const onWindowScroll = () => {
                    const nextScrollY = window.scrollY;
                    const deltaY = nextScrollY - lastScrollY;
                    lastScrollY = nextScrollY;

                    if (Math.abs(deltaY) < 0.5 || Date.now() - lastWheelAt < 45) {
                        return;
                    }

                    targetAngle += deltaY * 0.42;
                    requestOrbitRender();
                    scheduleMagneticSnap(180);
                };

                const onWindowWheel = (event) => {
                    if (Math.abs(event.deltaY) < 1) {
                        return;
                    }

                    const insideStage = heroStage?.contains(event.target);
                    const hasScrollRoom = document.documentElement.scrollHeight > window.innerHeight + 60;

                    if (!insideStage && hasScrollRoom) {
                        return;
                    }

                    lastWheelAt = Date.now();
                    const clamped = Math.max(-85, Math.min(85, event.deltaY * 0.34));
                    targetAngle += clamped;
                    requestOrbitRender();
                    scheduleMagneticSnap(170);
                };

                const onResize = () => renderOrbit();

                orbitCards.forEach((card, index) => {
                    card.addEventListener('click', (event) => {
                        if (card.dataset.orbitState !== 'front') {
                            event.preventDefault();
                            rotateToIndex(index);
                        }
                    });
                });

                orbitDots.forEach((dot, index) => {
                    dot.addEventListener('click', () => rotateToIndex(index));
                });

                orbitPrev?.addEventListener('click', () => {
                    window.clearTimeout(snapTimerId);
                    targetAngle = Math.round(targetAngle / stepDeg) * stepDeg - stepDeg;
                    requestOrbitRender();
                });

                orbitNext?.addEventListener('click', () => {
                    window.clearTimeout(snapTimerId);
                    targetAngle = Math.round(targetAngle / stepDeg) * stepDeg + stepDeg;
                    requestOrbitRender();
                });

                orbitTrack.addEventListener('touchstart', (event) => {
                    touchStartX = event.touches[0]?.clientX ?? null;
                }, { passive: true });

                orbitTrack.addEventListener('touchend', (event) => {
                    if (touchStartX === null) return;
                    const endX = event.changedTouches[0]?.clientX ?? touchStartX;
                    const diffX = touchStartX - endX;
                    touchStartX = null;

                    if (Math.abs(diffX) > 36) {
                        window.clearTimeout(snapTimerId);
                        targetAngle = Math.round(targetAngle / stepDeg) * stepDeg + (diffX > 0 ? stepDeg : -stepDeg);
                        requestOrbitRender();
                    }
                }, { passive: true });

                window.addEventListener('scroll', onWindowScroll, { passive: true });
                window.addEventListener('wheel', onWindowWheel, { passive: true });
                window.addEventListener('resize', onResize, { passive: true });

                renderOrbit();
                updateActiveIndicators();

                document.addEventListener('livewire:navigating', () => {
                    if (rafId) window.cancelAnimationFrame(rafId);
                    window.clearTimeout(snapTimerId);
                    window.removeEventListener('scroll', onWindowScroll);
                    window.removeEventListener('wheel', onWindowWheel);
                    window.removeEventListener('resize', onResize);
                }, { once: true });
            }
        })();
    </script>
</body>
</html>
