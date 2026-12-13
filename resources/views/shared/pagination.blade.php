@php
    $wrapperClass = trim((string) ($wrapperClass ?? ''));
    $navClass = trim((string) ($navClass ?? ''));
    $itemLabel = trim((string) ($itemLabel ?? 'hasil'));
    $isLengthAware = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $lastPage = $isLengthAware ? $paginator->lastPage() : null;
    $currentPage = $isLengthAware ? $paginator->currentPage() : null;
    // Tampilkan semua nomor untuk jumlah halaman yang pendek. Ellipsis baru
    // digunakan ketika jumlah halaman memang sudah banyak.
    $visiblePages = $isLengthAware
        ? ($lastPage <= 5
            ? collect(range(1, max(1, $lastPage)))
            : collect([1, $currentPage - 1, $currentPage, $currentPage + 1, $lastPage])
                ->filter(fn ($page) => $page >= 1 && $page <= $lastPage)
                ->unique()
                ->sort()
                ->values())
        : collect();
@endphp

@if ($paginator->hasPages() || ($isLengthAware && $paginator->total() > 0))
    <div class="fb-pagination {{ $wrapperClass }}" data-fb-pagination>
        @if ($isLengthAware)
            <p class="fb-pagination__summary">
                Menampilkan
                <strong>{{ number_format($paginator->firstItem() ?? 0, 0, ',', '.') }}–{{ number_format($paginator->lastItem() ?? 0, 0, ',', '.') }}</strong>
                dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong>
                {{ $itemLabel }}
            </p>
        @endif

        @if ($paginator->hasPages())
        <nav class="fb-pagination__nav {{ $navClass }}" aria-label="Navigasi halaman {{ $itemLabel }}">
            @if ($paginator->onFirstPage())
                <span class="fb-pagination__control is-disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    <span class="fb-pagination__control-label">Sebelumnya</span>
                </span>
            @else
                <a class="fb-pagination__control" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    <span class="fb-pagination__control-label">Sebelumnya</span>
                </a>
            @endif

            @if ($isLengthAware)
                @php($previousNumber = null)
                @foreach ($visiblePages as $pageNumber)
                    @if ($previousNumber !== null && $pageNumber - $previousNumber > 1)
                        <span class="fb-pagination__ellipsis" aria-hidden="true">…</span>
                    @endif

                    @if ($pageNumber === $paginator->currentPage())
                        <span class="fb-pagination__number is-active" aria-current="page">{{ $pageNumber }}</span>
                    @else
                        <a class="fb-pagination__number" href="{{ $paginator->url($pageNumber) }}" aria-label="Halaman {{ $pageNumber }}">{{ $pageNumber }}</a>
                    @endif

                    @php($previousNumber = $pageNumber)
                @endforeach
            @endif

            @if ($paginator->hasMorePages())
                <a class="fb-pagination__control" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                    <span class="fb-pagination__control-label">Berikutnya</span>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </a>
            @else
                <span class="fb-pagination__control is-disabled" aria-disabled="true" aria-label="Halaman berikutnya">
                    <span class="fb-pagination__control-label">Berikutnya</span>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </span>
            @endif
        </nav>
        @endif
    </div>
@endif
