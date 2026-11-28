    @if($items->hasPages())
        <div class="fb-catalog-pagination">
            <p>Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} barang</p>
            <nav aria-label="Halaman barang">
                @if($items->onFirstPage())<span class="fb-page-disabled" aria-disabled="true">‹</span>@else<a href="{{ $items->previousPageUrl() }}" aria-label="Sebelumnya">‹</a>@endif
                @php($pageNumbers = collect([1, $items->lastPage(), $items->currentPage()-1, $items->currentPage(), $items->currentPage()+1])->filter(fn($n) => $n >= 1 && $n <= $items->lastPage())->unique()->sort()->values())
                @foreach($pageNumbers as $number)
                    @if(!$loop->first && $number - $pageNumbers[$loop->index-1] > 1)<span class="fb-page-gap">…</span>@endif
                    <a href="{{ $items->url($number) }}" aria-label="Halaman {{ $number }}" @if($number === $items->currentPage()) aria-current="page" @endif>{{ $number }}</a>
                @endforeach
                @if($items->hasMorePages())<a href="{{ $items->nextPageUrl() }}" aria-label="Berikutnya">›</a>@else<span class="fb-page-disabled" aria-disabled="true">›</span>@endif
            </nav>
        </div>
    @endif
