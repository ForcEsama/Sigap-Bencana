<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita &amp; Edukasi - SIGAP BENCANA</title>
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
                <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg hover:bg-rose-50 lg:hidden" onclick="toggleMenu()" aria-label="Tutup menu"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <nav class="flex flex-col gap-1 text-[15px]" aria-label="Navigasi utama">
                <a data-navigate-ignore class="nav-item" href="{{ route('home') }}"><i class="fa-solid fa-house w-5 text-center" aria-hidden="true"></i>Home</a>
                @include('components.operational-dashboard-link')
                <a wire:navigate class="nav-item" href="{{ route('disaster-alerts.index') }}"><i class="fa-solid fa-triangle-exclamation w-5 text-center" aria-hidden="true"></i>Peringatan Bencana</a>
                <a data-navigate-ignore class="nav-item" href="{{ route('risk-map.index') }}"><i class="fa-solid fa-map-location-dot w-5 text-center" aria-hidden="true"></i>Peta Risiko</a>
                <a wire:navigate class="nav-item" href="{{ route('reports.create') }}"><i class="fa-solid fa-file-circle-plus w-5 text-center" aria-hidden="true"></i>Lapor Kejadian</a>
                <a wire:navigate class="nav-item" href="{{ route('reports.index') }}"><i class="fa-solid fa-clock-rotate-left w-5 text-center" aria-hidden="true"></i>Riwayat Laporan Saya</a>
                <a data-navigate-ignore class="nav-item" href="{{ route('evacuation-posts.index') }}"><i class="fa-solid fa-tent w-5 text-center" aria-hidden="true"></i>Tempat Evakuasi</a>
                <a wire:navigate class="nav-item" href="{{ route('sos.create') }}"><i class="fa-regular fa-circle-dot w-5 text-center" aria-hidden="true"></i>SOS</a>
                <a wire:navigate class="nav-item active" href="{{ route('news-education.index') }}" aria-current="page"><i class="fa-solid fa-newspaper w-5 text-center" aria-hidden="true"></i>Berita &amp; Edukasi</a>
                <a wire:navigate class="nav-item" href="{{ route('emergency-contacts.index') }}"><i class="fa-solid fa-phone w-5 text-center" aria-hidden="true"></i>Kontak Darurat</a>
                <a wire:navigate class="nav-item" href="{{ route('about.index') }}"><i class="fa-solid fa-circle-exclamation w-5 text-center" aria-hidden="true"></i>Tentang</a>
                <a wire:navigate class="nav-item" href="{{ route('help.index') }}"><i class="fa-regular fa-circle-question w-5 text-center" aria-hidden="true"></i>Bantuan</a>
                <a wire:navigate class="nav-item" href="{{ route('profile.edit') }}"><i class="fa-regular fa-user w-5 text-center" aria-hidden="true"></i>Profil</a>
                <form action="{{ route('logout') }}" method="POST" class="mt-1">
                    @csrf
                    <button class="nav-item w-full text-left" type="submit"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center" aria-hidden="true"></i>Keluar</button>
                </form>
            </nav>
        </aside>
    @else
        <x-guest-sidebar active="news" />
    @endauth

    <main wire:transition.navigate class="min-w-0 flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
        <x-context-bar :title="'Berita & Edukasi'" />

        {{-- Editorial Page Header --}}
        <header class="mb-6 border-t border-ink/15 pt-5">
            <div class="grid gap-4 md:grid-cols-12 md:items-end">
                <div class="flex items-start gap-3 md:col-span-8">
                    <button type="button" class="mt-0.5 inline-flex h-11 w-11 shrink-0 items-center justify-center border border-ink/15 bg-white text-lg text-ink transition-colors hover:border-sigap hover:text-sigap lg:hidden" onclick="toggleMenu()" aria-label="Buka menu">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <div class="min-w-0">
                        <p class="flex items-center gap-2.5 text-xs font-medium">
                            <span class="tabular-nums text-sigap" aria-hidden="true">01</span>
                            <span class="text-gray-600">Publikasi &amp; Kesiapsiagaan</span>
                        </p>
                        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-4xl">Berita &amp; Edukasi</h1>
                    </div>
                </div>
                <div class="md:col-span-4 md:text-right">
                    <p class="text-sm leading-relaxed text-gray-600">Dapatkan informasi terbaru seputar bencana dan tingkatkan kesiapsiagaan Anda.</p>
                    <p class="mt-1.5 text-xs font-medium tabular-nums text-gray-500">{{ count($items) }} artikel ditampilkan</p>
                </div>
            </div>
        </header>

        {{-- Editorial Category Navigation --}}
        <nav class="mb-6 border-y border-ink/15 bg-white" aria-label="Kategori berita dan edukasi">
            <div class="flex max-w-full items-center gap-1 overflow-x-auto px-2 sm:gap-2 sm:px-4">
                @foreach ($categories as $key => $label)
                    <a wire:navigate
                       href="{{ route('news-education.index', ['category' => $key]) }}"
                       @class([
                           'inline-flex min-h-12 shrink-0 items-center border-b-2 px-3.5 text-sm transition-colors',
                           'border-sigap font-semibold text-sigap' => $category === $key,
                           'border-transparent font-medium text-gray-600 hover:border-ink/25 hover:text-ink' => $category !== $key,
                       ])
                       @if ($category === $key) aria-current="page" @endif>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </nav>

        @if ($feedsStale)
            <div class="mb-6 border border-ink/15 border-l-2 border-l-amber-500 bg-white px-4 py-3 text-sm text-amber-800" role="status">
                Sebagian informasi memakai hasil cache terakhir
                @if ($staleFetchedAt)
                    (diperbarui {{ \Carbon\Carbon::parse($staleFetchedAt)->timezone(config('app.display_timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('d F Y H:i') }} WIB)
                @endif
                ; periksa tanggal dan tautan sumber sebelum digunakan.
            </div>
        @endif

        @if ($items === [])
            <section class="border border-dashed border-ink/20 bg-white px-6 py-14 text-center" aria-live="polite">
                <i class="fa-regular fa-newspaper mb-3 text-3xl text-gray-400" aria-hidden="true"></i>
                <h2 class="text-base font-semibold text-ink">{{ $feedsUnavailable ? 'Konten belum dapat dimuat.' : 'Belum ada konten bergambar yang tersedia pada kategori ini.' }}</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-gray-600">Konten hanya ditampilkan jika sumber, tanggal berita bila tersedia, dan gambar dapat diverifikasi.</p>
            </section>
        @else
            @php
                $leadItem = count($items) > 1 ? $items[0] : null;
                $gridItems = $leadItem !== null ? array_slice($items, 1) : $items;
            @endphp

            {{-- Featured Lead Story (when more than one article is shown) --}}
            @if ($leadItem !== null)
                <article class="group mb-6 grid overflow-hidden border border-ink/15 bg-white transition-colors hover:border-sigap/60 lg:grid-cols-12">
                    <a wire:navigate href="{{ route('news-education.show', [$leadItem['source_type'], $leadItem['id']]) }}" class="block aspect-[16/10] overflow-hidden bg-blush lg:col-span-7 lg:aspect-auto lg:min-h-[340px]">
                        <img src="{{ $leadItem['image_url'] }}"
                             alt="{{ $leadItem['title'] }}"
                             width="1200"
                             height="750"
                             fetchpriority="high"
                             decoding="async"
                             class="h-full w-full object-cover object-center motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-[1.03]"
                             onerror="this.closest('article').remove()">
                    </a>
                    <div class="flex min-w-0 flex-col justify-between p-5 sm:p-7 lg:col-span-5 lg:p-8">
                        <div>
                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs font-medium">
                                <span class="inline-flex items-center gap-2 text-sigap">
                                    <span class="block h-0.5 w-6 bg-sigap" aria-hidden="true"></span>
                                    <span>{{ $leadItem['category'] }}</span>
                                </span>
                                <span class="text-gray-400" aria-hidden="true">/</span>
                                <span class="text-gray-600">
                                    @if ($leadItem['published_at'])
                                        {{ \Carbon\Carbon::parse($leadItem['published_at'])->timezone(config('app.display_timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('d F Y') }}
                                    @else
                                        Tanggal publikasi tidak dicantumkan
                                    @endif
                                </span>
                            </div>

                            <h2 class="mt-3 break-words text-xl font-semibold leading-snug tracking-tight text-ink sm:text-2xl lg:text-[26px]">
                                <a wire:navigate href="{{ route('news-education.show', [$leadItem['source_type'], $leadItem['id']]) }}" class="transition-colors group-hover:text-sigap">
                                    {{ $leadItem['title'] }}
                                </a>
                            </h2>

                            <p class="mt-3 line-clamp-4 text-sm leading-relaxed text-gray-600">{{ $leadItem['summary'] }}</p>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-ink/10 pt-4">
                            <div class="min-w-0 text-xs text-gray-500">
                                <p class="font-medium text-ink">{{ $leadItem['source'] }}</p>
                                @if ($leadItem['image_attribution'])
                                    <p class="mt-0.5 truncate">{{ $leadItem['image_attribution'] }}</p>
                                @endif
                            </div>
                            <a wire:navigate href="{{ route('news-education.show', [$leadItem['source_type'], $leadItem['id']]) }}" class="inline-flex min-h-11 items-center gap-2 border-b border-sigap text-sm font-medium text-sigap transition-colors hover:border-ink hover:text-ink">
                                <span>Baca selengkapnya</span>
                                <i class="fa-solid fa-arrow-right text-[10px] motion-safe:transition-transform motion-safe:group-hover:translate-x-0.5" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </article>
            @endif

            {{-- Editorial Article Grid --}}
            <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3" aria-label="Daftar berita dan edukasi">
                @foreach ($gridItems as $item)
                    <article class="group flex min-w-0 flex-col border border-ink/15 bg-white transition-colors hover:border-sigap/60">
                        <a wire:navigate href="{{ route('news-education.show', [$item['source_type'], $item['id']]) }}" class="block aspect-[16/10] w-full overflow-hidden border-b border-ink/10 bg-blush">
                            <img src="{{ $item['image_url'] }}"
                                 alt="{{ $item['title'] }}"
                                 width="800"
                                 height="500"
                                 loading="lazy"
                                 decoding="async"
                                 class="h-full w-full object-cover object-center motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-[1.03]"
                                 onerror="this.closest('article').remove()">
                        </a>

                        <div class="flex flex-1 flex-col p-5 sm:p-6">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                                <span class="font-semibold text-sigap">{{ $item['category'] }}</span>
                                <span class="text-gray-400" aria-hidden="true">/</span>
                                <span class="text-gray-500">
                                    @if ($item['published_at'])
                                        {{ \Carbon\Carbon::parse($item['published_at'])->timezone(config('app.display_timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('d F Y') }}
                                    @else
                                        Tanggal publikasi tidak dicantumkan
                                    @endif
                                </span>
                            </div>

                            <h2 class="mt-2.5 line-clamp-3 break-words text-base font-semibold leading-snug tracking-tight text-ink sm:text-lg">
                                <a wire:navigate href="{{ route('news-education.show', [$item['source_type'], $item['id']]) }}" class="transition-colors group-hover:text-sigap">
                                    {{ $item['title'] }}
                                </a>
                            </h2>

                            <p class="mt-2.5 line-clamp-3 text-sm leading-relaxed text-gray-600">{{ $item['summary'] }}</p>

                            <div class="mt-auto pt-5">
                                <div class="flex items-center justify-between gap-3 border-t border-ink/10 pt-3.5">
                                    <div class="min-w-0 text-xs text-gray-500">
                                        <p class="truncate font-medium text-ink">{{ $item['source'] }}</p>
                                        @if ($item['image_attribution'])
                                            <p class="mt-0.5 truncate">{{ $item['image_attribution'] }}</p>
                                        @endif
                                    </div>
                                    <a wire:navigate href="{{ route('news-education.show', [$item['source_type'], $item['id']]) }}" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 text-xs font-semibold text-sigap transition-colors hover:text-ink">
                                        <span>Baca</span>
                                        <i class="fa-solid fa-arrow-right text-[10px] motion-safe:transition-transform motion-safe:group-hover:translate-x-0.5" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </main>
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
</script>
</body>
</html>
