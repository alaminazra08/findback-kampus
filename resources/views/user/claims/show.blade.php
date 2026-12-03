@extends('user.layouts.campus')
@section('title', 'Detail Klaim')
@section('content')
    <link rel="stylesheet" href="{{ asset('css/report-history-timeline.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/report-cycle.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('css/user/claim-chat-ux.css') }}?v=20261128-5">
    <script src="{{ asset('js/report-history-live.js') }}?v=1" defer></script>


<link rel="stylesheet" href="{{ asset('css/user/activity-detail-compact-shared.css') }}?v=20261128-1">
    <div class="fb-claim-user-detail">
        @include('user.components.activity-back', ['backRoute' => 'user.claims.index', 'backLabel' => 'Kembali ke Pengajuan Klaim'])
        <header class="fb-claim-summary">
            <div class="fb-claim-summary-head">
                <h1>Detail Klaim</h1>
                @include('user.components.status', ['status' => $claim->status])
            </div>
            <p>Klaim K{{ $claim->id }} · {{ $claim->created_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}</p>
        </header>
        <div class="fb-claim-user-detail-grid">
            <div class="fb-claim-left cu-panel fb-claim-section">
                <h2>Informasi Klaim</h2>
            <div class="fb-claim-item">
                @if ($claim->item?->photo_path)
                    <a class="fb-claim-photo-trigger" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($claim->item->photo_path) }}" data-claim-preview="Foto Barang" aria-haspopup="dialog" aria-label="Perbesar foto barang" title="Perbesar foto barang"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($claim->item->photo_path) }}" alt="Foto barang" loading="lazy"><span class="fb-claim-photo-label" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5M7.5 10.5h6M10.5 7.5v6"/></svg></span></a>
                @else
                    <span class="fb-claim-item-placeholder" role="img" aria-label="Foto barang belum tersedia">@include('user.components.icon', ['icon' => 'box'])<small>Foto belum tersedia</small></span>
                @endif
                <div><h2>{{ $claim->item?->title ?? 'Barang tidak tersedia' }}</h2><p class="fb-claim-meta"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/></svg>{{ $claim->item?->type === 'lost' ? 'Barang hilang' : 'Barang ditemukan' }}</p><p class="fb-claim-meta"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>{{ $claim->item?->location ?? 'Lokasi tidak tersedia' }}</p></div>
            </div>

                <section class="fb-claim-subsection">
                    <h2>Bukti Kepemilikan</h2>
                    <div class="fb-claim-proof-row">
                        @if ($claim->proof_photo_path)
                            <a class="fb-claim-photo-trigger" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($claim->proof_photo_path) }}" data-claim-preview="Foto Bukti Kepemilikan" aria-haspopup="dialog" aria-label="Perbesar foto bukti kepemilikan" title="Perbesar foto bukti kepemilikan">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($claim->proof_photo_path) }}" alt="Foto bukti kepemilikan" loading="lazy">
                                <span class="fb-claim-photo-label" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5M7.5 10.5h6M10.5 7.5v6"/></svg></span>
                            </a>
                        @endif
                        <div class="fb-claim-proof-copy">
                            <h3>Penjelasan Kepemilikan</h3>
                            <p>{{ $claim->proof_description ?: 'Belum ada deskripsi bukti.' }}</p>
                        </div>
                    </div>
                    @if ($claim->status === 'rejected' && $claim->rejection_reason)
                        <p><strong>Alasan penolakan:</strong> {{ $claim->rejection_reason }}</p>
                    @endif
                </section>
                @if (in_array($claim->status, ['approved', 'returned'], true))
                    <section class="fb-claim-subsection fb-claim-handover">
                        <div class="fb-claim-next {{ $claim->status === 'returned' ? 'is-complete' : '' }}">
                            <h2><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="{{ $claim->status === 'returned' ? 'm8 12 3 3 5-6' : 'M12 7v5l3 2' }}"/></svg>{{ $claim->status === 'approved' ? 'Menunggu Serah Terima' : 'Serah Terima Selesai' }}</h2>
                            <p>{{ $claim->status === 'approved' ? 'Klaim telah disetujui. Hubungi admin untuk menentukan jadwal dan lokasi pengambilan barang.' : 'Barang telah dikembalikan. Riwayat klaim dan percakapan tetap tersedia.' }}</p>
                        </div>
                        <a class="fb-claim-chat-action" href="{{ route('user.claims.show', ['claim' => $claim->id, 'chat' => 1]) }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H4l2-4a8.5 8.5 0 1 1 15-4.5Z"/></svg>
                            {{ $claim->status === 'approved' ? 'Hubungi Admin' : 'Lihat Arsip Chat' }}
                        </a>
                    </section>
                @endif
            </div>
            @include('shared.report-history', [
                'historyTitle' => 'Riwayat Klaim',
                'historyDescription' => 'Perkembangan pengajuan dan serah terima barang.',
            ])
        </div>
        @include('user.components.activity-photo-preview')
    </div>
    @if ($openChat)
        @include('user.chat.modal', ['selectedClaim' => $claim, 'canChat' => $claim->status === 'approved', 'fromClaim' => true, 'closeUrl' => route('user.claims.show', $claim)])
    @endif
@endsection
