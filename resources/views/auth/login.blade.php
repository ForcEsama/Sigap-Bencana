<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIGAP BENCANA</title>

    <x-app-assets />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body { font-family: Poppins, sans-serif; }
        ::selection { background: #D50032; color: #fff; }
        :focus-visible { outline: 2px solid #D50032; outline-offset: 2px; }
        .sigap-pin {
            width: 18px;
            height: 18px;
            flex: none;
            display: inline-grid;
            place-items: center;
            border: 2px solid #fff;
            border-radius: 50% 50% 50% 0;
            transform: rotate(-45deg);
            background: #D50032;
        }
        .sigap-pin::after {
            content: '';
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #fff;
        }
    </style>
</head>

<body class="min-h-screen bg-white font-poppins text-ink">

    <main wire:transition.navigate class="flex min-h-screen flex-col lg:h-screen lg:min-h-0 lg:flex-row lg:overflow-hidden">

        <aside class="relative hidden overflow-hidden bg-ink lg:block lg:w-[56%]">
            <img src="{{ asset('images/home-hero1.png') }}"
                 alt="Permukiman yang terendam banjir"
                 class="absolute inset-0 h-full w-full object-cover object-center">
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/35 to-black/15" aria-hidden="true"></div>

            <div class="relative flex h-full flex-col justify-between p-10 xl:p-14">
                <a wire:navigate href="{{ url('/') }}"
                   class="inline-flex w-fit items-center rounded-xl bg-white px-4 py-2.5"
                   aria-label="SIGAP BENCANA, kembali ke beranda">
                    <img src="{{ asset('images/SigapBencanaLogo.png') }}"
                         alt="SIGAP BENCANA"
                         class="h-9 w-auto object-contain">
                </a>

                <div class="max-w-lg">
                    <h2 class="text-3xl font-semibold leading-[1.15] text-white xl:text-[40px]">
                        Informasi bencana untuk wilayah Anda
                    </h2>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-white/75">
                        Peringatan dini BMKG, peta risiko IRBI, dan titik evakuasi terverifikasi dalam satu layar.
                    </p>
                    <p class="mt-8 flex items-center gap-2.5 text-xs font-medium text-white/70">
                        <span class="sigap-pin" aria-hidden="true"></span>
                        Titik evakuasi terverifikasi
                    </p>
                </div>
            </div>
        </aside>

        <section class="flex flex-1 flex-col px-6 py-10 sm:px-10 lg:h-full lg:overflow-y-auto lg:px-14 xl:px-20">
            <div class="mx-auto my-auto w-full max-w-[400px]">

                <div class="mb-8 flex items-center justify-between lg:hidden">
                    <a wire:navigate href="{{ url('/') }}" aria-label="SIGAP BENCANA, kembali ke beranda">
                        <img src="{{ asset('images/SigapBencanaLogo.png') }}"
                             alt="SIGAP BENCANA"
                             class="h-9 w-auto object-contain">
                    </a>
                    <a wire:navigate href="{{ url('/') }}"
                       class="inline-flex items-center gap-2 text-sm text-gray-500 transition-colors hover:text-sigap">
                        <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                        Beranda
                    </a>
                </div>

                <a wire:navigate href="{{ url('/') }}"
                   class="hidden items-center gap-2 text-sm text-gray-500 transition-colors hover:text-sigap lg:inline-flex">
                    <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                    Kembali ke beranda
                </a>

                <h1 class="text-[28px] font-semibold leading-tight tracking-tight lg:mt-8">Masuk</h1>
                <p class="mt-2 text-sm leading-relaxed text-gray-600">
                    Gunakan email atau nomor telepon yang terdaftar pada akun SIGAP Bencana.
                </p>

                <form action="{{ route('login.store') }}" method="POST" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="identity" class="mb-2 block text-[13px] font-medium text-gray-700">
                            Email atau nomor telepon
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-gray-400" aria-hidden="true">
                                <i class="fa-regular fa-user text-sm"></i>
                            </span>
                            <input
                                id="identity"
                                type="text"
                                name="identity"
                                value="{{ old('identity') }}"
                                autocomplete="username"
                                required
                                @error('identity') aria-invalid="true" @enderror
                                class="h-12 w-full rounded-[10px] border border-gray-200 bg-white pl-12 pr-4 text-sm text-ink outline-none transition-colors focus:border-sigap">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-[13px] font-medium text-gray-700">
                            Kata sandi
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-gray-400" aria-hidden="true">
                                <i class="fa-solid fa-lock text-sm"></i>
                            </span>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                autocomplete="current-password"
                                required
                                @error('password') aria-invalid="true" @enderror
                                class="h-12 w-full rounded-[10px] border border-gray-200 bg-white pl-12 pr-12 text-sm text-ink outline-none transition-colors focus:border-sigap">
                            <button
                                type="button"
                                id="togglePassword"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-400 transition-colors hover:text-sigap">
                                <i id="eyeIcon" class="fa-regular fa-eye-slash text-sm" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <label class="flex min-h-11 w-fit cursor-pointer items-center gap-2.5 text-sm text-gray-600">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                class="h-5 w-5 rounded border-gray-300 accent-sigap">
                            Ingat saya
                        </label>

                        <a href="#" class="inline-flex min-h-11 items-center text-sm font-medium text-sigap hover:underline">
                            Lupa kata sandi?
                        </a>
                    </div>

                    @if ($errors->any())
                        <div role="alert"
                             class="flex items-start gap-2.5 rounded-[10px] border border-rose-100 bg-blush px-4 py-3 text-[13px] leading-relaxed text-red-800">
                            <i class="fa-solid fa-circle-exclamation mt-0.5 text-sigap" aria-hidden="true"></i>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <button
                        type="submit"
                        class="flex h-12 w-full items-center justify-center rounded-[10px] bg-sigap px-4 text-[15px] font-medium text-white transition-colors hover:bg-[#B0001F]">
                        Masuk
                    </button>

                    <div class="flex items-center gap-3 text-xs text-gray-400">
                        <span class="h-px flex-1 bg-gray-200" aria-hidden="true"></span>
                        atau
                        <span class="h-px flex-1 bg-gray-200" aria-hidden="true"></span>
                    </div>

                    <button
                        type="button"
                        class="flex h-12 w-full items-center justify-center gap-2.5 rounded-[10px] border border-gray-200 bg-white text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
                        <img src="{{ asset('images/Google_Favicon_2025.svg') }}" alt="" aria-hidden="true" class="h-4 w-4">
                        Masuk dengan Google
                    </button>

                    <p class="pt-1 text-center text-sm text-gray-600">
                        Belum punya akun?
                        <a wire:navigate href="{{ route('register') }}" class="font-medium text-sigap hover:underline">
                            Daftar
                        </a>
                    </p>
                </form>

            </div>
        </section>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('togglePassword');
        const eyeIcon = document.getElementById('eyeIcon');

        toggleButton.addEventListener('click', function () {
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
    </script>

</body>
</html>
