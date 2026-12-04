<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Kandidat Evakuasi</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>body{font-family:Poppins,sans-serif}</style>
</head>
<body class="min-h-screen bg-[#fff3f4] text-gray-900">
<div class="min-h-screen lg:flex">
    @include('components.information-sidebar', ['active' => 'evacuation-candidates'])
    <main wire:transition.navigate class="min-w-0 flex-1 space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-10">
        @include('components.operational-user-header')
        <button type="button" onclick="document.getElementById('sidebar').classList.add('open')" class="inline-flex min-h-11 items-center rounded-lg border border-rose-200 bg-white px-3 text-sm font-medium text-rose-800 lg:hidden" aria-controls="sidebar">Menu</button>
        @if (session('success'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">{{ session('success') }}</p>
        @endif
        <header class="space-y-2">
            <h1 class="text-2xl font-semibold sm:text-3xl">Review Kandidat Lokasi Evakuasi</h1>
            <p class="max-w-3xl text-sm leading-6 text-gray-600">Kandidat belum tampil untuk masyarakat sampai disetujui lalu status operasionalnya diaktifkan di halaman Kelola Tempat Evakuasi.</p>
            <p class="max-w-3xl text-sm leading-6 text-gray-600">Daftar ini difokuskan pada kandidat CSV Padang. Kandidat dari sumber lain tetap tersimpan dan dapat dilihat melalui pilihan "Semua sumber".</p>
        </header>
        @include('components.evacuation-flow-steps', ['active' => 1])
        <form method="GET" class="grid gap-4 rounded-2xl border border-rose-100 bg-white p-4 shadow-sm sm:grid-cols-[1fr_1fr_1.5fr_auto] sm:items-end sm:p-5">
            <label class="space-y-1 text-sm font-medium">Sumber
                <select name="source" class="w-full rounded-lg border border-gray-300 px-3 py-2.5">
                    <option value="all" @selected($sourceFilter === 'all')>Semua sumber</option>
                    @foreach ($sources as $source)
                        <option value="{{ $source->slug }}" @selected($sourceFilter === $source->slug)>{{ $source->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1 text-sm font-medium">Status
                <select name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2.5">
                    <option value="">Semua status</option>
                    @foreach (['pending_review'=>'Menunggu review','verified'=>'Disetujui','rejected'=>'Ditolak','needs_revision'=>'Perlu revisi'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1 text-sm font-medium">Cari nama, alamat, atau sumber
                <input name="search" value="{{ $filters['search'] ?? '' }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5" type="search">
            </label>
            <button class="rounded-lg bg-[#c9002c] px-5 py-2.5 text-sm font-medium text-white">Terapkan filter</button>
        </form>
        <section class="space-y-4" aria-label="Daftar kandidat">
            @forelse ($candidates as $candidate)
                @php($isPadangCsv = $candidate->source?->slug === 'padang-tea-planning-csv' && data_get($candidate->normalized_payload, 'record_type') === 'padang_tea_planning_candidate')
                <article class="grid gap-4 rounded-2xl border border-rose-100 bg-white p-4 shadow-sm sm:p-5 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="break-words text-base font-semibold sm:text-lg">{{ $candidate->name }}</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ str_replace('_', ' ', $candidate->verification_status) }}</span>
                            @if ($isPadangCsv)
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-900">CSV · v{{ $candidate->revision_number ?? '—' }}</span>
                                @if ($candidate->revisions_count > 0)
                                    <span class="rounded-full bg-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700">Versi superseded</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-800">Head terbaru</span>
                                @endif
                            @endif
                        </div>
                        <p class="break-words text-sm text-gray-600">{{ $candidate->address ?: 'Alamat belum tersedia' }}</p>
                        <dl class="grid gap-x-5 gap-y-1 text-xs text-gray-500 sm:grid-cols-2 xl:grid-cols-3">
                            <div><dt class="inline font-medium">Sumber: </dt><dd class="inline">{{ $candidate->source?->name ?? 'Sumber tidak tersedia' }}</dd></div>
                            @if ($isPadangCsv)
                                <div><dt class="inline font-medium">Kode lokasi: </dt><dd class="inline">{{ $candidate->import_location_code ?: '—' }}</dd></div>
                            @endif
                            <div><dt class="inline font-medium">Riwayat review: </dt><dd class="inline">{{ $candidate->reviews_count }} catatan</dd></div>
                        </dl>
                    </div>
                    <a wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-800 hover:bg-rose-50" href="{{ route('operational.evacuation-candidates.show', $candidate) }}">Tinjau kandidat</a>
                </article>
            @empty
                <div class="rounded-2xl border border-rose-100 bg-white p-8 text-center text-sm text-gray-600">Tidak ada kandidat yang cocok.</div>
            @endforelse
        </section>
        <div class="rounded-xl bg-white p-4 shadow-sm">{{ $candidates->links() }}</div>
    </main>
</div>
</body>
</html>
