<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Risiko - SIGAP BENCANA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { poppins: ['Poppins', 'sans-serif'] },
                    colors: { sigap: '#D2002F', blush: '#FFECED' },
                },
            },
        };
    </script>
    <style>
        html, body { margin: 0 !important; padding: 0 !important; min-height: 100%; overflow-anchor: none; }
        body { font-family: Poppins, sans-serif; }
        #risk-map-shell { margin-top: -24px !important; padding-top: 0 !important; }
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        #risk-map { min-height: 420px; height: min(70vh, 760px); }
        #irbi-district-map { min-height: 420px; height: min(70vh, 760px); }
        .risk-map-user-dot { width: 18px; height: 18px; border-radius: 50%; background: #1686e8; border: 3px solid #fff; box-shadow: 0 0 0 7px rgba(22, 134, 232, 0.2), 0 1px 4px rgba(0, 0, 0, 0.35); }
        .leaflet-control-layers { max-width: min(250px, calc(100vw - 56px)); }
        @media (max-width: 1023px) {
            #sidebar { display: none; }
            #sidebar.open { display: flex; position: fixed; inset: 0 auto 0 0; z-index: 50; width: min(270px, 86vw); overflow-y: auto; box-shadow: 10px 0 30px #0002; }
        }
    </style>
</head>
<body class="min-h-screen bg-blush text-[#181818]">
<div id="risk-map-shell" class="min-h-screen min-w-0 lg:flex">
    @auth
    <aside id="sidebar" class="hidden w-[238px] shrink-0 flex-col bg-white px-5 py-6 lg:flex">
        <div class="mb-7 flex items-center justify-between px-2">
            <a href="{{ route('home') }}"><img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" class="h-12 w-auto"></a>
            <button type="button" class="lg:hidden" onclick="toggleMenu()" aria-label="Tutup menu"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <nav class="flex flex-col gap-1 text-[15px]" aria-label="Navigasi utama">
            <a class="nav-item" href="{{ route('home') }}"><i class="fa-solid fa-house w-5 text-center"></i>Home</a>
            @include('components.operational-dashboard-link')
            <a class="nav-item" href="{{ route('disaster-alerts.index') }}"><i class="fa-solid fa-triangle-exclamation w-5 text-center"></i>Peringatan Bencana</a>
            <a class="nav-item active" href="{{ route('risk-map.index') }}" aria-current="page"><i class="fa-solid fa-map-location-dot w-5 text-center"></i>Peta Risiko</a>
            <a class="nav-item" href="{{ route('reports.create') }}"><i class="fa-solid fa-file-circle-plus w-5 text-center"></i>Lapor Kejadian</a>
            <a class="nav-item" href="{{ route('reports.index') }}"><i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>Riwayat Laporan Saya</a>
            <a class="nav-item" href="{{ route('evacuation-posts.index') }}"><i class="fa-solid fa-tent w-5 text-center"></i>Tempat Evakuasi</a>
            <a class="nav-item" href="{{ route('sos.create') }}"><i class="fa-regular fa-circle-dot w-5 text-center"></i>SOS</a>
            <a class="nav-item" href="{{ route('news-education.index') }}"><i class="fa-solid fa-newspaper w-5 text-center"></i>Berita &amp; Edukasi</a>
            <a class="nav-item" href="{{ route('emergency-contacts.index') }}"><i class="fa-solid fa-phone w-5 text-center"></i>Kontak Darurat</a>
            <a class="nav-item" href="{{ route('about.index') }}"><i class="fa-solid fa-circle-exclamation w-5 text-center"></i>Tentang</a>
            <a class="nav-item" href="{{ route('help.index') }}"><i class="fa-regular fa-circle-question w-5 text-center"></i>Bantuan</a>
            <a class="nav-item" href="{{ route('profile.edit') }}"><i class="fa-regular fa-user w-5 text-center"></i>Profil</a>
            <form action="{{ route('logout') }}" method="POST" class="mt-1">
                @csrf
                <button class="nav-item w-full text-left" type="submit"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i>Keluar</button>
            </form>
        </nav>
    </aside>
@else
    <x-guest-sidebar active="risk-map" />
@endauth

    <main class="min-w-0 flex-1 overflow-x-hidden px-4 py-5 sm:px-7 lg:px-10 lg:py-7">
        <header class="mb-6 flex items-start justify-between gap-4">
            <div class="flex gap-3">
                <button type="button" class="mt-1 text-xl lg:hidden" onclick="toggleMenu()" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
                <div>
                    <h1 class="text-2xl font-semibold sm:text-3xl">Peta Risiko</h1>
                    <p class="mt-1 text-sm text-gray-500 sm:text-base">Informasi zona risiko berdasarkan data yang tersedia</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 pt-1 sm:gap-3">
                @auth <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-500 text-sm text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span> @endauth
                @auth <span class="hidden sm:inline">{{ auth()->user()->name }}</span> @endauth
            </div>
        </header>

        @php
            $riskLayerConfigs = config('risk_map.layers');
            $defaultRiskLayer = config('risk_map.default_layer');
            $irbi2025 = config('risk_map.irbi_2025');
            $irbiYears = config('risk_map.irbi_years');
        @endphp

        <div class="mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Pilihan peta risiko">
            <button id="province-irbi-tab" type="button" role="tab" aria-selected="true" aria-controls="province-irbi-panel" class="rounded-lg bg-sigap px-4 py-2 text-sm font-medium text-white">
                IRBI Kabupaten/Kota
            </button>
            <button id="risk-map-tab" type="button" role="tab" aria-selected="false" aria-controls="risk-map-panel" class="rounded-lg border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-gray-700">
                Layer Risiko InaRISK
            </button>
        </div>

        <section class="mb-5 rounded-lg border border-rose-100 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="location-analysis-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="location-analysis-title" class="font-semibold">Analisis lokasi saya</h2>
                    <p class="mt-1 text-sm text-gray-600">Gunakan lokasi saat ini untuk mencari wilayah administratif dan indeks IRBI kabupaten/kota.</p>
                </div>
                <button id="location-analysis-button" type="button" class="inline-flex items-center gap-2 rounded-lg bg-sigap px-4 py-2.5 text-sm font-medium text-white hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-rose-300 disabled:cursor-wait disabled:opacity-70">
                    <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                    <span>Gunakan lokasi saya</span>
                </button>
            </div>
            <p id="location-analysis-status" class="mt-3 text-sm text-gray-600" role="status" aria-live="polite">Lokasi hanya digunakan setelah tombol ditekan dan tidak disimpan.</p>
            <div id="location-analysis-result" class="mt-3 hidden rounded-lg border border-gray-100 bg-[#fffafa] p-4 text-sm" aria-live="polite"></div>
        </section>

        <div class="flex min-w-0 flex-col">
        <section id="province-irbi-panel" class="min-w-0 w-full max-w-full rounded-lg bg-white p-4 shadow-sm sm:p-6" role="tabpanel" aria-labelledby="province-irbi-tab">
            <div class="mb-5 flex min-w-0 flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="irbi-panel-title" class="text-lg font-semibold">Indeks Risiko Bencana Indonesia per Kabupaten/Kota — 2025</h2>
                    <p class="mt-1 text-sm text-gray-600">Pilih tahun publikasi untuk membandingkan data IRBI nasional. Klik wilayah untuk melihat indeks dan kelas risikonya.</p>
                </div>
                <a href="{{ $irbi2025['district_map_source_url'] ?? config('risk_map.irbi_url', 'https://inarisk2.bnpb.go.id/v4/irbi') }}" target="_blank" rel="noopener noreferrer" class="shrink-0 text-sm font-medium text-sigap underline">Buka portal IRBI BNPB</a>
            </div>
            <div class="grid min-w-0 grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.8fr)_minmax(290px,0.8fr)]">
                <div class="min-w-0 overflow-hidden rounded-lg border border-gray-100">
                    <div id="irbi-district-map" class="w-full max-w-full overflow-hidden rounded-lg" role="application" aria-label="Peta administratif IRBI 2025 seluruh kabupaten dan kota di Indonesia"></div>
                </div>
                <aside class="flex min-w-0 flex-col gap-4">
                    <div class="rounded-lg border border-rose-100 bg-[#fffafa] p-4">
                        <label for="irbi-year-filter" class="mb-2 block text-sm font-semibold">Tahun data IRBI</label>
                        <select id="irbi-year-filter" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-sigap focus:outline-none focus:ring-2 focus:ring-rose-200">
                            @foreach (array_reverse(array_keys($irbiYears)) as $year)
                                <option value="{{ $year }}" @selected((int) $year === 2025)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rounded-lg border border-rose-100 bg-[#fffafa] p-4">
                        <label for="irbi-disaster-filter" class="mb-2 block text-sm font-semibold">Filter jenis bencana</label>
                        <select id="irbi-disaster-filter" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-sigap focus:outline-none focus:ring-2 focus:ring-rose-200"><option value="multi_bahaya">Multi-Bahaya</option></select>
                        <p id="irbi-year-note" class="mt-2 text-xs leading-relaxed text-gray-500">Rincian ancaman mengikuti data yang diterbitkan untuk tahun terpilih.</p>
                    </div>
                    <p id="irbi-map-status" class="rounded-lg border border-gray-100 bg-white p-4 text-sm leading-relaxed text-gray-600" role="status" aria-live="polite">Memuat data administratif IRBI…</p>
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-4 shadow-sm" aria-label="Ringkasan jumlah wilayah berdasarkan kelas risiko">
                        <h3 class="mb-4 font-semibold">Ringkasan Risiko</h3>
                        <div class="flex flex-col gap-3 text-sm text-gray-700">
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-2"><span class="h-3 w-3 shrink-0 rounded bg-[#ff0000]"></span>Risiko Tinggi</span>
                                <strong id="irbi-high-count" class="shrink-0 text-gray-900">— wilayah</strong>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-2"><span class="h-3 w-3 shrink-0 rounded bg-[#ffff00]"></span>Risiko Sedang</span>
                                <strong id="irbi-medium-count" class="shrink-0 text-gray-900">— wilayah</strong>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-2"><span class="h-3 w-3 shrink-0 rounded bg-[#00cc00]"></span>Risiko Rendah</span>
                                <strong id="irbi-low-count" class="shrink-0 text-gray-900">— wilayah</strong>
                            </div>
                            <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-3 text-gray-500">
                                <span class="inline-flex items-center gap-2"><span class="h-3 w-3 shrink-0 rounded border border-gray-300 bg-[#d1d5db]"></span>Data belum tersedia</span>
                                <strong id="irbi-unavailable-count" class="shrink-0 text-gray-700">— wilayah</strong>
                            </div>
                        </div>
                        <p class="mt-4 text-xs leading-relaxed text-gray-500">Jumlah dihitung dari wilayah administratif dan tahun data yang dipilih. Warna abu-abu berarti nilai risiko tidak tersedia pada tabel IRBI terpilih.</p>
                    </div>
                    <p class="text-xs leading-relaxed text-gray-500">Nilai dan batas administrasi berasal dari InaRISK/BNPB. IRBI adalah indeks tingkat kabupaten/kota, bukan nilai risiko pada setiap koordinat GPS.</p>
                </div>
            </div>
        </section>

        <section id="risk-map-panel" class="order-first hidden min-w-0 w-full max-w-full rounded-lg bg-white p-4 shadow-sm sm:p-6" role="tabpanel" aria-labelledby="risk-map-tab">
            <div class="mb-5 grid min-w-0 grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.8fr)_minmax(290px,0.8fr)]">
                <div id="risk-map" class="min-w-0 overflow-hidden rounded-lg border border-gray-100" role="application" aria-label="Peta risiko bencana InaRISK"></div>
                <aside class="flex min-w-0 flex-col gap-4">
                    <div class="rounded-lg border border-rose-100 bg-[#fff8f8] p-4">
                        <label for="risk-type-filter" class="mb-2 block text-sm font-semibold">Jenis peta risiko</label>
                        <select id="risk-type-filter" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:border-sigap focus:outline-none focus:ring-2 focus:ring-rose-200">
                            @foreach ($riskLayerConfigs as $key => $riskLayer)
                                <option value="{{ $key }}" @selected($key === $defaultRiskLayer)>{{ $riskLayer['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <h2 id="risk-layer-title" class="font-semibold">Peta Risiko {{ $riskLayerConfigs[$defaultRiskLayer]['label'] }} — InaRISK</h2>
                        <p id="risk-layer-classification" class="mt-1 text-sm leading-relaxed text-gray-600">Peta risiko BNPB. Layer peta bahaya, kerentanan, dan kejadian terkini tidak dicampur pada filter ini.</p>
                        <p id="risk-layer-date" class="mt-2 text-xs text-gray-600">Tanggal data tidak dicantumkan pada metadata REST yang diverifikasi.</p>
                    </div>
                    <p id="inarisk-status" class="text-sm leading-relaxed text-gray-600" role="status" aria-live="polite">Menyiapkan layer InaRISK…</p>
                    <a id="risk-layer-source-link" href="{{ $riskLayerConfigs[$defaultRiskLayer]['service_url'] }}" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-sigap underline">Sumber layer: InaRISK/BNPB</a>
                    <div class="rounded-lg border border-gray-100 bg-white p-4" aria-live="polite">
                        <h2 id="inarisk-legend-title" class="mb-3 font-semibold">Legenda resmi — {{ $riskLayerConfigs[$defaultRiskLayer]['label'] }}</h2>
                        <div id="inarisk-legend" class="flex flex-col gap-3 text-sm text-gray-700" role="status">Meminta legenda resmi dari layanan…</div>
                    </div>
                </aside>
            </div>






            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
            <script src="https://unpkg.com/esri-leaflet@3.0.19/dist/esri-leaflet.js"></script>
            <script>
                    const locationAnalysisUrl = @js(route('api.v1.location-analysis'));
                    const locationAnalysisButton = document.getElementById('location-analysis-button');
                    const locationAnalysisButtonLabel = locationAnalysisButton.querySelector('span');
                    const locationAnalysisStatus = document.getElementById('location-analysis-status');
                    const locationAnalysisResult = document.getElementById('location-analysis-result');
                    const renderLocationAnalysis = (payload, position = null) => {
                        const data = payload.data || {};
                        const area = data.administrative_area || {};
                        const district = area.district || {};
                        const province = area.province || {};
                        const irbi = data.irbi || {};
                        const index = irbi.multi_hazard || {};
                        const addLine = (label, value) => {
                            const line = document.createElement('p');
                            line.className = 'mt-1';
                            const strong = document.createElement('strong');
                            strong.textContent = `${label}: `;
                            line.append(strong, document.createTextNode(value));
                            locationAnalysisResult.appendChild(line);
                        };

                        locationAnalysisResult.replaceChildren();
                        if (area.status === 'matched') {
                            addLine('Kabupaten/kota', district.name || 'Nama wilayah tidak tersedia');
                            addLine('Provinsi', province.name || 'Nama provinsi tidak tersedia');
                        } else if (area.status === 'not_found') {
                            addLine('Wilayah', 'Koordinat tidak cocok dengan batas administratif yang tersedia. Ini bukan pernyataan bahwa lokasi aman.');
                        } else if (area.status === 'ambiguous') {
                            addLine('Wilayah', 'Koordinat berada pada batas atau irisan beberapa wilayah; wilayah tidak dapat dipastikan.');
                        } else {
                            addLine('Wilayah', 'Data batas administratif belum dapat dimuat.');
                        }

                        if (irbi.status === 'available' && typeof index.score === 'number') {
                            const category = ({ rendah: 'Rendah', sedang: 'Sedang', tinggi: 'Tinggi' })[index.risk_class] || 'Kategori tidak tersedia';
                            addLine(`Indeks IRBI ${irbi.year || ''}`, `${index.score.toLocaleString('id-ID', { maximumFractionDigits: 2 })} (${category})`);
                        } else {
                            addLine(`Indeks IRBI ${irbi.year || ''}`, 'Data indeks tidak tersedia untuk wilayah atau tahun ini.');
                        }

                        const warnings = data.warnings || {};
                        if (warnings.status === 'unavailable') {
                            addLine('Peringatan', warnings.reason === 'structured_affected_area_codes_unavailable'
                                ? 'Peringatan aktif belum memiliki wilayah terstruktur untuk dicocokkan.'
                                : 'Data peringatan berdasarkan lokasi sedang tidak tersedia.');
                        } else if (warnings.status === 'location_unavailable') {
                            addLine('Peringatan', 'Wilayah administratif belum dapat dipastikan, jadi peringatan tidak dapat dicocokkan.');
                        } else if (warnings.status === 'not_evaluated') {
                            addLine('Peringatan', 'Peringatan tidak dianalisis karena koordinat tidak valid.');
                        } else if (warnings.status === 'available') {
                            addLine('Peringatan', warnings.items?.length
                                ? `Ditemukan ${warnings.items.length} peringatan aktif untuk wilayah ini.`
                                : warnings.reason === 'no_active_warnings'
                                    ? 'Tidak ada peringatan resmi aktif saat ini.'
                                    : 'Tidak ada peringatan aktif yang cocok dengan wilayah ini.');

                            if ((warnings.unstructured_count || 0) > 0) {
                                addLine('Catatan', `${warnings.unstructured_count} peringatan aktif belum memiliki kode wilayah terstruktur dan tidak dicocokkan.`);
                            }

                            for (const warning of warnings.items || []) {
                                const card = document.createElement('article');
                                card.className = 'mt-3 rounded-lg border border-rose-100 bg-white p-3';
                                const title = document.createElement('h3');
                                title.className = 'font-semibold text-gray-900';
                                title.textContent = warning.title || 'Peringatan resmi';
                                card.appendChild(title);

                                const details = [warning.disaster_type, warning.urgency && `Urgensi: ${warning.urgency}`]
                                    .filter(Boolean).join(' · ');
                                if (details) {
                                    const detail = document.createElement('p');
                                    detail.className = 'mt-1 text-gray-700';
                                    detail.textContent = details;
                                    card.appendChild(detail);
                                }

                                const regions = (warning.affected_districts || [])
                                    .map((region) => [region.name, region.province].filter(Boolean).join(', ') || region.code)
                                    .filter(Boolean);
                                const regionLine = regions.length ? regions.join(' · ') : warning.affected_area;
                                if (regionLine) {
                                    const region = document.createElement('p');
                                    region.className = 'mt-1 text-gray-600';
                                    region.textContent = `Wilayah terdampak: ${regionLine}`;
                                    card.appendChild(region);
                                }

                                const validFrom = warning.starts_at ? new Date(warning.starts_at).toLocaleString('id-ID') : 'Tidak dicantumkan';
                                const validUntil = warning.expires_at ? new Date(warning.expires_at).toLocaleString('id-ID') : 'Tidak dicantumkan';
                                const validity = document.createElement('p');
                                validity.className = 'mt-1 text-xs text-gray-600';
                                validity.textContent = `Berlaku: ${validFrom} – ${validUntil}`;
                                card.appendChild(validity);

                                const source = document.createElement('p');
                                source.className = 'mt-1 text-xs text-gray-600';
                                source.textContent = `Sumber: ${warning.source || 'Tidak tersedia'}${warning.source_published_at ? ` · Diterbitkan ${new Date(warning.source_published_at).toLocaleString('id-ID')}` : ''}`;
                                card.appendChild(source);

                                if (warning.source_url) {
                                    try {
                                        const sourceUrl = new URL(warning.source_url);
                                        if (sourceUrl.protocol === 'https:' || sourceUrl.protocol === 'http:') {
                                            const link = document.createElement('a');
                                            link.className = 'mt-2 inline-block text-sigap underline';
                                            link.href = sourceUrl.href;
                                            link.target = '_blank';
                                            link.rel = 'noopener noreferrer';
                                            link.textContent = 'Buka sumber';
                                            card.appendChild(link);
                                        }
                                    } catch (_) {}
                                }

                                const reason = document.createElement('p');
                                reason.className = 'mt-1 text-xs text-gray-500';
                                reason.textContent = 'Cocok berdasarkan kode kabupaten/kota yang sama.';
                                card.appendChild(reason);
                                locationAnalysisResult.appendChild(card);
                            }
                        }

                        const note = document.createElement('p');
                        note.className = 'mt-3 text-xs leading-relaxed text-gray-500';
                        note.textContent = 'IRBI adalah indeks tingkat kabupaten/kota, bukan nilai risiko pada titik GPS. Analisis raster InaRISK pada titik ini belum tersedia.';
                        locationAnalysisResult.appendChild(note);

                        if (position) {
                            const mapNote = document.createElement('p');
                            mapNote.className = 'mt-2 text-xs font-medium text-sigap';
                            mapNote.textContent = 'Lokasi Anda ditandai pada peta IRBI kabupaten/kota di bawah.';
                            locationAnalysisResult.appendChild(mapNote);
                            focusUserLocationOnIrbiMap(position, district);
                        }

                        locationAnalysisResult.classList.remove('hidden');
                    };
                    const analyzeBrowserLocation = async () => {
                        locationAnalysisButton.disabled = true;
                        locationAnalysisButtonLabel.textContent = 'Memeriksa lokasi…';
                        locationAnalysisResult.classList.add('hidden');
                        locationAnalysisStatus.textContent = 'Meminta lokasi dari browser…';
                        locationAnalysisStatus.className = 'mt-3 text-sm text-gray-600';
                        try {
                            if (!navigator.geolocation) {
                                throw new Error('Browser ini tidak menyediakan fitur lokasi.');
                            }
                            const position = await new Promise((resolve, reject) => {
                                navigator.geolocation.getCurrentPosition(resolve, reject, {
                                    enableHighAccuracy: true,
                                    timeout: 20000,
                                    maximumAge: 0,
                                });
                            });
                            locationAnalysisStatus.textContent = 'Menganalisis wilayah melalui backend SIGAP BENCANA…';
                            const response = await fetch(locationAnalysisUrl, {
                                method: 'POST',
                                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                                cache: 'no-store',
                                body: JSON.stringify({ latitude: position.coords.latitude, longitude: position.coords.longitude, year: 2025 }),
                            });
                            const payload = await response.json();
                            if (!response.ok) throw new Error(payload.message || `Analisis lokasi gagal dimuat (HTTP ${response.status}).`);
                            renderLocationAnalysis(payload, position);
                            locationAnalysisStatus.textContent = 'Hasil analisis lokasi';
                            locationAnalysisButtonLabel.textContent = 'Periksa lagi';
                        } catch (error) {
                            const message = error?.code === 1
                                ? 'Izin lokasi ditolak. Izinkan lokasi pada pengaturan browser lalu coba lagi.'
                                : error?.code === 2
                                    ? 'Lokasi perangkat tidak tersedia. Periksa GPS atau pengaturan lokasi lalu coba lagi.'
                                    : error?.code === 3
                                        ? 'Permintaan lokasi browser habis waktu. Periksa GPS lalu coba lagi.'
                                        : error instanceof TypeError
                                            ? 'Server analisis lokasi tidak dapat dihubungi. Periksa koneksi lalu coba lagi.'
                                            : (error instanceof Error ? error.message : 'Lokasi gagal dianalisis. Coba lagi.');
                            locationAnalysisStatus.textContent = message;
                            locationAnalysisStatus.className = 'mt-3 text-sm text-rose-700';
                            locationAnalysisButtonLabel.textContent = 'Coba lagi';
                        } finally {
                            locationAnalysisButton.disabled = false;
                        }
                    };
                    locationAnalysisButton.addEventListener('click', analyzeBrowserLocation);

                    const riskLayerConfigs = @js($riskLayerConfigs);
                    const irbiMapDataUrl = @js(route('api.v1.map.irbi-districts.index'));
                    const irbiMapStatus = document.getElementById('irbi-map-status');
                    const irbiDisasterFilter = document.getElementById('irbi-disaster-filter');
                    const irbiYearFilter = document.getElementById('irbi-year-filter');
                    const irbiMap = L.map('irbi-district-map', { scrollWheelZoom: true, preferCanvas: true }).setView([-2, 118], 4);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 10,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    }).addTo(irbiMap);
                    const riskColors = { rendah: '#00cc00', sedang: '#ffff00', tinggi: '#ff0000' };
                    const riskCountElements = {
                        tinggi: document.getElementById('irbi-high-count'),
                        sedang: document.getElementById('irbi-medium-count'),
                        rendah: document.getElementById('irbi-low-count'),
                        unavailable: document.getElementById('irbi-unavailable-count'),
                    };
                    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
                        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
                    })[character]);
                    let irbiDistrictLayer = null;
                    let irbiPayload = null;
                    let irbiInitialBoundsApplied = false;
                    let irbiUserMarker = null;
                    let irbiUserAccuracyCircle = null;
                    let highlightedDistrictLayer = null;
                    let pendingDistrictHighlightCode = null;

                    function resetDistrictHighlight() {
                        if (highlightedDistrictLayer && irbiDistrictLayer) {
                            irbiDistrictLayer.resetStyle(highlightedDistrictLayer);
                        }
                        highlightedDistrictLayer = null;
                    }

                    function highlightDistrictByCode(code) {
                        if (!code) {
                            pendingDistrictHighlightCode = null;
                            resetDistrictHighlight();
                            return false;
                        }
                        if (!irbiDistrictLayer) {
                            pendingDistrictHighlightCode = String(code);
                            return false;
                        }

                        resetDistrictHighlight();
                        let matchedLayer = null;
                        irbiDistrictLayer.eachLayer((layer) => {
                            if (matchedLayer) return;
                            if (String(layer.feature?.properties?.district_code ?? '') === String(code)) {
                                matchedLayer = layer;
                            }
                        });

                        if (!matchedLayer) {
                            pendingDistrictHighlightCode = null;
                            return false;
                        }

                        highlightedDistrictLayer = matchedLayer;
                        matchedLayer.setStyle({ color: '#0f172a', weight: 3, opacity: 1, fillOpacity: 0.92 });
                        if (typeof matchedLayer.bringToFront === 'function') {
                            matchedLayer.bringToFront();
                        }
                        if (matchedLayer.getBounds && matchedLayer.getBounds().isValid()) {
                            irbiMap.fitBounds(matchedLayer.getBounds(), { padding: [24, 24], maxZoom: 11 });
                        }
                        return true;
                    }

                    function focusUserLocationOnIrbiMap(position, district = {}) {
                        selectMapPanel(true);
                        const latitude = Number(position?.coords?.latitude);
                        const longitude = Number(position?.coords?.longitude);
                        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;

                        if (irbiUserMarker) irbiMap.removeLayer(irbiUserMarker);
                        if (irbiUserAccuracyCircle) irbiMap.removeLayer(irbiUserAccuracyCircle);

                        irbiUserMarker = L.marker([latitude, longitude], {
                            icon: L.divIcon({
                                className: '',
                                html: '<div class="risk-map-user-dot" role="img" aria-label="Lokasi Anda"></div>',
                                iconSize: [18, 18],
                                iconAnchor: [9, 9],
                            }),
                            zIndexOffset: 1000,
                        }).addTo(irbiMap).bindPopup('Lokasi Anda saat ini');

                        const accuracy = Number(position?.coords?.accuracy);
                        if (Number.isFinite(accuracy) && accuracy > 0) {
                            irbiUserAccuracyCircle = L.circle([latitude, longitude], {
                                radius: accuracy,
                                color: '#1686e8',
                                weight: 1,
                                fillColor: '#1686e8',
                                fillOpacity: 0.08,
                            }).addTo(irbiMap);
                        }

                        if (!highlightDistrictByCode(district?.code)) {
                            irbiMap.setView([latitude, longitude], 11);
                        }
                        window.requestAnimationFrame(() => irbiMap.invalidateSize({ pan: false }));
                    }

                    const riskClassLabel = (value) => ({ rendah: 'Rendah', sedang: 'Sedang', tinggi: 'Tinggi' })[value] || 'Tidak diketahui';
                    const scoreLabel = (score) => Number(score).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    const selectedYear = () => irbiYearFilter.value;
                    const selectedYearData = (feature) => feature.properties?.[`irbi_${selectedYear()}`] || null;
                    const selectedScore = (feature) => selectedYearData(feature)?.scores?.[irbiDisasterFilter.value] || null;
                    const updateRiskSummary = () => {
                        const counts = { tinggi: 0, sedang: 0, rendah: 0, unavailable: 0 };
                        (irbiPayload?.features || []).forEach((feature) => {
                            const score = selectedScore(feature);
                            const riskClass = score?.score !== null ? score?.risk_class : null;
                            if (riskClass && Object.hasOwn(counts, riskClass)) {
                                counts[riskClass] += 1;
                            } else {
                                counts.unavailable += 1;
                            }
                        });
                        Object.entries(riskCountElements).forEach(([riskClass, element]) => {
                            element.textContent = `${counts[riskClass]} wilayah`;
                        });
                    };
                    const districtStyle = (feature) => {
                        const value = selectedScore(feature);
                        return {
                            color: '#4b5563',
                            weight: 0.7,
                            opacity: 0.9,
                            fillColor: value?.score !== null && value?.risk_class ? riskColors[value.risk_class] || '#d1d5db' : '#d1d5db',
                            fillOpacity: value?.score !== null && value?.risk_class ? 0.78 : 0.42,
                        };
                    };
                    const popupForDistrict = (feature) => {
                        const properties = feature.properties || {};
                        const data = selectedYearData(feature);
                        const year = selectedYear();
                        const scoreMap = data?.scores || {};
                        const selected = scoreMap[irbiDisasterFilter.value];
                        const rows = [];
                        if (scoreMap.multi_bahaya?.score !== null && scoreMap.multi_bahaya) {
                            rows.push(`<div>IRBI Multi-Bahaya: <strong>${scoreLabel(scoreMap.multi_bahaya.score)}</strong> (${riskClassLabel(scoreMap.multi_bahaya.risk_class)})</div>`);
                        }
                        if (irbiDisasterFilter.value === 'multi_bahaya') {
                            const threatRows = Object.entries(scoreMap)
                                .filter(([key, item]) => key !== 'multi_bahaya' && item?.score !== null)
                                .map(([, item]) => `<li>${escapeHtml(item.label)}: <strong>${scoreLabel(item.score)}</strong> (${riskClassLabel(item.risk_class)})</li>`);
                            if (threatRows.length) {
                                rows.push(`<div class="mt-2"><strong>Skor risiko per ancaman pada tabel IRBI ${year}</strong><ul class="mt-1 list-disc pl-4">${threatRows.join('')}</ul></div>`);
                            }
                        } else if (selected?.score !== null && selected) {
                            rows.push(`<div class="mt-1">Skor risiko ${escapeHtml(selected.label)} pada tabel IRBI ${year}: <strong>${scoreLabel(selected.score)}</strong> (${riskClassLabel(selected.risk_class)})</div>`);
                        } else {
                                rows.push(`<div class="mt-2 text-sm">Nilai risiko untuk jenis bencana ini belum tersedia pada tabel IRBI ${year} untuk wilayah tersebut. Ini bukan berarti nilainya nol.</div>`);
                        }
                        if (!data) {
                            rows.push(`<div class="mt-2 text-sm">Data indeks IRBI ${year} tidak tersedia untuk kode wilayah ini.</div>`);
                        }
                        rows.push(`<div class="mt-2 text-xs text-gray-600">Tahun data: ${year}<br>Sumber: InaRISK / BNPB</div>`);
                        return `<div class="min-w-[210px] max-w-[290px]"><strong>${escapeHtml(properties.district_name)}</strong><div class="text-xs text-gray-600">${escapeHtml(properties.province_name)}</div>${rows.join('')}</div>`;
                    };
                    const setIrbiStatus = (message, isError = false) => {
                        irbiMapStatus.textContent = message;
                        irbiMapStatus.className = `text-sm ${isError ? 'text-rose-700' : 'text-gray-600'}`;
                    };
                    const loadIrbiDistrictMap = async () => {
                        const controller = new AbortController();
                        const timeout = window.setTimeout(() => controller.abort(), 180000);
                        const year = selectedYear();
                        setIrbiStatus(`Memuat indeks IRBI ${year} dan batas administrasi kabupaten/kota…`);
                        try {
                            const response = await fetch(`${irbiMapDataUrl}?year=${encodeURIComponent(year)}`, { signal: controller.signal, headers: { Accept: 'application/geo+json, application/json' } });
                            const payload = await response.json();
                            if (year !== selectedYear()) return;
                            if (!response.ok) throw new Error(payload.message || `HTTP ${response.status}`);
                            if (payload.type !== 'FeatureCollection' || !Array.isArray(payload.features) || !payload.meta) {
                                throw new Error('Format data peta IRBI kabupaten/kota tidak dikenali.');
                            }
                            irbiPayload = payload;
                            document.getElementById('irbi-panel-title').textContent = `Indeks Risiko Bencana Indonesia per Kabupaten/Kota — ${payload.meta.year}`;
                            document.getElementById('province-irbi-tab').textContent = `IRBI Kabupaten/Kota ${payload.meta.year}`;
                            document.getElementById('irbi-year-note').textContent = year === '2024'
                                ? 'Publikasi IRBI 2024 menyediakan skor Multi-Bahaya; rincian indeks per ancaman belum tersedia pada tabel ini.'
                                : 'Rincian ancaman mengikuti data yang diterbitkan untuk tahun terpilih.';
                            irbiDisasterFilter.replaceChildren();
                            (payload.meta.disaster_types || []).forEach((type) => {
                                const option = document.createElement('option');
                                option.value = type.key;
                                option.textContent = type.label;
                                irbiDisasterFilter.appendChild(option);
                            });
                            (payload.meta.unavailable_disaster_types || []).forEach((type) => {
                                const option = document.createElement('option');
                                option.textContent = `${type.label} — belum tersedia pada feed terstruktur`;
                                option.disabled = true;
                                irbiDisasterFilter.appendChild(option);
                            });
                            updateRiskSummary();
                            if (irbiDistrictLayer) {
                                irbiMap.removeLayer(irbiDistrictLayer);
                            }
                            irbiDistrictLayer = L.geoJSON(payload, {
                                style: districtStyle,
                                onEachFeature: (feature, layer) => {
                                    layer.bindPopup(() => popupForDistrict(feature));
                                    layer.on('mouseover', () => layer.setStyle({ weight: 1.5, color: '#111', fillOpacity: 0.92 }));
                                    layer.on('mouseout', () => {
                                        if (layer === highlightedDistrictLayer) {
                                            layer.setStyle({ color: '#0f172a', weight: 3, opacity: 1, fillOpacity: 0.92 });
                                        } else {
                                            irbiDistrictLayer.resetStyle(layer);
                                        }
                                    });
                                },
                            }).addTo(irbiMap);
                            if (pendingDistrictHighlightCode) {
                                const code = pendingDistrictHighlightCode;
                                pendingDistrictHighlightCode = null;
                                highlightDistrictByCode(code);
                            }
                            if (!irbiInitialBoundsApplied && irbiDistrictLayer.getBounds().isValid()) {
                                irbiMap.fitBounds(irbiDistrictLayer.getBounds(), { padding: [12, 12] });
                                irbiInitialBoundsApplied = true;
                            }
                            const sourceIsStale = payload.status === 'stale'
                                || payload.meta.boundary_source_status === 'stale'
                                || payload.meta.score_source_status === 'stale';
                            const isLocalSnapshot = payload.meta.boundary_source_status === 'snapshot'
                                && payload.meta.score_source_status === 'snapshot';
                            const freshness = sourceIsStale
                                ? ' Menampilkan salinan terakhir yang berhasil dimuat.'
                                : isLocalSnapshot ? ` Menggunakan snapshot resmi lokal IRBI ${year}.` : '';
                            setIrbiStatus(`Skor ${payload.meta.score_records}, poligon kabupaten/kota ${payload.meta.boundary_records}, cocok ${payload.meta.matched_records}. ${payload.meta.boundaries_without_score} batas tanpa skor, ${payload.meta.scores_without_boundary} skor tanpa batas; ${payload.meta.boundary_records_skipped} rekaman non-kabupaten/kota dilewati.${freshness}`);
                        } catch (error) {
                            if (year !== selectedYear()) return;
                            console.error('Gagal memuat peta IRBI kabupaten/kota:', error);
                            setIrbiStatus(error instanceof Error ? error.message : 'Data IRBI gagal dimuat. Periksa koneksi lalu muat ulang halaman.', true);
                        } finally {
                            window.clearTimeout(timeout);
                        }
                    };
                    irbiDisasterFilter.addEventListener('change', () => {
                        updateRiskSummary();
                        if (irbiDistrictLayer) irbiDistrictLayer.setStyle(districtStyle);
                    });
                    irbiYearFilter.addEventListener('change', () => {
                        if (irbiDistrictLayer) {
                            irbiMap.removeLayer(irbiDistrictLayer);
                            irbiDistrictLayer = null;
                        }
                        loadIrbiDistrictMap();
                    });
                    loadIrbiDistrictMap();

                    let map = null;
                    let osmLayer = null;
                    const inariskStatus = document.getElementById('inarisk-status');
                    const inariskLegend = document.getElementById('inarisk-legend');
                    const inariskLegendTitle = document.getElementById('inarisk-legend-title');
                    const riskTypeFilter = document.getElementById('risk-type-filter');
                    const riskLayerTitle = document.getElementById('risk-layer-title');
                    const riskLayerDate = document.getElementById('risk-layer-date');
                    const riskLayerSourceLink = document.getElementById('risk-layer-source-link');
                    const riskMapTab = document.getElementById('risk-map-tab');
                    const provinceIrbiTab = document.getElementById('province-irbi-tab');
                    const riskMapPanel = document.getElementById('risk-map-panel');
                    const provinceIrbiPanel = document.getElementById('province-irbi-panel');
                    let activeRiskLayer = null;
                    let riskLayerRequest = 0;
                    let layersControl = null;
                    let riskMapHasBeenShown = false;

                    const setStatus = (message, isError = false) => {
                        inariskStatus.textContent = message;
                        inariskStatus.className = `mt-2 text-sm ${isError ? 'text-rose-700' : 'text-gray-600'}`;
                    };

                    const selectMapPanel = (showProvinceIrbi) => {
                        riskMapPanel.classList.toggle('hidden', showProvinceIrbi);
                        provinceIrbiPanel.classList.toggle('hidden', !showProvinceIrbi);
                        const activePanel = showProvinceIrbi ? provinceIrbiPanel : riskMapPanel;
                        window.requestAnimationFrame(() => {
                            activePanel.scrollIntoView({ block: 'start', behavior: 'auto' });
                        });
                        riskMapTab.setAttribute('aria-selected', String(!showProvinceIrbi));
                        provinceIrbiTab.setAttribute('aria-selected', String(showProvinceIrbi));
                        riskMapTab.className = showProvinceIrbi
                            ? 'rounded-lg border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-gray-700'
                            : 'rounded-lg bg-sigap px-4 py-2 text-sm font-medium text-white';
                        provinceIrbiTab.className = showProvinceIrbi
                            ? 'rounded-lg bg-sigap px-4 py-2 text-sm font-medium text-white'
                            : 'rounded-lg border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-gray-700';
                        window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
                            if (showProvinceIrbi) {
                                irbiMap.invalidateSize({ pan: false });
                                return;
                            }

                            if (!riskMapHasBeenShown) {
                                riskMapHasBeenShown = true;
                                map = L.map('risk-map', { scrollWheelZoom: true });
                                osmLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    maxZoom: 19,
                                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                                }).addTo(map);
                                map.setView([-2, 118], 4, { animate: false });
                                updateLayersControl();
                                selectRiskLayer(riskTypeFilter.value);
                                return;
                            }

                            map.invalidateSize({ pan: false });
                            if (activeRiskLayer && typeof activeRiskLayer.redraw === 'function') {
                                activeRiskLayer.redraw();
                            } else {
                                selectRiskLayer(riskTypeFilter.value);
                            }
                        }));
                    };

                    riskMapTab.addEventListener('click', () => selectMapPanel(false));
                    provinceIrbiTab.addEventListener('click', () => selectMapPanel(true));

                    const updateLayersControl = () => {
                        if (layersControl) map.removeControl(layersControl);
                        const overlays = {};
                        if (activeRiskLayer) {
                            overlays[`Peta risiko ${riskLayerConfigs[riskTypeFilter.value].label} — InaRISK`] = activeRiskLayer;
                        }
                        layersControl = L.control.layers({ 'OpenStreetMap': osmLayer }, overlays, {
                            collapsed: window.innerWidth < 640,
                        }).addTo(map);
                    };

                    const fetchServiceJson = async (url) => {
                        const controller = new AbortController();
                        const timeout = window.setTimeout(() => controller.abort(), 15000);
                        try {
                            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
                            if (!response.ok) throw new Error(`HTTP ${response.status}`);
                            const payload = await response.json();
                            if (payload.error) throw new Error(payload.error.message || 'ArcGIS REST mengembalikan error.');
                            return payload;
                        } finally {
                            window.clearTimeout(timeout);
                        }
                    };

                    const renderOfficialLegend = async (layerConfig, requestId) => {
                        inariskLegendTitle.textContent = `Legenda resmi — ${layerConfig.label}`;
                        inariskLegend.textContent = 'Meminta legenda resmi dari layanan…';
                        try {
                            const legendData = await fetchServiceJson(layerConfig.legend_url);
                            if (requestId !== riskLayerRequest) return;
                            const entries = (legendData.layers || [])
                                .flatMap((legendLayer) => legendLayer.legend || [])
                                .filter((entry) => {
                                    const label = typeof entry.label === 'string' ? entry.label.trim() : '';
                                    const isRgbBand = /^(red|green|blue):\s*band[_\s-]*\d+$/i.test(label)
                                        || /^band[_\s-]*\d+$/i.test(label);

                                    return !isRgbBand && (entry.imageData || label !== '');
                                });
                            if (entries.length === 0) {
                                inariskLegend.textContent = layerConfig.legend_fallback;
                                return;
                            }
                            inariskLegend.replaceChildren();
                            entries.forEach((entry) => {
                                const item = document.createElement('div');
                                item.className = 'flex items-center gap-2';
                                if (entry.imageData && entry.contentType) {
                                    const symbol = document.createElement('img');
                                    symbol.src = `data:${entry.contentType};base64,${entry.imageData}`;
                                    symbol.alt = '';
                                    symbol.className = 'max-h-7 max-w-7 object-contain';
                                    item.appendChild(symbol);
                                }
                                const label = document.createElement('span');
                                label.textContent = entry.label || '';
                                if (!label.textContent && !entry.imageData) return;
                                item.appendChild(label);
                                inariskLegend.appendChild(item);
                            });
                        } catch (error) {
                            if (requestId === riskLayerRequest) {
                                inariskLegend.textContent = layerConfig.legend_fallback;
                            }
                        }
                    };

                    const isOutsideServiceExtent = (mapBounds, metadata) => {
                        const extent = metadata.fullExtent;
                        if (!extent || !extent.spatialReference || extent.spatialReference.wkid !== 3395) return null;
                        const southWest = L.CRS.EPSG3395.project(mapBounds.getSouthWest());
                        const northEast = L.CRS.EPSG3395.project(mapBounds.getNorthEast());
                        return northEast.x < extent.xmin || southWest.x > extent.xmax
                            || northEast.y < extent.ymin || southWest.y > extent.ymax;
                    };

                    const selectRiskLayer = async (key) => {
                        const layerConfig = riskLayerConfigs[key];
                        const requestId = ++riskLayerRequest;
                        if (activeRiskLayer) {
                            map.removeLayer(activeRiskLayer);
                            activeRiskLayer = null;
                            updateLayersControl();
                        }
                        riskLayerTitle.textContent = `Peta Risiko ${layerConfig.label} — InaRISK`;
                        riskLayerDate.textContent = layerConfig.data_date
                            ? `Tanggal data: ${layerConfig.data_date}`
                            : 'Tanggal data tidak dicantumkan pada metadata REST yang diverifikasi.';
                        riskLayerSourceLink.href = layerConfig.service_url;
                        setStatus(`Memeriksa metadata dan cakupan ${layerConfig.label}…`);

                        try {
                            const metadata = await fetchServiceJson(layerConfig.metadata_url);
                            if (requestId !== riskLayerRequest) return;
                            const isOutside = isOutsideServiceExtent(map.getBounds(), metadata);
                            if (isOutside === true) {
                                setStatus(`Layer ${layerConfig.label} tidak mencakup area peta saat ini. Geser peta ke area layanan untuk melihat data.`, true);
                                await renderOfficialLegend(layerConfig, requestId);
                                return;
                            }
                            if (!L.esri || typeof L.esri.imageMapLayer !== 'function') {
                                throw new Error('Adapter Esri Leaflet ImageServer tidak tersedia.');
                            }
                            activeRiskLayer = L.esri.imageMapLayer({ url: layerConfig.service_url, opacity: 0.7, useCors: true });
                            activeRiskLayer.on('loading', () => setStatus(`Memuat peta risiko ${layerConfig.label}…`));
                            activeRiskLayer.on('load', () => {
                                if (requestId !== riskLayerRequest) return;
                                setStatus(isOutside === null
                                    ? `Layer ${layerConfig.label} dimuat. Cakupan area tidak dapat dipastikan dari metadata layanan.`
                                    : `Layer ${layerConfig.label} dimuat. Area tanpa data pada raster dapat tampil kosong.`);
                            });
                            activeRiskLayer.on('error', () => {
                                if (requestId === riskLayerRequest) {
                                    setStatus(`Layer ${layerConfig.label} gagal dimuat dari BNPB. Basemap OpenStreetMap tetap tersedia.`, true);
                                }
                            });
                            activeRiskLayer.addTo(map);
                            updateLayersControl();
                            await renderOfficialLegend(layerConfig, requestId);
                        } catch (error) {
                            if (requestId !== riskLayerRequest) return;
                            setStatus(`Metadata atau layanan ${layerConfig.label} tidak dapat diakses. Periksa koneksi atau coba lagi. Basemap OpenStreetMap tetap tersedia.`, true);
                            inariskLegendTitle.textContent = `Legenda resmi — ${layerConfig.label}`;
                            inariskLegend.textContent = layerConfig.legend_fallback;
                        }
                    };

                    riskTypeFilter.addEventListener('change', (event) => selectRiskLayer(event.target.value));

            </script>
        </section>
        </div>
    </main>
</div>
<script>
    function toggleMenu() {
        document.getElementById('sidebar').classList.toggle('open');
    }
</script>
</body>
</html>
