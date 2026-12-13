@extends('admin.layouts.items')

@section('title', $status === 'below_threshold' ? 'Arsip Kandidat' : 'Pencocokan Barang')
@section('breadcrumb', $status === 'below_threshold' ? 'Arsip Kandidat' : 'Pencocokan Barang')

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/admin/settings-smart-save.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/admin/header-consistency.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/admin/admin-matching.css') }}?v=match-header-align-1">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/index.css') }}?v=20261213-ajax-matching-v2">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/consistency.css') }}?v=20261115-1">
    <link rel=stylesheet href={{ asset('css/pages/admin/matching/hover.css') }}?v=20261115-5>
    <link rel="stylesheet" href="{{ asset('css/admin/matching-stat-cards-verification-reference.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/admin/matching-page-premium-responsive.css') }}?v=6">
    <link rel="stylesheet" href="{{ asset('css/admin/matching-selective-text.css') }}?v=20261206-1">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/mobile-smart-cards-v1.css') }}?v=20261209-6">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/mobile-dual-identity-v1.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/mobile-score-refinement-v2.css') }}?v=20261209-2">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/search-clear-control-v1.css') }}?v=20261209-1">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/synchronization-v1.css') }}?v=20261212-1">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/auto-sync-v2.css') }}?v=20261212-2">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/matching-layout-v3.css') }}?v=20261212-3">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/action-cleanup-v4.css') }}?v=20261212-4">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/archive-responsive-v1.css') }}?v=20261212-2">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/header-items-consistency-v5.css') }}?v=20261212-5">
    <link rel="stylesheet" href="{{ asset('css/pages/admin/matching/matching-feedback-v1.css') }}?v=1">
@endsection

