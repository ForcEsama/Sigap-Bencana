<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tempat Evakuasi Padang - SIGAP BENCANA</title>
    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        body { font-family: Poppins, sans-serif; }
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        #evacuation-map { min-height: 420px; height: min(70vh, 760px); }
        .user-location-dot { width: 18px; height: 18px; border-radius: 50%; background: #1686e8; border: 3px solid #fff; box-shadow: 0 0 0 7px rgba(22, 134, 232, 0.2), 0 1px 4px rgba(0, 0, 0, 0.35); }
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
    <x-context-bar :title="'Tempat Evakuasi Padang'" />

    <main wire:transition.navigate class="min-w-0 px-4 py-5 sm:px-7 lg:px-10 lg:py-7">
        <header class="mb-5 flex items-start gap-3">
            <button type="button" class="mt-1 inline-flex h-11 w-11 shrink-0 items-center justify-center text-xl lg:hidden" onclick="toggleMenu()" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
            <div>
                <h1 class="text-2xl font-semibold sm:text-3xl">Tempat Evakuasi Padang</h1>
                <p class="mt-1 text-sm text-gray-600 sm:text-base">Titik evakuasi di Kota Padang yang telah ditinjau dan dipublikasikan.</p>
            </div>
        </header>

        <section class="mb-5 rounded-xl border border-gray-200 bg-white p-4 text-gray-700 shadow-sm sm:p-5" role="note" aria-label="Keterangan sumber data">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-circle-info mt-0.5 text-sigap" aria-hidden="true"></i>
                <p class="text-sm leading-relaxed">Lokasi di bawah telah melewati tinjauan admin dan dapat dilihat publik. Titik berasal dari dokumen perencanaan TEA Kota Padang; tetap periksa kondisi lapangan sebelum digunakan sebagai panduan evakuasi.</p>
            </div>
        </section>

        <section class="mb-5 grid gap-3 sm:grid-cols-3" aria-label="Ringkasan lokasi evakuasi">
            <article class="rounded-xl border border-rose-100 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">Lokasi dipublikasikan</p>
                <p class="mt-1 text-2xl font-semibold text-sigap">{{ count($planningDestinations) }} <span class="text-sm font-medium text-gray-600">titik</span></p>
            </article>
            <article class="rounded-xl border border-rose-100 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">Tampil pada peta</p>
                <p class="mt-1 text-2xl font-semibold text-sigap">{{ collect($planningDestinations)->where('has_candidate_coordinates', true)->count() }} <span class="text-sm font-medium text-gray-600">titik</span></p>
            </article>
            <article class="rounded-xl border border-rose-100 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">Wilayah</p>
                <p class="mt-1 text-lg font-semibold">Kota Padang, Sumatera Barat</p>
            </article>
        </section>

        <section class="mb-5 flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm sm:flex-row sm:flex-wrap sm:items-center sm:p-5" aria-label="Cari dan urutkan lokasi evakuasi">
            <label class="relative min-w-0 flex-1 sm:min-w-[240px]">
                <span class="sr-only">Cari kode, nama, atau alamat</span>
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400" aria-hidden="true"></i>
                <input id="search-input" type="search" placeholder="Cari kode, nama lokasi, atau alamat" class="w-full rounded-lg border border-gray-300 py-3 pl-11 pr-4 text-sm outline-none transition focus:border-sigap focus:ring-2 focus:ring-rose-100">
            </label>
            <label class="sm:w-40">
                <span class="sr-only">Radius pencarian dari lokasi saya</span>
                <select id="radius-filter" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-3 text-sm outline-none focus:border-sigap focus:ring-2 focus:ring-rose-100">
                    <option value="5">Radius 5 km</option>
                    <option value="10">Radius 10 km</option>
                    <option value="25" selected>Radius 25 km</option>
                    <option value="50">Radius 50 km</option>
                </select>
            </label>
            <button id="locate-button" type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-sigap px-4 text-sm font-medium text-white transition hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-rose-300 disabled:cursor-wait disabled:opacity-70">
                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                <span id="locate-button-label">Gunakan lokasi saya</span>
            </button>
        </section>
        <p id="location-status" class="mb-5 text-sm text-gray-600" role="status" aria-live="polite">Aktifkan lokasi untuk mengurutkan titik terdekat dan menampilkan radius di peta.</p>

        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(340px,0.9fr)_minmax(0,1.1fr)]">
            <section class="rounded-xl bg-white p-4 shadow-sm sm:p-5" aria-labelledby="evacuation-list-heading">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h2 id="evacuation-list-heading" class="text-lg font-semibold">Daftar tempat evakuasi</h2>
                        <p class="mt-0.5 text-xs text-gray-500">Telah ditinjau admin dan dipublikasikan.</p>
                    </div>
                    <i class="fa-solid fa-list-ul text-sigap" aria-hidden="true"></i>
                </div>

                <div id="no-results" @if (count($planningDestinations) > 0) hidden @endif class="rounded-lg border border-dashed border-rose-200 bg-[#fff8f8] px-5 py-12 text-center">
                    <i class="fa-solid fa-map-location-dot mb-3 text-3xl text-gray-400" aria-hidden="true"></i>
                    <h3 class="font-semibold">Belum ada lokasi dipublikasikan</h3>
                    <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-gray-600">Lokasi akan muncul setelah kandidat disetujui dan diaktifkan oleh admin.</p>
                </div>
                <div id="search-empty" hidden class="rounded-lg border border-dashed border-rose-200 bg-[#fff8f8] px-5 py-12 text-center">
                    <h3 class="font-semibold">Tidak ada data yang cocok</h3>
                    <p class="mt-2 text-sm text-gray-600">Coba kata pencarian yang lain.</p>
                </div>
                <div id="radius-empty" hidden class="rounded-lg border border-dashed border-rose-200 bg-[#fff8f8] px-5 py-12 text-center">
                    <i class="fa-solid fa-location-crosshairs mb-3 text-3xl text-gray-400" aria-hidden="true"></i>
                    <h3 class="font-semibold">Tidak ada titik dalam radius ini</h3>
                    <p class="mt-2 text-sm text-gray-600">Perbesar pilihan radius untuk melihat titik lain di sekitar lokasi Anda.</p>
                </div>

                <div id="post-list" class="max-h-[72vh] space-y-3 overflow-y-auto pr-1">
                    @foreach ($planningDestinations as $destination)
                        <article data-csv-card="{{ $destination['location_code'] }}" data-name="{{ mb_strtolower($destination['name']) }}" data-address="{{ mb_strtolower($destination['address']) }}" data-code="{{ mb_strtolower($destination['location_code']) }}" class="cursor-pointer rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-rose-300 focus-within:ring-2 focus-within:ring-rose-200">
                            <div class="flex items-start gap-3">
                                @if ($destination['image_path'])
                                    <img src="{{ asset($destination['image_path']) }}" alt="Foto referensi dokumen untuk {{ $destination['location_code'] }}" class="h-16 w-16 shrink-0 rounded-lg object-cover sm:h-20 sm:w-20" loading="lazy" decoding="async">
                                @else
                                    <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-xl text-amber-800 sm:h-20 sm:w-20" aria-hidden="true"><i class="fa-solid fa-map-location-dot"></i></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-sigap">{{ $destination['location_code'] }} · {{ $destination['site_type'] }}</p>
                                            <h3 class="mt-1 break-words font-semibold">{{ $destination['name'] }}</h3>
                                        </div>
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <span data-distance hidden class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-sigap"></span>
                                            <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-sigap">{{ $destination['status_label'] }}</span>
                                        </div>
                                    </div>
                                    <p class="mt-2 flex gap-2 text-sm leading-relaxed text-gray-600"><i class="fa-solid fa-location-dot mt-1 shrink-0 text-sigap" aria-hidden="true"></i><span>{{ $destination['address'] }}</span></p>
                                    @if ($destination['description'] !== '')
                                        <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $destination['description'] }}</p>
                                    @endif
                                    @if ($destination['capacity'] !== null)
                                        <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-950">Daya tampung rekomendasi dokumen: <strong>{{ number_format((int) $destination['capacity'], 0, ',', '.') }} jiwa</strong></p>
                                    @endif
                                    <p class="mt-2 text-xs text-gray-500">Sumber: {{ $destination['source_document'] }} · hlm. {{ $destination['source_page'] }}</p>
                                    @if ($destination['has_candidate_coordinates'])
                                        <div class="mt-3 flex flex-wrap items-center gap-4">
                                            <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ rawurlencode($destination['latitude'].','.$destination['longitude']) }}&amp;travelmode=driving" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-sigap px-3 py-2 text-sm font-medium text-white hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-sigap focus:ring-offset-2" aria-label="Buka rute menuju {{ $destination['name'] }} di Google Maps"><i class="fa-solid fa-route" aria-hidden="true"></i>Rute ke lokasi</a>
                                            <button type="button" data-focus-csv="{{ $destination['location_code'] }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-sigap hover:underline focus:outline-none focus:ring-2 focus:ring-sigap"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>Lihat di peta</button>
                                            <a wire:navigate href="{{ $destination['detail_url'] }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-gray-700 hover:text-sigap hover:underline"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>Detail lokasi</a>
                                        </div>
                                    @else
                                        <p class="mt-2 text-xs text-gray-600">Koordinat belum tersedia; marker tidak dibuat.</p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="overflow-hidden rounded-xl bg-white p-3 shadow-sm sm:p-4" aria-labelledby="map-heading">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-3 px-1">
                    <div>
                        <h2 id="map-heading" class="font-semibold">Peta tempat evakuasi</h2>
                        <p class="text-xs text-gray-500">Titik lokasi yang telah dipublikasikan di Kota Padang.</p>
                    </div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-medium text-sigap"><i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ count($planningDestinations) }} titik dipublikasikan</span>
                </div>
                <div id="evacuation-map" class="relative overflow-hidden rounded-lg bg-gray-100" role="application" aria-label="Peta tempat evakuasi Kota Padang">
                    <div id="evacuation-map-skeleton" class="absolute inset-0 z-[450] flex items-center justify-center bg-white/90 p-6">
                        <div class="w-full max-w-xs"><x-skeleton :rows="3" /></div>
                    </div>
                </div>
                <p id="map-message" class="mt-3 text-xs leading-relaxed text-gray-600" role="status" aria-live="polite">Titik menunjukkan lokasi yang telah ditinjau admin. Periksa kondisi lapangan sebelum digunakan.</p>
            </section>
        </div>
    </main>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@include('components.map-basemap-control')
