<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peringatan Bencana - SIGAP BENCANA</title>
    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: Poppins, sans-serif; }
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        @media (max-width: 1023px) {
            #sidebar { display: none; }
            #sidebar.open { display: flex; position: fixed; inset: 0 auto 0 0; z-index: 50; width: min(270px, 86vw); overflow-y: auto; box-shadow: 10px 0 30px #0002; }
        }
    </style>
</head>
<body class="min-h-screen bg-blush text-[#181818]">
<div class="min-h-screen lg:flex">
    @auth
        <aside id="sidebar" class="hidden w-[238px] shrink-0 flex-col bg-white px-5 py-6 lg:flex">
            <div class="mb-7 flex items-center justify-between px-2">
                <a data-navigate-ignore href="{{ route('home') }}"><img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" class="h-12 w-auto"></a>
                <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg hover:bg-rose-50 lg:hidden" onclick="toggleMenu()" aria-label="Tutup menu"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <nav class="flex flex-col gap-1 text-[15px]" aria-label="Navigasi utama">
                <a data-navigate-ignore class="nav-item" href="{{ route('home') }}"><i class="fa-solid fa-house w-5 text-center"></i>Home</a>
                @include('components.operational-dashboard-link')
                <a wire:navigate class="nav-item active" href="{{ route('disaster-alerts.index') }}" aria-current="page"><i class="fa-solid fa-triangle-exclamation w-5 text-center"></i>Peringatan Bencana</a>
                <a data-navigate-ignore class="nav-item" href="{{ route('risk-map.index') }}"><i class="fa-solid fa-map-location-dot w-5 text-center"></i>Peta Risiko</a>
                <a wire:navigate class="nav-item" href="{{ route('reports.create') }}"><i class="fa-solid fa-file-circle-plus w-5 text-center"></i>Lapor Kejadian</a>
                <a wire:navigate class="nav-item" href="{{ route('reports.index') }}"><i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>Riwayat Laporan Saya</a>
                <a data-navigate-ignore class="nav-item" href="{{ route('evacuation-posts.index') }}"><i class="fa-solid fa-tent w-5 text-center"></i>Tempat Evakuasi</a>
                <a wire:navigate class="nav-item" href="{{ route('sos.create') }}"><i class="fa-regular fa-circle-dot w-5 text-center"></i>SOS</a>
                <a wire:navigate class="nav-item" href="{{ route('news-education.index') }}"><i class="fa-solid fa-newspaper w-5 text-center"></i>Berita &amp; Edukasi</a>
                <a wire:navigate class="nav-item" href="{{ route('emergency-contacts.index') }}"><i class="fa-solid fa-phone w-5 text-center"></i>Kontak Darurat</a>
                <a wire:navigate class="nav-item" href="{{ route('about.index') }}"><i class="fa-solid fa-circle-exclamation w-5 text-center"></i>Tentang</a>
                <a wire:navigate class="nav-item" href="{{ route('help.index') }}"><i class="fa-regular fa-circle-question w-5 text-center"></i>Bantuan</a>
                <a wire:navigate class="nav-item" href="{{ route('profile.edit') }}"><i class="fa-regular fa-user w-5 text-center"></i>Profil</a>
                <form action="{{ route('logout') }}" method="POST" class="mt-1">
                    @csrf
                    <button class="nav-item w-full text-left" type="submit"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i>Keluar</button>
                </form>
            </nav>
        </aside>
    @else
        <x-guest-sidebar active="warnings" />
    @endauth

    <main wire:transition.navigate class="min-w-0 flex-1 px-4 py-5 sm:px-7 lg:px-10 lg:py-7">
        <x-context-bar :title="'Peringatan Bencana'" />

        @php
            $warningCount = $kindCounts['warning'];
            $incidentCount = $kindCounts['incident'];
            $hasActiveFilter = $search !== '' || $typeFilter !== '' || $regionFilter !== '';
        @endphp

        <header class="mb-5 flex items-start gap-3">
            <button type="button" class="mt-1 inline-flex h-11 w-11 shrink-0 items-center justify-center text-xl lg:hidden" onclick="toggleMenu()" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold sm:text-3xl">Peringatan Bencana</h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-gray-600 sm:text-base">Peringatan resmi BMKG yang sedang aktif dan catatan kejadian terbaru dari BMKG serta BNPB.</p>
                <p class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-sm text-gray-600">
                    <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-sigap" aria-hidden="true"></span>{{ $warningCount }} peringatan aktif</span>
                    @if ($incidentCount > 0)
                        <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-gray-400" aria-hidden="true"></span>{{ $incidentCount }} kejadian tercatat</span>
                    @endif
                </p>
            </div>
        </header>

        <form action="{{ route('disaster-alerts.index') }}" method="GET" class="mb-5 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:items-center">
                <label class="relative min-w-0 sm:col-span-2 lg:flex-1">
                    <span class="sr-only">Cari peringatan aktif</span>
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-sm text-gray-400" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ $search }}" maxlength="120" placeholder="Cari peringatan aktif" class="w-full rounded-lg border border-gray-300 py-3 pl-11 pr-4 text-sm outline-none transition focus:border-sigap focus:ring-2 focus:ring-rose-100">
                </label>
                <label class="min-w-0 lg:w-40 lg:shrink-0">
                    <span class="sr-only">Filter jenis bencana</span>
                    <select name="type" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-3 text-sm outline-none focus:border-sigap focus:ring-2 focus:ring-rose-100">
                        <option value="">Semua jenis</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected($typeFilter === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="min-w-0 lg:w-44 lg:shrink-0">
                    <span class="sr-only">Filter wilayah</span>
                    <select name="region" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-3 text-sm outline-none focus:border-sigap focus:ring-2 focus:ring-rose-100">
                        <option value="">Semua wilayah</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region }}" @selected($regionFilter === $region)>{{ $region }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($hasActiveFilter)
                    <a wire:navigate href="{{ route('disaster-alerts.index') }}" data-clear-filters class="justify-self-start text-sm font-medium text-gray-600 transition-colors hover:text-sigap sm:col-span-2 lg:col-span-1 lg:shrink-0">Hapus filter</a>
                @endif
            </div>
        </form>

        <p id="saved-filter-hint" class="mb-4 hidden text-sm text-gray-600">
            <a id="saved-filter-link" href="#" class="font-medium text-sigap hover:underline">Gunakan filter terakhir</a>
        </p>

        @if ($incidentFeedStatus === 'unavailable')
            <p class="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-900" role="status">
                <i class="fa-solid fa-circle-info mt-0.5" aria-hidden="true"></i>
                <span>Catatan kejadian BNPB belum dapat dimuat dari sumber resmi. Catatan lama tidak ditampilkan; peringatan BMKG tetap dimuat jika tersedia.</span>
            </p>
        @endif

        @if ($cards === [])
            <section class="rounded-xl border border-dashed border-rose-200 bg-white px-5 py-12 text-center shadow-sm" aria-live="polite">
                <i class="fa-solid fa-bell-slash mb-3 text-3xl text-gray-400" aria-hidden="true"></i>
                <h2 class="font-semibold">{{ $allSourcesUnavailable ? 'Informasi bencana belum dapat dimuat.' : (($search !== '' || $typeFilter !== '' || $regionFilter !== '') ? 'Tidak ada informasi yang cocok dengan pencarian atau filter.' : 'Tidak ada peringatan aktif atau catatan kejadian terbaru saat ini.') }}</h2>
                @if ($allSourcesUnavailable)
                    <p class="mt-2 text-sm text-gray-600">Sumber resmi sedang tidak tersedia. Silakan coba kembali nanti.</p>
                @elseif ($hasActiveFilter)
                    <a wire:navigate href="{{ route('disaster-alerts.index') }}" data-clear-filters class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg border border-rose-200 px-4 text-sm font-medium text-sigap transition-colors hover:bg-blush">Hapus filter</a>
                @endif
            </section>
        @else
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="alert-list-heading">
                <h2 id="alert-list-heading" class="sr-only">Daftar peringatan dan kejadian</h2>

                <div class="divide-y divide-gray-100">
                    @foreach ($cards as $card)
                        @php
                            $isWarning = $card['kind'] === 'warning';
                            $severityKey = strtolower((string) ($card['severity'] ?? ''));
                            $severityLabel = match (true) {
                                $severityKey === 'extreme' => 'Awas',
                                in_array($severityKey, ['severe', 'high'], true) => 'Siaga',
                                default => null,
                            };
                            $publishedAt = $card['published_at'] ? \Carbon\Carbon::parse($card['published_at'])->setTimezone('Asia/Jakarta')->locale('id') : null;
                            $startsAt = $card['starts_at'] ? \Carbon\Carbon::parse($card['starts_at'])->setTimezone('Asia/Jakarta')->locale('id') : null;
                            $expiresAt = $card['expires_at'] ? \Carbon\Carbon::parse($card['expires_at'])->setTimezone('Asia/Jakarta')->locale('id') : null;
                            $remainingLabel = null;
                            if ($expiresAt) {
                                $remainingMinutes = (int) now()->diffInMinutes($expiresAt, false);
                                if ($remainingMinutes > 0) {
                                    $hours = intdiv($remainingMinutes, 60);
                                    $minutes = $remainingMinutes % 60;
                                    $remainingLabel = match (true) {
                                        $remainingMinutes < 60 => $remainingMinutes.' menit lagi',
                                        $minutes === 0 => $hours.' jam lagi',
                                        default => $hours.' jam '.$minutes.' menit lagi',
                                    };
                                }
                            }
                            $validityLabel = null;
                            if ($startsAt && $expiresAt) {
                                $validityLabel = $startsAt->isSameDay($expiresAt)
                                    ? $startsAt->translatedFormat('H:i').'–'.$expiresAt->translatedFormat('H:i').' WIB'
                                    : $startsAt->translatedFormat('d M H:i').'–'.$expiresAt->translatedFormat('d M H:i').' WIB';
                            }
                        @endphp

                        <article class="relative flex gap-3 px-4 py-4 sm:gap-5 sm:px-5 sm:py-5" data-alert-row>
                            <img src="{{ asset('images/alerts/'.$card['icon'].'.svg') }}" alt="" class="h-12 w-12 shrink-0 rounded-xl" aria-hidden="true">

                            <div class="min-w-0 flex-1 pr-24 sm:pr-28">
                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5 text-xs">
                                    <span class="font-medium {{ $isWarning ? 'text-sigap' : 'text-gray-600' }}">{{ $isWarning ? 'Peringatan resmi BMKG' : 'Kejadian tercatat' }}</span>
                                    <span class="h-3 w-px bg-gray-300" aria-hidden="true"></span>
                                    <span class="text-gray-600">{{ $card['type'] }}</span>
                                    @if ($severityLabel)
                                        <span class="rounded bg-blush px-2 py-0.5 font-medium text-sigap">{{ $severityLabel }}</span>
                                    @endif
                                </div>

                                <h3 class="mt-1.5 text-base font-semibold leading-snug sm:text-lg">{{ $card['title'] }}</h3>

                                @if ($card['region'])
                                    <p class="mt-1 flex items-start gap-1.5 text-sm leading-relaxed text-gray-600">
                                        <i class="fa-solid fa-location-dot mt-1 text-xs text-gray-400" aria-hidden="true"></i>
                                        <span>{{ $card['region'] }}</span>
                                    </p>
                                @endif

                                @if ($card['summary'])
                                    <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-gray-600">{{ $card['summary'] }}</p>
                                @endif

                                @if ($card['details'])
                                    <p class="mt-1 line-clamp-1 text-xs text-gray-500">{{ implode(' · ', $card['details']) }}</p>
                                @endif

                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                                    <span>
                                        <i class="fa-regular fa-clock mr-1" aria-hidden="true"></i>
                                        @if ($publishedAt)
                                            {{ $card['time_label'] }} {{ $publishedAt->translatedFormat('d M Y H:i') }} WIB
                                        @else
                                            Tanggal tidak tersedia
                                        @endif
                                    </span>
                                    @if ($validityLabel)
                                        <span class="font-medium tabular-nums text-gray-700">
                                            <i class="fa-regular fa-hourglass-half mr-1" aria-hidden="true"></i>
                                            Berlaku {{ $validityLabel }}
                                        </span>
                                    @endif
                                    @if ($remainingLabel)
                                        <span class="font-medium tabular-nums text-sigap">Berakhir dalam {{ $remainingLabel }}</span>
                                    @endif
                                    <span>{{ $card['source'] }}</span>
                                    @if ($card['feed_status'] === 'stale' && $card['fetched_at'])
                                        <span>Cache diperbarui {{ \Carbon\Carbon::parse($card['fetched_at'])->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i') }} WIB</span>
                                    @endif
                                </div>
                            </div>

                            <a href="{{ $card['source_url'] }}" target="_blank" rel="noopener noreferrer" class="absolute right-4 top-4 inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-sigap transition-colors hover:text-red-800 hover:underline sm:right-5 sm:top-5">
                                Lihat Detail
                                <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
                            </a>
                        </article>
                    @endforeach
                </div>

                @if ($pagination['last'] > 1)
                    @php
                        $pageUrl = static fn (int $page): string => route('disaster-alerts.index', array_filter([
                            'q' => $search,
                            'type' => $typeFilter,
                            'region' => $regionFilter,
                            'page' => $page,
                        ], static fn ($value) => $value !== '' && $value !== null));

                        $pageNumbers = [];
                        for ($number = 1; $number <= $pagination['last']; $number++) {
                            if ($number === 1 || $number === $pagination['last'] || abs($number - $pagination['current']) <= 2) {
                                $pageNumbers[] = $number;
                            } elseif (end($pageNumbers) !== '…') {
                                $pageNumbers[] = '…';
                            }
                        }
                    @endphp
                    <nav class="flex flex-col items-center gap-3 border-t border-gray-100 px-4 py-5" aria-label="Navigasi halaman peringatan">
                        <p class="text-xs tabular-nums text-gray-500">Menampilkan {{ $pagination['from'] }}–{{ $pagination['to'] }} dari {{ $pagination['total'] }} informasi</p>
                        <div class="flex flex-wrap items-center justify-center gap-1.5">
                            @if ($pagination['current'] > 1)
                                <a wire:navigate href="{{ $pageUrl($pagination['current'] - 1) }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-600 transition-colors hover:border-rose-200 hover:text-sigap" aria-label="Halaman sebelumnya"><i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i><span class="hidden sm:inline">Sebelumnya</span></a>
                            @else
                                <span class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-gray-100 px-3 text-sm text-gray-300"><i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i><span class="hidden sm:inline">Sebelumnya</span></span>
                            @endif

                            @foreach ($pageNumbers as $pageNumber)
                                @if ($pageNumber === '…')
                                    <span class="px-1 text-sm text-gray-400" aria-hidden="true">…</span>
                                @elseif ($pageNumber === $pagination['current'])
                                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-sigap text-sm font-medium text-white" aria-current="page">{{ $pageNumber }}</span>
                                @else
                                    <a wire:navigate href="{{ $pageUrl($pageNumber) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-600 transition-colors hover:border-rose-200 hover:text-sigap" aria-label="Halaman {{ $pageNumber }}">{{ $pageNumber }}</a>
                                @endif
                            @endforeach

                            @if ($pagination['current'] < $pagination['last'])
                                <a wire:navigate href="{{ $pageUrl($pagination['current'] + 1) }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-600 transition-colors hover:border-rose-200 hover:text-sigap" aria-label="Halaman berikutnya"><span class="hidden sm:inline">Berikutnya</span><i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i></a>
                            @else
                                <span class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-gray-100 px-3 text-sm text-gray-300"><span class="hidden sm:inline">Berikutnya</span><i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i></span>
                            @endif
                        </div>
                    </nav>
                @endif
            </section>
        @endif
    </main>
</div>
<script>
    function toggleMenu() { document.getElementById('sidebar').classList.toggle('open'); }

    (() => {
        const storageKey = 'sigap.alerts.filters';
        const form = document.querySelector('form[action="{{ route('disaster-alerts.index') }}"]');
        const hint = document.getElementById('saved-filter-hint');
        const hintLink = document.getElementById('saved-filter-link');

        form?.addEventListener('submit', () => {
            try {
                localStorage.setItem(storageKey, JSON.stringify({
                    q: form.querySelector('[name="q"]')?.value || '',
                    type: form.querySelector('[name="type"]')?.value || '',
                    region: form.querySelector('[name="region"]')?.value || '',
                }));
            } catch (error) {
                // Penyimpanan lokal tidak tersedia; filter tetap berfungsi.
            }
        });

        form?.querySelectorAll('select').forEach((select) => {
            select.addEventListener('change', () => form.requestSubmit());
        });

        form?.querySelector('[name="q"]')?.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') {
                return;
            }

            event.preventDefault();
            form.requestSubmit();
        });

        document.querySelectorAll('[data-clear-filters]').forEach((link) => {
            link.addEventListener('click', () => {
                try { localStorage.removeItem(storageKey); } catch (error) { /* abaikan */ }
            });
        });

        const params = new URLSearchParams(window.location.search);
        if (params.has('q') || params.has('type') || params.has('region') || params.has('page') || !hint || !hintLink) {
            return;
        }

        try {
            const saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
            if (!saved || (!saved.q && !saved.type && !saved.region)) return;
            const next = new URLSearchParams();
            if (saved.q) next.set('q', saved.q);
            if (saved.type) next.set('type', saved.type);
            if (saved.region) next.set('region', saved.region);
            hintLink.href = window.location.pathname + '?' + next.toString();
            hint.classList.remove('hidden');
        } catch (error) {
            // Abaikan data filter yang rusak.
        }
    })();
</script>
</body>
</html>
