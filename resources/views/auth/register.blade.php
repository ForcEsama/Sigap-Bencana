<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun | SIGAP BENCANA</title>

    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body { font-family: 'Poppins', sans-serif; }
        :focus-visible { outline: 2px solid #D50032; outline-offset: 2px; }
        .home-editorial-dark :focus-visible { outline-color: #ffffff; }
    </style>
</head>

<body class="min-h-screen bg-white font-poppins text-ink">
    <x-theme-toggle floating />

    <main wire:transition.navigate class="flex min-h-screen flex-col lg:h-screen lg:min-h-0 lg:flex-row lg:overflow-hidden">
        {{-- Left Editorial Civic Panel --}}
        <aside class="home-editorial-dark relative hidden overflow-hidden border-r border-ink/15 bg-[#111318] lg:flex lg:w-[50%] lg:flex-col lg:justify-between">
            <img src="{{ asset('images/home-hero.png') }}"
                 alt="Tim penanggulangan bencana bersiap di kawasan pegunungan"
                 width="1200"
                 height="750"
                 fetchpriority="high"
                 decoding="async"
                 class="pointer-events-none absolute inset-0 h-full w-full object-cover object-[65%_center] grayscale contrast-125 opacity-45">
            <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(120deg, rgba(17,19,24,0.92) 0%, rgba(17,19,24,0.60) 56%, rgba(210,0,47,0.44) 100%);" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(180deg, rgba(17,19,24,0.35) 0%, rgba(17,19,24,0.88) 100%);" aria-hidden="true"></div>

            <svg class="hero-radar-sweep pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 640 720" fill="none" aria-hidden="true">
                <g stroke="#FF5C7A" stroke-opacity="0.22" stroke-width="1">
                    <circle cx="480" cy="240" r="110"/>
                    <circle cx="480" cy="240" r="185" stroke-dasharray="4 6"/>
                    <circle cx="480" cy="240" r="260" stroke-opacity="0.14"/>
                </g>
            </svg>

            <div class="relative z-10 flex h-full flex-col justify-between p-10 xl:p-14">
                <div class="flex items-center justify-between gap-4 border-b border-white/15 pb-5">
                    <a wire:navigate href="{{ url('/') }}"
                       class="inline-flex w-fit items-center bg-white px-3.5 py-2 transition-opacity hover:opacity-95"
                       aria-label="SIGAP BENCANA, kembali ke beranda">
                        <img src="{{ asset('images/SigapBencanaLogo.png') }}"
                             alt="SIGAP BENCANA"
                             class="h-8 w-auto object-contain">
                    </a>
                    <span class="inline-flex items-center gap-2 text-xs font-medium tracking-wide text-white/75">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#FF5C7A]" aria-hidden="true"></span>
                        <span class="tabular-nums">00 · REGISTRASI AKUN</span>
                    </span>
                </div>

                <div class="my-auto max-w-xl py-8">
                    <div class="relative pt-4 text-xs font-medium text-white/70">
                        <span class="home-rule-draw absolute inset-x-0 top-0 block h-px bg-[#FF5C7A]/70" aria-hidden="true"></span>
                        <span class="tabular-nums text-[#FF6B85]">01</span>
                        <span class="ml-2">Bergabung Bersama SIGAP Bencana</span>
                    </div>

                    <h2 style="--reveal-delay: 80ms" class="home-fade-rise mt-5 text-4xl font-semibold leading-[1.06] tracking-tight text-white xl:text-5xl">
                        Laporkan cepat.<br>
                        <span class="text-[#FF5C7A]">Cari jalur aman.</span>
                    </h2>

                    <p style="--reveal-delay: 160ms" class="home-fade-rise mt-5 max-w-md text-sm leading-relaxed text-white/75">
                        Akun warga menghubungkan laporan kejadian Anda langsung ke petugas lapangan, sinyal SOS darurat, dan titik evakuasi terdekat.
                    </p>
                </div>

                <dl class="grid grid-cols-3 border-t border-white/15 pt-5 text-xs text-white/75">
                    <div class="pr-4">
                        <dt class="tabular-nums font-medium text-[#FF6B85]">01</dt>
                        <dd class="mt-1 font-medium text-white">Lapor Kejadian</dd>
                        <dd class="mt-0.5 text-[11px] text-white/60">GPS &amp; bukti foto</dd>
                    </div>
                    <div class="border-l border-white/15 px-4">
                        <dt class="tabular-nums font-medium text-[#FF6B85]">02</dt>
                        <dd class="mt-1 font-medium text-white">Notifikasi Wilayah</dd>
                        <dd class="mt-0.5 text-[11px] text-white/60">Peringatan real-time</dd>
                    </div>
                    <div class="border-l border-white/15 pl-4">
                        <dt class="tabular-nums font-medium text-[#FF6B85]">03</dt>
                        <dd class="mt-1 font-medium text-white">Sinyal SOS 112</dd>
                        <dd class="mt-0.5 text-[11px] text-white/60">Prioritas darurat</dd>
                    </div>
                </dl>
            </div>
        </aside>

        {{-- Right Swiss Editorial Form Panel --}}
        <section class="sigap-graticule-canvas flex flex-1 flex-col bg-white px-5 pb-10 pt-5 sm:px-10 lg:h-full lg:overflow-y-auto lg:px-12 lg:py-10 xl:px-16">
            <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col">
                {{-- Top navigation bar with clearance for floating theme toggle --}}
                <div class="flex items-center justify-between gap-3 border-b border-ink/15 pb-4 pr-16">
                    <a wire:navigate href="{{ url('/') }}" class="inline-flex items-center lg:hidden" aria-label="SIGAP BENCANA, kembali ke beranda">
                        <img src="{{ asset('images/SigapBencanaLogo.png') }}"
                             alt="SIGAP BENCANA"
                             class="h-8 w-auto object-contain">
                    </a>
                    <a wire:navigate href="{{ url('/') }}"
                       class="inline-flex min-h-11 items-center gap-2 text-xs font-medium text-gray-600 transition-colors hover:text-sigap sm:text-sm">
                        <i class="fa-solid fa-arrow-left text-[11px]" aria-hidden="true"></i>
                        <span>Kembali ke beranda</span>
                    </a>
                </div>

                <div class="my-auto py-8 sm:py-10">
                    <div class="relative pt-4 text-xs font-medium">
                        <span class="home-rule-draw absolute inset-x-0 top-0 block h-px bg-sigap" aria-hidden="true"></span>
                        <div class="flex items-center justify-between gap-3">
                            <span class="inline-flex items-center gap-2.5">
                                <span class="tabular-nums text-sigap" aria-hidden="true">01</span>
                                <span class="text-gray-600">Pendaftaran Warga</span>
                            </span>
                            <span class="relative inline-flex h-2 w-2 items-center justify-center" aria-hidden="true">
                                <span class="hero-pin-beacon absolute inline-flex h-full w-full rounded-full bg-sigap"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-sigap"></span>
                            </span>
                        </div>
                    </div>

                    <h1 style="--reveal-delay: 60ms" class="home-fade-rise mt-4 text-3xl font-semibold leading-tight tracking-tight text-ink sm:text-4xl">
                        Buat akun
                    </h1>
                    <p style="--reveal-delay: 120ms" class="home-fade-rise mt-2 text-sm leading-relaxed text-gray-600">
                        Isi data diri Anda untuk mulai memantau wilayah dan mengakses layanan tanggap darurat.
                    </p>

                    @if (session('success'))
                        <div role="status"
                             class="mt-6 flex items-start gap-3 border border-emerald-200 border-l-2 border-l-emerald-600 bg-emerald-50 px-4 py-3 text-xs leading-relaxed text-emerald-900">
                            <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600" aria-hidden="true"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    <form action="{{ route('register.store') }}" method="POST" class="mt-7 space-y-4">
                        @csrf

                        <div>
                            <label for="name" class="mb-2 block text-xs font-semibold tracking-wide text-ink">
                                Nama lengkap
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center border-r border-ink/10 text-gray-400" aria-hidden="true">
                                    <i class="fa-regular fa-user text-sm"></i>
                                </span>
                                <input
                                    id="name"
                                    type="text"
                                    name="name"
                                    value="{{ old('name') }}"
                                    autocomplete="name"
                                    placeholder="Nama lengkap sesuai identitas"
                                    required
                                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                    class="h-12 w-full border border-ink/20 bg-white pl-14 pr-4 text-sm text-ink placeholder:text-gray-400 outline-none transition-colors focus:border-sigap focus:ring-1 focus:ring-sigap/25">
                            </div>
                            @error('name')
                                <p id="name-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="email" class="mb-2 block text-xs font-semibold tracking-wide text-ink">
                                    Email
                                </label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center border-r border-ink/10 text-gray-400" aria-hidden="true">
                                        <i class="fa-regular fa-envelope text-sm"></i>
                                    </span>
                                    <input
                                        id="email"
                                        type="email"
                                        name="email"
                                        value="{{ old('email') }}"
                                        autocomplete="email"
                                        placeholder="nama@email.com"
                                        required
                                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                        class="h-12 w-full border border-ink/20 bg-white pl-14 pr-3 text-sm text-ink placeholder:text-gray-400 outline-none transition-colors focus:border-sigap focus:ring-1 focus:ring-sigap/25">
                                </div>
                                @error('email')
                                    <p id="email-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="phone" class="mb-2 flex items-baseline justify-between gap-2 text-xs font-semibold tracking-wide text-ink">
                                    <span>Nomor telepon</span>
                                    <span class="font-normal text-gray-400">Opsional</span>
                                </label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center border-r border-ink/10 text-gray-400" aria-hidden="true">
                                        <i class="fa-solid fa-phone text-sm"></i>
                                    </span>
                                    <input
                                        id="phone"
                                        type="tel"
                                        name="phone"
                                        value="{{ old('phone') }}"
                                        autocomplete="tel"
                                        placeholder="08xxxxxxxxxx"
                                        @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                                        class="h-12 w-full border border-ink/20 bg-white pl-14 pr-3 text-sm text-ink placeholder:text-gray-400 outline-none transition-colors focus:border-sigap focus:ring-1 focus:ring-sigap/25">
                                </div>
                                @error('phone')
                                    <p id="phone-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="password" class="mb-2 block text-xs font-semibold tracking-wide text-ink">
                                Kata sandi
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center border-r border-ink/10 text-gray-400" aria-hidden="true">
                                    <i class="fa-solid fa-lock text-sm"></i>
                                </span>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter"
                                    required
                                    aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}"
                                    @error('password') aria-invalid="true" @enderror
                                    class="h-12 w-full border border-ink/20 bg-white pl-14 pr-12 text-sm text-ink placeholder:text-gray-400 outline-none transition-colors focus:border-sigap focus:ring-1 focus:ring-sigap/25">
                                <button
                                    type="button"
                                    data-password-toggle="password"
                                    aria-label="Tampilkan kata sandi"
                                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-500 transition-colors hover:text-sigap">
                                    <i class="fa-regular fa-eye-slash text-sm" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>
                            @else
                                <p id="password-hint" class="mt-1.5 text-xs text-gray-500">Minimal 8 karakter</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-2 block text-xs font-semibold tracking-wide text-ink">
                                Konfirmasi kata sandi
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center border-r border-ink/10 text-gray-400" aria-hidden="true">
                                    <i class="fa-solid fa-lock text-sm"></i>
                                </span>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    placeholder="Ulangi kata sandi"
                                    required
                                    class="h-12 w-full border border-ink/20 bg-white pl-14 pr-12 text-sm text-ink placeholder:text-gray-400 outline-none transition-colors focus:border-sigap focus:ring-1 focus:ring-sigap/25">
                                <button
                                    type="button"
                                    data-password-toggle="password_confirmation"
                                    data-password-name="konfirmasi kata sandi"
                                    aria-label="Tampilkan konfirmasi kata sandi"
                                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-500 transition-colors hover:text-sigap">
                                    <i class="fa-regular fa-eye-slash text-sm" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="pt-1">
                            <label class="flex cursor-pointer items-start gap-2.5 text-xs leading-relaxed text-gray-600">
                                <input
                                    type="checkbox"
                                    name="terms"
                                    value="1"
                                    required
                                    @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror
                                    class="mt-0.5 h-4 w-4 shrink-0 border-ink/30 accent-sigap">
                                <span>Saya setuju dengan Syarat dan Ketentuan serta Kebijakan Privasi SIGAP Bencana</span>
                            </label>
                            @error('terms')
                                <p id="terms-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="inline-flex h-12 w-full items-center justify-center gap-2 bg-sigap px-5 text-sm font-medium text-white transition-colors hover:bg-red-800 active:bg-red-900">
                            <span>Buat akun</span>
                            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                        </button>
                    </form>

                    <div class="mt-7 flex flex-col gap-3 border-t border-ink/15 pt-5 text-sm sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-gray-600">
                            Sudah punya akun?
                            <a wire:navigate href="{{ route('login') }}" class="font-semibold text-sigap underline decoration-sigap/50 underline-offset-4 hover:decoration-sigap">
                                Masuk
                            </a>
                        </p>
                        <a wire:navigate href="{{ route('disaster-alerts.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-600 transition-colors hover:text-sigap">
                            <span>Akses Guest</span>
                            <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        (() => {
            document.querySelectorAll('[data-password-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const input = document.getElementById(button.dataset.passwordToggle);
                    const icon = button.querySelector('i');
                    if (!input || !icon) {
                        return;
                    }

                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    icon.className = isHidden
                        ? 'fa-regular fa-eye text-sm'
                        : 'fa-regular fa-eye-slash text-sm';

                    button.setAttribute(
                        'aria-label',
                        (isHidden ? 'Sembunyikan ' : 'Tampilkan ') + (button.dataset.passwordName || 'kata sandi')
                    );
                });
            });
        })();
    </script>
</body>
</html>
