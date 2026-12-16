@props(['title' => null, 'flush' => false])
<style>
    @media (min-width: 1024px) {
        #sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 40;
            width: 238px;
            overflow-y: auto;
        }
        #sidebar ~ main,
        #sidebar ~ div.min-w-0.flex-1 {
            margin-left: 238px;
        }
    }
</style>
@auth
    <div class="relative z-[1101] mb-4 ml-auto flex w-fit items-center gap-2 rounded-xl border border-gray-200 bg-white px-2 py-2 shadow-sm lg:fixed lg:right-4 lg:top-4 lg:z-[1101] lg:mb-0" aria-label="Akun dan notifikasi">
        <x-theme-toggle />
        <x-notification-bell />
        <span class="h-6 w-px bg-gray-200" aria-hidden="true"></span>
        <a wire:navigate href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-lg px-1 py-1 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-sigap" aria-label="Profil {{ auth()->user()->name }}">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-500 text-xs font-medium text-white" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="hidden max-w-32 truncate text-sm text-gray-700 sm:inline">{{ auth()->user()->name }}</span>
        </a>
    </div>
@else
    <div class="relative z-[1101] mb-4 ml-auto flex w-fit items-center gap-2 rounded-xl border border-gray-200 bg-white p-1.5 shadow-sm lg:fixed lg:right-4 lg:top-4 lg:z-[1101] lg:mb-0" aria-label="Pengaturan tampilan">
        <x-theme-toggle />
    </div>
@endauth
@if (! $flush)
    <div class="hidden h-14 lg:block" aria-hidden="true"></div>
@endif
