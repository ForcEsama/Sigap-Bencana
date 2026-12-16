@props(['floating' => false])

@php
    $buttonClasses = 'sigap-theme-toggle relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-gray-700 transition-colors hover:bg-rose-100 hover:text-sigap active:bg-rose-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap';
@endphp

@if ($floating)
    <div class="sigap-theme-floating fixed right-4 top-4 z-[1101] flex items-center rounded-xl border border-gray-200 bg-white p-1.5 shadow-sm">
        <button type="button"
            data-theme-toggle
            class="{{ $buttonClasses }}"
            aria-pressed="false"
            aria-label="Aktifkan mode gelap"
            title="Aktifkan mode gelap"
        >
            <svg data-theme-icon="moon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
            </svg>
            <svg data-theme-icon="sun" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
            </svg>
        </button>
    </div>
@else
    <button type="button"
        data-theme-toggle
        {{ $attributes->merge(['class' => $buttonClasses]) }}
        aria-pressed="false"
        aria-label="Aktifkan mode gelap"
        title="Aktifkan mode gelap"
    >
        <svg data-theme-icon="moon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
        <svg data-theme-icon="sun" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
        </svg>
    </button>
@endif
