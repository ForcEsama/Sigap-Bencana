<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kandidat Evakuasi</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>body{font-family:Poppins,sans-serif}</style>
</head>
<body class="min-h-screen bg-[#fff3f4] text-gray-900">
<div class="min-h-screen lg:flex">
    @include('components.information-sidebar', ['active' => 'evacuation-candidates'])
    <main wire:transition.navigate class="min-w-0 flex-1 space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-10">
        @include('components.operational-user-header')
        <button type="button" onclick="document.getElementById('sidebar').classList.add('open')" class="inline-flex min-h-11 items-center rounded-lg border border-rose-200 bg-white px-3 text-sm font-medium text-rose-800 lg:hidden" aria-controls="sidebar">Menu</button>
        @if (session('success'))<p role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900">{{ session('success') }}</p>@endif
        @if ($errors->any())<p role="alert" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-900">{{ $errors->first() }}</p>@endif
        <header>
            <a wire:navigate class="inline-flex min-h-11 items-center text-sm text-rose-700 underline" href="{{ route('operational.evacuation-candidates.index') }}">Kembali ke daftar</a>
            <h1 class="mt-2 text-2xl font-semibold">{{ $candidate->name }}</h1>
            <p class="text-sm text-gray-600">Status verifikasi: {{ str_replace('_', ' ', $candidate->verification_status) }}</p>
            @if ($isManualCreate)<p class="mt-2 inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-900">Pengajuan manual · lokasi belum operasional</p>@endif
        </header>
        @php
            $currentStep = $candidate->evacuation_post_id !== null
                ? 3
                : (data_get($candidate->normalized_payload, 'coordinate_candidate.review_status') === 'verified' ? 2 : 1);
        @endphp
        @include('components.evacuation-flow-steps', ['active' => $currentStep])
        @if ($candidate->evacuation_post_id !== null)
            <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                <p class="font-medium">Lokasi operasional sudah dibuat dengan status nonaktif</p>
                <p class="mt-1">Aktifkan statusnya di halaman Kelola Tempat Evakuasi agar tampil untuk masyarakat.</p>
                <a wire:navigate class="mt-2 inline-flex text-sm font-medium underline" href="{{ route('operational.evacuation-posts.index') }}">Buka Kelola Tempat Evakuasi</a>
            </section>
        @endif
        @if ($isProposalUpdate)
            <section class="rounded-xl border border-indigo-100 bg-white p-5">
                <h2 class="font-semibold">Proposal perubahan lokasi existing</h2>
                <p class="mt-1 text-sm text-gray-600">Target tetap: {{ $proposalTarget?->name ?? 'Target tidak tersedia' }} · #{{ $candidate->proposal_target_evacuation_post_id }}</p>
                <p class="mt-1 text-xs text-gray-500 break-all">Pengaju: {{ $candidate->submittedBy?->name ?? 'Tidak tercatat' }} · Versi {{ $candidate->revision_number ?? '—' }} · Grup {{ $candidate->revision_group_key ?? '—' }}</p>
                @if ($proposalTarget && is_array($proposalPayload))
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[600px] text-left text-sm"><thead><tr class="border-b"><th class="py-2 pr-4">Field</th><th class="py-2 pr-4">Nilai saat ini</th><th class="py-2">Nilai usulan</th></tr></thead><tbody>
                            @foreach ($proposalChangedFields as $changedField)
                                @php([$section, $field] = explode('.', $changedField, 2))
                                @php($currentValue = $section === 'post' ? data_get($proposalPayload, 'baseline_snapshot.post.'.$field) : data_get($proposalPayload, 'baseline_snapshot.metadata.'.$field))
                                @php($proposedValue = data_get($proposalPayload, 'proposed_payload.'.$section.'.'.$field))
                                <tr class="border-b last:border-0"><th class="py-2 pr-4 font-medium">{{ str($field)->replace('_', ' ')->title() }}</th><td class="py-2 pr-4 whitespace-pre-wrap">{{ filled($currentValue) ? $currentValue : '—' }}</td><td class="py-2 whitespace-pre-wrap">{{ filled($proposedValue) ? $proposedValue : '—' }}</td></tr>
                            @endforeach
                        </tbody></table>
                    </div>
                @endif
                <p class="mt-3 text-xs text-gray-500 break-all">Fingerprint baseline: {{ data_get($proposalPayload, 'baseline_fingerprint', '—') }}. Approval akan ditolak jika data target berubah sejak proposal dibuat.</p>
            </section>
        @endif
        @if ($padangPlanningImport)
            <section class="space-y-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6">
                <h2 class="font-semibold text-amber-950">Kandidat perencanaan TEA Padang · perlu verifikasi manual</h2>
                <p class="mt-1 text-sm text-amber-900">Data ini berasal dari dokumen perencanaan. Koordinat digitasi visual belum terverifikasi dan kapasitas di bawah ini hanya rekomendasi perencanaan.</p>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="font-medium">Kode lokasi</dt><dd>{{ data_get($planningImportPayload, 'location_code', '—') }}</dd></div>
                    <div><dt class="font-medium">Kapasitas rekomendasi (bukan kapasitas operasional)</dt><dd>{{ data_get($planningImportPayload, 'planning_recommendation.capacity_value') ?? 'Tidak tersedia' }}</dd></div>
                    <div><dt class="font-medium">Status koordinat</dt><dd>{{ str_replace('_', ' ', data_get($planningImportPayload, 'coordinate_candidate.review_status', 'not_available')) }}</dd></div>
                    <div><dt class="font-medium">Metode koordinat</dt><dd class="break-all">{{ data_get($planningImportPayload, 'coordinate_candidate.method') ?? 'Tidak tersedia' }}</dd></div>
                    <div><dt class="font-medium">Dokumen sumber</dt><dd>{{ data_get($planningImportPayload, 'source_files.0.source_document') ?: 'Tidak tersedia' }} · halaman {{ data_get($planningImportPayload, 'source_files.0.source_pages') ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="font-medium">File dan checksum sumber</dt><dd class="mt-1 space-y-1 break-all">@foreach (data_get($planningImportPayload, 'source_files', []) as $sourceFile)<span class="block">{{ $sourceFile['file_name'] ?? 'File tidak tercatat' }} · SHA-256 {{ $sourceFile['sha256'] ?? '—' }}</span>@endforeach<span class="block">Checksum pasangan file: {{ data_get($planningImportPayload, 'combined_files_sha256', '—') }}</span></dd></div>
                    <div class="sm:col-span-2"><dt class="font-medium">Catatan pemeriksaan</dt><dd>{{ data_get($planningImportPayload, 'coordinate_candidate.note') ?: data_get($planningImportPayload, 'planning_document.manual_review_note') ?: 'Koordinat dan informasi operasional perlu diperiksa.' }}</dd></div>
                    @if (data_get($planningImportPayload, 'planning_document.evacuation_route'))
                        <div class="sm:col-span-2"><dt class="font-medium">Catatan jalur evakuasi dalam dokumen</dt><dd>{{ data_get($planningImportPayload, 'planning_document.evacuation_route') }}</dd></div>
                    @endif
                </dl>
            </section>
        @endif
        <section class="grid gap-5 rounded-2xl border border-rose-100 bg-white p-5 sm:p-6 md:grid-cols-2">
            <div>
                <h2 class="font-semibold">Data kandidat</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="font-medium">Alamat</dt><dd>{{ $candidate->address ?: 'Tidak tersedia' }}</dd></div>
                    <div><dt class="font-medium">Deskripsi</dt><dd>{{ $candidate->description ?: 'Tidak tersedia' }}</dd></div>
                    <div><dt class="font-medium">Koordinat</dt><dd>@if($candidate->latitude !== null && $candidate->longitude !== null){{ $candidate->latitude }}, {{ $candidate->longitude }} · <a class="text-rose-700 underline" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $candidate->latitude }}&mlon={{ $candidate->longitude }}#map=15/{{ $candidate->latitude }}/{{ $candidate->longitude }}">Buka peta</a>@else Tidak tersedia @endif</dd></div>
                    <div><dt class="font-medium">ID sumber / kunci</dt><dd class="break-all">{{ $candidate->external_record_id ?: $candidate->record_key }}</dd></div>
                    <div><dt class="font-medium">Checksum / kode lokasi</dt><dd class="break-all">{{ $candidate->import_file_checksum ?: '—' }} / {{ $candidate->import_location_code ?: '—' }}</dd></div>
                    <div><dt class="font-medium">Pertama / terakhir terlihat</dt><dd>{{ $candidate->first_seen_at?->format('d/m/Y H:i') ?? '—' }} / {{ $candidate->last_seen_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                </dl>
            </div>
            <div>
                <h2 class="font-semibold">Sumber provenance</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="font-medium">Nama</dt><dd>{{ $candidate->source?->name ?? 'Tidak tersedia' }}</dd></div>
                    <div><dt class="font-medium">Penyedia / pemilik</dt><dd>{{ $candidate->source?->provider_name ?: '—' }} / {{ $candidate->source?->owner_name ?: '—' }}</dd></div>
                    <div><dt class="font-medium">Atribusi / lisensi</dt><dd>{{ $candidate->source?->attribution ?: '—' }} / {{ $candidate->source?->license_name ?: '—' }}</dd></div>
                    <div><dt class="font-medium">URL sumber</dt><dd>@if($candidate->source?->base_url)<a wire:navigate class="break-all text-rose-700 underline" href="{{ $candidate->source->base_url }}" target="_blank" rel="noopener">{{ $candidate->source->base_url }}</a>@else — @endif</dd></div>
                    <div><dt class="font-medium">Waktu sumber diamati</dt><dd>{{ $candidate->source_observed_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                </dl>
            </div>
        </section>
        @if ($padangPlanningImport)
            <section class="space-y-4 rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-6">
                <div class="space-y-2">
                    <h2 class="text-lg font-semibold">Rantai revisi CSV</h2>
                    <p class="break-all text-sm text-gray-600">Grup: {{ $candidate->revision_group_key ?: 'Tidak tersedia' }} · Importer dicatat sebagai proses sistem; akun pengaju manusia tidak ditebak.</p>
                </div>
                @if ($padangChainIssue)
                    <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm leading-6 text-rose-900">{{ $padangChainIssue }}</p>
                @endif
                <div class="grid gap-4">
                    @foreach ($revisionVersions as $version)
                        @php($versionPayload = $version->normalized_payload ?? [])
                        @php($versionIsHead = $loop->last && $padangChainIssue === null)
                        <article class="space-y-3 rounded-xl border p-4 sm:p-5 {{ $version->is($candidate) ? 'border-indigo-300 bg-indigo-50/40' : 'border-gray-200 bg-white' }}">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-1">
                                    <h3 class="font-semibold">Versi {{ $version->revision_number ?? '—' }} · {{ $version->name }}</h3>
                                    <p class="text-sm text-gray-600">Diajukan {{ $version->created_at?->format('d/m/Y H:i') ?? 'waktu tidak tersedia' }} · Parent:
                                        @if ($version->revision_of_record_id)
                                            <a wire:navigate class="text-rose-700 underline" href="{{ route('operational.evacuation-candidates.show', $version->revision_of_record_id) }}">#{{ $version->revision_of_record_id }}</a>
                                        @else
                                            versi awal
                                        @endif
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2 text-xs font-medium">
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">{{ str_replace('_', ' ', $version->verification_status) }}</span>
                                    @if ($versionIsHead)
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">Head terbaru</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-900">Superseded · hanya riwayat</span>
                                    @endif
                                </div>
                            </div>
                            <dl class="grid gap-3 break-words text-sm sm:grid-cols-2">
                                <div><dt class="font-medium">Pengaju</dt><dd>{{ $version->submittedBy?->name ?: 'Proses impor sistem (tanpa akun pengaju)' }}</dd></div>
                                <div><dt class="font-medium">Kode lokasi</dt><dd>{{ $version->import_location_code ?: data_get($versionPayload, 'location_code', '—') }}</dd></div>
                                <div class="sm:col-span-2"><dt class="font-medium">File sumber dan checksum</dt><dd class="mt-1 space-y-1">@foreach (data_get($versionPayload, 'source_files', []) as $sourceFile)<span class="block">{{ $sourceFile['file_name'] ?? 'File tidak tercatat' }} · SHA-256 {{ $sourceFile['sha256'] ?? '—' }}</span>@endforeach<span class="block">Pasangan file: {{ data_get($versionPayload, 'combined_files_sha256', $version->import_file_checksum ?: '—') }}</span></dd></div>
                                <div class="sm:col-span-2"><dt class="font-medium">Dokumen sumber</dt><dd>{{ data_get($versionPayload, 'planning_document.source_document') ?: data_get($versionPayload, 'source_files.0.source_document') ?: 'Tidak tersedia' }}</dd></div>
                            </dl>
                            <div class="space-y-2 border-t border-gray-200 pt-3">
                                <h4 class="text-sm font-semibold">Riwayat keputusan versi ini</h4>
                                @forelse ($version->reviews->sortBy('reviewed_at') as $review)
                                    <p class="break-words text-sm leading-6 text-gray-700">{{ $review->reviewed_at?->format('d/m/Y H:i') ?? 'Waktu tidak tersedia' }} · {{ str_replace('_', ' ', $review->decision) }} oleh {{ $review->reviewer?->name ?: 'Reviewer tidak tersedia' }} — {{ $review->reason ?: 'Tanpa catatan' }}</p>
                                    @if ($review->decision === \App\Models\EvacuationPostReview::DECISION_COORDINATES_VERIFIED)
                                        <p class="break-words text-xs leading-5 text-gray-600">Koordinat yang dicatat: {{ data_get($review->changes_snapshot, 'latitude', '—') }}, {{ data_get($review->changes_snapshot, 'longitude', '—') }} · SHA-256 {{ data_get($review->changes_snapshot, 'coordinates_sha256', '—') }} · Bukti: {{ data_get($review->changes_snapshot, 'evidence_reference', '—') }}</p>
                                    @endif
                                @empty
                                    <p class="text-sm text-gray-500">Belum ada keputusan review.</p>
                                @endforelse
                            </div>
                        </article>
                    @endforeach
                </div>
                @if ($approvalBlockedReason !== null)
                    <p role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">{{ $approvalBlockedReason }}
                        @if ($canDecide)
                            Reviewer masih dapat menolak atau meminta revisi untuk head yang menunggu review.
                        @elseif ($padangChainIssue)
                            Tindakan review ditahan sampai masalah struktur rantai diperiksa.
                        @elseif (! $isLatestVersion)
                            Versi ini hanya dapat dibaca sebagai riwayat; keputusan baru hanya untuk head terbaru.
                        @else
                            Kandidat ini tidak lagi menunggu keputusan review.
                        @endif
                    </p>
                @elseif ($canApprove)
                    <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-950">Koordinat telah diperiksa dan bukti reviewer tercatat. Persetujuan tetap merupakan tindakan terpisah; lokasi baru akan dibuat nonaktif dan kapasitas rekomendasi tidak akan dipakai sebagai kapasitas operasional.</p>
                @endif
            </section>
        @endif
        @if ($padangPlanningImport && $canVerifyCoordinates)
            <section class="space-y-3 rounded-2xl border border-sky-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <h2 class="font-semibold">Verifikasi koordinat kandidat</h2>
                    <p class="mt-1 text-sm leading-6 text-gray-600">Periksa lokasi pada sumber atau bukti yang dapat ditelusuri. Tindakan ini hanya mencatat bahwa koordinat kandidat berikut cocok dengan bukti; sistem tidak menerima atau mengubah koordinat melalui formulir.</p>
                </div>
                <p class="rounded-lg bg-sky-50 p-3 text-sm font-medium">Koordinat yang diperiksa: {{ number_format((float) $candidate->latitude, 7, '.', '') }}, {{ number_format((float) $candidate->longitude, 7, '.', '') }}</p>
                <form method="POST" action="{{ route('operational.evacuation-candidates.verify-coordinates', $candidate) }}" class="space-y-3" onsubmit="return confirm('Catat pemeriksaan atas koordinat yang ditampilkan? Koordinat tidak akan diubah.')">
                    @csrf
                    <input type="hidden" name="coordinate_fingerprint" value="{{ $coordinateFingerprint }}">
                    <label class="block text-sm font-medium">Bukti pemeriksaan (URL sumber, nama dokumen dan halaman, atau referensi verifikasi)<textarea name="evidence_reference" required minlength="6" maxlength="2000" rows="3" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2" placeholder="Contoh: URL peta resmi atau dokumen, halaman, dan keterangan pemeriksaan"></textarea></label>
                    <label class="flex items-start gap-2 text-sm leading-6"><input type="checkbox" name="confirm_coordinates" value="1" required class="mt-1"><span>Saya sudah memeriksa bukti dan memastikan koordinat kandidat di atas sesuai. Saya tidak mengubah koordinat pada tindakan ini.</span></label>
                    <button class="rounded-lg border border-sky-700 px-4 py-2 text-sm font-medium text-sky-900">Catat verifikasi koordinat</button>
                </form>
            </section>
        @endif
        @if ($isManualCreate)
            <section class="rounded-xl border border-rose-100 bg-white p-5">
                <h2 class="font-semibold">Informasi pengajuan manual</h2>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="font-medium">Kategori</dt><dd>{{ data_get($manualSubmission, 'category') ?: 'Tidak dicantumkan' }}</dd></div>
                    <div><dt class="font-medium">Kapasitas</dt><dd>{{ data_get($manualSubmission, 'capacity') ?? 'Tidak dicantumkan' }}</dd></div>
                    <div><dt class="font-medium">Kabupaten/kota</dt><dd>{{ data_get($manualSubmission, 'administrative_area.district_name', 'Tidak tersedia') }}, {{ data_get($manualSubmission, 'administrative_area.province_name', 'Tidak tersedia') }} · kode {{ data_get($manualSubmission, 'administrative_area.district_code', '—') }}</dd></div>
                    <div><dt class="font-medium">Kontak</dt><dd>{{ data_get($manualSubmission, 'contact.person') ?: '—' }} · {{ data_get($manualSubmission, 'contact.phone') ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="font-medium">Fasilitas</dt><dd class="whitespace-pre-line">{{ data_get($manualSubmission, 'facilities') ?: 'Tidak dicantumkan' }}</dd></div>
                    <div><dt class="font-medium">Nama bukti/sumber</dt><dd>{{ data_get($manualSubmission, 'evidence.source_name', 'Tidak tersedia') }}</dd></div>
                    <div><dt class="font-medium">URL bukti</dt><dd>@if(data_get($manualSubmission, 'evidence.source_url'))<a class="break-all text-rose-700 underline" href="{{ data_get($manualSubmission, 'evidence.source_url') }}" target="_blank" rel="noopener">{{ data_get($manualSubmission, 'evidence.source_url') }}</a>@else — @endif</dd></div>
                    <div><dt class="font-medium">Dokumen / halaman</dt><dd>{{ data_get($manualSubmission, 'evidence.source_document') ?: '—' }} / {{ data_get($manualSubmission, 'evidence.source_page') ?: '—' }}</dd></div>
                </dl>
            </section>
            <section class="rounded-xl border border-indigo-100 bg-white p-5">
                <h2 class="font-semibold">Rantai revisi</h2>
                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-3">
                    <div><dt class="font-medium">Grup revisi</dt><dd class="break-all">{{ $candidate->revision_group_key ?: 'Belum tercatat (data lama)' }}</dd></div>
                    <div><dt class="font-medium">Versi</dt><dd>{{ $candidate->revision_number ?: 'Belum tercatat' }} {{ $isLatestVersion ? '· versi terbaru' : '· versi lama' }}</dd></div>
                    <div><dt class="font-medium">Pengaju versi ini</dt><dd>{{ $candidate->submittedBy?->name ?: 'Tidak tercatat' }}</dd></div>
                    <div><dt class="font-medium">Versi induk</dt><dd>@if($candidate->revisionOf)<a wire:navigate class="text-rose-700 underline" href="{{ route('operational.evacuation-candidates.show', $candidate->revisionOf) }}">#{{ $candidate->revisionOf->id }} — {{ $candidate->revisionOf->name }}</a>@else Versi awal @endif</dd></div>
                    <div><dt class="font-medium">Status</dt><dd>{{ str_replace('_', ' ', $candidate->verification_status) }}</dd></div>
                </dl>
                @if ($isManualLegacy)
                    <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Identitas pengaju atau data versi belum tercatat. Approval ditahan dan revisi mandiri tidak tersedia sampai data lama direkonsiliasi.</p>
                @endif
                @if ($canResubmit)
                    <a wire:navigate href="{{ $isProposalUpdate ? route('operational.evacuation-candidates.proposal-resubmit-form', $candidate) : route('operational.evacuation-candidates.resubmit-form', $candidate) }}" class="mt-4 inline-flex rounded-lg bg-[#c9002c] px-4 py-2 text-sm font-medium text-white">Perbaiki dan kirim versi baru</a>
                @endif
                @if ($revisionVersions->count() > 1)
                    <div class="mt-5 space-y-4 border-t pt-4">
                        <h3 class="font-medium">Versi dan riwayat review</h3>
                        @foreach ($revisionVersions as $version)
                            <article class="rounded-lg border p-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <a wire:navigate class="font-medium text-rose-700 underline" href="{{ route('operational.evacuation-candidates.show', $version) }}">Versi {{ $version->revision_number }} · {{ $version->name }}</a>
                                    <span class="text-sm">{{ str_replace('_', ' ', $version->verification_status) }} · Pengaju: {{ $version->submittedBy?->name ?: 'Tidak tercatat' }}</span>
                                </div>
                                @if ($version->revisionOf)<p class="mt-1 text-xs text-gray-600">Revisi dari kandidat #{{ $version->revision_of_record_id }}</p>@endif
                                <ul class="mt-2 space-y-1 text-sm text-gray-700">
                                    @forelse ($version->reviews->sortBy('reviewed_at') as $review)
                                        <li>{{ $review->reviewed_at?->format('d/m/Y H:i') }} · {{ str_replace('_', ' ', $review->decision) }} oleh {{ $review->reviewer?->name ?: 'Reviewer tidak tersedia' }} — {{ $review->reason ?: 'Tanpa catatan' }}</li>
                                    @empty
                                        <li>Belum ada review.</li>
                                    @endforelse
                                </ul>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
        @if ($similarCandidates->isNotEmpty())
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-4"><h2 class="font-semibold">Kandidat yang mungkin serupa</h2><p class="mt-1 text-sm">Ini hanya peringatan untuk pemeriksaan manual, bukan keputusan duplikasi.</p><ul class="mt-2 list-inside list-disc text-sm">@foreach($similarCandidates as $similar)<li><a wire:navigate class="underline" href="{{ route('operational.evacuation-candidates.show', $similar) }}">{{ $similar->name }}</a> · {{ str_replace('_', ' ', $similar->verification_status) }} · {{ $similar->latitude ?? '—' }}, {{ $similar->longitude ?? '—' }}</li>@endforeach</ul></section>
        @endif
        @if ($canApprove || $canDecide)
            <section class="grid gap-4 xl:grid-cols-2">
                @if ($canApprove)
                <form method="POST" action="{{ route('operational.evacuation-candidates.approve', $candidate) }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm" onsubmit="return confirm('Setujui kandidat dan buat atau tautkan lokasi sesuai pilihan?')">
                    @csrf
                    <h2 class="font-semibold">Setujui kandidat</h2>
                    @if ($isProposalUpdate)
                        <p class="text-sm">Persetujuan menerapkan hanya field yang berubah pada target yang tercatat. Status operasional dan jumlah penghuni tidak disentuh; approval otomatis gagal jika baseline sudah berubah.</p>
                    @elseif ($isManualCreate)
                        <input type="hidden" name="target" value="new">
                        <p class="text-sm">Lokasi manual akan dibuat sebagai data operasional <strong>nonaktif</strong> dan metadata sumber akan dicatat. Admin perlu mengaktifkannya melalui pengelolaan operasional setelah pemeriksaan.</p>
                    @else
                        <label class="block text-sm">Tindakan<select name="target" id="approval-target" class="mt-1 w-full rounded-lg border px-3 py-2"><option value="existing">Tautkan ke lokasi yang sudah ada</option><option value="new">Buat lokasi baru (nonaktif sampai diaktifkan admin)</option></select></label>
                        <label id="existing-post-field" class="block text-sm">Lokasi operasional<select name="evacuation_post_id" class="mt-1 w-full rounded-lg border px-3 py-2"><option value="">Pilih lokasi</option>@foreach($posts as $post)<option value="{{ $post->id }}">{{ $post->name }} · {{ $post->address }} · {{ $post->status }}</option>@endforeach</select></label>
                        <p class="text-xs text-gray-600">Data post yang sudah ada tidak ditimpa. Lokasi baru dibuat dengan status operasional nonaktif.</p>
                    @endif
                    <button class="rounded-lg bg-[#c9002c] px-4 py-2 text-sm font-medium text-white">Simpan persetujuan</button>
                </form>
                @endif
                @if ($canDecide)
                <form method="POST" action="{{ route('operational.evacuation-candidates.decision', $candidate) }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm" onsubmit="return confirm('Simpan keputusan review ini? Riwayat akan ditambahkan.')">
                    @csrf
                    <h2 class="font-semibold">Tolak atau minta revisi</h2>
                    <label class="block text-sm">Keputusan<select name="decision" class="mt-1 w-full rounded-lg border px-3 py-2"><option value="rejected">Tolak</option><option value="needs_revision">Minta revisi</option></select></label>
                    <label class="block text-sm">Alasan / instruksi wajib<textarea name="reason" required minlength="3" maxlength="2000" class="mt-1 w-full rounded-lg border px-3 py-2" rows="4"></textarea></label>
                    <button class="rounded-lg border border-rose-300 px-4 py-2 text-sm font-medium text-rose-800">Simpan keputusan</button>
                </form>
                @endif
            </section>
        @endif
        <section class="rounded-xl bg-white p-5 shadow-sm"><h2 class="font-semibold">Riwayat review</h2><div class="mt-3 space-y-3">@forelse($candidate->reviews->sortByDesc('reviewed_at') as $review)<article class="rounded-lg border p-3"><div class="flex flex-wrap justify-between gap-2"><strong>{{ str_replace('_', ' ', $review->decision) }}</strong><span class="text-sm text-gray-500">{{ $review->reviewer?->name ?? 'Reviewer tidak tersedia' }} · {{ $review->reviewed_at?->format('d/m/Y H:i') }}</span></div><p class="mt-1 text-sm">{{ $review->reason ?: 'Tidak ada alasan tambahan.' }}</p></article>@empty<p class="text-sm text-gray-600">Belum ada keputusan review.</p>@endforelse</div></section>
    </main>
</div>
@if (! $isManualCreate && ! $isProposalUpdate && $canApprove)
<script>
    const target = document.getElementById('approval-target');
    const existing = document.getElementById('existing-post-field');
    function syncTarget() { existing.hidden = target.value !== 'existing'; }
    target.addEventListener('change', syncTarget);
    syncTarget();
</script>
@endif
</body>
</html>
