@extends('user.layouts.campus')
@section('title', 'Detail Barang')
@section('content')
    @php($catalog = request()->query('catalog'))
    @php($fromCatalog = in_array($catalog, ['lost','found'], true) && $catalog === $item->type)
    @php($fromDashboard = request()->query('from') === 'dashboard')
    @php($backUrl = $fromDashboard ? route('dashboard', array_filter(request()->only('search','page'), 'is_scalar')) . '#barang-terbaru' : route('user.items.index', array_filter(request()->only('search','type','location','date','page','sort','per_page'), 'is_scalar')) . '#barang-' . $item->id)
    @php($returnUrl = $fromCatalog ? route('user.reports.' . $catalog . '.create', array_filter(request()->only('search','sort','page'), 'is_scalar')) : $backUrl)
    @php($returnLabel = $fromCatalog ? 'Kembali ke Barang ' . ($catalog === 'lost' ? 'Hilang' : 'Ditemukan') : ($fromDashboard ? 'Kembali ke Beranda' : 'Kembali ke Semua Barang'))
    <div class="fb-public-detail {{ $item->type === 'found' ? 'is-found' : 'is-lost' }}">
        <a class="fb-public-back" href="{{ $returnUrl }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
            <span>{{ $returnLabel }}</span>
        </a>
        <header class="fb-public-heading">
            <div><h1>Detail Barang</h1><span class="cu-badge {{ $item->type === 'found' ? 'green' : 'red' }}">{{ $item->type === 'found' ? 'Ditemukan' : 'Hilang' }}</span></div>
            <p>Laporan {{ \App\Support\WorkflowStatus::code((int) $item->id) }} · {{ $item->event_date?->locale('id')->translatedFormat('j M Y') }}</p>
        </header>
        <section class="fb-public-card">
            <h2>Informasi Barang</h2>
            <div class="fb-public-grid">
                @if ($item->photo_path)
                    <a class="fb-public-photo" href="{{ asset('storage/' . $item->photo_path) }}" data-claim-preview="Foto Barang" aria-haspopup="dialog" aria-label="Perbesar foto barang" title="Perbesar foto barang">
                        <img src="{{ asset('storage/' . $item->photo_path) }}" alt="{{ $item->title }}">
                        <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5M7.5 10.5h6M10.5 7.5v6"/></svg></span>
                    </a>
                @else
                    <div class="fb-public-photo fb-public-placeholder" role="img" aria-label="Foto barang belum tersedia">@include('user.components.icon', ['icon' => 'box'])<p>Foto belum tersedia</p><small>Pelapor tidak melampirkan foto.</small></div>
                @endif
                <div class="fb-public-info">
                    <h3>{{ $item->title }}</h3>
                    <dl class="fb-public-facts">
                        <div><dt>@include('user.components.icon', ['icon' => 'pin']) Lokasi</dt><dd>{{ $item->location }}</dd></div>
                        <div><dt>@include('user.components.icon', ['icon' => 'clock']) Tanggal kejadian</dt><dd>{{ $item->event_date?->locale('id')->translatedFormat('j M Y') }}</dd></div>
                        <div><dt>@include('user.components.icon', ['icon' => 'check']) Status</dt><dd>Terverifikasi admin</dd></div>
                    </dl>
                    <h4>Deskripsi barang</h4>
                    <p class="fb-public-description">{{ $item->description ?: 'Tidak ada deskripsi tambahan.' }}</p>
                    @if ($item->type === 'found')
                        <p class="fb-public-note">Simpan ciri kepemilikan yang hanya kamu ketahui untuk proses verifikasi klaim.</p>
                        @if ((int) $item->user_id !== (int) auth()->id())
                            <a class="fb-public-claim" href="{{ route('user.claims.create', $item) }}">@include('user.components.icon', ['icon' => 'check']) Ajukan Klaim</a>
                        @endif
                    @endif
                </div>
            </div>
        </section>
        @include('user.components.activity-photo-preview')
    </div>
@endsection