<script>
    const planningDestinations = @json($planningDestinations);
    const mappedDestinations = planningDestinations.filter((destination) =>
        destination.has_candidate_coordinates
        && Number.isFinite(Number(destination.latitude))
        && Number.isFinite(Number(destination.longitude))
        && Number(destination.latitude) >= -90
        && Number(destination.latitude) <= 90
        && Number(destination.longitude) >= -180
        && Number(destination.longitude) <= 180
    );
    const mapElement = document.getElementById('evacuation-map');
    const mapSkeleton = document.getElementById('evacuation-map-skeleton');
    const mapMessage = document.getElementById('map-message');
    const markers = new Map();
    let map = null;
    let userLocation = null;
    let userMarker = null;
    let radiusCircle = null;

    function candidatePopup(destination) {
        const content = document.createElement('div');
        if (destination.image_url) {
            const image = document.createElement('img');
            image.src = destination.image_url;
            image.alt = `Foto referensi ${destination.location_code}`;
            image.width = 56;
            image.height = 56;
            image.style.width = '56px';
            image.style.height = '56px';
            image.style.objectFit = 'cover';
            image.style.borderRadius = '8px';
            image.style.float = 'right';
            image.style.margin = '0 0 8px 10px';
            image.onerror = function () { image.style.display = 'none'; };
            content.appendChild(image);
        }
        const title = document.createElement('strong');
        title.textContent = `${destination.location_code} · ${destination.name}`;
        content.appendChild(title);
        const address = document.createElement('p');
        address.textContent = destination.address;
        address.className = 'mt-1';
        content.appendChild(address);
        if (destination.capacity !== null) {
            const capacity = document.createElement('p');
            capacity.textContent = `Rekomendasi dokumen: ${Number(destination.capacity).toLocaleString('id-ID')} jiwa; bukan kapasitas operasional.`;
            capacity.className = 'mt-1';
            content.appendChild(capacity);
        }
        const caution = document.createElement('p');
        caution.textContent = 'Lokasi telah ditinjau admin. Koordinat berasal dari dokumen perencanaan; periksa kondisi lapangan sebelum digunakan.';
        caution.className = 'mt-2 font-semibold text-amber-900';
        content.appendChild(caution);
        return content;
    }

    if (mapElement && typeof L !== 'undefined') {
        map = L.map(mapElement, { scrollWheelZoom: true }).setView([-0.95, 100.36], 11);
        map.whenReady(() => mapSkeleton?.remove());
        const defaultBaseLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a wire:navigate href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);
        window.attachSigapBasemapControl(map, defaultBaseLayer);

        mappedDestinations.forEach((destination) => {
            const marker = L.marker([Number(destination.latitude), Number(destination.longitude)], {
                icon: L.divIcon({
                    className: '',
                    html: '<div class="evacuation-pin" role="img" aria-label="Lokasi evakuasi"></div>',
                    iconSize: [30, 38],
                    iconAnchor: [15, 36],
                    popupAnchor: [0, -32],
                }),
            }).addTo(map);
            marker.bindPopup(candidatePopup(destination));
            markers.set(String(destination.location_code), marker);
            marker.on('click', () => {
                document.querySelector(`[data-csv-card="${CSS.escape(destination.location_code)}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        });

        if (mappedDestinations.length > 1) {
            map.fitBounds(L.latLngBounds(mappedDestinations.map((destination) => [Number(destination.latitude), Number(destination.longitude)])).pad(0.15));
        } else if (mappedDestinations.length === 1) {
            map.setView([Number(mappedDestinations[0].latitude), Number(mappedDestinations[0].longitude)], 14);
        }
        mapMessage.textContent = `${mappedDestinations.length} titik lokasi dipublikasikan ditampilkan pada peta. Koordinat berasal dari dokumen perencanaan Kota Padang.`;
        window.setTimeout(() => map.invalidateSize(), 100);
    } else if (mapElement) {
        mapSkeleton?.remove();
        mapMessage.textContent = 'Peta tidak dapat dimuat. Data kandidat tetap tersedia pada daftar.';
    }

    const cards = Array.from(document.querySelectorAll('[data-csv-card]'));
    const cardList = document.getElementById('post-list');
    const searchInput = document.getElementById('search-input');
    const resultCount = document.getElementById('result-count');
    const searchEmpty = document.getElementById('search-empty');
    const radiusEmpty = document.getElementById('radius-empty');
    const dataEmpty = document.getElementById('no-results');
    const locateButton = document.getElementById('locate-button');
    const locateButtonLabel = document.getElementById('locate-button-label');
    const radiusFilter = document.getElementById('radius-filter');
    const locationStatus = document.getElementById('location-status');
    const destinationByCode = new Map(planningDestinations.map((destination) => [String(destination.location_code), destination]));

    function focusDestinationOnMap(locationCode) {
        const marker = markers.get(String(locationCode));
        if (!map || !marker) return false;
        if (!map.hasLayer(marker)) marker.addTo(map);

        map.setView(marker.getLatLng(), Math.max(map.getZoom(), 14), { animate: true });
        marker.openPopup();
        window.requestAnimationFrame(() => map.invalidateSize({ pan: false }));

        return true;
    }

    cards.forEach((card) => {
        card.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (target?.closest('a, button, input, select, textarea, [contenteditable="true"]')) return;

            const didFocusMarker = focusDestinationOnMap(card.dataset.csvCard);
            if (didFocusMarker && window.matchMedia('(max-width: 1023px)').matches) {
                mapElement?.scrollIntoView({
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                    block: 'center',
                });
            }
        });
    });

    function setLocationStatus(message, isError = false) {
        locationStatus.textContent = message;
        locationStatus.className = isError
            ? 'mb-5 text-sm font-medium text-rose-700'
            : 'mb-5 text-sm text-gray-600';
    }

    function distanceInKilometers(fromLatitude, fromLongitude, toLatitude, toLongitude) {
        const toRadians = (value) => (value * Math.PI) / 180;
        const earthRadiusKm = 6371;
        const deltaLatitude = toRadians(toLatitude - fromLatitude);
        const deltaLongitude = toRadians(toLongitude - fromLongitude);
        const a = Math.sin(deltaLatitude / 2) ** 2
            + Math.cos(toRadians(fromLatitude)) * Math.cos(toRadians(toLatitude)) * Math.sin(deltaLongitude / 2) ** 2;
        return earthRadiusKm * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function formatDistance(kilometers) {
        return kilometers < 1
            ? `${Math.round(kilometers * 1000)} m`
            : `${kilometers.toFixed(1)} km`;
    }

    function selectedRadiusKm() {
        return Number(radiusFilter.value) || 25;
    }

    function drawUserLocation() {
        if (!map || !userLocation) return;
        const radiusKm = selectedRadiusKm();
        if (userMarker) map.removeLayer(userMarker);
        if (radiusCircle) map.removeLayer(radiusCircle);

        userMarker = L.marker([userLocation.latitude, userLocation.longitude], {
            icon: L.divIcon({
                className: '',
                html: '<div class="user-location-dot" role="img" aria-label="Lokasi Anda"></div>',
                iconSize: [18, 18],
                iconAnchor: [9, 9],
            }),
            zIndexOffset: 1000,
        }).addTo(map).bindPopup('Lokasi Anda saat ini');

        radiusCircle = L.circle([userLocation.latitude, userLocation.longitude], {
            radius: radiusKm * 1000,
            color: '#c9002c',
            weight: 2,
            fillColor: '#c9002c',
            fillOpacity: 0.05,
        }).addTo(map);
    }

    function applyFilters() {
        const term = searchInput.value.trim().toLocaleLowerCase('id');
        const radiusKm = selectedRadiusKm();
        const orderedCards = [...cards];

        orderedCards.forEach((card) => {
            const badge = card.querySelector('[data-distance]');
            const destination = destinationByCode.get(card.dataset.csvCard);
            const hasCoordinates = destination
                && Number.isFinite(Number(destination.latitude))
                && Number.isFinite(Number(destination.longitude));

            if (!userLocation) {
                card.dataset.distance = '';
                if (badge) badge.hidden = true;
                return;
            }

            if (!hasCoordinates) {
                card.dataset.distance = '';
                if (badge) {
                    badge.textContent = 'Jarak tidak tersedia';
                    badge.hidden = false;
                }
                return;
            }

            const distance = distanceInKilometers(
                userLocation.latitude,
                userLocation.longitude,
                Number(destination.latitude),
                Number(destination.longitude),
            );
            card.dataset.distance = String(distance);
            if (badge) {
                badge.textContent = `${formatDistance(distance)} garis lurus`;
                badge.hidden = false;
            }
        });

        if (userLocation) {
            orderedCards.sort((first, second) => {
                const firstDistance = first.dataset.distance === '' ? Number.POSITIVE_INFINITY : Number(first.dataset.distance);
                const secondDistance = second.dataset.distance === '' ? Number.POSITIVE_INFINITY : Number(second.dataset.distance);
                return firstDistance - secondDistance;
            });
            orderedCards.forEach((card) => cardList.appendChild(card));
        }

        let visibleCount = 0;
        orderedCards.forEach((card) => {
            const matchesTerm = !term
                || card.dataset.name.includes(term)
                || card.dataset.address.includes(term)
                || card.dataset.code.includes(term);
            const withinRadius = !userLocation
                || (card.dataset.distance !== '' && Number(card.dataset.distance) <= radiusKm);
            card.hidden = !(matchesTerm && withinRadius);
            if (!card.hidden) visibleCount += 1;
        });

        if (resultCount) {
            resultCount.textContent = String(visibleCount);
        }
        dataEmpty.hidden = cards.length > 0;
        radiusEmpty.hidden = !(userLocation && term === '' && visibleCount === 0 && cards.length > 0);
        searchEmpty.hidden = cards.length === 0 || visibleCount > 0 || (userLocation && term === '');

        markers.forEach((marker, code) => {
            const card = document.querySelector(`[data-csv-card="${CSS.escape(code)}"]`);
            const shouldShow = card && !card.hidden;
            if (shouldShow && map && !map.hasLayer(marker)) marker.addTo(map);
            if (!shouldShow && map?.hasLayer(marker)) map.removeLayer(marker);
        });

        if (userLocation) {
            setLocationStatus(`${visibleCount} titik dalam radius ${radiusKm} km. Jarak dihitung garis lurus (bukan jarak tempuh); ubah radius untuk memperluas pencarian.`);
        } else {
            setLocationStatus('Aktifkan lokasi untuk mengurutkan titik terdekat dan menampilkan radius di peta.');
        }
    }

    searchInput.addEventListener('input', applyFilters);

    radiusFilter.addEventListener('change', () => {
        if (!userLocation) return;
        drawUserLocation();
        applyFilters();
    });

    locateButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            setLocationStatus('Browser ini tidak mendukung deteksi lokasi. Gunakan pencarian manual pada daftar.', true);
            return;
        }

        locateButton.disabled = true;
        locateButtonLabel.textContent = 'Mendeteksi lokasi…';
        setLocationStatus('Meminta izin lokasi dari browser…');

        navigator.geolocation.getCurrentPosition(
            (position) => {
                userLocation = {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy,
                };
                locateButton.disabled = false;
                locateButtonLabel.textContent = 'Perbarui lokasi saya';
                drawUserLocation();
                if (map) {
                    map.setView([userLocation.latitude, userLocation.longitude], 13);
                    map.invalidateSize();
                }
                applyFilters();
                const accuracy = Number.isFinite(userLocation.accuracy) ? Math.round(userLocation.accuracy) : null;
                mapMessage.textContent = `Lokasi Anda terdeteksi${accuracy === null ? '' : ` (akurasi ±${accuracy} m)`}. ${mappedDestinations.length} titik lokasi dipublikasikan ditampilkan pada peta.`;
            },
            (error) => {
                locateButton.disabled = false;
                locateButtonLabel.textContent = 'Gunakan lokasi saya';
                const messages = {
                    [error.PERMISSION_DENIED]: 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser lalu coba lagi.',
                    [error.POSITION_UNAVAILABLE]: 'Lokasi tidak tersedia saat ini. Coba lagi di tempat terbuka.',
                    [error.TIMEOUT]: 'Permintaan lokasi melebihi batas waktu. Coba lagi.',
                };
                setLocationStatus(messages[error.code] || 'Lokasi gagal dideteksi. Coba lagi.', true);
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 },
        );
    });

    document.querySelectorAll('[data-focus-csv]').forEach((button) => {
        button.addEventListener('click', () => {
            focusDestinationOnMap(button.dataset.focusCsv);
        });
    });

    function toggleMenu() {
        document.getElementById('sidebar')?.classList.toggle('open');
    }
</script>
</body>
</html>
