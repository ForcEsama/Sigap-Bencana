@props(['active' => ''])

<style>
    .nav-item {
        display: flex;
        align-items: center;
        gap: 14px;
        border-radius: 8px;
        padding: 10px 12px;
        color: #191919;
        font: inherit;
        line-height: 1.5;
        text-decoration: none;
        text-align: left;
        min-width: 0;
    }

    .nav-item > i,
    .nav-item > svg {
        flex: 0 0 20px;
        width: 20px;
        text-align: center;
    }

    .nav-item > span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .nav-item.active {
        color: #c9002c;
        background: #ffb8bd;
    }

    button.nav-item {
        border: 0;
        background: transparent;
        cursor: pointer;
    }

    #sidebar {
        display: none;
    }

    #sidebar.open {
        position: fixed;
        inset: 0 auto 0 0;
        z-index: 50;
        display: flex;
        width: min(270px, 86vw);
        overflow-y: auto;
        box-shadow: 10px 0 30px #0002;
    }

    @media (min-width: 1024px) {
        #sidebar,
        #sidebar.open {
            position: static;
            display: flex;
            width: 238px;
            box-shadow: none;
        }
    }
</style>

<aside id="sidebar" class="hidden w-[238px] shrink-0 flex-col bg-white px-5 py-6 lg:flex">
    <div class="mb-7 flex items-center justify-between px-2">
        <a data-navigate-ignore href="{{ route('home') }}"><img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" class="h-12 w-auto"></a>
        <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg hover:bg-rose-50 lg:hidden" onclick="document.getElementById('sidebar').classList.remove('open')" aria-label="Tutup menu"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
    <nav class="flex flex-col gap-1 text-[15px]" aria-label="Navigasi utama">
        <a data-navigate-ignore @class(['nav-item', 'active' => $active === 'home']) href="{{ route('home') }}"><i class="fa-solid fa-house w-5 text-center" aria-hidden="true"></i><span>Home</span></a>
        @include('components.operational-dashboard-link')
        <a wire:navigate @class(['nav-item', 'active' => $active === 'warnings']) href="{{ route('disaster-alerts.index') }}"><i class="fa-solid fa-triangle-exclamation w-5 text-center" aria-hidden="true"></i><span>Peringatan Bencana</span></a>
        <a data-navigate-ignore @class(['nav-item', 'active' => $active === 'risk-map']) href="{{ route('risk-map.index') }}"><i class="fa-solid fa-map-location-dot w-5 text-center" aria-hidden="true"></i><span>Peta Risiko</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'reports-create']) href="{{ route('reports.create') }}"><i class="fa-solid fa-file-circle-plus w-5 text-center" aria-hidden="true"></i><span>Lapor Kejadian</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'reports']) href="{{ route('reports.index') }}"><i class="fa-solid fa-clock-rotate-left w-5 text-center" aria-hidden="true"></i><span>Riwayat Laporan Saya</span></a>
        <a data-navigate-ignore @class(['nav-item', 'active' => $active === 'evacuation']) href="{{ route('evacuation-posts.index') }}"><i class="fa-solid fa-tent w-5 text-center" aria-hidden="true"></i><span>Tempat Evakuasi</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'sos']) href="{{ route('sos.create') }}"><i class="fa-regular fa-circle-dot w-5 text-center" aria-hidden="true"></i><span>SOS</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'news']) href="{{ route('news-education.index') }}"><i class="fa-solid fa-newspaper w-5 text-center" aria-hidden="true"></i><span>Berita &amp; Edukasi</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'contacts']) href="{{ route('emergency-contacts.index') }}"><i class="fa-solid fa-phone w-5 text-center" aria-hidden="true"></i><span>Kontak Darurat</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'about']) href="{{ route('about.index') }}"><i class="fa-solid fa-circle-exclamation w-5 text-center" aria-hidden="true"></i><span>Tentang</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'help']) href="{{ route('help.index') }}"><i class="fa-regular fa-circle-question w-5 text-center" aria-hidden="true"></i><span>Bantuan</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'profile']) href="{{ route('profile.edit') }}"><i class="fa-regular fa-user w-5 text-center" aria-hidden="true"></i><span>Profil</span></a>
        <a wire:navigate @class(['nav-item', 'active' => $active === 'notifications']) href="{{ route('notifications.index') }}"><i class="fa-regular fa-bell w-5 text-center" aria-hidden="true"></i><span>Notifikasi</span></a>
        <form action="{{ route('logout') }}" method="POST" class="mt-1">
            @csrf
            <button class="nav-item w-full text-left" type="submit"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center" aria-hidden="true"></i><span>Keluar</span></button>
        </form>
    </nav>
</aside>
