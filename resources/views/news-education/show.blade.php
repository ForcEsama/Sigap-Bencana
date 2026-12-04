<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>{{ $article['title'] }} - SIGAP BENCANA</title><x-app-assets /><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><style>body{font-family:Poppins,sans-serif}.nav-item{display:flex;align-items:center;gap:14px;border-radius:8px;padding:10px 12px;color:#191919}.nav-item.active{color:#c9002c;background:#ffb8bd}@media(max-width:1023px){#sidebar{display:none}#sidebar.open{display:flex;position:fixed;inset:0 auto 0 0;z-index:50;width:min(270px,86vw);overflow-y:auto;box-shadow:10px 0 30px #0002}}</style></head>
<body class="min-h-screen bg-blush text-[#181818]"><div class="min-h-screen lg:flex">@auth
    <aside id="sidebar" class="hidden w-[238px] shrink-0 flex-col bg-white px-5 py-6 lg:flex">
        <div class="mb-7 flex items-center justify-between px-2">
            <a data-navigate-ignore href="{{ route('home') }}"><img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" class="h-12 w-auto"></a>
            <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg hover:bg-rose-50 lg:hidden" onclick="toggleMenu()" aria-label="Tutup menu"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <nav class="flex flex-col gap-1 text-[15px]" aria-label="Navigasi utama">
            <a data-navigate-ignore class="nav-item" href="{{ route('home') }}"><i class="fa-solid fa-house w-5 text-center"></i>Home</a>
            @include('components.operational-dashboard-link')
            <a wire:navigate class="nav-item" href="{{ route('disaster-alerts.index') }}"><i class="fa-solid fa-triangle-exclamation w-5 text-center"></i>Peringatan Bencana</a>
            <a data-navigate-ignore class="nav-item" href="{{ route('risk-map.index') }}"><i class="fa-solid fa-map-location-dot w-5 text-center"></i>Peta Risiko</a>
            <a wire:navigate class="nav-item" href="{{ route('reports.create') }}"><i class="fa-solid fa-file-circle-plus w-5 text-center"></i>Lapor Kejadian</a>
            <a wire:navigate class="nav-item" href="{{ route('reports.index') }}"><i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>Riwayat Laporan Saya</a>
            <a data-navigate-ignore class="nav-item" href="{{ route('evacuation-posts.index') }}"><i class="fa-solid fa-tent w-5 text-center"></i>Tempat Evakuasi</a>
            <a wire:navigate class="nav-item" href="{{ route('sos.create') }}"><i class="fa-regular fa-circle-dot w-5 text-center"></i>SOS</a>
            <a wire:navigate class="nav-item active" href="{{ route('news-education.index') }}" aria-current="page"><i class="fa-solid fa-newspaper w-5 text-center"></i>Berita &amp; Edukasi</a>
            <a wire:navigate class="nav-item" href="{{ route('emergency-contacts.index') }}"><i class="fa-solid fa-phone w-5 text-center"></i>Kontak Darurat</a>
            <a wire:navigate class="nav-item" href="{{ route('about.index') }}"><i class="fa-solid fa-circle-exclamation w-5 text-center"></i>Tentang</a>
            <a wire:navigate class="nav-item" href="{{ route('help.index') }}"><i class="fa-regular fa-circle-question w-5 text-center"></i>Bantuan</a>
            <a wire:navigate class="nav-item" href="{{ route('profile.edit') }}"><i class="fa-regular fa-user w-5 text-center"></i>Profil</a>
            <form action="{{ route('logout') }}" method="POST" class="mt-1">@csrf<button class="nav-item w-full text-left" type="submit"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i>Keluar</button></form>
        </nav>
    </aside>
@else
    <x-guest-sidebar active="news" />
@endauth
<main wire:transition.navigate class="min-w-0 flex-1 px-4 py-5 sm:px-7 lg:px-10 lg:py-7">
    <x-context-bar :title="'Detail Berita'" />
    <div class="mx-auto max-w-4xl">
        <div class="mb-4 flex items-center gap-3">
            <button type="button" class="text-xl lg:hidden" onclick="toggleMenu()" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
            <a wire:navigate href="{{ route('news-education.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sigap hover:underline"><i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>Kembali ke Berita &amp; Edukasi</a>
        </div>

        <article class="mt-2 overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm">
            @if (!empty($article['image_url']))
                <figure class="relative">
                    <img src="{{ $article['image_url'] }}" alt="{{ $article['title'] }}" class="h-56 w-full object-cover sm:h-80 lg:h-96" onerror="this.closest('figure').style.display='none'">
                    <div class="absolute inset-x-0 bottom-0 bg-black/55 px-5 py-4 text-white sm:px-8">
                        <p class="text-xs font-medium">Foto dari {{ $article['source'] }}</p>
                        @if (!empty($article['image_attribution']))<p class="mt-1 text-xs text-white/80">{{ $article['image_attribution'] }}</p>@endif
                    </div>
                </figure>
            @endif

            <div class="px-5 py-6 sm:px-10 sm:py-8">
                <div class="flex items-center gap-3">
                    <span class="block h-0.5 w-8 bg-sigap" aria-hidden="true"></span>
                    <span class="text-xs font-medium text-gray-600">{{ $article['category'] }}</span>
                </div>

                <h1 class="mt-3 break-words text-2xl font-semibold leading-snug text-gray-900 sm:text-4xl">{{ $article['title'] }}</h1>

                <p class="mt-3 text-sm text-gray-500">{{ $article['source'] }} @if ($article['published_at'])· {{ \Carbon\Carbon::parse($article['published_at'])->locale('id')->translatedFormat('d F Y') }}@else · Tanggal publikasi tidak dicantumkan @endif</p>

                <p class="mt-6 max-w-[68ch] text-base leading-7 text-gray-700">{{ $article['summary'] }}</p>

                @if (!empty($article['content']))
                    @if (($article['source_type'] ?? null) === 'local')
                        <div class="mt-4 max-w-[68ch] whitespace-pre-wrap text-[15px] leading-7 text-gray-700">{{ $article['content'] }}</div>
                    @else
                        <div class="mt-4 max-w-[68ch] space-y-4 whitespace-pre-line break-words text-[15px] leading-7 text-gray-700">{!! $article['content'] !!}</div>
                    @endif
                @endif

                <div class="mt-8 rounded-xl border border-rose-100 bg-[#fffafa] p-5 sm:p-6">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blush text-sigap"><i class="fa-solid fa-shield-heart text-sm" aria-hidden="true"></i></span>
                        <h2 class="text-sm font-semibold text-gray-900">Sumber resmi</h2>
                    </div>
                    <p class="mt-3 max-w-[68ch] text-sm leading-6 text-gray-600">@if (!empty($article['content']))Isi artikel ini diambil dari sumber resmi di atas. Periksa situs sumber untuk versi terbaru dan informasi gambar.@elseRingkasan ini bukan pengganti informasi lengkap pada situs sumber.@endif</p>
                    @if (!empty($article['source_url']))
                        <a href="{{ $article['source_url'] }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-lg bg-sigap px-5 text-sm font-medium text-white transition-colors hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-sigap">Baca di situs {{ $article['source'] }} <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i></a>
                    @else
                        <p class="mt-4 text-sm text-gray-600">Konten dikelola oleh {{ $article['source'] }}.</p>
                    @endif
                </div>
            </div>
        </article>
    </div>
</main>
</div>
<script>function toggleMenu(){document.getElementById('sidebar').classList.toggle('open');}</script>
</body>
</html>
