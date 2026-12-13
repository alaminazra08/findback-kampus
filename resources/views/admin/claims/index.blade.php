@extends('admin.layouts.items')
@section('title', 'Klaim Barang')
@section('breadcrumb', 'Klaim Barang')
@section('page-styles')
    <link rel='stylesheet' href='{{ asset('css/shared/findback-claims-navigation.css') }}' >
    <link rel="stylesheet" href="{{ asset('css/admin/claims-panel-stay.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/admin/header-consistency.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/admin/admin-claims.css') }}?v=20261118-claims-v1">
    <link rel="stylesheet" href="{{ asset('css/admin/claims-premium-responsive.css') }}?v=20261118-claims-v3">
    <link rel="stylesheet" href="{{ asset('css/admin/claims-selective-text.css') }}?v=20261206-1">
    <link rel="stylesheet" href="{{ asset('css/admin/claims-mobile-responsive-v17.css') }}?v=20261207-3">
    <link rel="stylesheet" href="{{ asset('css/admin/claims-toolbar-final.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/admin/claims-final-consistency-v2.css') }}?v=20261210-1">
    <link rel="stylesheet" href="{{ asset('css/admin/claims-mobile-final-v20.css') }}?v=20261210-2">
    <link rel="stylesheet" href="{{ asset('css/admin/claims-empty-state-v1.css') }}?v=20261210-1">
@endsection

