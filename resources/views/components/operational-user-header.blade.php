@php($operationalUser = auth()->user())

<header class="flex min-h-11 items-center justify-end gap-3" aria-label="Akun operasional">
    @include('components.notification-bell')
    <a href="{{ route('profile.edit') }}" class="inline-flex min-w-0 items-center gap-2 rounded-full py-1 pl-1 pr-2 hover:bg-white/70 focus:outline-none focus:ring-2 focus:ring-rose-300" aria-label="Profil {{ $operationalUser->name }}">
        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-600 text-sm font-semibold uppercase text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($operationalUser->name), 0, 1)) }}</span>
        <span class="min-w-0 text-right">
            <span class="block max-w-48 truncate text-sm font-medium text-gray-900">{{ $operationalUser->name }}</span>
            <span class="block text-xs capitalize text-gray-500">{{ str_replace('_', ' ', $operationalUser->role) }}</span>
        </span>
    </a>
</header>
