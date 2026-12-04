<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun | SIGAP BENCANA</title>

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
            <img src="{{ asset('images/home-hero.png') }}"
                 alt="Tim penanggulangan bencana bersiap di lereng gunung"
                 class="absolute inset-0 h-full w-full object-cover object-[65%_center]">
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
                        Laporkan, terima peringatan, cari jalur aman
                    </h2>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-white/75">
                        Akun warga menghubungkan laporan Anda dengan petugas dan titik evakuasi terdekat.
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

                <h1 class="text-[28px] font-semibold leading-tight tracking-tight lg:mt-8">Buat akun</h1>
                <p class="mt-2 text-sm leading-relaxed text-gray-600">
                    Isi data untuk mulai memantau wilayah Anda.
                </p>

                @if (session('success'))
                    <div role="status"
                         class="mt-6 flex items-start gap-2.5 rounded-[10px] border border-emerald-100 bg-emerald-50 px-4 py-3 text-[13px] leading-relaxed text-emerald-800">
                        <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600" aria-hidden="true"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                <form action="{{ route('register.store') }}" method="POST" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="name" class="mb-2 block text-[13px] font-medium text-gray-700">
                            Nama lengkap
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-gray-400" aria-hidden="true">
                                <i class="fa-regular fa-user text-sm"></i>
                            </span>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                autocomplete="name"
                                required
                                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                class="h-12 w-full rounded-[10px] border border-gray-200 bg-white pl-12 pr-4 text-sm text-ink outline-none transition-colors focus:border-sigap">
                        </div>
                        @error('name')
                            <p id="name-error" class="mt-2 text-xs text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="mb-2 block text-[13px] font-medium text-gray-700">
                            Email
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-gray-400" aria-hidden="true">
                                <i class="fa-regular fa-envelope text-sm"></i>
                            </span>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                autocomplete="email"
                                required
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                class="h-12 w-full rounded-[10px] border border-gray-200 bg-white pl-12 pr-4 text-sm text-ink outline-none transition-colors focus:border-sigap">
                        </div>
                        @error('email')
                            <p id="email-error" class="mt-2 text-xs text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="mb-2 flex items-baseline gap-2 text-[13px] font-medium text-gray-700">
                            Nomor telepon
                            <span class="font-normal text-gray-400">Opsional</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-gray-400" aria-hidden="true">
                                <i class="fa-solid fa-phone text-sm"></i>
                            </span>
                            <input
                                id="phone"
                                type="tel"
                                name="phone"
                                value="{{ old('phone') }}"
                                autocomplete="tel"
                                @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                                class="h-12 w-full rounded-[10px] border border-gray-200 bg-white pl-12 pr-4 text-sm text-ink outline-none transition-colors focus:border-sigap">
                        </div>
                        @error('phone')
                            <p id="phone-error" class="mt-2 text-xs text-red-700">{{ $message }}</p>
                        @enderror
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
                                autocomplete="new-password"
                                required
                                aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}"
                                @error('password') aria-invalid="true" @enderror
                                class="h-12 w-full rounded-[10px] border border-gray-200 bg-white pl-12 pr-12 text-sm text-ink outline-none transition-colors focus:border-sigap">
                            <button
                                type="button"
                                data-password-toggle="password"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-400 transition-colors hover:text-sigap">
                                <i class="fa-regular fa-eye-slash text-sm" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="mt-2 text-xs text-red-700">{{ $message }}</p>
                        @else
                            <p id="password-hint" class="mt-2 text-xs text-gray-500">Minimal 8 karakter</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-2 block text-[13px] font-medium text-gray-700">
                            Konfirmasi kata sandi
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-gray-400" aria-hidden="true">
                                <i class="fa-solid fa-lock text-sm"></i>
                            </span>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                autocomplete="new-password"
                                required
                                class="h-12 w-full rounded-[10px] border border-gray-200 bg-white pl-12 pr-12 text-sm text-ink outline-none transition-colors focus:border-sigap">
                            <button
                                type="button"
                                data-password-toggle="password_confirmation"
                                data-password-name="konfirmasi kata sandi"
                                aria-label="Tampilkan konfirmasi kata sandi"
                                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-400 transition-colors hover:text-sigap">
                                <i class="fa-regular fa-eye-slash text-sm" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="flex cursor-pointer items-start gap-2.5 text-[13px] leading-relaxed text-gray-600">
                            <input
                                type="checkbox"
                                name="terms"
                                value="1"
                                required
                                @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror
                                class="mt-0.5 h-5 w-5 shrink-0 rounded border-gray-300 accent-sigap">
                            <span>Saya setuju dengan Syarat dan Ketentuan serta Kebijakan Privasi SIGAP Bencana</span>
                        </label>
                        @error('terms')
                            <p id="terms-error" class="mt-2 text-xs text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="flex h-12 w-full items-center justify-center rounded-[10px] bg-sigap px-4 text-[15px] font-medium text-white transition-colors hover:bg-[#B0001F]">
                        Buat akun
                    </button>

                    <p class="pt-1 text-center text-sm text-gray-600">
                        Sudah punya akun?
                        <a wire:navigate href="{{ route('login') }}" class="font-medium text-sigap hover:underline">
                            Masuk
                        </a>
                    </p>
                </form>

            </div>
        </section>
    </main>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.passwordToggle);
                const icon = button.querySelector('i');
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
    </script>

</body>
</html>
