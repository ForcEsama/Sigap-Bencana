<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIGAP BENCANA</title>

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
        <aside class="home-editorial-dark relative hidden overflow-hidden border-r border-ink/15 bg-[#111318] lg:flex lg:w-[52%] lg:flex-col lg:justify-between">
            <img src="{{ asset('images/home-hero1.png') }}"
                 alt="Permukiman yang terdampak banjir"
                 width="1200"
                 height="750"
                 fetchpriority="high"
                 decoding="async"
                 class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center grayscale contrast-125 opacity-45">
            <div class="pointer-events-none absolute inset-0" style="background: linear-gradient(120deg, rgba(17,19,24,0.92) 0%, rgba(17,19,24,0.62) 56%, rgba(210,0,47,0.44) 100%);" aria-hidden="true"></div>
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
                        <span class="tabular-nums">00 · PORTAL WARGA</span>
                    </span>
                </div>

                <div class="my-auto max-w-xl py-8">
                    <div class="relative pt-4 text-xs font-medium text-white/70">
                        <span class="home-rule-draw absolute inset-x-0 top-0 block h-px bg-[#FF5C7A]/70" aria-hidden="true"></span>
                        <span class="tabular-nums text-[#FF6B85]">01</span>
                        <span class="ml-2">Sistem Informasi Kebencanaan</span>
                    </div>

                    <h2 style="--reveal-delay: 80ms" class="home-fade-rise mt-5 text-4xl font-semibold leading-[1.06] tracking-tight text-white xl:text-5xl">
                        Pantau risiko.<br>
                        <span class="text-[#FF5C7A]">Lindungi wilayah Anda.</span>
                    </h2>

                    <p style="--reveal-delay: 160ms" class="home-fade-rise mt-5 max-w-md text-sm leading-relaxed text-white/75">
                        Akses peringatan dini BMKG &amp; BNPB, peta risiko IRBI, dan titik evakuasi terverifikasi dalam satu platform terpadu.
                    </p>
                </div>

                <dl class="grid grid-cols-3 border-t border-white/15 pt-5 text-xs text-white/75">
                    <div class="pr-4">
                        <dt class="tabular-nums font-medium text-[#FF6B85]">01</dt>
                        <dd class="mt-1 font-medium text-white">Peringatan Dini</dd>
                        <dd class="mt-0.5 text-[11px] text-white/60">BMKG &amp; BNPB resmi</dd>
                    </div>
                    <div class="border-l border-white/15 px-4">
                        <dt class="tabular-nums font-medium text-[#FF6B85]">02</dt>
                        <dd class="mt-1 font-medium text-white">Peta Risiko IRBI</dd>
                        <dd class="mt-0.5 text-[11px] text-white/60">Indeks kabupaten/kota</dd>
                    </div>
                    <div class="border-l border-white/15 pl-4">
                        <dt class="tabular-nums font-medium text-[#FF6B85]">03</dt>
                        <dd class="mt-1 font-medium text-white">Lapor &amp; SOS 112</dd>
                        <dd class="mt-0.5 text-[11px] text-white/60">Respon cepat petugas</dd>
                    </div>
                </dl>
            </div>
        </aside>

        {{-- Right Swiss Editorial Form Panel --}}
        <section class="sigap-graticule-canvas flex flex-1 flex-col bg-white px-5 pb-10 pt-5 sm:px-10 lg:h-full lg:overflow-y-auto lg:px-12 lg:py-10 xl:px-16">
            <div class="mx-auto flex w-full max-w-[440px] flex-1 flex-col">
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
                                <span class="text-gray-600">Autentikasi Akun</span>
                            </span>
                            <span class="relative inline-flex h-2 w-2 items-center justify-center" aria-hidden="true">
                                <span class="hero-pin-beacon absolute inline-flex h-full w-full rounded-full bg-sigap"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-sigap"></span>
                            </span>
                        </div>
                    </div>

                    <h1 style="--reveal-delay: 60ms" class="home-fade-rise mt-4 text-3xl font-semibold leading-tight tracking-tight text-ink sm:text-4xl">
                        Masuk
                    </h1>
                    <p style="--reveal-delay: 120ms" class="home-fade-rise mt-2 text-sm leading-relaxed text-gray-600">
                        Gunakan email atau nomor telepon yang terdaftar pada akun SIGAP Bencana.
                    </p>

                    <form action="{{ route('login.store') }}" method="POST" class="mt-7 space-y-5">
                        @csrf

                        <div>
                            <label for="identity" class="mb-2 block text-xs font-semibold tracking-wide text-ink">
                                Email atau nomor telepon
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center border-r border-ink/10 text-gray-400" aria-hidden="true">
                                    <i class="fa-regular fa-user text-sm"></i>
                                </span>
                                <input
                                    id="identity"
                                    type="text"
                                    name="identity"
                                    value="{{ old('identity') }}"
                                    autocomplete="username"
                                    placeholder="nama@email.com atau 08xxxxxxxxxx"
                                    required
                                    @error('identity') aria-invalid="true" @enderror
                                    class="h-12 w-full border border-ink/20 bg-white pl-14 pr-4 text-sm text-ink placeholder:text-gray-400 outline-none transition-colors focus:border-sigap focus:ring-1 focus:ring-sigap/25">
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
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    required
                                    @error('password') aria-invalid="true" @enderror
                                    class="h-12 w-full border border-ink/20 bg-white pl-14 pr-12 text-sm text-ink placeholder:text-gray-400 outline-none transition-colors focus:border-sigap focus:ring-1 focus:ring-sigap/25">
                                <button
                                    type="button"
                                    id="togglePassword"
                                    aria-label="Tampilkan kata sandi"
                                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-500 transition-colors hover:text-sigap">
                                    <i id="eyeIcon" class="fa-regular fa-eye-slash text-sm" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-gray-600">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    class="h-4 w-4 border-ink/30 accent-sigap">
                                <span>Ingat saya</span>
                            </label>

                            <a href="#" class="inline-flex min-h-11 items-center text-sm font-medium text-sigap hover:underline underline-offset-4">
                                Lupa kata sandi?
                            </a>
                        </div>

                        @if ($errors->any())
                            <div role="alert"
                                 class="flex items-start gap-3 border border-sigap/25 border-l-2 border-l-sigap bg-blush px-4 py-3 text-xs leading-relaxed text-red-900">
                                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0 text-sigap" aria-hidden="true"></i>
                                <span>{{ $errors->first() }}</span>
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="inline-flex h-12 w-full items-center justify-center gap-2 bg-sigap px-5 text-sm font-medium text-white transition-colors hover:bg-red-800 active:bg-red-900">
                            <span>Masuk</span>
                            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                        </button>

                        <div class="flex items-center gap-3 text-xs text-gray-400">
                            <span class="h-px flex-1 bg-ink/15" aria-hidden="true"></span>
                            <span>atau</span>
                            <span class="h-px flex-1 bg-ink/15" aria-hidden="true"></span>
                        </div>

                        <button
                            type="button"
                            class="inline-flex h-12 w-full items-center justify-center gap-2.5 border border-ink/20 bg-white px-4 text-sm font-medium text-ink transition-colors hover:border-sigap hover:bg-blush/50">
                            <img src="{{ asset('images/Google_Favicon_2025.svg') }}" alt="" aria-hidden="true" class="h-4 w-4">
                            <span>Masuk dengan Google</span>
                        </button>
                    </form>

                    <div class="mt-7 flex flex-col gap-3 border-t border-ink/15 pt-5 text-sm sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-gray-600">
                            Belum punya akun?
                            <a wire:navigate href="{{ route('register') }}" class="font-semibold text-sigap underline decoration-sigap/50 underline-offset-4 hover:decoration-sigap">
                                Daftar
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
            const passwordInput = document.getElementById('password');
            const toggleButton = document.getElementById('togglePassword');
            const eyeIcon = document.getElementById('eyeIcon');

            if (!passwordInput || !toggleButton || !eyeIcon) {
                return;
            }

            toggleButton.addEventListener('click', () => {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                eyeIcon.className = isHidden
                    ? 'fa-regular fa-eye text-sm'
                    : 'fa-regular fa-eye-slash text-sm';

                toggleButton.setAttribute(
                    'aria-label',
                    isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
                );
            });
        })();
    </script>
</body>
</html>