@section('content')

    {{-- FINDBACK_ICON_PREMIUM_FIX_V2 --}}
    
    <div class="match-wrap {{ $status === 'below_threshold' ? 'is-archive' : 'is-active' }}">
        <div class="match-heading match-index-heading fb-work-heading">
            <div>
                <p class="match-kicker">ADMINISTRASI · FINDBACK KAMPUS</p>
                @if ($status === 'below_threshold')
                    <h1>Arsip <span>Kandidat</span></h1>
                    <p>Kandidat di bawah ambang kecocokan disimpan di sini sebagai riwayat. Kandidat dapat aktif kembali secara otomatis jika skornya memenuhi ambang terbaru setelah Pengaturan Sistem diperbarui. Keputusan Admin tetap dipertahankan.</p>
                @else
                    <h1>Pencocokan <span>Barang</span></h1>
                    <p class="match-page-description">Sistem membandingkan laporan barang hilang dan ditemukan berdasarkan nama barang, ciri atau deskripsi, serta lokasi. Hasilnya menjadi kandidat untuk ditinjau dan diputuskan oleh Admin.</p>
                @endif
            </div>
            @if ($status === 'below_threshold')
                <div class="fb-admin-header-actions">
                    <a class="match-button secondary fb-admin-header-action match-archive-back" href="{{ route('admin.matching.index') }}">
                        <span aria-hidden="true">←</span><span>Kembali ke Pencocokan</span>
                    </a>
                </div>
            @else
                <form class="fb-admin-header-action-group match-primary-action" method="POST"
                    action="{{ route('admin.matching.generate') }}"
                    data-confirm="Jalankan pencocokan pada laporan terverifikasi? Keputusan Admin yang sudah ada tetap dipertahankan."
                    data-fb-match-generate data-fb-match-cooldown
                    data-original-label="Jalankan Pencocokan" data-processing-label="Menjalankan pencocokan…"
                    data-fb-cooldown-until="{{ data_get(session('matching_result'), 'cooldown_until', '') }}">
                    @csrf
                    <button class="match-button fb-admin-header-action" type="submit">
                        <svg class="match-action-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"
                            fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M16 3h5v5" />
                            <path d="M4 20l7-7" />
                            <path d="M21 3l-7.5 7.5" />
                            <path d="M14 14l7 7" />
                            <path d="M21 16v5h-5" />
                            <path d="M4 4l6 6" />
                        </svg>
                        <span>Jalankan Pencocokan</span>
                    </button>
                </form>
            @endif
        </div>

        @php
            $matchingError = session('error');
            $matchingResult = session('matching_result');
            $matchingTone = $matchingError ? 'error' : ($matchingResult['tone'] ?? 'success');
            $matchingTitle = $matchingError ? 'Pencocokan gagal' : ($matchingResult['title'] ?? 'Pencocokan selesai');
            $matchingMessage = $matchingError ?? $matchingResult['message'] ?? session('success');
            $matchingIcon = match ($matchingTone) {
                'error' => '!',
                'warning' => '◷',
                'info' => 'i',
                default => '✓',
            };
            $matchingActionUrl = null;
            $matchingIds = array_values(array_filter(array_map('intval', (array) ($matchingResult['match_ids'] ?? []))));
            if (count($matchingIds) === 1) {
                $matchingActionUrl = route('admin.matching.show', $matchingIds[0]);
            } elseif (($matchingResult['created'] ?? 0) > 0) {
                $matchingActionUrl = route('admin.matching.index', ['status' => 'pending']);
            }
        @endphp
        @if ($matchingMessage)
            <div data-fb-matching-toast class="fb-settings-toast is-visible is-{{ $matchingTone }}"
                role="{{ $matchingError ? 'alert' : 'status' }}" aria-atomic="true">
                <span class="fb-settings-toast-icon" aria-hidden="true">{{ $matchingIcon }}</span>
                <span class="fb-settings-toast-copy">
                    <strong>{{ $matchingTitle }}</strong>
                    <small>{{ $matchingMessage }}</small>
                    @if ($matchingActionUrl)
                        <a class="fb-matching-toast-action" href="{{ $matchingActionUrl }}">Lihat kandidat <span aria-hidden="true">→</span></a>
                    @endif
                </span>
                <button type="button" data-fb-matching-toast-close aria-label="Tutup notifikasi"
                    class="fb-matching-toast-close">×</button>
            </div>
        @endif
        @if ($errors->any())
            <div class="match-flash error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if ($status !== 'below_threshold')
            <dialog id="fb-match-confirm" aria-labelledby="fb-match-title" aria-describedby="fb-match-description"><h2 id="fb-match-title">Jalankan pencocokan?</h2><p id="fb-match-description">Sistem akan memeriksa laporan terverifikasi untuk menemukan pasangan yang belum tercatat. Keputusan Admin yang sudah ada tetap dipertahankan.</p><form method="dialog"><button type="submit" autofocus>Batal</button><button type="button" data-fb-match-accept>Jalankan Pencocokan</button></form></dialog>
            <section class="match-stats" aria-label="Statistik pencocokan">
            <div class="match-stat match-stat-all"><small>Total
                    Kandidat</small><strong>{{ number_format($stats['all'], 0, ',', '.') }}</strong><span>Kandidat aktif sesuai ambang</span></div>
            <div class="match-stat match-stat-pending"><small>Perlu
                    Pemeriksaan</small><strong>{{ number_format($stats['pending'], 0, ',', '.') }}</strong><span>Menunggu
                    keputusan</span></div>
            <div class="match-stat match-stat-confirmed"><small>Dikonfirmasi
                    Cocok</small><strong>{{ number_format($stats['confirmed'], 0, ',', '.') }}</strong><span>Pasangan
                    terverifikasi Admin</span></div>
            <div class="match-stat match-stat-rejected"><small>Tidak
                    Cocok</small><strong>{{ number_format($stats['rejected'], 0, ',', '.') }}</strong><span>Bukan pasangan
                    yang cocok</span></div>
            </section>
        @else
            <div class="match-archive-banner" role="note">
                <strong>{{ number_format($archivedCount, 0, ',', '.') }} kandidat tersimpan di arsip</strong>
                <span>Kandidat arsip tidak masuk antrean pemeriksaan. Data tetap tersimpan dan dapat aktif kembali jika memenuhi ambang terbaru.</span>
            </div>
        @endif

        <section class="match-panel">
            <div class="match-panel-top">
                <div class="match-list-title">
                    <div>
                        <h2>{{ $status === 'below_threshold' ? 'Riwayat Kandidat' : 'Daftar Kandidat' }}</h2>
                        <p>{{ $status === 'below_threshold' ? 'Cari kandidat arsip berdasarkan nama barang, lokasi, atau nomor pencocokan.' : 'Cari kandidat berdasarkan nama barang, lokasi, atau nomor pencocokan.' }}</p>
                    </div>
                </div>
                <form class="match-filters" method="GET" action="{{ route('admin.matching.index') }}">
                    <div class="match-search-field" data-match-search-field>
                        <input id="match-candidate-search" type="search" name="q" maxlength="100"
                            placeholder="Cari nama barang / lokasi ..." value="{{ $search }}"
                            aria-label="Cari kandidat" spellcheck="false" autocorrect="off" autocapitalize="off"
                            aria-controls="match-candidate-results">
                        <button class="match-search-clear" type="button" data-match-search-clear
                            aria-label="Hapus kata pencarian" title="Hapus pencarian" hidden>
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
                                <path d="M18 6 6 18M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <select name="status" aria-label="Filter status">
                        <option value="all" @selected($status === 'all')>Semua status</option>
                        <option value="pending" @selected($status === 'pending')>Perlu Pemeriksaan</option>
                        <option value="confirmed" @selected($status === 'confirmed')>Dikonfirmasi Cocok</option>
                        <option value="rejected" @selected($status === 'rejected')>Tidak Cocok</option>
                        <option value="below_threshold" @selected($status === 'below_threshold')>Arsip · Di bawah ambang</option>
                    </select>
                    <button class="match-button secondary match-apply-premium" type="submit"><svg class="match-action-icon"
                            viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 5h16l-6.5 7.5V19l-3 1.5v-8L4 5Z" />
                        </svg><span>Terapkan</span></button>
                    <a class="match-reset-curved" href="{{ route('admin.matching.index') }}" aria-label="Atur ulang filter pencocokan">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" aria-hidden="true" focusable="false">
                            <path d="M4 8.5H13.5C17.5 8.5 20 11 20 14.5C20 18 17.5 20 14 20H10" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M4.2 8.5L10 3.5V13.5L4.2 8.5Z" fill="currentColor" />
                        </svg>
                        <span>Atur Ulang</span>
                    </a>
                </form>
            </div>
            <div class="match-table-scroll" id="match-candidate-results">
                <table class="match-table">
                    <thead>
                        <tr>
                            <th>NO.</th>
                            <th>Barang Hilang</th>
                            <th>Barang Ditemukan</th>
                            <th>Kemiripan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($matches as $match)
                            <tr>
                                <td data-label="Nomor">{{ ($matches->firstItem() ?? 1) + $loop->index }}</td>
                                <td data-label="Barang hilang">
                                    <div class="match-item-cell match-item-cell-lost">
                                        <div>
                                            <strong>{{ $match->lostItem?->title ?? 'Laporan tidak tersedia' }}</strong><small>{{ $match->lostItem?->location ?? '—' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Barang ditemukan">
                                    <div class="match-item-cell match-item-cell-found">
                                        <div>
                                            <strong>{{ $match->foundItem?->title ?? 'Laporan tidak tersedia' }}</strong><small>{{ $match->foundItem?->location ?? '—' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Skor kemiripan">
                                    <div class="match-score-wrap">
                                        <span class="match-score">{{ number_format((float) $match->match_score, 0) }}%</span>
                                        <span class="match-score-track" aria-hidden="true">
                                            <span class="match-score-fill" style="width: {{ max(0, min(100, (float) $match->match_score)) }}%"></span>
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Status"><span
                                        class="match-pill {{ $match->status }}">{{ \App\Support\WorkflowStatus::matches()[$match->status] ?? $match->status }}</span>
                                </td>
                                <td data-label="Aksi"><a class="match-detail-link"
                                        href="{{ route('admin.matching.show', array_merge(['match' => $match->id], request()->only(['status', 'q', 'page']))) }}"><svg class="match-action-svg"
                                            viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none"
                                            stroke="currentColor" stroke-width="1.9" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg><span>Lihat Detail</span></a></td>
                            </tr>
                        @empty
                            <tr>
                                <td class="match-empty" colspan="6"><strong>{{ $status === 'below_threshold' ? 'Belum ada kandidat yang diarsipkan' : 'Belum ada kandidat pencocokan' }}</strong>
                                    <p>{{ $status === 'below_threshold' ? 'Kandidat akan muncul di sini jika skornya berada di bawah ambang minimum yang berlaku.' : 'Cari pasangan baru setelah tersedia laporan hilang dan ditemukan yang berstatus Terverifikasi.' }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('shared.pagination', [
                'paginator' => $matches,
                'wrapperClass' => 'match-pagination',
                'itemLabel' => 'kandidat',
            ])
        </section>
    </div>

    <script src="{{ asset('js/pages/admin/matching/generate-guard-v1.js') }}?v=20261213-ajax-matching-v2" defer></script>
@endsection

