<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $article['title'] }} - SIGAP BENCANA</title>
    <x-app-assets />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: Poppins, sans-serif; }
        .nav-item { display: flex; align-items: center; gap: 14px; border-radius: 8px; padding: 10px 12px; color: #191919; }
        .nav-item.active { color: #c9002c; background: #ffb8bd; }
        @media (max-width: 1023px) {
            #sidebar { display: none; }
            #sidebar.open { display: flex; position: fixed; inset: 0 auto 0 0; z-index: 50; width: min(270px, 86vw); overflow-y: auto; box-shadow: 10px 0 30px #0002; }
        }
    </style>
</head>
<body class="min-h-screen bg-blush text-[#181818]">
@php
    $publishedLabel = ! empty($article['published_at'])
        ? \Carbon\Carbon::parse($article['published_at'])->timezone(config('app.display_timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('d F Y')
        : 'Tanggal publikasi tidak dicantumkan';
    $articleKey = ($article['source_type'] ?? 'local').':'.($article['id'] ?? '');
    $shareUrl = url()->current();
    $whatsappHref = 'https://wa.me/?text='.rawurlencode(($article['title'] ?? 'Berita SIGAP BENCANA').' '.$shareUrl);
@endphp

<div class="min-h-screen lg:flex">
    @auth
        <aside id="sidebar" class="hidden w-[238px] shrink-0 flex-col bg-white px-5 py-6 lg:flex">
            <div class="mb-7 flex items-center justify-between px-2">
                <a data-navigate-ignore href="{{ route('home') }}"><img src="{{ asset('images/SigapBencanaLogo.png') }}" alt="SIGAP BENCANA" class="h-12 w-auto"></a>
                <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg hover:bg-rose-50 lg:hidden" onclick="toggleMenu()" aria-label="Tutup menu"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <nav class="flex flex-col gap-1 text-[15px]" aria-label="Navigasi utama">
                <a data-navigate-ignore class="nav-item" href="{{ route('home') }}"><i class="fa-solid fa-house w-5 text-center" aria-hidden="true"></i>Home</a>
                @include('components.operational-dashboard-link')
                <a wire:navigate class="nav-item" href="{{ route('disaster-alerts.index') }}"><i class="fa-solid fa-triangle-exclamation w-5 text-center" aria-hidden="true"></i>Peringatan Bencana</a>
                <a data-navigate-ignore class="nav-item" href="{{ route('risk-map.index') }}"><i class="fa-solid fa-map-location-dot w-5 text-center" aria-hidden="true"></i>Peta Risiko</a>
                <a wire:navigate class="nav-item" href="{{ route('reports.create') }}"><i class="fa-solid fa-file-circle-plus w-5 text-center" aria-hidden="true"></i>Lapor Kejadian</a>
                <a wire:navigate class="nav-item" href="{{ route('reports.index') }}"><i class="fa-solid fa-clock-rotate-left w-5 text-center" aria-hidden="true"></i>Riwayat Laporan Saya</a>
                <a data-navigate-ignore class="nav-item" href="{{ route('evacuation-posts.index') }}"><i class="fa-solid fa-tent w-5 text-center" aria-hidden="true"></i>Tempat Evakuasi</a>
                <a wire:navigate class="nav-item" href="{{ route('sos.create') }}"><i class="fa-regular fa-circle-dot w-5 text-center" aria-hidden="true"></i>SOS</a>
                <a wire:navigate class="nav-item active" href="{{ route('news-education.index') }}" aria-current="page"><i class="fa-solid fa-newspaper w-5 text-center" aria-hidden="true"></i>Berita &amp; Edukasi</a>
                <a wire:navigate class="nav-item" href="{{ route('emergency-contacts.index') }}"><i class="fa-solid fa-phone w-5 text-center" aria-hidden="true"></i>Kontak Darurat</a>
                <a wire:navigate class="nav-item" href="{{ route('about.index') }}"><i class="fa-solid fa-circle-exclamation w-5 text-center" aria-hidden="true"></i>Tentang</a>
                <a wire:navigate class="nav-item" href="{{ route('help.index') }}"><i class="fa-regular fa-circle-question w-5 text-center" aria-hidden="true"></i>Bantuan</a>
                <a wire:navigate class="nav-item" href="{{ route('profile.edit') }}"><i class="fa-regular fa-user w-5 text-center" aria-hidden="true"></i>Profil</a>
                <form action="{{ route('logout') }}" method="POST" class="mt-1">
                    @csrf
                    <button class="nav-item w-full text-left" type="submit"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center" aria-hidden="true"></i>Keluar</button>
                </form>
            </nav>
        </aside>
    @else
        <x-guest-sidebar active="news" />
    @endauth

    <main wire:transition.navigate class="min-w-0 flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
        <x-context-bar :title="'Detail Berita'" />

        <div class="w-full">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-ink/15 pb-4">
                <div class="flex items-center gap-3">
                    <button type="button" class="inline-flex h-11 w-11 shrink-0 items-center justify-center border border-ink/15 bg-white text-lg text-ink transition-colors hover:border-sigap hover:text-sigap lg:hidden" onclick="toggleMenu()" aria-label="Buka menu">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <a wire:navigate href="{{ route('news-education.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-sigap transition-colors hover:text-ink">
                        <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                        <span>Kembali ke Berita &amp; Edukasi</span>
                    </a>
                </div>
                <p class="hidden text-xs font-medium text-gray-600 sm:block">{{ $article['category'] }} · {{ $readingMinutes }} menit baca</p>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
                {{-- Main Article Column (75% on desktop) --}}
                <article class="min-w-0 border border-ink/15 bg-white lg:col-span-9">
                    <header class="px-5 py-6 sm:px-8 sm:py-8 lg:px-12 lg:py-10">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-medium">
                            <span class="inline-flex items-center gap-2.5 text-sigap">
                                <span class="block h-0.5 w-8 bg-sigap" aria-hidden="true"></span>
                                <span>{{ $article['category'] }}</span>
                            </span>
                            <span class="text-gray-400" aria-hidden="true">/</span>
                            <span class="text-gray-600">{{ $readingMinutes }} menit baca</span>
                        </div>

                        <h1 class="mt-4 max-w-4xl break-words text-2xl font-semibold leading-[1.15] tracking-tight text-ink sm:text-4xl lg:text-[42px]">{{ $article['title'] }}</h1>

                        <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gray-600">
                            <span class="font-medium text-ink">{{ $article['source'] }}</span>
                            <span aria-hidden="true">·</span>
                            <span>{{ $publishedLabel }}</span>
                        </div>
                    </header>

                    @if (! empty($article['image_url']))
                        <figure class="border-y border-ink/15 bg-blush">
                            <div class="aspect-[16/9] max-h-[540px] w-full overflow-hidden">
                                <img src="{{ $article['image_url'] }}"
                                     alt="{{ $article['title'] }}"
                                     width="1200"
                                     height="675"
                                     fetchpriority="high"
                                     decoding="async"
                                     class="h-full w-full object-cover object-center"
                                     onerror="this.closest('figure').style.display='none'">
                            </div>
                            <figcaption class="flex flex-wrap items-center justify-between gap-2 border-t border-ink/15 bg-white px-5 py-3 text-xs text-gray-600 sm:px-8 lg:px-12">
                                <span class="font-medium text-ink">Foto dari {{ $article['source'] }}</span>
                                @if (! empty($article['image_attribution']))
                                    <span>{{ $article['image_attribution'] }}</span>
                                @endif
                            </figcaption>
                        </figure>
                    @endif

                    <div class="px-5 py-7 sm:px-8 sm:py-9 lg:px-12 lg:py-11">
                        @if (! empty($article['summary']))
                            <p class="max-w-[68ch] text-base font-medium leading-relaxed text-ink sm:text-lg">{{ $article['summary'] }}</p>
                        @endif

                        @if (! empty($article['content']))
                            @if (($article['source_type'] ?? null) === 'local')
                                <div class="mt-6 max-w-[68ch] whitespace-pre-wrap text-[15px] leading-8 text-gray-700 sm:text-base">{{ $article['content'] }}</div>
                            @else
                                <div class="mt-6 max-w-[68ch] space-y-5 whitespace-pre-line break-words text-[15px] leading-8 text-gray-700 sm:text-base">{!! $article['content'] !!}</div>
                            @endif
                        @endif

                        <section class="mt-10 border-t border-ink/15 pt-7" aria-labelledby="official-source-heading">
                            <div class="border border-ink/15 bg-blush p-5 sm:p-6">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center bg-sigap text-white" aria-hidden="true">
                                        <i class="fa-solid fa-shield-heart text-sm"></i>
                                    </span>
                                    <h2 id="official-source-heading" class="text-sm font-semibold text-ink">Sumber resmi</h2>
                                </div>
                                <p class="mt-3 max-w-[68ch] text-sm leading-6 text-gray-700">
                                    @if (! empty($article['content']))
                                        Isi artikel ini diambil dari sumber resmi di atas. Periksa situs sumber untuk versi terbaru dan informasi gambar.
                                    @else
                                        Ringkasan ini bukan pengganti informasi lengkap pada situs sumber.
                                    @endif
                                </p>
                                @if (! empty($article['source_url']))
                                    <a href="{{ $article['source_url'] }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex min-h-11 items-center gap-2 bg-sigap px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-red-800 active:bg-red-900">
                                        <span>Baca di situs {{ $article['source'] }}</span>
                                        <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
                                    </a>
                                @else
                                    <p class="mt-4 text-sm text-gray-600">Konten dikelola oleh {{ $article['source'] }}.</p>
                                @endif
                            </div>
                        </section>
                    </div>
                </article>

                {{-- Contextual Sidebar (25% on desktop) --}}
                <aside class="min-w-0 space-y-6 lg:sticky lg:top-24 lg:col-span-3" aria-label="Informasi artikel dan berita terkait">
                    {{-- 01: Article Metadata & Reading Time --}}
                    <section class="border border-ink/15 bg-white p-5" aria-labelledby="meta-heading">
                        <div class="flex items-center gap-2.5 border-b border-ink/15 pb-3 text-xs font-medium">
                            <span class="tabular-nums text-sigap" aria-hidden="true">01</span>
                            <h2 id="meta-heading" class="font-semibold text-ink">Informasi Artikel</h2>
                        </div>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex items-baseline justify-between gap-3 border-b border-ink/10 pb-2.5">
                                <dt class="text-xs text-gray-500">Waktu baca</dt>
                                <dd class="font-medium text-ink">{{ $readingMinutes }} menit</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3 border-b border-ink/10 pb-2.5">
                                <dt class="text-xs text-gray-500">Kategori</dt>
                                <dd class="text-right font-medium text-ink">{{ $article['category'] }}</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3 border-b border-ink/10 pb-2.5">
                                <dt class="text-xs text-gray-500">Sumber</dt>
                                <dd class="text-right font-medium text-ink">{{ $article['source'] }}</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3">
                                <dt class="text-xs text-gray-500">Publikasi</dt>
                                <dd class="text-right font-medium text-ink">{{ $publishedLabel }}</dd>
                            </div>
                        </dl>
                    </section>

                    {{-- 02: Bookmark & Share --}}
                    <section class="border border-ink/15 bg-white p-5" aria-labelledby="share-heading">
                        <div class="flex items-center gap-2.5 border-b border-ink/15 pb-3 text-xs font-medium">
                            <span class="tabular-nums text-sigap" aria-hidden="true">02</span>
                            <h2 id="share-heading" class="font-semibold text-ink">Simpan &amp; Bagikan</h2>
                        </div>

                        <div class="mt-4 flex flex-col gap-2.5">
                            <button id="article-bookmark-btn"
                                    type="button"
                                    data-article-key="{{ $articleKey }}"
                                    aria-pressed="false"
                                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 border border-ink/15 bg-white px-4 text-sm font-medium text-ink transition-colors hover:border-sigap hover:text-sigap">
                                <i id="article-bookmark-icon" class="fa-regular fa-bookmark text-xs" aria-hidden="true"></i>
                                <span id="article-bookmark-label">Simpan artikel</span>
                            </button>

                            <div class="grid grid-cols-2 gap-2">
                                <button id="article-copy-link"
                                        type="button"
                                        class="inline-flex min-h-11 items-center justify-center gap-2 border border-ink/15 bg-white px-3 text-xs font-medium text-ink transition-colors hover:border-sigap hover:text-sigap">
                                    <i class="fa-solid fa-link text-xs" aria-hidden="true"></i>
                                    <span>Salin tautan</span>
                                </button>
                                <a href="{{ $whatsappHref }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex min-h-11 items-center justify-center gap-2 border border-ink/15 bg-white px-3 text-xs font-medium text-ink transition-colors hover:border-sigap hover:text-sigap">
                                    <i class="fa-brands fa-whatsapp text-sm" aria-hidden="true"></i>
                                    <span>WhatsApp</span>
                                </a>
                            </div>

                            <button id="article-native-share"
                                    type="button"
                                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 bg-blush px-4 text-xs font-medium text-sigap transition-colors hover:bg-sigap hover:text-white">
                                <i class="fa-solid fa-share-nodes text-xs" aria-hidden="true"></i>
                                <span>Bagikan artikel</span>
                            </button>

                            <p id="article-action-status" class="min-h-4 text-xs text-gray-600" role="status" aria-live="polite"></p>
                        </div>
                    </section>

                    {{-- 03: Related News --}}
                    <section class="border border-ink/15 bg-white p-5" aria-labelledby="related-heading">
                        <div class="flex items-center justify-between gap-2 border-b border-ink/15 pb-3 text-xs font-medium">
                            <span class="inline-flex items-center gap-2.5">
                                <span class="tabular-nums text-sigap" aria-hidden="true">03</span>
                                <h2 id="related-heading" class="font-semibold text-ink">Berita Terkait</h2>
                            </span>
                            <a wire:navigate href="{{ route('news-education.index') }}" class="text-sigap hover:underline">Semua</a>
                        </div>

                        @if (! empty($relatedArticles))
                            <div class="mt-3 divide-y divide-ink/10">
                                @foreach ($relatedArticles as $related)
                                    <a wire:navigate href="{{ route('news-education.show', [$related['source_type'], $related['id']]) }}" class="group flex gap-3 py-3.5 first:pt-1 last:pb-0">
                                        @if (! empty($related['image_url']))
                                            <div class="h-16 w-16 shrink-0 overflow-hidden bg-blush">
                                                <img src="{{ $related['image_url'] }}" alt="{{ $related['title'] }}" width="128" height="128" loading="lazy" decoding="async" class="h-full w-full object-cover object-center">
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[11px] font-medium text-sigap">{{ $related['category'] }}</p>
                                            <h3 class="mt-0.5 line-clamp-2 text-xs font-semibold leading-snug text-ink transition-colors group-hover:text-sigap">{{ $related['title'] }}</h3>
                                            @if (! empty($related['published_at']))
                                                <p class="mt-1 text-[11px] text-gray-500">{{ \Carbon\Carbon::parse($related['published_at'])->timezone(config('app.display_timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('d M Y') }}</p>
                                            @endif
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-4 text-xs leading-relaxed text-gray-600">Belum ada berita terkait lainnya saat ini.</p>
                        @endif
                    </section>
                </aside>
            </div>
        </div>
    </main>
</div>

<script>
    function toggleMenu() {
        document.getElementById('sidebar')?.classList.toggle('open');
    }

    (() => {
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.getElementById('sidebar')?.classList.remove('open');
            }
        });

        const BOOKMARK_KEY = 'sigap.saved_articles';
        const bookmarkBtn = document.getElementById('article-bookmark-btn');
        const bookmarkIcon = document.getElementById('article-bookmark-icon');
        const bookmarkLabel = document.getElementById('article-bookmark-label');
        const copyBtn = document.getElementById('article-copy-link');
        const shareBtn = document.getElementById('article-native-share');
        const actionStatus = document.getElementById('article-action-status');

        const setStatus = (message) => {
            if (!actionStatus) return;
            actionStatus.textContent = message;
        };

        const readBookmarks = () => {
            try {
                const raw = localStorage.getItem(BOOKMARK_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch (error) {
                return [];
            }
        };

        const syncBookmarkUi = (saved) => {
            if (!bookmarkBtn || !bookmarkIcon || !bookmarkLabel) return;
            bookmarkBtn.setAttribute('aria-pressed', String(saved));
            bookmarkBtn.classList.toggle('bg-sigap', saved);
            bookmarkBtn.classList.toggle('border-sigap', saved);
            bookmarkBtn.classList.toggle('text-white', saved);
            bookmarkBtn.classList.toggle('bg-white', !saved);
            bookmarkBtn.classList.toggle('text-ink', !saved);
            bookmarkIcon.className = saved ? 'fa-solid fa-bookmark text-xs' : 'fa-regular fa-bookmark text-xs';
            bookmarkLabel.textContent = saved ? 'Tersimpan' : 'Simpan artikel';
        };

        if (bookmarkBtn) {
            const key = bookmarkBtn.dataset.articleKey || '';
            syncBookmarkUi(readBookmarks().includes(key));

            bookmarkBtn.addEventListener('click', () => {
                const list = new Set(readBookmarks());
                let saved = false;
                if (list.has(key)) {
                    list.delete(key);
                    setStatus('Artikel dihapus dari daftar tersimpan.');
                } else {
                    list.add(key);
                    saved = true;
                    setStatus('Artikel disimpan di browser ini.');
                }
                try {
                    localStorage.setItem(BOOKMARK_KEY, JSON.stringify([...list]));
                } catch (error) {
                    setStatus('Penyimpanan browser tidak tersedia.');
                }
                syncBookmarkUi(saved);
            });
        }

        const copyCurrentUrl = async () => {
            const url = window.location.href;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(url);
                } else {
                    const input = document.createElement('input');
                    input.value = url;
                    document.body.appendChild(input);
                    input.select();
                    document.execCommand('copy');
                    input.remove();
                }
                setStatus('Tautan artikel berhasil disalin.');
            } catch (error) {
                setStatus('Gagal menyalin tautan. Salin langsung dari bilah alamat.');
            }
        };

        copyBtn?.addEventListener('click', copyCurrentUrl);

        shareBtn?.addEventListener('click', async () => {
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: document.title,
                        url: window.location.href,
                    });
                    return;
                } catch (error) {
                    if (error && error.name === 'AbortError') return;
                }
            }
            await copyCurrentUrl();
        });
    })();
</script>
</body>
</html>
