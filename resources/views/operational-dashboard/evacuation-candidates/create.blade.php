<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ isset($revisionCandidate) ? 'Kirim Revisi Lokasi Evakuasi' : 'Ajukan Lokasi Evakuasi' }} - SIGAP BENCANA</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>body{font-family:Poppins,sans-serif}</style>
</head>
<body class="min-h-screen bg-[#fff3f4] text-gray-900">
<div class="min-h-screen lg:flex">
    @include('components.information-sidebar', ['active' => 'evacuation-management'])
    <main wire:transition.navigate class="min-w-0 flex-1 space-y-5 px-4 py-6 sm:px-8">
        @include('components.operational-user-header')
        <button type="button" onclick="document.getElementById('sidebar').classList.add('open')" class="inline-flex min-h-11 items-center rounded-lg border border-rose-200 bg-white px-4 text-sm font-medium text-rose-800 lg:hidden" aria-controls="sidebar">Menu</button>
        <a wire:navigate href="{{ route('operational.evacuation-posts.index') }}" class="inline-flex min-h-11 items-center text-sm text-rose-700 underline">Kembali ke tempat evakuasi</a>
        <header>
            <h1 class="text-2xl font-semibold">{{ isset($revisionCandidate) ? 'Kirim revisi lokasi evakuasi' : 'Ajukan lokasi evakuasi' }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ isset($revisionCandidate) ? 'Versi baru akan dibuat. Data dan riwayat versi sebelumnya tetap tersimpan.' : 'Pengajuan akan masuk review admin. Lokasi belum menjadi tujuan publik sampai disetujui dan diaktifkan.' }}</p>
        </header>
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900">{{ $errors->first() }}</div>
        @endif
        @if (isset($revisionCandidate))
            @php($previousReason = $revisionCandidate->reviews->where('decision', 'needs_revision')->sortByDesc('reviewed_at')->first()?->reason)
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"><strong>Catatan reviewer:</strong> {{ $previousReason ?: 'Tidak ada instruksi tertulis.' }}</div>
        @endif
        <form method="POST" action="{{ isset($revisionCandidate) ? route('operational.evacuation-candidates.resubmit', $revisionCandidate) : route('operational.evacuation-posts.store') }}" class="grid gap-4 rounded-xl border border-rose-100 bg-white p-5 sm:grid-cols-2">
            @csrf
            <input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">
            <label class="text-sm font-medium">Nama lokasi<input name="name" required maxlength="255" value="{{ old('name', data_get($manualSubmission ?? [], 'location.name')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium">Kategori<input name="category" maxlength="100" value="{{ old('category', data_get($manualSubmission ?? [], 'category')) }}" placeholder="Contoh: gedung, lapangan" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium sm:col-span-2">Alamat lengkap<textarea name="address" required maxlength="2000" rows="2" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('address', data_get($manualSubmission ?? [], 'location.address')) }}</textarea></label>
            <label class="text-sm font-medium sm:col-span-2">Deskripsi<textarea name="description" maxlength="5000" rows="3" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('description', data_get($manualSubmission ?? [], 'location.description')) }}</textarea></label>
            <label class="text-sm font-medium">Latitude<input name="latitude" required type="number" step="any" min="-11" max="6.5" value="{{ old('latitude', data_get($manualSubmission ?? [], 'location.latitude')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium">Longitude<input name="longitude" required type="number" step="any" min="94.5" max="141.5" value="{{ old('longitude', data_get($manualSubmission ?? [], 'location.longitude')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium sm:col-span-2">Kabupaten/kota
                <select name="district_code" required class="mt-1 w-full rounded-lg border bg-white px-3 py-2">
                    <option value="">Pilih wilayah</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district['code'] }}" @selected(old('district_code', data_get($manualSubmission ?? [], 'administrative_area.district_code')) === $district['code'])>{{ $district['name'] }} — {{ $district['province'] }}</option>
                    @endforeach
                </select>
                <span class="mt-1 block text-xs font-normal text-gray-500">Koordinat akan dicocokkan dengan batas administrasi. Kode wilayah menjadi identitas utama.</span>
            </label>
            <div class="sm:col-span-2 border-t pt-4">
                <h2 class="font-semibold">Sumber atau bukti lokasi</h2>
                <p class="mt-1 text-xs text-gray-600">Cantumkan dokumen atau tautan yang dapat diperiksa reviewer.</p>
            </div>
            <label class="text-sm font-medium sm:col-span-2">Nama sumber<input name="source_name" required maxlength="255" value="{{ old('source_name', data_get($manualSubmission ?? [], 'evidence.source_name')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium">URL sumber<input name="source_url" type="url" maxlength="2048" value="{{ old('source_url', data_get($manualSubmission ?? [], 'evidence.source_url')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium">Nama dokumen<input name="source_document" maxlength="255" value="{{ old('source_document', data_get($manualSubmission ?? [], 'evidence.source_document')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium">Halaman dokumen<input name="source_page" maxlength="50" value="{{ old('source_page', data_get($manualSubmission ?? [], 'evidence.source_page')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <div class="sm:col-span-2 border-t pt-4"><h2 class="font-semibold">Informasi pendukung</h2></div>
            <label class="text-sm font-medium">Kapasitas<input name="capacity" type="number" min="0" max="4294967295" value="{{ old('capacity', data_get($manualSubmission ?? [], 'capacity')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium">Nama kontak<input name="contact_person" maxlength="255" value="{{ old('contact_person', data_get($manualSubmission ?? [], 'contact.person')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium">Telepon kontak<input name="contact_phone" maxlength="20" value="{{ old('contact_phone', data_get($manualSubmission ?? [], 'contact.phone')) }}" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            <label class="text-sm font-medium sm:col-span-2">Fasilitas<textarea name="facilities" maxlength="5000" rows="2" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('facilities', data_get($manualSubmission ?? [], 'facilities')) }}</textarea></label>
            <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 border-t pt-4">
                <p class="max-w-2xl text-xs text-gray-600">Status verifikasi dan status operasional ditetapkan melalui proses review; form ini tidak dapat mengaktifkan lokasi.</p>
                <button class="rounded-lg bg-[#c9002c] px-5 py-2.5 text-sm font-medium text-white">{{ isset($revisionCandidate) ? 'Kirim versi revisi' : 'Kirim untuk review' }}</button>
            </div>
        </form>
    </main>
</div>
</body>
</html>
