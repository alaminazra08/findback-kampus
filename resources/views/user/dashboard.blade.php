@extends('user.layouts.campus')
@section('title', 'Beranda')
@section('content')
<link rel="stylesheet" href="{{ asset('css/user/dashboard-catalog-pagination.css') }}?v=3">

    <div class="fb-home-v4">
        <section class="cu-hero">
            <div class="cu-hero-copy"><span class="cu-kicker">SALING PEDULI, SALING TEMUKAN</span>
                <p class="cu-greeting">Selamat datang kembali,</p>
                <h1>{{ auth()->user()->name }}<span>.</span></h1>
                {{-- Deskripsi dinamis dari Admin > Pengaturan Sistem --}}
                <p class="fb-wrap-anywhere">{{ trim((string) ($fbBrand['site_description'] ?? '')) ?: 'Bersama FindBack Kampus, temukan kembali barangmu dan bantu barang orang lain kembali ke pemiliknya.' }}</p>
                <form id="dashboard-search" class="cu-hero-search" action="{{ route('dashboard') }}" method="GET"><label class="cu-sr"
                        for="hero-search">Cari barang atau lokasi</label>@include('user.components.icon', ['icon' => 'search'])<input id="hero-search"
                        name="search"  maxlength="100" value="{{ $search }}" placeholder="Cari barang atau lokasi..."><button
                        aria-label="Cari barang">@include('user.components.icon', ['icon' => 'search'])</button></form>
            </div>
            <div class="cu-hero-caption"><div class="fb-campus-caption">Kampus yang peduli.<br>Barang kembali, cerita berlanjut.</div></div>
        </section>
        <div class="cu-stats">
            @foreach ([['Laporan hilang saya', $lostReports, 'red', 'box', route('user.reports.index', ['type' => 'lost'])], ['Laporan ditemukan saya', $foundReports, 'green', 'box', route('user.reports.index', ['type' => 'found'])], ['Menunggu verifikasi', $pendingReports, 'plain pending', 'clock', route('user.reports.index', ['status' => 'pending'])], ['Klaim dikembalikan', $returnedClaims, 'plain returned', 'check', route('user.claims.index', ['status' => 'returned'])]] as [$label, $count, $tone, $icon, $url])
                <a class="cu-stat {{ $tone }}" href="{{ $url }}"><span
                        class="cu-stat-icon">@include('user.components.icon', ['icon' => $icon])</span><span><strong>{{ $count }}</strong><small>{{ $label }}</small></span><span class="fb-stat-chevron" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></span></a>
            @endforeach
        </div>
        <div class="cu-quick"><a href="{{ route('user.reports.lost.create') }}"><span
                    class="cu-round red">@include('user.components.icon', ['icon' => 'search'])</span>
                <div><strong>Kehilangan sesuatu?</strong>
                    <p>Buat laporan agar lebih mudah ditemukan.</p>
                </div><span class="fb-quick-chevron" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></span>
            </a><a href="{{ route('user.reports.found.create') }}"><span
                    class="cu-round green">@include('user.components.icon', ['icon' => 'box'])</span>
                <div><strong>Menemukan barang?</strong>
                    <p>Bantu kembalikan kepada pemiliknya.</p>
                </div><span class="fb-quick-chevron" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></span>
            </a></div>
        <section id="barang-terbaru" aria-label="Daftar laporan" data-search-results>
            <div class="cu-section-title">
                <div><h2>{{ $search !== '' ? 'Hasil pencarian' : 'Barang terbaru' }}</h2><p role="status">{{ $search !== '' ? $latestItems->total().' laporan ditemukan untuk “'.$search.'”' : 'Laporan terverifikasi di sekitar kampus.' }}</p></div>
                @if($search !== '')
                    <a data-search-reset href="{{ route('dashboard') }}#barang-terbaru">Atur ulang ↻</a>
                @else
                    <a href="{{ route('user.items.index') }}">Lihat semua →</a>
                @endif
            </div>
            <div class="cu-cards fb-sync-grid">
                @forelse($latestItems as $item)
                    @include('user.components.card', ['dashboardCompact' => true, 'detailUrl' => route('user.items.show', ['item' => $item, 'from' => 'dashboard'] + ($search !== '' ? ['search' => $search, 'page' => $latestItems->currentPage()] : []))])
                @empty
                    <div class="cu-empty"><h3>{{ $search !== '' ? 'Barang tidak ditemukan' : 'Belum ada barang terverifikasi' }}</h3><p>{{ $search !== '' ? 'Coba kata kunci lain atau atur ulang pencarian.' : 'Barang akan tampil setelah laporan disetujui admin.' }}</p></div>
                @endforelse
            </div>
            @if($search !== '')
                @include('user.components.search-pagination', ['items' => $latestItems])
            @endif
        </section>

        

{{-- Aktivitas terbaru pengguna --}}
<section class="cu-bottom fb-recent-section">
    <div class="cu-panel fb-recent-panel">

        <div class="fb-recent-header">
            <div>
                <h2>Aktivitas terakhirmu</h2>
                <p>Pantau perkembangan laporan terbarumu.</p>
            </div>

            <a href="{{ route('user.reports.index') }}"
               class="fb-recent-history">
                Lihat riwayat
                <span aria-hidden="true">→</span>
            </a>
        </div>

        <div class="fb-recent-list">
            @forelse ($recentReports->take(4) as $report)
                @php
                    $isLost = $report->type === 'lost';
                @endphp

                <a href="{{ route('user.reports.show', $report->id) }}"
                   class="fb-recent-item">

                    <span class="fb-recent-icon {{ $isLost ? 'lost' : 'found' }}">
                        @include('user.components.icon', [
                            'icon' => $isLost ? 'search' : 'box'
                        ])
                    </span>

                    <span class="fb-recent-info">
                        <strong>{{ $report->title }}</strong>

                        <span class="fb-recent-meta">
                            <span class="fb-recent-type">{{ $isLost ? 'Barang hilang' : 'Barang ditemukan' }}</span>
                            <span class="fb-recent-mobile-date">{{ \Carbon\Carbon::parse($report->created_at)->locale('id')->translatedFormat('j M Y') }}</span>
                            <span class="fb-recent-location" title="{{ $report->location ?: 'Lokasi tidak tersedia' }}">
                                @include('user.components.icon', ['icon' => 'pin'])
                                <span>{{ $report->location ?: 'Lokasi tidak tersedia' }}</span>
                            </span>
                        </span>
                    </span>
                    <span class="fb-recent-date">
                        {{ \Carbon\Carbon::parse($report->created_at)->locale('id')->translatedFormat('j M Y') }}
                    </span>

                    <span class="fb-recent-status">
                        @include('user.components.status', [
                            'status' => $report->status, 'reportType' => $report->type
                        ])
                    </span>

                    <span class="fb-recent-arrow" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></span>
                </a>
            @empty
                <div class="fb-recent-empty">
                    <strong>Belum ada aktivitas</strong>
                    <p>Laporan terbarumu akan tampil di sini.</p>
                </div>
            @endforelse
        </div>
    </div>
</section>

    </div>
<link rel="stylesheet" href="{{ asset('css/user/item-search-sync.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/user/dashboard-compact-responsive.css') }}?v=20261128-3">
<script src="{{ asset('js/user/item-search-sync.js') }}?v=1" defer></script>
@endsection
