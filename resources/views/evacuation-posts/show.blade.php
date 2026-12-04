<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $post['name'] }} - Tempat Evakuasi SIGAP BENCANA</title>
    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        body { font-family: Poppins, sans-serif; }
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        .leaflet-control-attribution { font-size: 12px !important; }
        .evacuation-pin { width: 28px; height: 28px; border: 2px solid #fff; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); background: #c9002c; box-shadow: 0 1px 5px #0006; display: grid; place-items: center; }
        .evacuation-pin::after { content: ''; width: 8px; height: 8px; border-radius: 50%; background: #fff; }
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
            <a wire:navigate class="nav-item" href="{{ route('disaster-alerts.index') }}"><i class="fa-solid fa-triangle-exclamation w-5 text-center"></i>Peringatan Bencana</a>
            <a data-navigate-ignore class="nav-item" href="{{ route('risk-map.index') }}"><i class="fa-solid fa-map-location-dot w-5 text-center"></i>Peta Risiko</a>
            <a wire:navigate class="nav-item" href="{{ route('reports.create') }}"><i class="fa-solid fa-file-circle-plus w-5 text-center"></i>Lapor Kejadian</a>
            <a wire:navigate class="nav-item" href="{{ route('reports.index') }}"><i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>Riwayat Laporan Saya</a>
            <a data-navigate-ignore class="nav-item active" href="{{ route('evacuation-posts.index') }}" aria-current="page"><i class="fa-solid fa-tent w-5 text-center"></i>Tempat Evakuasi</a>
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
        <x-guest-sidebar active="evacuation" />
    @endauth

    <div class="min-w-0 flex-1">
    <x-context-bar :title="'Detail Tempat Evakuasi'" />

    <main wire:transition.navigate class="min-w-0 px-4 py-5 sm:px-7 lg:px-10 lg:py-7">
        <header class="mb-6 flex items-start gap-3">
            <button type="button" class="mt-1 inline-flex h-11 w-11 shrink-0 items-center justify-center text-xl lg:hidden" onclick="toggleMenu()" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
            <div class="min-w-0">
                <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-sigap hover:underline"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Kembali ke daftar</a>
                <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $post['name'] }}</h1>
                <p class="mt-1 text-sm text-gray-500">Tempat evakuasi · Kota Padang, Sumatera Barat</p>
            </div>
        </header>

        @php
            $status = strtolower(trim((string) $post['status']));
            [$statusLabel, $statusClass] = match ($status) {
                'active' => ['Aktif; ketersediaan belum diketahui', 'bg-blue-50 text-blue-700'],
                'available' => ['Tersedia', 'bg-emerald-50 text-emerald-700'],
                'almost_full', 'almost full' => ['Hampir penuh', 'bg-amber-50 text-amber-800'],
                'full' => ['Penuh', 'bg-rose-50 text-rose-700'],
                'inactive' => ['Tidak aktif', 'bg-gray-100 text-gray-600'],
                default => ['Status belum dikonfirmasi', 'bg-gray-100 text-gray-600'],
            };
            $mapQuery = $post['has_valid_coordinates']
                ? $post['latitude'].','.$post['longitude']
                : (filled($post['address']) ? $post['address'] : null);
            $phone = preg_replace('/[^0-9+]/', '', (string) $post['contact_phone']);
            $phoneIsValid = filled($post['contact_phone']) && preg_match('/^\+?[0-9]{3,20}$/', $phone) === 1;
            $detailLocationData = [
                'latitude' => $post['has_valid_coordinates'] ? (float) $post['latitude'] : null,
                'longitude' => $post['has_valid_coordinates'] ? (float) $post['longitude'] : null,
                'name' => $post['name'],
                'address' => $post['address'],
            ];
        @endphp

        <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-4">
                @if ($post['image_path'])
                    <img src="{{ asset($post['image_path']) }}" alt="Foto referensi lokasi" class="h-16 w-16 shrink-0 rounded-xl object-cover" loading="lazy" decoding="async">
                @endif
                <div>
                    <p class="text-sm leading-relaxed text-gray-600">{{ $post['address'] ?: 'Alamat belum dicantumkan' }}</p>
                    @if ($post['location_code'])
                        <p class="mt-1 text-xs text-gray-500">Kode lokasi {{ $post['location_code'] }}</p>
                    @endif
                </div>
            </div>
            <span class="rounded-full px-3 py-1.5 text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
        </div>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.1fr)_minmax(360px,0.9fr)]">
            <div class="space-y-5">
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="location-heading">
                    <h2 id="location-heading" class="text-base font-semibold">Lokasi</h2>
                    <dl class="mt-4 divide-y divide-gray-100">
                        <div class="grid gap-1 py-4 first:pt-0 sm:grid-cols-[140px_minmax(0,1fr)] sm:gap-4">
                            <dt class="text-sm text-gray-500">Alamat</dt>
                            <dd class="text-sm leading-relaxed">{{ $post['address'] ?: 'Alamat belum dicantumkan' }}</dd>
                        </div>
                        @if ($post['has_valid_coordinates'])
                            <div class="grid gap-1 py-4 sm:grid-cols-[140px_minmax(0,1fr)] sm:gap-4">
                                <dt class="text-sm text-gray-500">Koordinat</dt>
                                <dd class="font-mono text-sm tabular-nums">{{ number_format((float) $post['latitude'], 6, '.', '') }}, {{ number_format((float) $post['longitude'], 6, '.', '') }}</dd>
                            </div>
                        @endif
                        @if ($post['administrative_area'])
                            <div class="grid gap-1 py-4 sm:grid-cols-[140px_minmax(0,1fr)] sm:gap-4">
                                <dt class="text-sm text-gray-500">Wilayah</dt>
                                <dd class="text-sm">{{ trim(($post['administrative_area']['district_name'] ?? '').', '.($post['administrative_area']['province_name'] ?? ''), ', ') ?: 'Wilayah belum dicatat' }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                @if ($post['description'])
                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="about-heading">
                        <h2 id="about-heading" class="text-base font-semibold">Keterangan</h2>
                        <p class="mt-3 whitespace-pre-line break-words text-sm leading-relaxed text-gray-700">{{ $post['description'] }}</p>
                    </section>
                @endif

                @if ($post['capacity'] !== null || $post['current_occupancy'] || $post['facilities'] || $post['contact_person'] || $post['contact_phone'])
                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="operational-heading">
                        <h2 id="operational-heading" class="text-base font-semibold">Data operasional</h2>
                        <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                            @if ($post['capacity'] !== null)
                                <div><dt class="text-sm text-gray-500">Kapasitas</dt><dd class="mt-1 text-sm font-medium tabular-nums">{{ number_format((int) $post['capacity'], 0, ',', '.') }} orang</dd></div>
                            @endif
                            @if ($post['current_occupancy'] !== null && $post['current_occupancy'] > 0)
                                <div><dt class="text-sm text-gray-500">Penghuni tercatat</dt><dd class="mt-1 text-sm font-medium tabular-nums">{{ number_format((int) $post['current_occupancy'], 0, ',', '.') }} orang</dd></div>
                            @endif
                            @if ($post['facilities'])
                                <div class="sm:col-span-2"><dt class="text-sm text-gray-500">Fasilitas</dt><dd class="mt-1 whitespace-pre-line text-sm">{{ $post['facilities'] }}</dd></div>
                            @endif
                            @if ($post['contact_person'])
                                <div><dt class="text-sm text-gray-500">Kontak pengelola</dt><dd class="mt-1 text-sm">{{ $post['contact_person'] }}</dd></div>
                            @endif
                            @if ($post['contact_phone'])
                                <div><dt class="text-sm text-gray-500">Telepon</dt><dd class="mt-1 text-sm">@if ($phoneIsValid)<a class="inline-flex min-h-11 items-center font-medium text-sigap hover:underline" href="tel:{{ $phone }}">{{ $post['contact_phone'] }}</a>@else{{ $post['contact_phone'] }}@endif</dd></div>
                            @endif
                        </dl>
                    </section>
                @endif

                @if ($post['source_document'] || $post['manual_review_note'])
                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="source-heading">
                        <h2 id="source-heading" class="text-base font-semibold">Sumber dan verifikasi</h2>
                        @if ($post['source_document'])
                            <p class="mt-3 text-sm leading-relaxed text-gray-700">{{ $post['source_document'] }}@if ($post['source_page']) · hlm. {{ $post['source_page'] }}@endif</p>
                        @endif
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">Lokasi telah ditinjau admin. Koordinat berasal dari dokumen perencanaan; periksa kondisi lapangan sebelum digunakan sebagai panduan evakuasi.</p>
                        @if ($post['manual_review_note'])
                            <p class="mt-2 text-xs leading-relaxed text-gray-500">Catatan pada dokumen sumber: {{ $post['manual_review_note'] }}</p>
                        @endif
                    </section>
                @endif

                <div class="flex flex-wrap gap-3">
                    @if ($mapQuery)
                        <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ rawurlencode($mapQuery) }}&amp;travelmode=driving" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-sigap px-4 py-2.5 text-sm font-medium text-white hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-sigap focus:ring-offset-2">
                            <i class="fa-solid fa-route" aria-hidden="true"></i>Rute ke lokasi
                        </a>
                    @endif
                    <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-sigap">
                        <i class="fa-solid fa-list" aria-hidden="true"></i>Daftar lokasi
                    </a>
                </div>
            </div>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm xl:sticky xl:top-6" aria-labelledby="detail-map-heading">
                <div class="flex flex-wrap items-start justify-between gap-3 p-5 pb-4">
                    <div>
                        <h2 id="detail-map-heading" class="text-base font-semibold">Peta lokasi</h2>
                        <p class="mt-1 text-xs text-gray-500">Titik yang telah ditinjau admin.</p>
                    </div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-medium text-sigap"><i class="fa-solid fa-location-dot" aria-hidden="true"></i>Lokasi evakuasi</span>
                </div>
                <div id="detail-map" class="h-[360px] w-full bg-gray-100" role="application" aria-label="Peta lokasi {{ $post['name'] }}"></div>
                <p class="border-t border-gray-100 p-4 text-xs leading-relaxed text-gray-600">Garis lurus antar titik tidak sama dengan jarak tempuh. Gunakan navigasi untuk rute jalan.</p>
            </section>
        </div>
    </main>
    </div>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@include('components.map-basemap-control')
<script>
    function toggleMenu() {
        document.getElementById('sidebar')?.classList.toggle('open');
    }

    const detailLocation = @json($detailLocationData);
    const detailMapElement = document.getElementById('detail-map');

    if (detailMapElement && typeof L !== 'undefined'
        && detailLocation.latitude !== null && detailLocation.longitude !== null) {
        const detailMap = L.map(detailMapElement, { scrollWheelZoom: false }).setView(
            [detailLocation.latitude, detailLocation.longitude],
            15,
        );
        const defaultBaseLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a wire:navigate href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(detailMap);
        window.attachSigapBasemapControl(detailMap, defaultBaseLayer);
        L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(detailMap);

        const detailMarker = L.marker(
            [detailLocation.latitude, detailLocation.longitude],
            {
                icon: L.divIcon({
                    className: '',
                    html: '<div class="evacuation-pin" role="img" aria-label="Lokasi evakuasi"></div>',
                    iconSize: [30, 38],
                    iconAnchor: [15, 36],
                    popupAnchor: [0, -32],
                }),
            },
        ).addTo(detailMap);
        detailMarker.bindPopup(detailLocation.name);
    }
</script>
</body>
</html>
