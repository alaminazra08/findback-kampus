@extends('user.layouts.campus')
@section('title', 'Semua Barang')
@section('content')
<link rel="stylesheet" href="{{ asset('css/user/dashboard-catalog-pagination.css') }}?v=5">
<link rel="stylesheet" href="{{ asset('css/user/browse-refined.css') }}?v=8">
<section class="fb-browse fb-browse-refined">
    <a class="fb-browse-back" href="{{ route('dashboard') }}#barang-terbaru">← Kembali ke Beranda</a>
    <h1>Semua barang</h1>
    <p>Temukan barang hilang dan ditemukan di sekitar kampus.</p>
    <form id="catalog-form" class="fb-browse-form" method="GET" action="{{ route('user.items.index') }}">
        <input type="hidden" name="per_page" value="{{ $items->perPage() }}">
        <input type="hidden" name="sort" value="new">
        <label class="fb-search-field"><span class="fb-visually-hidden">Cari barang</span><span class="fb-search-wrap"><span class="fb-search-icon" aria-hidden="true">@include('user.components.icon', ['icon' => 'search'])</span><input id="catalog-search" name="search" maxlength="100" value="{{ $filters['search'] }}" placeholder="Cari barang, lokasi, atau kata kunci..."></span></label>
        <div class="fb-browse-toolbar">
            <div class="fb-browse-types" role="group" aria-label="Jenis barang">
                @foreach(['' => 'Semua', 'lost' => 'Hilang', 'found' => 'Ditemukan'] as $value => $label)
                    <label><input type="radio" name="type" value="{{ $value }}" @checked(($filters['type'] ?? '') === $value)><span>{{ $label }}</span></label>
                @endforeach
            </div>
            <span class="fb-toolbar-count">{{ $items->total() }} barang terverifikasi</span>
        </div>
        <div class="fb-inline-filter">
            <div class="fb-browse-extra">
                
                <label>Lokasi<input name="location" maxlength="100" value="{{ $filters['location'] }}" placeholder="Gedung / ruangan"></label><label>Tanggal kejadian<input type="date" name="date" max="{{ today()->toDateString() }}" value="{{ $filters['date'] ?? '' }}"></label></div>
            <div class="fb-browse-actions"><a data-search-reset class="fb-inline-reset" href="{{ route('user.items.index', ['per_page' => $items->perPage()]) }}"><span aria-hidden="true">↻</span> Atur ulang</a><button type="submit" class="fb-apply-filter"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 7h16M7 12h10M10 17h4"/></svg><span>Terapkan</span></button></div>
        </div>
    </form>
    <div data-search-results>
    <div id="daftar-barang" class="fb-browse-count fb-result-count" role="status">{{ $items->total() }} barang terverifikasi</div>
    <div class="cu-cards fb-sync-grid">
        @forelse($items as $item)
            <div class="fb-browse-item" id="barang-{{ $item->id }}">@include('user.components.card', ['dashboardCompact' => true, 'detailUrl' => route('user.items.show', ['item' => $item, 'from' => 'catalog'] + array_filter($filters + ['sort' => 'new', 'page' => $items->currentPage(), 'per_page' => $items->perPage()], fn ($value) => $value !== null && $value !== ''))])</div>
        @empty
            <div class="cu-empty"><h2>Barang tidak ditemukan</h2><p>Coba kata kunci lain atau atur ulang filter.</p><a data-search-reset href="{{ route('user.items.index') }}">Lihat semua barang</a></div>
        @endforelse
    </div>
    @include('user.components.search-pagination', ['items' => $items])
    </div>
</section>
<link rel="stylesheet" href="{{ asset('css/user/item-search-sync.css') }}?v=2">
<script src="{{ asset('js/user/item-search-sync.js') }}?v=1" defer></script>
@endsection
