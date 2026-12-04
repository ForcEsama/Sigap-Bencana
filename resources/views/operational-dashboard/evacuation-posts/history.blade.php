<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Operasional — {{ $evacuationPost->name }}</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="min-h-screen bg-[#fff3f4] font-['Poppins'] text-gray-900">
<main wire:transition.navigate class="mx-auto max-w-5xl space-y-5 px-4 py-8 sm:px-8">
    @include('components.operational-user-header')
    <a wire:navigate href="{{ route('operational.evacuation-posts.index') }}" class="inline-flex min-h-11 items-center text-sm text-rose-700 underline">Kembali ke pengelolaan lokasi</a>
    <header><h1 class="text-2xl font-semibold">Riwayat operasional</h1><p class="mt-1 text-gray-600">{{ $evacuationPost->name }} · {{ $evacuationPost->address }}</p></header>
    @forelse ($events as $event)
        <article class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex flex-wrap justify-between gap-2"><h2 class="font-semibold">{{ str_replace('_', ' ', $event->action_type) }}</h2><time class="text-sm text-gray-500">{{ $event->occurred_at?->format('d/m/Y H:i:s') }}</time></div>
            <p class="mt-1 text-sm text-gray-600">Oleh {{ $event->actor?->name ?? 'Akun tidak tersedia' }} · Kanal {{ $event->source_channel ?: 'tidak tercatat' }}</p>
            @if ($event->reason)<p class="mt-2 text-sm">Alasan: {{ $event->reason }}</p>@endif
            <div class="mt-4 grid gap-3 sm:grid-cols-2"><section class="min-w-0 rounded-lg bg-gray-50 p-3"><h3 class="text-sm font-medium">Sebelum</h3><pre class="mt-1 overflow-x-auto text-xs break-all">{{ json_encode($event->before_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></section><section class="min-w-0 rounded-lg bg-gray-50 p-3"><h3 class="text-sm font-medium">Sesudah</h3><pre class="mt-1 overflow-x-auto text-xs break-all">{{ json_encode($event->after_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></section></div>
            @if ($event->sourceProposal)<p class="mt-2 text-xs text-gray-500">Berasal dari proposal #{{ $event->source_proposal_record_id }}</p>@endif
        </article>
    @empty
        <section class="rounded-xl border border-dashed bg-white p-8 text-center text-sm text-gray-600">Belum ada perubahan operasional yang tercatat.</section>
    @endforelse
    <div>{{ $events->links() }}</div>
</main>
</body>
</html>
