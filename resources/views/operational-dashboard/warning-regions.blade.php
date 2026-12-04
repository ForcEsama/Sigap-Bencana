<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wilayah Peringatan - SIGAP BENCANA</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: Poppins, sans-serif; }
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        #sidebar { display: none; }
        #sidebar.open { display: flex; position: fixed; inset: 0 auto 0 0; z-index: 50; width: min(270px, 86vw); overflow-y: auto; box-shadow: 10px 0 30px #0002; }
        @media (min-width: 1024px) { #sidebar { display: flex; position: static; width: 238px; box-shadow: none; } }
    </style>
</head>
<body class="min-h-screen bg-[#fff3f4] text-gray-900">
<div class="min-h-screen lg:flex">
    <x-information-sidebar active="warning-regions" />
    <main wire:transition.navigate class="min-w-0 flex-1 space-y-5 px-4 py-6 sm:px-7 lg:px-10">
        @include('components.operational-user-header')
        <div class="lg:hidden">
            <button type="button" onclick="toggleMenu()" aria-label="Buka menu" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-rose-200 bg-white px-3"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg> Menu</button>
        </div>
        @if (session('success'))
            <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-lg border border-rose-200 bg-white px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</p>
        @endif

        <header>
            <p class="text-sm font-medium text-rose-700">Pengelolaan data peringatan resmi</p>
            <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">Wilayah Terdampak</h1>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-gray-600">Tautkan kabupaten/kota berdasarkan kode administrasi pada dataset IRBI 2025. Teks wilayah lama tidak diubah atau dipetakan otomatis.</p>
        </header>

        <section class="rounded-xl border border-rose-100 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('operational.warning-regions.index') }}" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                <label class="block">
                    <span class="mb-1 block text-sm font-medium">Pilih peringatan</span>
                    <select name="warning_id" onchange="this.form.submit()" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm">
                        @forelse ($warnings as $warning)
                            <option value="{{ $warning->id }}" @selected($selectedWarning?->id === $warning->id)>{{ $warning->title }} · {{ $warning->status }}</option>
                        @empty
                            <option value="">Belum ada data peringatan</option>
                        @endforelse
                    </select>
                </label>
                <button type="submit" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm">Tampilkan</button>
            </form>
        </section>

        @if ($selectedWarning)
            <section class="rounded-xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 border-b border-gray-100 pb-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-800">{{ $selectedWarning->disaster_type }} · {{ $selectedWarning->status }}</span>
                            <h2 class="mt-2 text-xl font-semibold">{{ $selectedWarning->title }}</h2>
                            <p class="mt-1 text-sm text-gray-600">Sumber: {{ $selectedWarning->source ?: 'Tidak dicantumkan' }} · {{ $selectedWarning->expires_at?->format('d/m/Y H:i') ?? 'Tanpa waktu kedaluwarsa' }}</p>
                        </div>
                        <span class="rounded-lg bg-gray-50 px-3 py-2 text-sm">{{ $selectedWarning->affectedDistricts->count() }} wilayah terstruktur</span>
                    </div>
                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Teks area sumber tetap dipertahankan: {{ $selectedWarning->affected_area }}</p>
                </div>

                <div class="grid gap-6 xl:grid-cols-2">
                    <div>
                        <h3 class="font-semibold">Wilayah yang sudah terhubung</h3>
                        <p class="mt-1 text-sm text-gray-600">Menghapus tautan ini hanya menghapus asosiasi wilayah; peringatan dan metadata sumber tetap ada.</p>
                        <div class="mt-3 max-h-96 space-y-2 overflow-y-auto">
                            @forelse ($selectedWarning->affectedDistricts->sortBy('district_name') as $association)
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-100 px-3 py-2.5">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">{{ $association->district_name }}</p>
                                        <p class="text-xs text-gray-500">{{ $association->province_name }} · Kode {{ $association->district_code }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('operational.warning-regions.destroy', [$selectedWarning->id, $association->district_code]) }}" onsubmit="return confirm('Hapus tautan wilayah ini dari peringatan?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-md px-3 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                    </form>
                                </div>
                            @empty
                                <p class="rounded-lg bg-gray-50 px-4 py-6 text-center text-sm text-gray-600">Belum ada kabupaten/kota yang ditautkan.</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <h3 class="font-semibold">Tambahkan kabupaten/kota</h3>
                        <p class="mt-1 text-sm text-gray-600">Pilih wilayah dari katalog resmi yang tersedia di server. Wilayah yang sudah tertaut tidak ditampilkan.</p>
                        <form method="GET" action="{{ route('operational.warning-regions.index') }}" class="mt-3 grid gap-2 sm:grid-cols-2">
                            <input type="hidden" name="warning_id" value="{{ $selectedWarning->id }}">
                            <label class="sm:col-span-2">
                                <span class="sr-only">Cari kabupaten/kota</span>
                                <input type="search" name="search" value="{{ $search }}" placeholder="Cari kabupaten/kota atau provinsi" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm">
                            </label>
                            <label class="sm:col-span-2">
                                <span class="sr-only">Filter provinsi</span>
                                <select name="province" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm">
                                    <option value="">Semua provinsi</option>
                                    @foreach ($provinces as $province)
                                        <option value="{{ $province }}" @selected($provinceFilter === $province)>{{ $province }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button type="submit" class="rounded-lg border border-gray-300 px-4 py-2 text-sm">Cari / Filter</button>
                            <a wire:navigate href="{{ route('operational.warning-regions.index', ['warning_id' => $selectedWarning->id]) }}" class="rounded-lg px-4 py-2 text-center text-sm text-rose-700 hover:bg-rose-50">Reset pencarian</a>
                        </form>

                        <form method="POST" action="{{ route('operational.warning-regions.store', $selectedWarning->id) }}" class="mt-3">
                            @csrf
                            <div class="max-h-80 space-y-1 overflow-y-auto rounded-lg border border-gray-200 p-2">
                                @forelse ($districts as $district)
                                    <label class="flex cursor-pointer items-start gap-2 rounded-md px-2 py-2 hover:bg-rose-50">
                                        <input type="checkbox" name="district_codes[]" value="{{ $district['code'] }}" class="mt-1 rounded border-gray-300 text-rose-700 focus:ring-rose-500">
                                        <span class="min-w-0 text-sm"><span class="font-medium">{{ $district['name'] }}</span><span class="block text-xs text-gray-500">{{ $district['province'] }} · Kode {{ $district['code'] }}</span></span>
                                    </label>
                                @empty
                                    <p class="px-3 py-6 text-center text-sm text-gray-600">Tidak ada wilayah yang cocok atau semua wilayah di filter ini sudah tertaut.</p>
                                @endforelse
                            </div>
                            <button type="submit" class="mt-3 w-full rounded-lg bg-[#d50032] px-4 py-2.5 text-sm font-medium text-white hover:bg-rose-800">Tambahkan wilayah terpilih</button>
                        </form>
                    </div>
                </div>
            </section>
        @else
            <section class="rounded-xl border border-dashed border-rose-200 bg-white px-5 py-12 text-center text-sm text-gray-600">Belum ada peringatan yang dapat dikelola.</section>
        @endif
    </main>
</div>
<script>
    function toggleMenu() { document.getElementById('sidebar')?.classList.toggle('open'); }
</script>
</body>
</html>
