@props(['rows' => 3, 'avatar' => true])
<div class="w-full space-y-3" role="status" aria-label="Memuat konten">
    <span class="sr-only">Memuat konten</span>
    @for ($i = 0; $i < $rows; $i++)
        <div class="flex items-center gap-3">
            @if ($avatar)
                <span class="sigap-skeleton h-10 w-10 shrink-0 rounded-lg"></span>
            @endif
            <span class="flex min-w-0 flex-1 flex-col gap-2">
                <span class="sigap-skeleton block h-3 w-3/4"></span>
                <span class="sigap-skeleton block h-3 w-1/2"></span>
            </span>
        </div>
    @endfor
</div>
