<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Tempat Evakuasi - SIGAP BENCANA</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>.nav-item{display:flex;align-items:center;gap:14px;border-radius:8px;padding:10px 12px;color:#191919}.nav-item.active{color:#c9002c;background:#ffb8bd}#sidebar{display:none}#sidebar.open{display:flex;position:fixed;inset:0 auto 0 0;z-index:50;width:min(270px,86vw);overflow-y:auto;box-shadow:10px 0 30px #0002}@media(min-width:1024px){#sidebar{display:flex;position:static;width:238px;box-shadow:none}}</style>
</head>
<body class="min-h-screen bg-[#fff3f4] font-['Poppins'] text-gray-900">
<div class="min-h-screen lg:flex">
    @include('components.information-sidebar', ['active' => 'evacuation-management'])
    <main wire:transition.navigate class="min-w-0 flex-1 space-y-5 px-4 py-6 sm:px-8">
        @include('components.operational-user-header')
        <button type="button" onclick="document.getElementById('sidebar').classList.toggle('open')" class="inline-flex min-h-11 items-center rounded-lg border bg-white px-3 text-sm lg:hidden">Menu</button>
        @if (session('success')) <p role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">{{ session('success') }}</p> @endif
        @if (session('error')) <p role="alert" class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-sm text-rose-900">{{ session('error') }}</p> @endif
        @if (!$manualSubmissionAvailable) <p role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">Pengajuan lokasi baru sementara tidak tersedia karena tabel provenance atau metadata belum siap. Lokasi yang sudah ada tetap dipertahankan.</p> @endif
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div><h1 class="text-2xl font-semibold">Kelola Tempat Evakuasi</h1><p class="mt-1 text-sm text-gray-600">Kelola lokasi operasional yang ditampilkan kepada masyarakat.</p></div>
            @if ($manualSubmissionAvailable) <a wire:navigate href="{{ route('operational.evacuation-posts.create') }}" class="rounded-lg bg-[#c9002c] px-4 py-2.5 text-sm font-medium text-white">Ajukan lokasi untuk review</a> @endif
        </header>
        @include('components.evacuation-flow-steps', ['active' => 3])
        @if ($inactiveCount > 0)
            <section class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                <span class="font-medium">{{ $inactiveCount }} lokasi menunggu aktivasi</span>
                <span class="text-amber-900">Status nonaktif belum tampil untuk masyarakat.</span>
                <a wire:navigate class="font-medium underline" href="{{ route('operational.evacuation-posts.index', ['status' => 'inactive']) }}">Lihat yang nonaktif</a>
            </section>
        @endif
        @if ($statusFilter !== '')
            <p class="text-sm text-gray-600">Filter status: {{ str_replace('_', ' ', $statusFilter) }} · <a wire:navigate class="underline" href="{{ route('operational.evacuation-posts.index') }}">Hapus filter</a></p>
        @endif
        @if ($posts->isEmpty())
            <section class="rounded-xl border border-dashed border-rose-200 bg-white p-10 text-center"><h2 class="font-semibold">Belum ada lokasi operasional</h2><p class="mt-2 text-sm text-gray-600">Masukkan lokasi hanya setelah sumber dan statusnya diverifikasi.</p></section>
        @else
            <section class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full min-w-[720px] text-left text-sm sm:min-w-[1280px]"><thead class="border-b border-ink bg-ink text-white"><tr><th scope="col" class="p-3 font-medium">Nama</th><th scope="col" class="p-3 font-medium">Wilayah</th><th scope="col" class="p-3 font-medium">Sumber</th><th scope="col" class="p-3 font-medium">Alamat</th><th scope="col" class="p-3 font-medium">Status</th><th scope="col" class="p-3 font-medium">Operasional & aksi</th></tr></thead><tbody>
                @foreach ($posts as $post)
                    <tr class="border-b align-top last:border-0"><td class="p-3 font-medium">{{ $post->name }}</td><td class="p-3">{{ $metadataTableAvailable && $post->metadata?->district_name ? $post->metadata->district_name.', '.$post->metadata->province_name : 'Wilayah belum dicatat' }}</td><td class="p-3">{{ $metadataTableAvailable ? ($post->metadata?->source_name ?? 'Sumber belum dicatat') : 'Sumber belum dicatat' }}</td><td class="p-3">{{ $post->address }}</td><td class="p-3">{{ str_replace('_', ' ', $post->status) }}<div class="mt-1 text-xs text-gray-600">Penghuni: {{ $post->current_occupancy }} / {{ $post->capacity ?? 'kapasitas tidak dicatat' }}</div></td><td class="space-y-3 p-3">
                        <form method="POST" action="{{ route('operational.evacuation-posts.status', $post) }}" class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">@csrf @method('PATCH')<input type="hidden" name="request_uuid" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><select name="status" required class="min-h-10 min-w-0 rounded border px-2 py-2 text-sm">@foreach(['active', 'available', 'almost_full', 'full', 'inactive'] as $status)<option value="{{ $status }}" @selected($post->status === $status)>{{ str_replace('_', ' ', $status) }}</option>@endforeach</select><input name="reason" required minlength="3" maxlength="2000" placeholder="Alasan perubahan status" class="min-h-10 min-w-0 rounded border px-2 py-2 text-sm"><button class="min-h-10 rounded bg-rose-700 px-3 text-sm font-medium text-white">Simpan status</button></form>
                        <form method="POST" action="{{ route('operational.evacuation-posts.occupancy', $post) }}" class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">@csrf @method('PATCH')<input type="hidden" name="request_uuid" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><input type="number" name="current_occupancy" min="0" max="4294967295" value="{{ $post->current_occupancy }}" required class="min-h-10 min-w-0 rounded border px-2 py-2 text-sm"><input name="reason" required minlength="3" maxlength="2000" placeholder="Alasan pembaruan penghuni" class="min-h-10 min-w-0 rounded border px-2 py-2 text-sm"><button class="min-h-10 rounded border border-rose-300 px-3 text-sm font-medium text-rose-800">Simpan penghuni</button></form>
                        <div class="flex flex-wrap gap-3 text-xs">@if ($manualSubmissionAvailable && ($post->verified_provenance_count ?? 0) > 0)<a wire:navigate class="inline-flex min-h-10 items-center font-medium text-rose-700 underline" href="{{ route('operational.evacuation-posts.edit', $post) }}">Usulkan perubahan identitas</a>@else<span class="text-gray-500">Belum ada provenance terverifikasi</span>@endif<a wire:navigate class="inline-flex min-h-10 items-center font-medium text-rose-700 underline" href="{{ route('operational.evacuation-posts.history', $post) }}">Riwayat audit</a></div>
                    </td></tr>
                @endforeach
            </tbody></table><div class="p-4">{{ $posts->links() }}</div></section>
        @endif
    </main>
</div>
</body>
</html>
