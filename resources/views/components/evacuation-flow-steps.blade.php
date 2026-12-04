@php
    $steps = [
        1 => 'Periksa koordinat',
        2 => 'Setujui kandidat',
        3 => 'Aktifkan status',
    ];
@endphp
<nav class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5" aria-label="Alur publikasi tempat evakuasi">
    <ol class="grid gap-3 sm:grid-cols-3">
        @foreach ($steps as $number => $label)
            <li class="flex items-center gap-3 rounded-lg border px-3 py-2 {{ $active === $number ? 'border-rose-200 bg-rose-50' : 'border-transparent' }}">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-medium {{ $active === $number ? 'bg-[#c9002c] text-white' : 'bg-slate-100 text-slate-600' }}">{{ $number }}</span>
                <span class="text-sm {{ $active === $number ? 'font-medium text-[#c9002c]' : 'text-gray-600' }}">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
    <p class="mt-3 text-xs text-gray-500">Lokasi tampil untuk masyarakat setelah langkah 3 selesai.</p>
</nav>
