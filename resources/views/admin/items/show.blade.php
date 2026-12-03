@extends('admin.layouts.items')
@section('title', 'Detail Barang')
@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/admin/claim-proof-modal.css') }}?v=17">
    <link rel="stylesheet" href="{{ asset('css/admin/verification-detail-card.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/detail-back.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/report-history-timeline.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/item-detail-history.css') }}?v=9">
    <link rel="stylesheet" href="{{ asset('css/user/report-resolution.css') }}?v=1">
@endsection

@section('content')
    <div class="fb-items-heading fb-detail-return-heading">
        <a class="fb-detail-return" data-fb-detail-back href="{{ route('admin.items.index') }}"><span aria-hidden="true">←</span> Kembali ke daftar</a>
        <div>
            <p class="fb-eyebrow">ADMINISTRASI · DETAIL BARANG</p>
            <h1>Detail <span>Barang</span></h1>
            <p>Informasi lengkap laporan barang yang tersimpan dalam sistem.</p>
        </div>
    </div>
    <div class="fb-admin-item-journey-grid">
        <section class="fb-items-panel fb-items-detail fb-item-single-card fb-admin-item-information" aria-labelledby="fb-detail-title">
        <div class="fb-items-panel-head">
            <div>
                <h2 id="fb-detail-title">{{ $item->title }}</h2>
                <p>{{ \App\Support\WorkflowStatus::code($item->id) }} ·
                    {{ $item->type === 'lost' ? 'Barang Hilang' : 'Barang Ditemukan' }}</p>
            </div>
            <span class="fb-items-badge status-{{ $item->status }}">{{ \App\Support\WorkflowStatus::report($item->status) }}</span>
        </div>
        <div class="fb-v-card-body has-photo">
            @if ($item->photo_path)
                @include('admin.partials.report-main-photo', ['reportPhotoUrl' => '/storage/' . ltrim($item->photo_path, '/')])
            @else
                <div class="fb-v-main-photo fb-v-photo-placeholder" role="img" aria-label="Foto barang belum tersedia"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h3l2-2h4l2 2h3a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="12" r="3"/></svg><strong>Foto belum tersedia</strong><small>Pelapor tidak melampirkan foto.</small></div>
            @endif
            <div class="fb-v-card-facts">
                <dl class="fb-item-card-facts">
                    <div>
                        <dt>Pelapor</dt>
                        <dd>{{ $item->reporter?->name ?: 'Akun tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt>Email pelapor</dt>
                        <dd>{{ $item->reporter?->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Lokasi</dt>
                        <dd>{{ $item->location ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Laporan dibuat</dt>
                        <dd>{{ $item->created_at ? $item->created_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i') . ' WIB' : '—' }}</dd>
                    </div>
                </dl>
                <div class="fb-v-description">
                    <h3>Deskripsi Barang</h3>
                    <p>{{ $item->description ?: 'Belum ada deskripsi barang.' }}</p>
                </div>
            </div>
        </div>
        </section>

        @if ($item->type === 'lost' && $item->status === 'returned' && $item->resolution_photo_path)
            <section class="fb-items-panel fb-admin-resolution-panel" aria-labelledby="fb-resolution-admin-title">
                <div class="fb-items-panel-head">
                    <div><h2 id="fb-resolution-admin-title">Bukti Barang Telah Diterima</h2><p>Konfirmasi selesai dari pemilik laporan, tanpa pemeriksaan admin.</p></div>
                    <span class="fb-items-badge status-returned">Selesai</span>
                </div>
                <div class="fb-admin-resolution-content">
                    <a href="{{ '/storage/' . ltrim($item->resolution_photo_path, '/') }}" target="_blank" rel="noopener">
                        <img src="{{ '/storage/' . ltrim($item->resolution_photo_path, '/') }}" alt="Bukti barang telah diterima pemilik" loading="lazy">
                    </a>
                    <div>
                        <strong>Keterangan penerimaan</strong>
                        <p>{{ $item->resolution_description }}</p>
                        <small>Dikonfirmasi oleh {{ $item->reporter?->name ?? 'Pemilik laporan' }} · {{ $item->resolution_confirmed_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i') }} WIB</small>
                    </div>
                </div>
            </section>
        @endif

        <section class="fb-admin-item-history" aria-label="Riwayat aktivitas barang">
            @include('shared.report-history', [
                'historyTitle' => 'Riwayat Aktivitas',
                'historyDescription' => 'Perjalanan laporan, pencocokan, klaim, hingga serah terima barang.',
                'historyClass' => 'fb-admin-item-timeline',
            ])
        </section>
    </div>
    @if ($item->photo_path)
        @include('admin.partials.report-photo-dialog')
    @endif
@endsection
