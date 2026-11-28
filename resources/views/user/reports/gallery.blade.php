@extends('user.layouts.campus')
@section('title', $kind === 'found' ? 'Barang Ditemukan' : 'Barang Hilang')
@section('content')
@php($label = $kind === 'found' ? 'Ditemukan' : 'Hilang')
<section class="fb-catalog fb-category-{{ $kind }}" data-catalog>
    <header class="fbc-banner">
        <div><small>LOST &amp; FOUND KAMPUS</small><h1>Barang {{ $label }} di Kampus</h1>
        <p>{{ $kind === 'found' ? 'Temukan kembali barangmu atau laporkan barang yang kamu temukan.' : 'Periksa daftar barang hilang sebelum membuat laporan baru.' }}</p>
        <a class="fbc-primary" href="{{ route('user.reports.' . $kind . '.form') }}">+ Laporkan Barang {{ $label }}</a></div>
        <svg class="fbc-art" viewBox="0 0 150 140" aria-hidden="true"><circle cx="75" cy="70" r="67" fill="var(--fbc-soft)"/><circle cx="75" cy="70" r="48" fill="var(--fbc-line)"/><g fill="var(--fbc-bg)" stroke="var(--fbc-main)" stroke-width="3"><rect x="25" y="35" width="78" height="75" rx="9"/><path d="M25 57H103M54 35V57H75V35"/><circle cx="104" cy="94" r="23"/><path d="m121 111 19 19" stroke-width="7" stroke-linecap="round"/>@if($kind === 'found')<path d="m94 94 7 7 13-15" fill="none"/>@else<path d="M98 87a7 7 0 1 1 9 7q-3 2-3 6m0 5v1" fill="none" stroke-linecap="round"/>@endif</g></svg>
    </header>
    <form class="fbc-filter" method="GET" action="{{ route('user.reports.' . $kind . '.create') }}">
        <label class="fbc-search">@include('user.components.icon', ['icon'=>'search'])<input name="search" aria-label="Cari nama barang atau lokasi" placeholder="Cari nama barang atau lokasi..." maxlength="100" value="{{ $search }}"></label>
        <select name="sort" aria-label="Urutan tanggal"><option value="newest" @selected($sort === 'newest')>Terbaru</option><option value="oldest" @selected($sort === 'oldest')>Terlama</option></select>
        <button class="fbc-primary" type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 4h18l-7 8v7l-4 2v-9Z"/></svg>Terapkan</button><a class="fbc-outline" href="{{ route('user.reports.' . $kind . '.create') }}">↻ Reset</a>
    </form>
    <div class="fbc-heading" id="catalog-results"><h2>Daftar Barang {{ $label }}</h2><span>{{ $items->total() }} barang</span></div>
    <div class="fbc-grid fbc-dashboard-grid">
        @forelse($items as $item)
        @include('user.components.card', ['dashboardCompact' => true, 'detailUrl' => route('user.items.show', ['item'=>$item, 'catalog'=>$kind, 'search'=>$search, 'sort'=>$sort, 'page'=>$items->currentPage()])])
        @empty <div class="fbc-empty">Belum ada barang yang sesuai. Coba ubah pencarian atau buat laporan baru.</div> @endforelse
    </div>
    @include('user.components.pages',['paginator'=>$items->fragment('catalog-results'),'itemLabel'=>'barang'])
</section>
<link rel="stylesheet" href="{{ asset('css/user/catalog-dashboard-cards.css') }}?v=20261128-1">
<script src="{{ asset('js/user/catalog-navigation.js') }}?v=2" defer></script>
@endsection