@section('content')
<section class="fb-claim-executive fb-work-claims" aria-label="Ringkasan Klaim Barang">
        <div class="fb-page-heading fb-work-heading">
            <div>
                <p class="fb-eyebrow">ADMINISTRASI · FINDBACK KAMPUS</p>
                <h1>Klaim <span>Barang</span></h1>
                <p class="fb-heading-text">Tinjau bukti kepemilikan, proses keputusan klaim, dan pantau pengembalian barang.
                </p>
            </div>
        </div>

        <div class="fb-claim-stats">
            @foreach ([['label' => 'Total Klaim', 'value' => $total, 'tone' => ''], ['label' => 'Menunggu Pemeriksaan Klaim', 'value' => $pending, 'tone' => 'is-pending'], ['label' => 'Klaim Disetujui', 'value' => $approved, 'tone' => 'is-approved'], ['label' => 'Klaim Ditolak', 'value' => $rejected, 'tone' => 'is-rejected'], ['label' => 'Selesai Dikembalikan', 'value' => $returned, 'tone' => 'is-returned']] as $stat)
                <article class="fb-claim-stat {{ $stat['tone'] }}">
                    <span>{{ $stat['label'] }}</span>
                    <strong>{{ number_format($stat['value'], 0, ',', '.') }}</strong>
                    <p class="fb-claim-stat-note">
                        {{ match ($stat['tone']) {'' => 'Seluruh pengajuan tercatat','is-pending' => 'Perlu pemeriksaan Admin','is-approved' => 'Menunggu serah terima','is-rejected' => 'Pengajuan tidak disetujui','is-returned' => 'Serah terima telah selesai',default => ''} }}
                    </p>
                </article>
            @endforeach
        </div>
    </section>

    @if (session('success'))
        <div class="fb-claim-toast" data-fb-claim-toast data-duration="8000" role="status" aria-live="polite" aria-atomic="true">
            <span class="fb-claim-toast-icon" aria-hidden="true">✓</span>
            <span class="fb-claim-toast-copy"><strong>Proses berhasil</strong><small>{{ session('success') }}</small></span>
            <button type="button" class="fb-claim-toast-close" aria-label="Tutup notifikasi" data-fb-claim-toast-close>&times;</button>
        </div>
    @endif

    <section class="fb-claim-panel">
        <div class="fb-claim-panel-head">
            <div>
                <h2>Daftar Pengajuan Klaim</h2>
                <p>Pengajuan terbaru, dengan status menunggu ditampilkan terlebih dahulu.</p>
            </div>
            <span class="fb-claim-count">{{ $claims->total() }} hasil</span>
        </div>

        <form class="fb-claim-filters" method="GET" action="{{ route('admin.claims.index') }}">
            <input type="search" name="search" maxlength="100" value="{{ request('search') }}"
                placeholder="Cari barang, pengaju, lokasi, atau ID klaim..." aria-label="Cari pengajuan klaim" spellcheck="false" autocorrect="off" autocapitalize="off">
            <select name="status" aria-label="Status klaim">
                <option value="">Semua Status</option>
                @foreach (\App\Support\WorkflowStatus::claims() as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="fb-claim-apply">Terapkan</button>
            <a class="fb-claim-reset" href="{{ route('admin.claims.index') }}"><svg
                    viewBox="0 0 24 24" width="20" height="20" fill="none" aria-hidden="true">
                    <path d="M4 8.5H13.5C17.5 8.5 20 11 20 14.5C20 18 17.5 20 14 20H10"
                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M4.2 8.5L10 3.5V13.5L4.2 8.5Z" fill="currentColor" />
                </svg><span>Atur Ulang</span></a>
        </form>


        <div class="fb-claim-table-scroll">
            <table class="fb-claim-table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Pengaju</th>
                        <th>Lokasi</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($claims as $claim)
                        <tr>
                            <td>
                                {{-- FINDBACK_CLAIM_THUMBNAIL_V1 --}}
                                <div class="fb-claim-item-media">
                                    @if ($claim->item?->photo_path)
                                        <img class="fb-claim-item-thumb"
                                            src="{{ '/storage/' . ltrim($claim->item->photo_path, '/') }}"
                                            alt="Foto barang {{ $claim->item->title }}" width="48" height="48"
                                            loading="lazy" data-image-fallback="grid">
                                        <span class="fb-claim-item-placeholder fb-refactor fb-initially-hidden"
                                            aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.5">
                                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                                <circle cx="8.5" cy="9" r="1.5" />
                                                <path d="m3 17 5-5 4 4 3-3 6 6" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="fb-claim-item-placeholder" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.5">
                                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                                <circle cx="8.5" cy="9" r="1.5" />
                                                <path d="m3 17 5-5 4 4 3-3 6 6" />
                                            </svg>
                                        </span>
                                    @endif
                                    <div class="fb-claim-item-copy">
                                        <strong>{{ $claim->item?->title ?? 'Barang tidak tersedia' }}</strong>
                                        <small>K{{ $claim->id }}</small>
                                        <span class="fb-claim-mobile-applicant">{{ $claim->claimant?->name ?? '—' }}</span>
                                    </div>
                                </div>
                                <span class="fb-claim-mobile-status status-{{ $claim->status }}">{{ \App\Support\WorkflowStatus::claims()[$claim->status] ?? $claim->status }}</span>
                            </td>
                            <td>{{ $claim->claimant?->name ?? '—' }}</td>
                            <td>{{ $claim->item?->location ?? '—' }}</td>
                            <td>{{ $claim->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y') ?? '—' }}</td>
                            <td><span
                                    class="fb-claim-status status-{{ $claim->status }}">{{ \App\Support\WorkflowStatus::claims()[$claim->status] ?? $claim->status }}</span>
                            </td>
                            <td><div class="fb-claim-actions">
                                <a class="fb-admin-detail-action" href="{{ route('admin.claims.show', $claim) }}">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <span>Lihat Detail</span>
                                </a>
                                @if ($claim->status === 'approved')
                                    <a class="fb-claim-chat-count" href="{{ route('admin.claims.show', ['claim' => $claim->id, 'chat' => 1]) }}"
                                        data-fb-claim-chat-count="{{ $claim->id }}" hidden></a>
                                @endif
                            </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                @if (filled(request('search')) || filled(request('status')))
                                    <div class="fb-claim-empty fb-claim-empty--filtered" role="status" aria-live="polite">
                                        <span class="fb-claim-empty-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none">
                                                <circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/>
                                                <path d="m16 16 4.2 4.2M8.5 8.5l4.6 4.6m0-4.6-4.6 4.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                            </svg>
                                        </span>
                                        <strong>Tidak ada klaim ditemukan</strong>
                                        <p>Kami tidak menemukan pengajuan klaim yang sesuai dengan kata kunci atau filter yang dipilih.</p>
                                        <a class="fb-claim-empty-action" href="{{ route('admin.claims.index') }}" data-fb-reset>
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <path d="M4 7.5h9.5A6.5 6.5 0 0 1 14 20H10" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                                                <path d="M4.2 7.5 10 2.8v9.4L4.2 7.5Z" fill="currentColor"/>
                                            </svg>
                                            <span>Hapus Semua Filter</span>
                                        </a>
                                    </div>
                                @else
                                    <div class="fb-claim-empty fb-claim-empty--no-data" role="status" aria-live="polite">
                                        <span class="fb-claim-empty-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none">
                                                <path d="M3.5 7.5h6l2 2h9v9.8a1.7 1.7 0 0 1-1.7 1.7H5.2a1.7 1.7 0 0 1-1.7-1.7V7.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                                <path d="M3.8 9.5h16.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                            </svg>
                                        </span>
                                        <strong>Belum ada pengajuan klaim</strong>
                                        <p>Pengajuan akan muncul di sini setelah pengguna mengirimkan klaim melalui sistem.</p>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('shared.pagination', [
            'paginator' => $claims,
            'wrapperClass' => 'fb-claim-pages',
            'itemLabel' => 'klaim',
        ])
    </section>
@endsection




