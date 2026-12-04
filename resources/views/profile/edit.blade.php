<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - SIGAP BENCANA</title>
    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: Poppins, sans-serif; }
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        .field { width: 100%; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; padding: 11px 13px; outline: none; }
        .field:focus { border-color: #d2002f; box-shadow: 0 0 0 2px rgb(210 0 47 / 12%); }
        .field[aria-invalid="true"] { border-color: #b91c1c; }
        .profile-row { display: flex; align-items: flex-start; gap: 12px; border-radius: 9px; background: #ffedef; padding: 11px 14px; }
        .profile-row:focus-within { background: #ffe4e8; }
        .profile-input { display: block; width: 100%; border: 0; border-radius: 4px; background: transparent; color: #4b5563; font: inherit; font-size: 14px; line-height: 20px; outline: none; }
        .profile-input::placeholder { color: #4b5563; opacity: 1; }
        .profile-input:focus-visible { box-shadow: 0 0 0 2px rgb(210 0 47 / 14%); }
        select.profile-input { appearance: none; padding: 0 18px 0 0; background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' fill='none' stroke='%236b7280' stroke-width='1.5'%3E%3Cpath d='M2.5 4.5 6 8l3.5-3.5'/%3E%3C/svg%3E"); background-position: right center; background-repeat: no-repeat; background-size: 12px 12px; cursor: pointer; }
        .profile-textarea { resize: none; overflow: hidden; min-height: 40px; }
        .profile-hint { display: none; }
        .profile-row:focus-within .profile-hint { display: block; }
        input[type="date"].profile-input::-webkit-calendar-picker-indicator { opacity: .55; }
        [hidden] { display: none !important; }
        @media (max-width: 1023px) {
            #sidebar { display: none; }
            #sidebar.open { display: flex; position: fixed; inset: 0 auto 0 0; z-index: 50; width: min(270px, 86vw); overflow-y: auto; box-shadow: 10px 0 30px #0002; }
        }
    </style>
</head>
<body class="min-h-screen bg-blush text-[#181818]" data-editing="{{ $errors->profile->any() ? 'true' : 'false' }}">
<div class="min-h-screen lg:flex">
    <aside id="sidebar" class="hidden w-[238px] shrink-0 flex-col bg-white px-5 py-6 lg:flex">
        <div class="mb-7 flex items-center justify-between px-2">
            <a data-navigate-ignore href="{{ route('home') }}"><img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" class="h-12 w-auto"></a>
            <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg hover:bg-rose-50 lg:hidden" onclick="toggleMenu()" aria-label="Tutup menu"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <nav class="flex flex-col gap-1 text-[15px]" aria-label="Navigasi utama">
            <a data-navigate-ignore class="nav-item" href="{{ route('home') }}"><i class="fa-solid fa-house w-5 text-center"></i>Home</a>
            @include('components.operational-dashboard-link')
            <a wire:navigate class="nav-item" href="{{ route('disaster-alerts.index') }}"><i class="fa-solid fa-triangle-exclamation w-5 text-center"></i>Peringatan Bencana</a>
            <a data-navigate-ignore class="nav-item" href="{{ route('risk-map.index') }}"><i class="fa-solid fa-map-location-dot w-5 text-center"></i>Peta Risiko</a>
            <a wire:navigate class="nav-item" href="{{ route('reports.create') }}"><i class="fa-solid fa-file-circle-plus w-5 text-center"></i>Lapor Kejadian</a>
            <a wire:navigate class="nav-item" href="{{ route('reports.index') }}"><i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>Riwayat Laporan Saya</a>
            <a data-navigate-ignore class="nav-item" href="{{ route('evacuation-posts.index') }}"><i class="fa-solid fa-tent w-5 text-center"></i>Tempat Evakuasi</a>
            <a wire:navigate class="nav-item" href="{{ route('sos.create') }}"><i class="fa-regular fa-circle-dot w-5 text-center"></i>SOS</a>
            <a wire:navigate class="nav-item" href="{{ route('news-education.index') }}"><i class="fa-solid fa-newspaper w-5 text-center"></i>Berita &amp; Edukasi</a>
            <a wire:navigate class="nav-item" href="{{ route('emergency-contacts.index') }}"><i class="fa-solid fa-phone w-5 text-center"></i>Kontak Darurat</a>
            <a wire:navigate class="nav-item" href="{{ route('about.index') }}"><i class="fa-solid fa-circle-exclamation w-5 text-center"></i>Tentang</a>
            <a wire:navigate class="nav-item" href="{{ route('help.index') }}"><i class="fa-regular fa-circle-question w-5 text-center"></i>Bantuan</a>
            <a wire:navigate class="nav-item active" href="{{ route('profile.edit') }}" aria-current="page"><i class="fa-regular fa-user w-5 text-center"></i>Profil</a>
            <form action="{{ route('logout') }}" method="POST" class="mt-1">
                @csrf
                <button class="nav-item w-full text-left" type="submit"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i>Keluar</button>
            </form>
        </nav>
    </aside>

    <main wire:transition.navigate class="min-w-0 flex-1 px-4 py-5 sm:px-7 lg:px-10 lg:py-7">
        <x-context-bar :title="'Profil Saya'" />
        <header class="mb-6 flex items-start gap-3">
            <button type="button" class="mt-1 inline-flex h-11 w-11 shrink-0 items-center justify-center text-xl lg:hidden" onclick="toggleMenu()" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
            <div>
                <h1 class="text-2xl font-semibold sm:text-3xl">Profil Saya</h1>
                <p class="mt-1 text-sm text-gray-500 sm:text-base">Informasi akun SIGAP BENCANA Anda</p>
            </div>
        </header>

        @if (session('success'))
            <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
        @endif

        <section class="mb-5 rounded-lg bg-white p-5 shadow-sm sm:p-7" aria-label="Ringkasan profil">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-5">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-[#ffedef] text-3xl font-semibold text-sigap" aria-hidden="true">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="break-words text-xl font-semibold sm:text-2xl">{{ $user->name }}</h2>
                    <p class="mt-1 break-all text-sm text-gray-600"><i class="fa-solid fa-envelope mr-2 text-sigap" aria-hidden="true"></i>{{ $user->email }}</p>
                    <p class="mt-1 text-sm text-gray-600"><i class="fa-solid fa-phone mr-2 text-sigap" aria-hidden="true"></i>{{ $user->phone ?: 'Belum diisi' }}</p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button id="edit-profile-toggle" type="button" aria-controls="profile-form" aria-expanded="{{ $errors->profile->any() ? 'true' : 'false' }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-rose-200 px-4 text-sm font-medium text-sigap transition-colors hover:bg-blush focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap" @if ($errors->profile->any()) hidden @endif>
                        <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>Edit Profil
                    </button>
                    <button type="button" data-profile-cancel class="inline-flex min-h-10 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition-colors hover:border-sigap hover:text-sigap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap" @unless ($errors->profile->any()) hidden @endunless>Batal</button>
                    <button type="submit" form="profile-form" data-profile-save class="inline-flex min-h-10 items-center rounded-lg bg-sigap px-5 text-sm font-medium text-white transition-colors hover:bg-red-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap focus-visible:ring-offset-2" @unless ($errors->profile->any()) hidden @endunless>Simpan</button>
                </div>
            </div>
        </section>

        @if ($errors->profile->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->profile->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="profile-form" action="{{ route('profile.update') }}" method="POST" class="grid gap-5 lg:grid-cols-12">
            @csrf
            @method('PATCH')
            <input type="hidden" name="form_type" value="profile">
            @php
                $currentProvince = old('province', $user->province);
                $currentRegency = old('regency_city', $user->regency_city);
                $currentDistrict = old('district', $user->district);
                $normalizeRegion = static function (?string $value): string {
                    $value = mb_strtolower(trim((string) $value));
                    $value = preg_replace('/^(kabupaten|kab\.|kota|provinsi)\s+/u', '', $value) ?? $value;

                    return preg_replace('/\s+/u', ' ', $value) ?? $value;
                };
                $selectedProvince = collect($regions)->first(static fn ($region): bool => $normalizeRegion($region['label'] ?? '') === $normalizeRegion($currentProvince));
                $selectedRegency = $selectedProvince
                    ? collect($selectedProvince['regencies'] ?? [])->first(static fn ($regency): bool => $normalizeRegion($regency['label'] ?? '') === $normalizeRegion($currentRegency))
                    : null;
                $districtLabels = collect($selectedRegency['districts'] ?? [])->pluck('label')->all();
            @endphp

            <section class="rounded-lg bg-white p-5 shadow-sm sm:p-7 lg:col-span-6 lg:col-start-1 lg:row-start-1">
                <h2 class="mb-4 text-xl font-semibold">Informasi Pribadi</h2>
                <div class="space-y-2">
                    <div class="profile-row">
                        <i class="fa-regular fa-user mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Nama Lengkap</h3>
                            <p data-profile-view class="break-words text-sm text-gray-600">{{ $user->name }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" required class="profile-input" placeholder="Belum diisi" @error('name', 'profile') aria-invalid="true" aria-describedby="name-error" @enderror>
                                @error('name', 'profile')<p id="name-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="profile-row">
                        <i class="fa-solid fa-envelope mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Email</h3>
                            <p data-profile-view class="break-all text-sm text-gray-600">{{ $user->email }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" required class="profile-input" placeholder="Belum diisi" @error('email', 'profile') aria-invalid="true" aria-describedby="email-error" @enderror>
                                <p class="profile-hint mt-1 text-xs text-gray-500">Email baru perlu diverifikasi kembali sebelum dianggap terverifikasi.</p>
                                @error('email', 'profile')<p id="email-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="profile-row">
                        <i class="fa-solid fa-phone mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Nomor Telepon</h3>
                            <p data-profile-view class="text-sm text-gray-600">{{ $user->phone ?: 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="20" autocomplete="tel" class="profile-input" placeholder="Belum diisi" @error('phone', 'profile') aria-invalid="true" aria-describedby="phone-error" @enderror>
                                @error('phone', 'profile')<p id="phone-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow-sm sm:p-7 lg:col-span-6 lg:col-start-7 lg:row-span-2 lg:row-start-1">
                <h2 class="mb-4 text-xl font-semibold">Lokasi Domisili</h2>
                <div class="space-y-2">
                    <div class="profile-row">
                        <i class="fa-solid fa-location-dot mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Alamat</h3>
                            <p data-profile-view class="break-words text-sm text-gray-600">{{ $user->domicile_address ?: 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <textarea id="domicile_address" name="domicile_address" rows="1" maxlength="255" autocomplete="street-address" class="profile-input profile-textarea" placeholder="Belum diisi" @error('domicile_address', 'profile') aria-invalid="true" aria-describedby="domicile_address-error" @enderror>{{ old('domicile_address', $user->domicile_address) }}</textarea>
                                @error('domicile_address', 'profile')<p id="domicile_address-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="profile-row">
                        <i class="fa-solid fa-map mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Provinsi</h3>
                            <p data-profile-view class="break-words text-sm text-gray-600">{{ $user->province ?: 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <select id="province" name="province" class="profile-input" @error('province', 'profile') aria-invalid="true" aria-describedby="province-error" @enderror>
                                    <option value="">Belum diisi</option>
                                    @foreach ($regions as $region)
                                        <option value="{{ $region['label'] }}" @selected($currentProvince === $region['label'])>{{ $region['label'] }}</option>
                                    @endforeach
                                    @if ($currentProvince !== '' && $currentProvince !== null && ! $selectedProvince)
                                        <option value="{{ $currentProvince }}" selected>{{ $currentProvince }}</option>
                                    @endif
                                </select>
                                @error('province', 'profile')<p id="province-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="profile-row">
                        <i class="fa-solid fa-map-location-dot mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Kabupaten/Kota</h3>
                            <p data-profile-view class="break-words text-sm text-gray-600">{{ $user->regency_city ?: 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <select id="regency_city" name="regency_city" class="profile-input" @error('regency_city', 'profile') aria-invalid="true" aria-describedby="regency_city-error" @enderror>
                                    <option value="">Belum diisi</option>
                                    @foreach ($selectedProvince['regencies'] ?? [] as $regency)
                                        <option value="{{ $regency['label'] }}" @selected($currentRegency === $regency['label'])>{{ $regency['label'] }}</option>
                                    @endforeach
                                    @if ($currentRegency !== '' && $currentRegency !== null && ! $selectedRegency)
                                        <option value="{{ $currentRegency }}" selected>{{ $currentRegency }}</option>
                                    @endif
                                </select>
                                @error('regency_city', 'profile')<p id="regency_city-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="profile-row">
                        <i class="fa-solid fa-map-pin mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Kecamatan</h3>
                            <p data-profile-view class="break-words text-sm text-gray-600">{{ $user->district ?: 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <select id="district" name="district" class="profile-input" @error('district', 'profile') aria-invalid="true" aria-describedby="district-error" @enderror>
                                    <option value="">Belum diisi</option>
                                    @foreach ($selectedRegency['districts'] ?? [] as $districtOption)
                                        <option value="{{ $districtOption['label'] }}" @selected($currentDistrict === $districtOption['label'])>{{ $districtOption['label'] }}</option>
                                    @endforeach
                                    @if ($currentDistrict !== '' && $currentDistrict !== null && ! in_array($currentDistrict, $districtLabels, true))
                                        <option value="{{ $currentDistrict }}" selected>{{ $currentDistrict }}</option>
                                    @endif
                                </select>
                                @error('district', 'profile')<p id="district-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="profile-row">
                        <i class="fa-solid fa-house mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Kelurahan/Desa</h3>
                            <p data-profile-view class="break-words text-sm text-gray-600">{{ $user->village ?: 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <input id="village" name="village" type="text" value="{{ old('village', $user->village) }}" maxlength="100" class="profile-input" placeholder="Belum diisi" @error('village', 'profile') aria-invalid="true" aria-describedby="village-error" @enderror>
                                @error('village', 'profile')<p id="village-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="profile-row">
                        <i class="fa-solid fa-envelopes-bulk mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Kode Pos</h3>
                            <p data-profile-view class="text-sm text-gray-600">{{ $user->postal_code ?: 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code', $user->postal_code) }}" maxlength="10" autocomplete="postal-code" class="profile-input" placeholder="Belum diisi" @error('postal_code', 'profile') aria-invalid="true" aria-describedby="postal_code-error" @enderror>
                                @error('postal_code', 'profile')<p id="postal_code-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow-sm sm:p-7 lg:col-span-6 lg:col-start-1 lg:row-start-2">
                <h2 class="mb-4 text-xl font-semibold">Informasi Tambahan</h2>
                <div class="space-y-2">
                    <div class="profile-row">
                        <i class="fa-regular fa-calendar mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Tanggal Lahir</h3>
                            <p data-profile-view class="text-sm text-gray-600">{{ $user->date_of_birth?->locale('id')->translatedFormat('d F Y') ?? 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', $user->date_of_birth?->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" autocomplete="bday" class="profile-input" @error('date_of_birth', 'profile') aria-invalid="true" aria-describedby="date_of_birth-error" @enderror>
                                @error('date_of_birth', 'profile')<p id="date_of_birth-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="profile-row">
                        <i class="fa-solid fa-user mt-0.5 w-5 shrink-0 text-center text-sigap" aria-hidden="true"></i>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold">Jenis Kelamin</h3>
                            <p data-profile-view class="text-sm text-gray-600">{{ $user->gender ? ucfirst($user->gender) : 'Belum diisi' }}</p>
                            <div data-profile-edit @unless ($errors->profile->any()) hidden @endunless>
                                <select id="gender" name="gender" class="profile-input" @error('gender', 'profile') aria-invalid="true" aria-describedby="gender-error" @enderror>
                                    <option value="">Belum diisi</option>
                                    <option value="laki-laki" @selected(old('gender', $user->gender) === 'laki-laki')>Laki-laki</option>
                                    <option value="perempuan" @selected(old('gender', $user->gender) === 'perempuan')>Perempuan</option>
                                </select>
                                @error('gender', 'profile')<p id="gender-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </form>

        <section class="mt-5 rounded-lg bg-white p-5 shadow-sm sm:p-7" aria-labelledby="password-panel-title">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 id="password-panel-title" class="text-lg font-semibold">Keamanan Akun</h2>
                    <p class="mt-1 text-sm text-gray-500">Ganti kata sandi untuk menjaga keamanan akun Anda.</p>
                </div>
                <button id="password-toggle" type="button" aria-expanded="{{ $errors->password->any() ? 'true' : 'false' }}" aria-controls="password-edit-panel" onclick="togglePanel('password-edit-panel', 'password-toggle')" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-800 transition hover:border-sigap hover:text-sigap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap">
                    <i class="fa-solid fa-key" aria-hidden="true"></i>Ganti Kata Sandi
                </button>
            </div>

            <div id="password-edit-panel" @if ($errors->password->any()) data-open-on-load="true" @endif class="{{ $errors->password->any() ? '' : 'hidden' }} mt-5 border-t border-gray-100 pt-5">
                @if ($errors->password->any())
                    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        <ul class="list-inside list-disc space-y-1">
                            @foreach ($errors->password->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form_type" value="password">

                    <div>
                        <label for="current_password" class="mb-1 block text-sm font-medium">Kata sandi saat ini</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="field">
                        @error('current_password', 'password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1 block text-sm font-medium">Kata sandi baru</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" required class="field">
                        @error('password', 'password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1 block text-sm font-medium">Konfirmasi kata sandi baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="field">
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-sigap px-5 py-3 font-medium text-white transition hover:bg-red-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sigap focus-visible:ring-offset-2">Perbarui Kata Sandi</button>
                </form>
            </div>
        </section>
    </main>
</div>
<script id="wilayah-data" type="application/json">@json($regions)</script>
<script>
    function toggleMenu() { document.getElementById('sidebar').classList.toggle('open'); }

    function togglePanel(panelId, buttonId) {
        const panel = document.getElementById(panelId);
        const button = document.getElementById(buttonId);
        const willOpen = panel.classList.contains('hidden');

        panel.classList.toggle('hidden', !willOpen);
        button.setAttribute('aria-expanded', String(willOpen));
    }

    function autoGrow(field) {
        field.style.height = 'auto';
        field.style.height = `${field.scrollHeight}px`;
    }

    function setProfileEditing(active) {
        document.body.dataset.editing = String(active);
        document.querySelectorAll('[data-profile-view]').forEach((element) => { element.hidden = active; });
        document.querySelectorAll('[data-profile-edit]').forEach((element) => { element.hidden = !active; });
        document.querySelectorAll('[data-profile-save], [data-profile-cancel]').forEach((element) => { element.hidden = !active; });
        const toggle = document.getElementById('edit-profile-toggle');
        if (toggle) {
            toggle.hidden = active;
            toggle.setAttribute('aria-expanded', String(active));
        }
        if (active) {
            document.querySelectorAll('.profile-textarea').forEach(autoGrow);
            document.getElementById('name')?.focus();
        }
    }

    document.querySelectorAll('.profile-textarea').forEach((field) => {
        field.addEventListener('input', () => autoGrow(field));
    });

    document.getElementById('edit-profile-toggle')?.addEventListener('click', () => setProfileEditing(true));

    document.querySelectorAll('[data-profile-cancel]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('profile-form')?.reset();
            setProfileEditing(false);
            document.getElementById('edit-profile-toggle')?.focus();
        });
    });

    if (document.body.dataset.editing === 'true') {
        setProfileEditing(true);
    }

    document.querySelectorAll('[data-open-on-load="true"]').forEach((panel) => {
        panel.classList.remove('hidden');
        const buttonId = panel.id === 'password-edit-panel' ? 'password-toggle' : null;
        if (buttonId) document.getElementById(buttonId)?.setAttribute('aria-expanded', 'true');
    });

    (() => {
        const regions = JSON.parse(document.getElementById('wilayah-data')?.textContent || '[]');
        const provinceSelect = document.getElementById('province');
        const regencySelect = document.getElementById('regency_city');
        const districtSelect = document.getElementById('district');
        if (!regions.length || !provinceSelect || !regencySelect || !districtSelect) return;

        const setOptions = (select, labels, placeholder, preserveCurrent = true) => {
            const current = preserveCurrent ? select.value : '';
            select.replaceChildren(new Option(placeholder, ''));
            if (current && !labels.includes(current)) select.appendChild(new Option(current, current));
            labels.forEach((label) => {
                const option = new Option(label, label);
                if (label === current) option.selected = true;
                select.appendChild(option);
            });
            if (!current) select.selectedIndex = 0;
        };

        const normalizeRegion = (value) => String(value || '')
            .trim()
            .toLowerCase()
            .replace(/^(kabupaten|kab\.|kota|provinsi)\s+/, '')
            .replace(/\s+/g, ' ');

        provinceSelect.addEventListener('change', () => {
            const province = regions.find((item) => normalizeRegion(item.label) === normalizeRegion(provinceSelect.value));
            setOptions(regencySelect, (province?.regencies || []).map((item) => item.label), 'Belum diisi', false);
            setOptions(districtSelect, [], 'Belum diisi', false);
        });

        regencySelect.addEventListener('change', () => {
            const province = regions.find((item) => normalizeRegion(item.label) === normalizeRegion(provinceSelect.value));
            const regency = province?.regencies?.find((item) => normalizeRegion(item.label) === normalizeRegion(regencySelect.value));
            setOptions(districtSelect, (regency?.districts || []).map((item) => item.label), 'Belum diisi', false);
        });
    })();
</script>
</body>
</html>
