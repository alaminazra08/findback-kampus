@extends('user.layouts.campus')

@section('title', 'Aktivitas Saya')
@section('content')
    

    @include('user.components.activity-heading', ['activityTab' => 'claims'])

    @include('user.components.activity-summary', ['activityStats' => [
        ['label' => 'Total Klaim', 'value' => $totalClaims, 'tone' => 'rose', 'icon' => 'report'],
        ['label' => 'Menunggu', 'value' => $pendingClaims, 'tone' => 'amber', 'icon' => 'clock'],
        ['label' => 'Disetujui', 'value' => $approvedClaims, 'tone' => 'green', 'icon' => 'check'],
        ['label' => 'Dikembalikan', 'value' => $returnedClaims, 'tone' => 'violet', 'icon' => 'claim'],
    ]])


    <section class="cu-panel fb-cycle-report-list fb-report-list-premium">
        <div class="fb-report-list-heading">
            <div class="fb-report-list-heading-copy">
                <span class="fb-report-list-kicker">RIWAYAT AKTIVITAS</span>
                <h2>Daftar Pengajuan Klaim</h2>
                <p>Pantau proses klaim dan perkembangan pengambilan barang.</p>
            </div>
            <div class="fb-report-hero-art" aria-hidden="true">
                <svg viewBox="0 0 240 170" role="presentation">
                    <defs>
                        <linearGradient id="fbClaimHeroPaper" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#fff"/>
                            <stop offset="1" stop-color="#fff0f4"/>
                        </linearGradient>
                        <linearGradient id="fbClaimHeroAccent" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#b72b5c"/>
                            <stop offset="1" stop-color="#7b0d35"/>
                        </linearGradient>
                    </defs>
                    <circle cx="178" cy="82" r="70" fill="#f8dce6" opacity=".58"/>
                    <circle cx="178" cy="82" r="53" fill="#fff" opacity=".5"/>
                    <path d="M24 127c10-23 22-31 34-25 9 5 9 20 18 24 9 4 16-3 24-12l12 27H20Z" fill="#e9b8c9"/>
                    <path d="M45 126 58 93l17 9 12 25Z" fill="#f1c9d6"/>
                    <rect x="78" y="43" width="94" height="92" rx="10" fill="url(#fbClaimHeroPaper)" stroke="#8e1741" stroke-width="4"/>
                    <path d="M78 70h94M125 43v27M110 43v27" fill="none" stroke="#8e1741" stroke-width="4" stroke-linejoin="round"/>
                    <path d="M93 111h23M93 120h15" stroke="#d8a9ba" stroke-width="4" stroke-linecap="round"/>
                    <circle cx="173" cy="105" r="25" fill="#fff" stroke="url(#fbClaimHeroAccent)" stroke-width="7"/>
                    <path d="m191 124 19 19" stroke="#7b0d35" stroke-width="9" stroke-linecap="round"/>
                    <path d="m160 104 8 8 17-19" fill="none" stroke="#b72b5c" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M30 49c5-9 11-10 16-3-1 8-7 13-16 14-3-4-3-7 0-11ZM204 34c7-8 13-7 17 1-3 8-9 11-18 10-2-5-1-8 1-11Z" fill="#e9a9bd"/>
                    <path d="M36 62c-2-11 2-18 10-21M208 47c-1-10 3-16 11-19" fill="none" stroke="#c66b8b" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
        <form method="GET" action="{{ route('user.claims.index') }}" class="fb-activity-filter">
    <div class="fb-filter-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
            <circle cx="10.8" cy="10.8" r="6.8"></circle>
            <path d="m16 16 5 5"></path>
        </svg>
        <input
            type="search"
            name="search" maxlength="100"
            value="{{ request('search') }}"
            placeholder="Cari nama barang atau lokasi..."
            aria-label="Cari klaim">
    </div>

{{-- DROPDOWN JENIS --}}
<div class="fb-custom-select" data-custom-select>
    <input type="hidden" name="type" value="{{ request('type') ?? '' }}">

    <button type="button" class="fb-custom-trigger" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="m12 3 9 5-9 5-9-5 9-5Z"></path>
            <path d="m3 12 9 5 9-5M3 16l9 5 9-5"></path>
        </svg>
        <span class="fb-custom-label">
            {{ request('type') === 'lost' ? 'Barang hilang' : (request('type') === 'found' ? 'Barang ditemukan' : 'Semua jenis') }}
        </span>
        <span class="fb-custom-chevron">⌄</span>
    </button>

    <div class="fb-custom-options">
        <button type="button" data-value="">Semua jenis</button>
        <button type="button" data-value="lost">Barang hilang</button>
        <button type="button" data-value="found">Barang ditemukan</button>
    </div>
