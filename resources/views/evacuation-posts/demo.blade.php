<div class="mx-auto max-w-[1480px] space-y-6">
    <div class="rounded-2xl border-2 border-red-700 bg-red-50 p-4 text-red-950 shadow-sm sm:flex sm:items-center sm:gap-4 sm:p-5" role="alert">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-red-700 text-xl text-white" aria-hidden="true"><i class="fa-solid fa-triangle-exclamation"></i></span>
        <div class="mt-3 sm:mt-0">
            <p class="font-bold">MODE DEMONSTRASI — DATA SIMULASI, BUKAN LOKASI EVAKUASI RESMI</p>
            <p class="mt-1 text-sm leading-relaxed">Titik, alamat, kapasitas, fasilitas, dan wilayah pada halaman ini hanya fixture presentasi. Jangan gunakan untuk keputusan atau navigasi evakuasi.</p>
        </div>
    </div>

    @if ($demoLocation)
        @php
            $demoRouteUrl = 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($demoLocation['latitude'].','.$demoLocation['longitude']);
        @endphp
        <a data-navigate-ignore href="{{ route('evacuation-posts.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg font-medium text-sigap hover:underline focus:outline-none focus:ring-2 focus:ring-sigap">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Kembali ke daftar simulasi
        </a>
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(360px,0.9fr)]">
            <article class="overflow-hidden rounded-2xl bg-white shadow-sm">
                <div class="bg-[#8f102d] px-5 py-6 text-white sm:px-8 sm:py-8">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold"><i class="fa-solid fa-flask" aria-hidden="true"></i>LOKASI SIMULASI</span>
                    <h2 class="mt-4 text-2xl font-semibold sm:text-3xl">{{ $demoLocation['name'] }}</h2>
                    <p class="mt-2 text-sm text-rose-100">{{ $demoLocation['category'] }}</p>
                </div>
                <div class="space-y-5 p-5 sm:p-8">
                    <p class="text-sm leading-relaxed text-gray-700">{{ $demoLocation['description'] }}</p>
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl bg-[#fff5f6] p-4"><dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Alamat skenario</dt><dd class="mt-1 text-sm font-medium">{{ $demoLocation['address'] }}</dd></div>
                        <div class="rounded-xl bg-[#fff5f6] p-4"><dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Wilayah skenario</dt><dd class="mt-1 text-sm font-medium">{{ $demoLocation['region'] }}</dd></div>
                        <div class="rounded-xl bg-[#fff5f6] p-4"><dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kapasitas simulasi</dt><dd class="mt-1 text-sm font-medium">{{ number_format((int) $demoLocation['capacity'], 0, ',', '.') }} orang <span class="text-gray-500">(bukan kapasitas operasional)</span></dd></div>
                        <div class="rounded-xl bg-[#fff5f6] p-4"><dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kontak</dt><dd class="mt-1 text-sm font-medium">Tidak tersedia dalam skenario ini</dd></div>
                    </dl>
                    <div>
                        <h3 class="font-semibold">Fasilitas dalam skenario</h3>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($demoLocation['facilities'] as $facility)
                                <li class="rounded-full border border-rose-100 bg-white px-3 py-1.5 text-sm text-gray-700"><i class="fa-solid fa-check mr-1.5 text-sigap" aria-hidden="true"></i>{{ $facility }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm leading-relaxed text-amber-950"><i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>Status: simulasi. Koordinat peta bersifat ilustratif dan bukan petunjuk perjalanan evakuasi.</p>
                    <a href="{{ $demoRouteUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-sigap px-4 py-2 text-sm font-semibold text-white hover:bg-[#a90026] focus:outline-none focus:ring-2 focus:ring-sigap focus:ring-offset-2">
                        <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i>Buka rute koordinat simulasi
                    </a>
                </div>
            </article>
            <section class="rounded-2xl bg-white p-3 shadow-sm sm:p-4" aria-labelledby="demo-detail-map-heading">
                <div class="mb-3 px-1"><h2 id="demo-detail-map-heading" class="font-semibold">Posisi ilustratif</h2><p class="text-xs text-gray-500">Marker ini hanya untuk demonstrasi fitur peta.</p></div>
                <div id="demo-detail-map" class="h-[min(62vh,620px)] min-h-[360px] overflow-hidden rounded-xl bg-gray-100" role="application" aria-label="Peta lokasi simulasi"></div>
                <p id="demo-detail-map-message" class="mt-3 text-xs text-gray-600" role="status" aria-live="polite">Memuat peta skenario.</p>
            </section>
        </div>
    @else
        @php
            $demoCapacityTotal = $demoLocations->sum('capacity');
            $demoCategoryCount = $demoCategories->count();
        @endphp
        <section class="overflow-hidden rounded-2xl bg-[#8f102d] text-white shadow-sm" aria-labelledby="demo-hero-heading">
            <div class="grid items-center gap-6 px-5 py-7 sm:px-8 sm:py-9 lg:grid-cols-[minmax(0,1fr)_auto] lg:px-10">
                <div class="max-w-3xl">
                    <p class="flex items-center gap-2 text-sm font-medium text-rose-100"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>Pratinjau fitur tempat evakuasi</p>
                    <h2 id="demo-hero-heading" class="mt-3 text-2xl font-semibold leading-tight sm:text-3xl lg:text-4xl">Jelajahi peta dan informasi lokasi</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-rose-100 sm:text-base">Contoh ini memperagakan pencarian, filter, detail, dan marker. Seluruh isi adalah data skenario dan terpisah dari lokasi operasional SIGAP BENCANA.</p>
                </div>
                <div class="hidden h-28 w-28 items-center justify-center rounded-full border border-white/25 bg-white/10 text-5xl lg:flex" aria-hidden="true"><i class="fa-solid fa-tent"></i></div>
            </div>
        </section>

        <section class="grid gap-3 sm:grid-cols-3" aria-label="Statistik data simulasi">
            <article class="rounded-xl border border-rose-100 bg-white p-4 sm:p-5"><p class="text-sm text-gray-600">Lokasi dalam fixture</p><p class="mt-1 text-2xl font-semibold text-sigap">{{ $demoLocations->count() }} <span class="text-sm font-medium text-gray-500">simulasi</span></p></article>
            <article class="rounded-xl border border-rose-100 bg-white p-4 sm:p-5"><p class="text-sm text-gray-600">Kapasitas skenario</p><p class="mt-1 text-2xl font-semibold text-sigap">{{ number_format((int) $demoCapacityTotal, 0, ',', '.') }} <span class="text-sm font-medium text-gray-500">orang</span></p></article>
            <article class="rounded-xl border border-rose-100 bg-white p-4 sm:p-5"><p class="text-sm text-gray-600">Kategori dalam fixture</p><p class="mt-1 text-2xl font-semibold text-sigap">{{ $demoCategoryCount }} <span class="text-sm font-medium text-gray-500">simulasi</span></p></article>
        </section>

        <section class="rounded-xl border border-rose-100 bg-white p-4 shadow-sm sm:p-5" aria-label="Filter lokasi simulasi">
            <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_minmax(180px,0.45fr)_minmax(180px,0.45fr)]">
                <label class="relative"><span class="sr-only">Cari nama lokasi simulasi</span><i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400" aria-hidden="true"></i><input id="demo-search" type="search" placeholder="Cari nama titik simulasi" class="min-h-11 w-full rounded-lg border border-gray-300 py-2.5 pl-11 pr-3 text-sm outline-none focus:border-sigap focus:ring-2 focus:ring-rose-100"></label>
                <label><span class="sr-only">Filter kategori</span><select id="demo-category" class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-sigap focus:ring-2 focus:ring-rose-100"><option value="">Semua kategori</option>@foreach ($demoCategories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select></label>
                <label><span class="sr-only">Filter wilayah simulasi</span><select id="demo-region" class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-sigap focus:ring-2 focus:ring-rose-100"><option value="">Semua wilayah skenario</option>@foreach ($areas as $area)<option value="{{ $area }}">{{ $area }}</option>@endforeach</select></label>
            </div>
        </section>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(340px,0.86fr)_minmax(0,1.14fr)]">
            <section class="rounded-2xl bg-white p-4 shadow-sm sm:p-5" aria-labelledby="demo-list-heading">
                <div class="mb-4 flex items-end justify-between gap-3"><div><h2 id="demo-list-heading" class="text-lg font-semibold">Lokasi demonstrasi</h2><p id="demo-result-count" class="mt-1 text-xs text-gray-500">{{ $demoLocations->count() }} titik simulasi</p></div><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-sigap"><i class="fa-solid fa-list-ul" aria-hidden="true"></i></span></div>
                <div id="demo-empty" hidden class="rounded-xl border border-dashed border-rose-200 bg-[#fff8f8] px-5 py-10 text-center"><i class="fa-solid fa-magnifying-glass mb-3 text-2xl text-gray-400" aria-hidden="true"></i><p class="font-semibold">Titik simulasi tidak ditemukan</p><p class="mt-1 text-sm text-gray-600">Ubah kata pencarian atau filter yang dipilih.</p></div>
                <div id="demo-location-list" class="max-h-[760px] space-y-3 overflow-y-auto pr-1">
                    @foreach ($demoLocations as $location)
                        <article data-demo-card="{{ $location['slug'] }}" data-name="{{ mb_strtolower($location['name']) }}" data-category="{{ $location['category'] }}" data-region="{{ $location['region'] }}" class="rounded-xl border border-rose-100 p-4 transition-colors hover:border-rose-300">
                            <div class="flex items-start gap-3"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-lg text-sigap"><i class="fa-solid {{ $location['category_key'] === 'assembly' ? 'fa-person-shelter' : ($location['category_key'] === 'service' ? 'fa-kit-medical' : 'fa-tent') }}" aria-hidden="true"></i></span><div class="min-w-0 flex-1"><div class="flex flex-wrap items-start justify-between gap-2"><h3 class="font-semibold leading-snug break-words">{{ $location['name'] }}</h3><span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900">Simulasi</span></div><p class="mt-1 text-xs font-medium text-sigap">{{ $location['category'] }}</p></div></div>
                            <p class="mt-3 flex gap-2 text-sm leading-relaxed text-gray-600"><i class="fa-solid fa-location-dot mt-1 shrink-0 text-sigap" aria-hidden="true"></i><span>{{ $location['address'] }}<span class="mt-0.5 block text-xs text-gray-500">{{ $location['region'] }}</span></span></p>
                            <div class="mt-3 flex flex-wrap gap-2">@foreach (array_slice($location['facilities'], 0, 2) as $facility)<span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs text-gray-600">{{ $facility }}</span>@endforeach</div>
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-rose-100 pt-3"><p class="text-sm font-medium"><i class="fa-solid fa-people-group mr-1 text-gray-500" aria-hidden="true"></i>{{ number_format((int) $location['capacity'], 0, ',', '.') }} orang <span class="text-xs font-normal text-gray-500">(simulasi)</span></p><div class="flex items-center gap-4"><button type="button" data-focus-demo="{{ $location['slug'] }}" class="inline-flex min-h-11 items-center text-sm font-medium text-sigap hover:underline focus:outline-none focus:ring-2 focus:ring-sigap">Lihat peta</button><a data-navigate-ignore href="{{ route('evacuation-posts.demo.show', $location['slug']) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-gray-800 hover:text-sigap focus:outline-none focus:ring-2 focus:ring-sigap">Detail</a></div></div>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl bg-white p-3 shadow-sm sm:p-4" aria-labelledby="demo-map-heading">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-3 px-1"><div><h2 id="demo-map-heading" class="font-semibold">Peta titik simulasi</h2><p class="mt-0.5 text-xs text-gray-500">Pilih marker untuk melihat ringkasan skenario.</p></div><span class="inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-medium text-sigap"><i class="fa-solid fa-flask" aria-hidden="true"></i>Data fixture</span></div>
                <div id="demo-map" class="h-[min(72vh,760px)] min-h-[420px] overflow-hidden rounded-xl bg-gray-100 sm:min-h-[500px]" role="application" aria-label="Peta lokasi evakuasi simulasi"></div>
                <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 px-1 text-xs text-gray-600" aria-label="Legenda kategori peta"><span class="inline-flex items-center gap-2"><i class="demo-legend-dot bg-[#d50032]"></i>Tempat evakuasi</span><span class="inline-flex items-center gap-2"><i class="demo-legend-dot bg-[#1769aa]"></i>Titik kumpul</span><span class="inline-flex items-center gap-2"><i class="demo-legend-dot bg-[#d98400]"></i>Pos layanan</span></div>
                <p id="demo-map-message" class="mt-3 px-1 text-xs leading-relaxed text-gray-600" role="status" aria-live="polite">Peta akan menampilkan koordinat ilustratif dari fixture demonstrasi.</p>
            </section>
        </div>
        <p class="text-center text-xs leading-relaxed text-gray-500">Peta dasar © OpenStreetMap contributors. Marker dan seluruh detail lokasi di atas adalah data simulasi.</p>
    @endif
</div>
