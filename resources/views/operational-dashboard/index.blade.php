<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard {{ $role->label() }} - SIGAP BENCANA</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        #sidebar { display: none; }
        #sidebar.open { display: flex; position: fixed; inset: 0 auto 0 0; z-index: 50; width: min(270px, 86vw); overflow-y: auto; box-shadow: 10px 0 30px #0002; }
        @media (min-width: 1024px) { #sidebar { display: flex; position: static; width: 238px; box-shadow: none; } }
    </style>
</head>
<body class="min-h-screen bg-[#fff3f4] font-['Poppins'] text-gray-900">
<div class="min-h-screen lg:flex">
    @include('components.information-sidebar', ['active' => 'dashboard'])

    <div class="min-w-0 flex-1">
    <main wire:transition.navigate class="w-full space-y-5 px-4 py-8 sm:px-7 lg:px-10">
        @include('components.operational-user-header')
        <div class="lg:hidden">
            <button type="button" onclick="toggleMenu()" aria-label="Buka menu" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-rose-200 bg-white px-3 text-sm font-medium text-gray-800 shadow-sm">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg> Menu
            </button>
        </div>
        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-white px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        <header class="pb-5">
            <p class="text-xs font-medium text-rose-600">Ruang kerja {{ $role->label() }}</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ auth()->user()->name }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-gray-600">{{ $summary }}</p>
        </header>

        @if ($role->value === 'admin')
            <dl class="grid grid-cols-2 divide-x divide-gray-100 rounded-lg border border-gray-200 bg-white sm:grid-cols-3" aria-label="Ringkasan operasional">
                @foreach ([['Laporan menunggu verifikasi', 'fa-file-circle-exclamation', $pendingReportCount], ['SOS dalam penanganan', 'fa-tower-broadcast', $openSosCount], ['Petugas aktif', 'fa-user-shield', $fieldOfficerCount]] as [$label, $icon, $count])
                    <div class="px-5 py-4">
                        <dt class="flex items-center gap-2 text-sm text-gray-600">
                            <i class="fa-solid {{ $icon }} text-base text-sigap" aria-hidden="true"></i>
                            <span>{{ $label }}</span>
                        </dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $count }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="grid gap-5 xl:grid-cols-[minmax(0,1.55fr)_minmax(340px,1fr)]">
                <section class="flex flex-col rounded-xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6 xl:row-span-2">
                    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                        <div>
                            <h2 class="text-xl font-semibold">Laporan kejadian</h2>
                            <p class="mt-1 max-w-xl text-sm text-gray-600">Laporan pending perlu diverifikasi. Laporan terverifikasi dapat ditugaskan dan diperbarui progresnya.</p>
                        </div>
                        <span class="text-xs text-gray-500">{{ $reports->count() }} laporan</span>
                    </div>
                    <div class="flex min-h-0 max-h-[46rem] flex-1 flex-col overflow-y-auto pr-1">
                    @forelse ($reports as $report)
                    <article class="border-t border-gray-100 py-4 first:border-0 first:pt-0">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h3 class="font-semibold">{{ $report->title }}</h3>
                                <p class="mt-1 text-sm text-gray-600">{{ ucfirst($report->disaster_type) }} · {{ $report->user->name }} · {{ $report->address ?: 'Alamat tidak dicantumkan' }}</p>
                                <p class="mt-1 text-xs text-gray-500">Verifikasi: {{ $report->verification_status }} · Penanganan: {{ $report->handling_status }} · Ditugaskan: {{ $report->assignedOfficer?->name ?? 'Belum ditugaskan' }}</p>
                            </div>
                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs text-amber-900">{{ $report->created_at?->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }}</span>
                        </div>
                        @if ($report->verification_status === 'pending')
                            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                <form method="POST" action="{{ route('operational.reports.verify', $report->id) }}" class="flex flex-wrap gap-2">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="decision" value="verified">
                                    <input name="notes" maxlength="2000" placeholder="Catatan verifikasi (opsional)" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    <button class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-medium text-white">Verifikasi</button>
                                </form>
                                <form method="POST" action="{{ route('operational.reports.verify', $report->id) }}" class="flex flex-wrap gap-2">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="decision" value="rejected">
                                    <input required name="notes" maxlength="2000" placeholder="Alasan penolakan" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    <button class="rounded-lg border border-rose-300 px-3 py-2 text-sm font-medium text-rose-700">Tolak</button>
                                </form>
                            </div>
                        @elseif ($report->verification_status === 'verified')
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <form method="POST" action="{{ route('operational.reports.assign', $report->id) }}" class="flex gap-2">
                                    @csrf @method('PATCH')
                                    <select required name="assigned_to" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">Pilih petugas lapangan</option>
                                        @foreach ($fieldOfficers as $officer)
                                            <option value="{{ $officer->id }}" @selected($report->assignment?->assigned_to === $officer->id)>{{ $officer->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="rounded-lg bg-sigap px-3 py-2 text-sm font-medium text-white">Tugaskan</button>
                                </form>
                                @if ($report->assignment)
                                    <form method="POST" action="{{ route('operational.reports.handling', $report->id) }}" class="flex gap-2">
                                        @csrf @method('PATCH')
                                        <select name="status" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                            @if ($report->handling_status === 'unhandled') <option value="in_progress">Mulai ditangani</option> @endif
                                            @if ($report->handling_status === 'in_progress') <option value="resolved">Selesai</option> @endif
                                        </select>
                                        <input name="notes" maxlength="2000" placeholder="Catatan / hasil" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <button class="rounded-lg border border-gray-300 px-3 py-2 text-sm">Simpan</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="my-auto border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500">Belum ada laporan yang memerlukan tindakan.</p>
                @endforelse
                    </div>
                </section>

                <section class="rounded-xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                        <div>
                            <h2 class="text-xl font-semibold">Pengguna dan akses</h2>
                            <p class="mt-1 text-sm text-gray-600">Kelola role dari tiga jenis akun. Kata sandi tidak ditampilkan atau dapat diedit dari daftar ini.</p>
                        </div>
                        <span class="text-xs text-gray-500">{{ $managedUsers->count() }} akun</span>
                    </div>
                    <div class="max-h-96 space-y-3 overflow-y-auto pr-1">
                    @foreach ($managedUsers as $managedUser)
                        <form method="POST" action="{{ route('operational.users.access', $managedUser->id) }}" class="grid gap-2 rounded-lg border border-gray-100 p-3 sm:grid-cols-[1fr_12rem_9rem_auto] sm:items-center xl:grid-cols-1">
                            @csrf @method('PATCH')
                            <div>
                                <p class="font-medium">{{ $managedUser->name }}</p>
                                <p class="text-xs text-gray-600 break-all">{{ $managedUser->email }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                            <select name="role" class="rounded-lg border border-gray-300 px-3 py-2 text-sm" @disabled($managedUser->id === auth()->id())>
                                @foreach (\App\UserRole::cases() as $userRole)
                                    <option value="{{ $userRole->value }}" @selected($managedUser->role === $userRole->value)>{{ $userRole->label() }}</option>
                                @endforeach
                            </select>
                            <select name="is_active" class="rounded-lg border border-gray-300 px-3 py-2 text-sm" @disabled($managedUser->id === auth()->id())>
                                <option value="1" @selected($managedUser->is_active)>Aktif</option>
                                <option value="0" @selected(! $managedUser->is_active)>Nonaktif</option>
                            </select>
                            </div>
                            <button type="submit" @disabled($managedUser->id === auth()->id()) class="rounded-lg bg-sigap px-3 py-2 text-sm font-medium text-white disabled:cursor-not-allowed disabled:bg-gray-300">Simpan akses</button>
                        </form>
                    @endforeach
                    </div>
                </section>

                <section class="rounded-xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                        <div>
                            <h2 class="text-xl font-semibold">Permintaan SOS</h2>
                            <p class="mt-1 text-sm text-gray-600">SOS tersimpan di aplikasi. Penugasan di sini tidak mengirim permintaan langsung ke instansi eksternal.</p>
                        </div>
                        <span class="text-xs text-gray-500">{{ $sosRequests->count() }} permintaan</span>
                    </div>
                    <div class="max-h-96 overflow-y-auto pr-1">
                    @forelse ($sosRequests as $sos)
                    <article class="border-t border-gray-100 py-4 first:border-0 first:pt-0">
                        <div class="flex flex-wrap justify-between gap-2">
                            <div>
                                <h3 class="font-semibold">{{ $sos->reference() }} · {{ ucfirst($sos->disaster_type) }}</h3>
                                <p class="mt-1 text-sm text-gray-600">{{ $sos->user->name }} · {{ $sos->address ?: 'Alamat tidak dicantumkan' }}</p>
                                <p class="mt-1 text-xs text-gray-500">Status: {{ $sos->status }} · Petugas: {{ $sos->assignedOfficer?->name ?? 'Belum ditugaskan' }}</p>
                            </div>
                            <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs text-rose-800">Urgensi {{ $sos->urgency_level }}</span>
                        </div>
                        @if (in_array($sos->status, ['sent', 'assigned'], true))
                            <div class="mt-3 flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('operational.sos.update', $sos->id) }}" class="flex flex-1 gap-2">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="assigned">
                                    <select required name="assigned_to" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">Pilih petugas lapangan</option>
                                        @foreach ($fieldOfficers as $officer)
                                            <option value="{{ $officer->id }}" @selected($sos->assigned_to === $officer->id)>{{ $officer->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="rounded-lg bg-sigap px-3 py-2 text-sm font-medium text-white">Tugaskan</button>
                                </form>
                                @if ($sos->status === 'sent')
                                    <form method="POST" action="{{ route('operational.sos.update', $sos->id) }}" class="flex flex-1 gap-2">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <input required name="notes" maxlength="2000" placeholder="Alasan tidak dapat ditindaklanjuti" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <button class="rounded-lg border border-rose-300 px-3 py-2 text-sm text-rose-700">Tolak</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500">Belum ada SOS aktif.</p>
                @endforelse
                    </div>
                </section>
            </div>
        @else
            <dl class="grid grid-cols-2 divide-x divide-gray-100 rounded-lg border border-gray-200 bg-white">
                <div class="px-5 py-4">
                    <dt class="text-sm text-gray-600">Laporan ditugaskan</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $reports->count() }}</dd>
                </div>
                <div class="px-5 py-4">
                    <dt class="text-sm text-gray-600">Permintaan SOS ditugaskan</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $sosRequests->count() }}</dd>
                </div>
            </dl>
            <div class="grid gap-5 xl:grid-cols-2">
            <section class="flex flex-col rounded-xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-xl font-semibold">Laporan tugas saya</h2>
                    <span class="text-xs text-gray-500">{{ $reports->count() }} laporan</span>
                </div>
                <div class="flex min-h-0 max-h-[40rem] flex-1 flex-col overflow-y-auto pr-1">
                @forelse ($reports as $report)
                    <article class="border-t border-gray-100 py-4 first:border-0">
                        <h3 class="font-semibold">{{ $report->title }} · {{ ucfirst($report->disaster_type) }}</h3>
                        <p class="mt-1 text-sm text-gray-600">Pelapor: {{ $report->user->name }} · {{ $report->address ?: 'Alamat tidak dicantumkan' }}</p>
                        <p class="mt-1 text-xs text-gray-500">Status penanganan: {{ $report->handling_status }}</p>
                        @if ($report->handling_status !== 'resolved')
                            <form method="POST" action="{{ route('operational.reports.handling', $report->id) }}" class="mt-3 flex flex-wrap gap-2">
                                @csrf @method('PATCH')
                                <select name="status" class="min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    @if ($report->handling_status === 'unhandled') <option value="in_progress">Mulai ditangani</option> @endif
                                    @if ($report->handling_status === 'in_progress') <option value="resolved">Selesai</option> @endif
                                </select>
                                <input name="notes" maxlength="2000" @required($report->handling_status === 'in_progress') placeholder="Catatan / hasil penanganan" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                <button class="rounded-lg bg-sigap px-4 py-2 text-sm font-medium text-white">Simpan progres</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <p class="my-auto border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500">Belum ada laporan yang ditugaskan kepada Anda.</p>
                @endforelse
                </div>
            </section>
            <section class="flex flex-col rounded-xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-xl font-semibold">Tugas SOS saya</h2>
                    <span class="text-xs text-gray-500">{{ $sosRequests->count() }} permintaan</span>
                </div>
                <div class="flex min-h-0 max-h-[40rem] flex-1 flex-col overflow-y-auto pr-1">
                @forelse ($sosRequests as $sos)
                    <article class="border-t border-gray-100 py-4 first:border-0">
                        <h3 class="font-semibold">{{ $sos->reference() }} · {{ ucfirst($sos->disaster_type) }}</h3>
                        <p class="mt-1 text-sm text-gray-600">Pemohon: {{ $sos->user->name }} · {{ $sos->address ?: 'Alamat tidak dicantumkan' }}</p>
                        <p class="mt-1 text-xs text-gray-500">Status: {{ $sos->status }} · Koordinat: {{ $sos->latitude }}, {{ $sos->longitude }}</p>
                        <form method="POST" action="{{ route('operational.sos.progress', $sos->id) }}" class="mt-3 flex flex-wrap gap-2">
                            @csrf @method('PATCH')
                            <select name="status" class="min-w-0 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                @if ($sos->status === 'assigned') <option value="en_route">Menuju lokasi</option> @endif
                                @if ($sos->status === 'en_route') <option value="arrived">Tiba di lokasi</option> @endif
                                @if ($sos->status === 'arrived') <option value="completed">Selesai</option> @endif
                            </select>
                            <input name="notes" maxlength="2000" @required($sos->status === 'arrived') placeholder="Catatan / hasil penanganan" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <button class="rounded-lg bg-sigap px-4 py-2 text-sm font-medium text-white">Perbarui status</button>
                        </form>
                    </article>
                @empty
                    <p class="my-auto border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500">Belum ada permintaan SOS yang ditugaskan kepada Anda.</p>
                @endforelse
                </div>
            </section>
            </div>
        @endif

        <aside class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-950">
            Penugasan dan status yang ditampilkan adalah catatan di SIGAP BENCANA. Sistem belum meneruskan permintaan ke instansi eksternal; ikuti SOP dan hubungi layanan darurat setempat bila bantuan segera diperlukan.
        </aside>
    
    </main>
    </div>
</div>
<script>
    function toggleMenu() {
        document.getElementById('sidebar')?.classList.toggle('open');
    }
</script>
</body>
</html>