</div>

{{-- DROPDOWN STATUS --}}
<div class="fb-custom-select" data-custom-select>
    <input type="hidden" name="status" value="{{ request('status') ?? '' }}">

    <button type="button" class="fb-custom-trigger" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M4 4h16l-6.5 8v6l-3 2v-8L4 4Z"></path>
        </svg>
        <span class="fb-custom-label">
            @php
                $statusLabels = [
                    'pending' => 'Menunggu',
                    'approved' => 'Disetujui',
                    'rejected' => 'Ditolak',
                    'returned' => 'Dikembalikan',
                ];
            @endphp
            {{ $statusLabels[request('status')] ?? 'Semua status' }}
        </span>
        <span class="fb-custom-chevron">⌄</span>
    </button>

    <div class="fb-custom-options">
        <button type="button" data-value="">Semua status</button>
        @foreach ($statusLabels as $key => $label)
            <button type="button" data-value="{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>
</div>


    <button type="submit" class="fb-filter-submit">
        <span>Terapkan</span>
    </button>

    <a href="{{ route('user.claims.index') }}" class="fb-filter-reset">
        <span class="fb-filter-reset-icon" aria-hidden="true">↻</span>
        <span>Reset</span>
    </a>
</form>

        <div class="cu-table-wrap">
            <table class="fb-report-table">
                <thead>
                    <tr><th>No.</th><th>Barang</th><th>Tanggal</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($claims as $claim)
                        <tr>
                            <td data-label="No."><span class="fb-report-number">{{ $claims->firstItem() + $loop->index }}</span></td>
                            <td data-label="Barang">
                                <div class="fb-report-item">
                                    <div class="fb-report-photo">
                                        @if ($claim->item_photo)
                                            <img src="{{ asset('storage/' . $claim->item_photo) }}" alt="Foto {{ $claim->item_title }}" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="fb-report-photo-placeholder" style="display:none;" aria-hidden="true">▧</div>
                                        @else
                                            <div class="fb-report-photo-placeholder" aria-hidden="true">▧</div>
                                        @endif
                                    </div>
                                    <div class="fb-report-item-info">
                                        <strong>{{ $claim->item_title ?: 'Barang tidak tersedia' }}</strong>
                                        <small class="fb-report-location">
                <span class="fb-report-location-pin" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                <span>{{ $claim->location ?: 'Lokasi tidak tersedia' }}</span>
            </small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Tanggal" class="fb-report-date-cell">
                        <span class="fb-report-date">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h2M14 14h2"/></svg>
                            {{ \Carbon\Carbon::parse($claim->created_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}
                        </span>
                    </td>
                            <td data-label="Jenis">
                                @if ($claim->item_type)
                                    <span class="fb-report-type {{ $claim->item_type === 'lost' ? 'lost' : 'found' }}">{{ $claim->item_type === 'lost' ? 'Hilang' : 'Ditemukan' }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td data-label="Status">@include('user.components.status', ['status' => $claim->status])</td>
                            <td data-label="Aksi" class="fb-activity-action-cell">
                                @include('user.components.activity-detail-link', ['url' => route('user.claims.show', $claim->id)])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="cu-empty">Belum ada pengajuan klaim yang sesuai.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="fb-activity-mobile-list" aria-label="Daftar pengajuan klaim">
            @forelse ($claims as $claim)
                <article class="fb-activity-mobile-card">
                    <div class="fb-activity-mobile-card-main">
                        <div class="fb-report-photo">
                            @if ($claim->item_photo)
                                <img src="{{ asset('storage/' . $claim->item_photo) }}" alt="Foto {{ $claim->item_title }}" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="fb-report-photo-placeholder" style="display:none;" aria-hidden="true">▧</div>
                            @else
                                <div class="fb-report-photo-placeholder" aria-hidden="true">▧</div>
                            @endif
                        </div>
                        <div class="fb-activity-mobile-title">
                            <strong>{{ $claim->item_title ?: 'Barang tidak tersedia' }}</strong>
                            <small class="fb-report-location">
                <span class="fb-report-location-pin" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                <span>{{ $claim->location ?: 'Lokasi tidak tersedia' }}</span>
            </small>
                            <small class="fb-activity-mobile-date"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>{{ \Carbon\Carbon::parse($claim->created_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}</small>
                        </div>
                        <a class="fb-activity-mobile-chevron" href="{{ route('user.claims.show', $claim->id) }}" aria-label="Lihat detail {{ $claim->item_title }}">›</a>
                    </div>
                    <div class="fb-activity-mobile-meta">
                        @if ($claim->item_type)
                            <span class="fb-report-type {{ $claim->item_type === 'lost' ? 'lost' : 'found' }}">{{ $claim->item_type === 'lost' ? 'Hilang' : 'Ditemukan' }}</span>
                        @endif
                        @include('user.components.status', ['status' => $claim->status])
                    </div>
                    
                </article>
            @empty
                <div class="fb-activity-mobile-empty">Belum ada pengajuan klaim yang sesuai.</div>
            @endforelse
        </div>

        @include('user.components.pages', ['paginator' => $claims, 'itemLabel' => 'klaim'])
    </section>
<script>
window.fbInitActivityFilters = function () {
    window.fbActivityFilterController?.abort();

    const controller = new AbortController();
    window.fbActivityFilterController = controller;

    const dropdowns = document.querySelectorAll(
        '[data-custom-select]'
    );

    dropdowns.forEach(function (dropdown) {
        const trigger = dropdown.querySelector(
            '.fb-custom-trigger'
        );

        const input = dropdown.querySelector(
            'input[type="hidden"]'
        );

        const label = dropdown.querySelector(
            '.fb-custom-label'
        );

        const options = dropdown.querySelectorAll(
            '.fb-custom-options button'
        );

        if (!trigger || !input || !label) return;

        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            const isOpen = dropdown.classList.contains('open');

            dropdowns.forEach(function (item) {
                item.classList.remove('open');

                const button = item.querySelector(
                    '.fb-custom-trigger'
                );

                button?.setAttribute('aria-expanded', 'false');
            });

            if (!isOpen) {
                dropdown.classList.add('open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        }, { signal: controller.signal });

        options.forEach(function (option) {
            option.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();

                input.value = option.dataset.value;
                label.textContent = option.textContent.trim();

                options.forEach(function (item) {
                    item.classList.remove('selected');
                });

                option.classList.add('selected');
                dropdown.classList.remove('open');

                trigger.setAttribute('aria-expanded', 'false');
            }, { signal: controller.signal });

            if (option.dataset.value === input.value) {
                option.classList.add('selected');
                label.textContent = option.textContent.trim();
            }
        });
    });

    document.addEventListener('click', function (event) {
        dropdowns.forEach(function (dropdown) {
            if (!dropdown.contains(event.target)) {
                dropdown.classList.remove('open');

                dropdown.querySelector(
                    '.fb-custom-trigger'
                )?.setAttribute('aria-expanded', 'false');
            }
        });
    }, { signal: controller.signal });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;

        dropdowns.forEach(function (dropdown) {
            dropdown.classList.remove('open');

            dropdown.querySelector(
                '.fb-custom-trigger'
            )?.setAttribute('aria-expanded', 'false');
        });
    }, { signal: controller.signal });
};

if (!window.fbActivityTurboListenerInstalled) {
    window.fbActivityTurboListenerInstalled = true;

    document.addEventListener('turbo:load', function () {
        if (document.querySelector('[data-custom-select]')) {
            window.fbInitActivityFilters();
        }
    });
}

window.fbInitActivityFilters();

document.addEventListener('DOMContentLoaded', function () {
    if (!window.Turbo && document.querySelector('[data-custom-select]')) {
        window.fbInitActivityFilters();
    }
});
</script>
@if (\App\Models\ChatMessage::where('user_id', auth()->id())->whereNull('claim_id')->where('hidden_for_user', false)->exists())
    <p><a href="{{ route('user.chat.index', ['legacy' => 1]) }}">Lihat arsip chat lama</a></p>
@endif
@endsection
