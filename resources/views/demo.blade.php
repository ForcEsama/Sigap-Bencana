@php
    $rawApkUrl = trim((string) config('app.demo_apk_download_url', ''));
    $apkDownloadUrl = ($rawApkUrl !== '' && filter_var($rawApkUrl, FILTER_VALIDATE_URL) !== false && preg_match('/^https?:\/\//i', $rawApkUrl))
        ? $rawApkUrl
        : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demo Pameran | SIGAP BENCANA</title>
    <meta name="description" content="Akses cepat demo website SIGAP BENCANA dan unduhan APK Android untuk pengunjung pameran.">

    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        :focus-visible { outline: 2px solid #D50032; outline-offset: 2px; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-white font-poppins text-ink">
    <header class="sticky top-0 z-[1100] border-b-2 border-sigap bg-white">
        <div class="mx-auto flex min-h-16 max-w-2xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a wire:navigate href="{{ route('landing') }}" class="flex shrink-0 items-center" aria-label="SIGAP BENCANA">
                <img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="Logo SIGAP BENCANA" width="144" height="36" class="h-8 w-auto object-contain">
            </a>

            <div class="flex items-center gap-2.5">
                <span class="hidden border border-ink/15 px-2.5 py-1 text-[11px] font-semibold tracking-wide text-gray-600 sm:inline-flex">
                    AKSES PAMERAN
                </span>
                <x-theme-toggle />
            </div>
        </div>
    </header>

    <main wire:transition.navigate class="sigap-graticule-canvas relative flex flex-1 flex-col justify-center bg-white">
        <section class="mx-auto w-full max-w-2xl px-4 py-8 sm:px-6 sm:py-12" aria-labelledby="demo-heading">
            {{-- Swiss Editorial Header --}}
            <div class="border-t border-ink/15 pt-4">
                <div class="flex items-center justify-between gap-3 text-xs font-medium">
                    <span class="inline-flex items-center gap-2.5">
                        <span class="tabular-nums font-semibold text-sigap" aria-hidden="true">00</span>
                        <span class="text-gray-600">Portal Demo Pameran</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-sigap">
                        <span class="h-2 w-2 rounded-full bg-sigap" aria-hidden="true"></span>
                        <span>Online</span>
                    </span>
                </div>

                <h1 id="demo-heading" class="mt-4 text-3xl font-semibold leading-[1.08] tracking-tight text-ink sm:text-4xl">
                    Coba langsung<br>
                    <span class="text-sigap">SIGAP BENCANA.</span>
                </h1>

                <p class="mt-3 max-w-xl text-sm leading-relaxed text-gray-700">
                    Platform informasi kebencanaan, pemantauan peringatan dini BMKG &amp; BNPB, peta risiko IRBI, pelaporan warga, dan layanan tanggap darurat.
                </p>
            </div>

            {{-- Primary Action Stack (Mobile-First Touch Targets >= 48px) --}}
            <div class="mt-7 space-y-3">
                <a wire:navigate href="{{ route('landing') }}"
                   class="group flex min-h-14 w-full items-center justify-between gap-4 bg-sigap px-5 py-3.5 text-white transition-colors hover:bg-red-800 active:bg-red-900">
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold">Buka Demo Website</span>
                        <span class="mt-0.5 block text-xs text-white/85">Langsung jelajahi beranda, peta risiko, dan peringatan dini</span>
                    </span>
                    <svg class="h-5 w-5 shrink-0 transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 5l7 7-7 7"/>
                    </svg>
                </a>

                @if ($apkDownloadUrl !== null)
                    <a href="{{ $apkDownloadUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="group flex min-h-14 w-full items-center justify-between gap-4 border border-ink/20 bg-white px-5 py-3.5 text-ink transition-colors hover:border-sigap hover:bg-blush/50">
                        <span class="flex min-w-0 items-center gap-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center bg-blush text-sigap" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7 10 12 15 17 10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-ink">Unduh APK Android</span>
                                <span class="mt-0.5 block text-xs text-gray-600">Aplikasi mobile Flutter · rilis resmi pameran</span>
                            </span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-sigap transition-transform group-hover:translate-y-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M7 17 17 7M7 7h10v10"/>
                        </svg>
                    </a>
                @else
                    <div role="status" class="flex items-start gap-3.5 border border-ink/15 border-l-2 border-l-sigap bg-blush/60 px-4 py-3.5 text-ink">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center bg-white text-sigap" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="5" y="2" width="14" height="20" rx="2" ry="2"/>
                                <line x1="12" y1="18" x2="12.01" y2="18"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">Unduh APK Android belum ditautkan</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-gray-700">
                                Tautan rilis APK belum dikonfigurasi pada server ini. Silakan gunakan tombol <strong>Buka Demo Website</strong> di atas untuk mencoba seluruh fitur langsung dari browser ponsel Anda.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Direct Public Feature Shortcuts --}}
            <div class="mt-8 border-t border-ink/15 pt-5">
                <div class="flex items-center gap-2.5 text-xs font-medium">
                    <span class="tabular-nums font-semibold text-sigap" aria-hidden="true">01</span>
                    <span class="text-gray-600">Pintasan Fitur Publik (Tanpa Login)</span>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <a wire:navigate href="{{ route('disaster-alerts.index') }}"
                       class="group flex min-h-12 flex-col justify-between border border-ink/15 bg-white p-3.5 transition-colors hover:border-sigap">
                        <span class="text-[11px] font-semibold tabular-nums text-sigap">01</span>
                        <span class="mt-2 text-sm font-semibold text-ink group-hover:text-sigap">Peringatan Dini</span>
                        <span class="mt-0.5 text-xs text-gray-600">Feed resmi BMKG &amp; BNPB</span>
                    </a>

                    <a data-navigate-ignore href="{{ route('risk-map.index') }}"
                       class="group flex min-h-12 flex-col justify-between border border-ink/15 bg-white p-3.5 transition-colors hover:border-sigap">
                        <span class="text-[11px] font-semibold tabular-nums text-sigap">02</span>
                        <span class="mt-2 text-sm font-semibold text-ink group-hover:text-sigap">Peta Risiko IRBI</span>
                        <span class="mt-0.5 text-xs text-gray-600">Indeks risiko wilayah</span>
                    </a>

                    <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}"
                       class="group flex min-h-12 flex-col justify-between border border-ink/15 bg-white p-3.5 transition-colors hover:border-sigap">
                        <span class="text-[11px] font-semibold tabular-nums text-sigap">03</span>
                        <span class="mt-2 text-sm font-semibold text-ink group-hover:text-sigap">Tempat Evakuasi</span>
                        <span class="mt-0.5 text-xs text-gray-600">Posko aman terdekat</span>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-ink/15 bg-white">
        <div class="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-xs text-gray-600 sm:px-6">
            <p>SIGAP BENCANA &copy; 2026 · Siaga, Tanggap, Selamat.</p>
            <a wire:navigate href="{{ route('about.index') }}" class="font-medium text-sigap hover:underline">Tentang Proyek</a>
        </div>
    </footer>
</body>
</html>
