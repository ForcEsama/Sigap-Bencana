<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usulkan perubahan tempat evakuasi - SIGAP BENCANA</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>.nav-item{display:flex;align-items:center;gap:14px;border-radius:8px;padding:10px 12px;color:#191919}.nav-item.active{color:#c9002c;background:#ffb8bd}#sidebar{display:none}#sidebar.open{display:flex;position:fixed;inset:0 auto 0 0;z-index:50;width:min(270px,86vw);overflow-y:auto;box-shadow:10px 0 30px #0002}@media(min-width:1024px){#sidebar{display:flex;position:static;width:238px;box-shadow:none}}</style>
</head>
<body class="min-h-screen bg-[#fff3f4] font-['Poppins'] text-gray-900">
<div class="min-h-screen lg:flex">
    @include('components.information-sidebar', ['active' => 'evacuation-management'])
    <main wire:transition.navigate class="min-w-0 flex-1 px-4 py-6 sm:px-8">
        @include('components.operational-user-header')
        <button type="button" onclick="document.getElementById('sidebar').classList.toggle('open')" class="mb-4 inline-flex min-h-11 items-center rounded-lg border bg-white px-3 text-sm lg:hidden">Menu</button>
        <div class="mx-auto max-w-3xl rounded-xl bg-white p-5 shadow-sm sm:p-7">
            <a wire:navigate href="{{ route('operational.evacuation-posts.index') }}" class="inline-flex min-h-11 items-center text-sm text-rose-700 underline">Kembali</a>
            <h1 class="mt-3 text-2xl font-semibold">{{ isset($revisionCandidate) ? 'Kirim ulang proposal perubahan' : 'Usulkan perubahan tempat evakuasi' }}</h1>
            <p class="mt-1 text-sm text-gray-600">Perubahan disimpan sebagai proposal dan menunggu persetujuan reviewer berbeda. Lokasi dan metadata tidak berubah sebelum disetujui.</p>
            @if (isset($revisionCandidate))<p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900"><strong>Instruksi reviewer:</strong> {{ $revisionInstructions ?: 'Reviewer tidak menambahkan instruksi.' }} Baseline lokasi akan dibaca ulang saat pengiriman.</p>@endif
            <p class="mt-3 rounded-lg border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">Status operasional dan jumlah penghuni tidak dapat diubah dari formulir ini. Keduanya tetap mengikuti pengelolaan operasional.</p>
            @if (!$metadataTableAvailable) <p role="alert" class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">Form belum dapat disimpan sampai tabel pencatatan sumber dan wilayah tersedia. Data yang ada tidak diubah.</p> @endif
            @if ($errors->any()) <div role="alert" class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</div> @endif
            <form method="POST" action="{{ isset($revisionCandidate) ? route('operational.evacuation-candidates.proposal-resubmit', $revisionCandidate) : route('operational.evacuation-posts.proposal', $post) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf<input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">
                @php($inputClass = 'mt-1 w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-100')
                <label class="text-sm font-medium">Nama lokasi<input required name="name" maxlength="255" value="{{ old('name', $proposalDefaults['name'] ?? $post->name) }}" class="{{ $inputClass }}"></label>
                @if ($categoryColumnAvailable)<label class="text-sm font-medium">Kategori<input name="category" maxlength="100" placeholder="Contoh: Gedung, Lapangan" value="{{ old('category', $proposalDefaults['category'] ?? $post->category) }}" class="{{ $inputClass }}"></label>@endif
                <label class="text-sm font-medium sm:col-span-2">Kabupaten/kota
                    <select required name="district_code" class="{{ $inputClass }}">
                        <option value="">Pilih kabupaten/kota sesuai koordinat</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district['code'] }}" @selected(old('district_code', $proposalDefaults['district_code'] ?? $post->metadata?->district_code) === $district['code'])>{{ $district['name'] }} — {{ $district['province'] }}</option>
                        @endforeach
                    </select>
                    <span class="mt-1 block text-xs text-gray-500">Pilih wilayah administrasi yang sesuai dengan titik; kode dan label akan divalidasi dari katalog IRBI 2025.</span>
                </label>
                <label class="text-sm font-medium">Sumber data<input required name="source_name" maxlength="255" placeholder="Nama dokumen atau instansi sumber" value="{{ old('source_name', $proposalDefaults['source_name'] ?? $post->metadata?->source_name) }}" class="{{ $inputClass }}"></label>
                <label class="text-sm font-medium">Tautan sumber<input type="url" name="source_url" maxlength="2048" value="{{ old('source_url', $proposalDefaults['source_url'] ?? $post->metadata?->source_url) }}" class="{{ $inputClass }}"></label>
                <label class="text-sm font-medium">Dokumen sumber<input name="source_document" maxlength="255" value="{{ old('source_document', $proposalDefaults['source_document'] ?? $post->metadata?->source_document) }}" class="{{ $inputClass }}"><span class="mt-1 block text-xs text-gray-500">Wajib mengisi tautan atau dokumen.</span></label>
                <label class="text-sm font-medium">Halaman dokumen<input name="source_page" maxlength="50" value="{{ old('source_page', $proposalDefaults['source_page'] ?? $post->metadata?->source_page) }}" class="{{ $inputClass }}"></label>
                <label class="text-sm font-medium sm:col-span-2">Alamat<input required name="address" maxlength="2000" value="{{ old('address', $proposalDefaults['address'] ?? $post->address) }}" class="{{ $inputClass }}"></label>
                <label class="text-sm font-medium">Latitude<input required type="number" step="any" min="-11" max="6.5" name="latitude" value="{{ old('latitude', $proposalDefaults['latitude'] ?? $post->latitude) }}" class="{{ $inputClass }}"></label>
                <label class="text-sm font-medium">Longitude<input required type="number" step="any" min="94.5" max="141.5" name="longitude" value="{{ old('longitude', $proposalDefaults['longitude'] ?? $post->longitude) }}" class="{{ $inputClass }}"></label>
                <label class="text-sm font-medium sm:col-span-2">Deskripsi<textarea name="description" maxlength="5000" rows="3" class="{{ $inputClass }}">{{ old('description', $proposalDefaults['description'] ?? $post->description) }}</textarea></label>
                <label class="text-sm font-medium">Kapasitas<input type="number" min="0" name="capacity" value="{{ old('capacity', $proposalDefaults['capacity'] ?? $post->capacity) }}" class="{{ $inputClass }}"></label>
                <label class="text-sm font-medium sm:col-span-2">Fasilitas<textarea name="facilities" maxlength="5000" rows="2" class="{{ $inputClass }}">{{ old('facilities', $proposalDefaults['facilities'] ?? $post->facilities) }}</textarea></label>
                <label class="text-sm font-medium">Kontak pengelola<input name="contact_person" maxlength="255" value="{{ old('contact_person', $proposalDefaults['contact_person'] ?? $post->contact_person) }}" class="{{ $inputClass }}"></label>
                <label class="text-sm font-medium">Nomor kontak<input name="contact_phone" maxlength="20" value="{{ old('contact_phone', $proposalDefaults['contact_phone'] ?? $post->contact_phone) }}" class="{{ $inputClass }}"></label>
                <div class="sm:col-span-2"><button @disabled(!$metadataTableAvailable) class="rounded-lg bg-[#c9002c] px-5 py-2.5 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-50">Kirim proposal untuk ditinjau</button></div>
            </form>
        </div>
    </main>
</div>
</body>
</html>
