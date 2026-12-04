@php
    $notificationUser = auth()->user();
    $notificationUnreadCount = 0;

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('notifications') && $notificationUser !== null) {
            $notificationUnreadCount = $notificationUser->notifications()->withValidSosReference()->whereNull('read_at')->count();
        }
    } catch (\Throwable) {
        $notificationUnreadCount = 0;
    }

    $isAdmin = $notificationUser?->role === 'admin';
@endphp
<div class="inline-flex"
    data-notification-bell
    data-notification-user="{{ $notificationUser?->id }}"
    data-notification-recent-url="{{ route('notifications.recent') }}"
    @if ($isAdmin) data-notification-test-url="{{ route('notifications.test') }}" @endif
>
    <button type="button"
        data-notification-toggle
        class="relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-xl transition-colors hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap"
        aria-label="Notifikasi{{ $notificationUnreadCount > 0 ? ', '.$notificationUnreadCount.' belum dibaca' : '' }}"
        aria-expanded="false"
        aria-controls="notification-bell-panel"
    >
        <i class="fa-regular fa-bell" aria-hidden="true"></i>
        <span data-notification-badge class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-sigap px-1 text-xs font-semibold leading-none text-white" style="{{ $notificationUnreadCount === 0 ? 'display: none' : '' }}">{{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}</span>
    </button>

    <div id="notification-bell-panel"
        data-notification-panel
        class="absolute right-0 top-full z-50 mt-2 w-[min(20rem,calc(100vw-2rem))] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg"
        style="display: none"
        aria-label="Notifikasi terbaru"
    >
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-semibold text-ink">Notifikasi</h2>
            <span data-notification-panel-count class="text-xs text-gray-500">{{ $notificationUnreadCount > 0 ? $notificationUnreadCount.' belum dibaca' : 'Semua dibaca' }}</span>
        </div>

        <div data-notification-list class="max-h-80 overflow-y-auto"></div>
        <p data-notification-empty class="px-4 py-6 text-center text-sm text-gray-500" style="{{ $notificationUnreadCount > 0 ? 'display: none' : '' }}">Belum ada notifikasi</p>

        <div class="flex items-center justify-between gap-2 border-t border-gray-100 px-3 py-2">
            <a wire:navigate href="{{ route('notifications.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-medium text-sigap transition-colors hover:bg-blush focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap">Lihat semua notifikasi</a>
            @if ($isAdmin)
                <button type="button"
                    data-notification-test-button
                    class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm text-gray-600 transition-colors hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap disabled:opacity-60"
                >Uji notifikasi</button>
            @endif
        </div>
    </div>

    <div data-notification-popup
        role="status"
        aria-live="polite"
        class="absolute right-0 top-full z-[60] mt-2 w-[min(20rem,calc(100vw-2rem))] rounded-xl border border-rose-200 bg-white p-4 opacity-0 shadow-lg transition-[opacity,transform] duration-150 ease-out motion-reduce:transition-none"
        style="display: none"
    >
        <div class="flex items-start gap-3">
            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-sigap" aria-hidden="true"></span>
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-sigap">Notifikasi baru</p>
                    <button type="button" data-notification-popup-close class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                    </button>
                </div>
                <p data-notification-popup-category class="mt-1 w-fit rounded-full px-2 py-0.5 text-xs font-medium text-sigap" style="display: none"></p>
                <p data-notification-popup-title class="mt-1 text-sm font-semibold text-ink"></p>
                <p data-notification-popup-message class="mt-1 text-sm text-gray-600"></p>
                <p data-notification-popup-extra class="mt-1 text-xs text-gray-500"></p>
                <div class="mt-3 flex items-center justify-between gap-2">
                    <span class="flex min-w-0 items-center gap-2 text-xs text-gray-500">
                        <span data-notification-popup-source class="truncate"></span>
                        <span data-notification-popup-time class="shrink-0"></span>
                    </span>
                    <a wire:navigate data-notification-popup-link href="{{ route('notifications.index') }}" class="inline-flex min-h-9 shrink-0 items-center text-xs font-medium text-sigap hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap">Lihat notifikasi</a>
                </div>
            </div>
        </div>
    </div>

    @if ($isAdmin)
        <input type="hidden" data-notification-csrf value="{{ csrf_token() }}">
    @endif
</div>
