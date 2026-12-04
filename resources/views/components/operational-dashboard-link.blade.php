@auth
    @if (auth()->user()->role === 'admin')
        @php($adminMenuOpen = request()->routeIs('operational.dashboard', 'operational.warning-regions.*', 'operational.evacuation-posts.*', 'operational.evacuation-candidates.*'))
        <style>
            .admin-dashboard-trigger {
                border: 0;
                background: transparent;
                cursor: pointer;
                font: inherit;
                line-height: inherit;
                text-align: left;
            }

            .admin-dashboard-trigger:hover {
                background: #fff0f1;
            }

            .admin-dashboard-trigger > svg:last-child {
                transition: transform 220ms ease;
            }

            .admin-dashboard-trigger[aria-expanded="true"] > svg:last-child {
                transform: rotate(180deg);
            }

            .admin-dashboard-submenu {
                display: grid;
                grid-template-rows: 0fr;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: grid-template-rows 220ms ease, opacity 180ms ease, visibility 0s linear 220ms;
            }

            .admin-dashboard-submenu.is-open {
                grid-template-rows: 1fr;
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
                transition: grid-template-rows 220ms ease, opacity 180ms ease, visibility 0s;
            }

            .admin-dashboard-submenu .nav-item {
                width: 100%;
                gap: 10px;
                padding: 8px;
            }

            @media (prefers-reduced-motion: reduce) {
                .admin-dashboard-trigger > svg:last-child,
                .admin-dashboard-submenu {
                    transition: none;
                }
            }
        </style>

        <button type="button" class="nav-item admin-dashboard-trigger w-full" aria-controls="admin-dashboard-submenu" aria-expanded="{{ $adminMenuOpen ? 'true' : 'false' }}" onclick="const submenu=document.getElementById('admin-dashboard-submenu');const expanded=this.getAttribute('aria-expanded')==='true';this.setAttribute('aria-expanded',String(!expanded));submenu.classList.toggle('is-open',!expanded);">
            <i class="fa-solid fa-gauge-high w-5 text-center" aria-hidden="true"></i>
            <span class="min-w-0 flex-1 text-left">Dashboard Admin</span>
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
        </button>
        <div id="admin-dashboard-submenu" @class(['admin-dashboard-submenu ml-2', 'is-open' => $adminMenuOpen])>
            <div class="min-h-0 overflow-hidden">
                <div class="flex min-w-0 flex-col gap-1 border-l border-rose-100 pl-2">
                    <a wire:navigate @class(['nav-item', 'active' => request()->routeIs('operational.dashboard')]) href="{{ route('operational.dashboard') }}"><i class="fa-solid fa-gauge-high w-5 text-center" aria-hidden="true"></i><span>Ringkasan Dashboard</span></a>
                    <a wire:navigate @class(['nav-item', 'active' => request()->routeIs('operational.warning-regions.*')]) href="{{ route('operational.warning-regions.index') }}"><i class="fa-solid fa-map-location-dot w-5 text-center" aria-hidden="true"></i><span>Wilayah Peringatan</span></a>
                    <a wire:navigate @class(['nav-item', 'active' => request()->routeIs('operational.evacuation-posts.*')]) href="{{ route('operational.evacuation-posts.index') }}"><i class="fa-solid fa-tent w-5 text-center" aria-hidden="true"></i><span>Kelola Tempat Evakuasi</span></a>
                    <a wire:navigate @class(['nav-item', 'active' => request()->routeIs('operational.evacuation-candidates.*')]) href="{{ route('operational.evacuation-candidates.index') }}"><i class="fa-solid fa-clipboard-check w-5 text-center" aria-hidden="true"></i><span>Review Kandidat Evakuasi</span></a>
                </div>
            </div>
        </div>
    @elseif (auth()->user()->role === 'petugas_lapangan')
        <a wire:navigate @class(['nav-item', 'active' => request()->routeIs('operational.dashboard')]) href="{{ route('operational.dashboard') }}">
            <i class="fa-solid fa-gauge-high w-5 text-center" aria-hidden="true"></i>
            <span>Dashboard Petugas</span>
        </a>
    @endif
@endauth
