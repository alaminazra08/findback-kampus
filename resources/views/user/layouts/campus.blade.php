<!doctype html>
<html @if (\App\Support\AdminSettings::brandColor($fbBrand) !== '') data-custom-brand @endif lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#7d0d2b">
    <meta name="description" content="{{ $fbBrand['site_description'] }}">
    <title>FindBack Kampus</title>
    <link rel="icon" href="{{ \App\Support\AdminSettings::logoUrl($fbBrand) }}">

{{-- Memuat logo utama lebih awal --}}
<link
    rel="preload"
    as="image"
    href="{{ \App\Support\AdminSettings::logoUrl($fbBrand) }}"
    fetchpriority="high"
>


    {{-- CSS USER --}}

    
<link rel="stylesheet" href="{{ asset('css/user/campus.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('css/user/card-detail-link-consistency-v1.css') }}?v=1">

    <link rel="stylesheet" href="{{ asset('css/user/navbar-premium.css') }}?v=18">
    <link rel="stylesheet" href="{{ asset('css/user/report-picker-mobile-polish-v1.css') }}?v=1">
    @if (request()->routeIs('user.items.show'))
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/public-item-detail.css') }}?v=20261203-route-head-1">
    @endif
    @if (request()->routeIs('user.claims.show'))
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/user-claims.css') }}?v=4">
    @endif
    <link rel="stylesheet" href="{{ asset('css/shared/view-utilities.css') }}">

{{-- Tampilan responsif dimuat sebelum halaman ditampilkan --}}
@unless (request()->routeIs('user.chat.index'))
    <link rel="stylesheet" href="{{ asset('css/shared/responsive-all-devices.css') }}?v=20261111">
@endunless


    {{-- JAVASCRIPT --}}

    <script src="{{ asset('js/user/campus.js') }}?v=20261203-wizard-spa-v1" defer></script>
    <script src="{{ asset('js/user/mobile-navigation-behavior.js') }}?v=20261213-scroll-direction-v1" defer></script>
    <script src="{{ asset('js/shared/view-interactions.js') }}"></script>

    <!-- FINDBACK_UI_TEXT_KONSISTEN_V1 -->
    <link rel="stylesheet" href="{{ asset('css/shared/ui-text-consistency.css') }}?v=1">

    <!-- FINDBACK_TYPOGRAPHY_V1 -->
    <link rel="stylesheet" href="{{ asset('css/shared/typography.css') }}">
    
<style>
    /* Navigasi halaman tanpa animasi tambahan */
    @view-transition {
        navigation: auto;
    }

    ::view-transition-old(root),
    ::view-transition-new(root) {
        animation: none !important;
    }
</style>


    @if (request()->routeIs('user.profile.index'))
        <script>
            // Sembunyikan halaman saat posisi scroll dipulihkan setelah menyimpan.
            try {
                if (sessionStorage.getItem('findback:profil:scroll') !== null) {
                    document.documentElement.style.visibility = 'hidden';
                    // Tampilkan lagi halaman walaupun script di bawah mengalami error.
                    window.addEventListener('load', () => {
                        document.documentElement.style.removeProperty('visibility');
                    }, { once: true });
                }
            } catch {
                // Browser tetap menampilkan halaman jika penyimpanan diblokir.
            }
        </script>
    @endif

    {{-- Gaya Chat User dimuat sebelum halaman ditampilkan --}}
    @if (request()->routeIs('user.chat.index') || (request()->routeIs('user.claims.show') && request()->boolean('chat')))
        <link rel="stylesheet" data-fb-route-style href="{{ asset('css/chat/chat-ui.css') }}?v=2">
        <link rel="stylesheet" data-fb-route-style href="{{ asset('css/chat/user-chat-modal.css') }}?v=14">
        <link rel="stylesheet" data-fb-route-style href="{{ asset('css/chat/findback-chat-compact.css') }}?v=7">
        <link rel="stylesheet" href="{{ asset('css/shared/responsive-all-devices.css') }}?v=20261111">
        @include('shared.chat-tools-style')
        @if (request()->routeIs('user.claims.show') && request()->boolean('chat'))
            <link rel="stylesheet" data-fb-route-style href="{{ asset('css/chat/chat-consistency-responsive.css') }}?v=20261213-chat-modal-lifecycle-v3">
        @endif
    @endif
   
{{-- CSS konsisten untuk empat halaman utama --}}
@if (request()->routeIs(
    'dashboard',
    'user.reports.index',
    'user.reports.lost.create',
    'user.reports.found.create',
    'user.claims.*'
))
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/report-cycle.css') }}?v=13">
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/activity-consistency.css') }}?v=3">
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/activity-refresh.css') }}?v=20261127-4">
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/activity-tabs-polish.css') }}?v=20261127-3">
@endif

@if (request()->routeIs('user.reports.index', 'user.claims.index'))
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/my-reports-premium.css') }}?v=20261127-10">
@endif

    @if (request()->routeIs('user.reports.show', 'user.claims.show'))
        <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/activity-detail-navigation.css') }}?v=1">
    @endif

    @include('partials.findback-brand-theme')




{{-- Navigasi cepat menggunakan Turbo Drive --}}




<style>
    /* Posisi scrollbar tetap konsisten */
    html {
        scrollbar-gutter: stable;
    }

</style>



    <link rel="stylesheet" href="{{ asset('css/shared/notification-preview.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/shared/live-activity-toast.css') }}?v=20261213-compact-global-toast">
    <script src="{{ asset('js/shared/notification-bell-motion.js') }}?v=3" defer></script>

    @if (request()->routeIs('user.profile.index', 'user.profile.edit', 'user.account.security'))
    <style>
        /* Halaman profil fokus hanya pada layar mobile. */
        @media(max-width:800px) {
        html:has(body.fbp-standalone-page) { background:#fff; scrollbar-gutter:stable; }
        body.fbp-standalone-page { background:#fff; min-height:100vh; }
        body.fbp-standalone-page .cu-header,
        body.fbp-standalone-page .cu-mobile-nav,
        body.fbp-standalone-page .cu-footer { display:none !important; }
        body.fbp-standalone-page .cu-main {
            width:100%; max-width:760px; min-height:100vh;
            margin:0 auto; padding:0 0 48px; background:#fff;
        }
        body.fbp-standalone-page .cu-toast-stack { padding:0 22px; }
        body.fbp-standalone-page .cu-toast-stack:empty { display:none; }
        }
        @media(max-width:600px) {
            body.fbp-standalone-page .cu-main { min-height:100dvh; padding-bottom:28px; }
        }
    </style>
    @endif

    {{-- Acuan final navbar mobile: harus dimuat paling akhir agar posisi,
         ukuran, safe-area, dan perilaku scroll seragam di seluruh halaman. --}}

    <link rel="stylesheet" href="{{ asset('css/user/mobile-nav-stable.css') }}?v=20261213-scroll-direction-v1">

@if (request()->routeIs('user.reports.lost.*', 'user.reports.found.*', 'user.items.show'))
<link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/catalog-premium.css') }}?v=compact-detail-1">
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/catalog-mobile-2x2.css') }}?v=20261203-mobile-2x2-v1">
@endif
    <link rel="stylesheet" href="{{ asset('css/user/white-page-background.css') }}?v=1">
@if (request()->routeIs('dashboard'))
    <link rel="preload" as="image" href="{{ asset('images/login-fst-premium.jpg') }}" fetchpriority="high">
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/dashboard-catalog-pagination.css') }}?v=4">
@endif
    <link rel="stylesheet" href="{{ asset('css/user/visual-stability.css') }}?v=20261203-desktop-lock-v3">
<link rel="stylesheet" href="{{ asset('css/user/hero-image-stability.css') }}?v=20261203-hero-lock-v1">
    <link rel="stylesheet" href="{{ asset('css/user/mobile-responsive-consistency.css') }}?v=20261203-mobile-final-v1">
@if (request()->routeIs('dashboard'))
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/dashboard-layout-repair-v1.css') }}?v=2">
    <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/dashboard-recent-responsive-v2.css') }}?v=20261203-1">
@endif
    @if (request()->routeIs('dashboard'))
        <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/dashboard-recent-mobile-fix-v3.css') }}?v=20261203-3">
    @endif
<link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/catalog-found-filter-green-v1.css') }}?v=20261203-found-green-v1">
<link rel="stylesheet" href="{{ asset('css/user/notification-catalog-stability-v1.css') }}?v=20261203-stability-v1">
<link rel="stylesheet" href="{{ asset('css/user/search-input-consistency-v1.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/user/detail-action-global-v2.css') }}?v=2">

    {{-- FINDBACK_ACCOUNT_MOBILE_CONSISTENCY_V1 --}}
    @if (request()->routeIs('user.profile.index', 'user.profile.edit', 'user.account.security'))
        <link rel="stylesheet" data-fb-route-style href="{{ asset('css/user/account-mobile-consistency-v1.css') }}?v=20261203-account-mobile-v1">
    @endif

</head>


<body class="fb-responsive cu-body {{ request()->routeIs('user.reports.index', 'user.claims.index') ? 'fb-activity-page' : '' }} {{ request()->routeIs('user.account.index') ? 'cu-account-hub-page' : '' }} {{ request()->routeIs('user.profile.index', 'user.profile.edit', 'user.account.security') ? 'fbp-standalone-page' : '' }}">

    @php
        $noticeCount = auth()->user()->unreadNotifications()->count();
        $siteName = $fbBrand['site_name'];
        $institutionName = $fbBrand['institution_name'];
        $navUser = auth()->user();
        $navPhoto = $navUser->profile_photo_path;
    @endphp

    {{-- HEADER / NAVBAR --}}

    

<header class="cu-header" id="fb-permanent-header">


        <div class="cu-nav-wrap">

            {{-- IDENTITAS APLIKASI DINAMIS --}}

            <a class="cu-brand"
               
href="{{ route('dashboard') }}" 

               aria-label="{{ $siteName }} - Beranda">
               
<img
    src="{{ \App\Support\AdminSettings::logoUrl($fbBrand) }}"
    alt=""
    width="46"
    height="46"
    loading="eager"
    fetchpriority="high"
    decoding="sync"
>

                <span>
                    {{ $siteName }}
                    <small>{{ $institutionName }}@if (\App\Support\AdminSettings::tagline($fbBrand) !== '') · {{ \App\Support\AdminSettings::tagline($fbBrand) }}@endif</small>
                </span>
            </a>

            {{-- NAVIGASI UTAMA --}}

            <nav class="cu-nav" id="cu-nav" aria-label="Navigasi utama">

                {{-- BERANDA --}}

                <a
                    class="{{ (request()->routeIs('dashboard', 'user.items.index') || (request()->routeIs('user.items.show') && !in_array(request()->query('catalog'), ['lost', 'found'], true))) ? 'active' : '' }}"
                    href="{{ route('dashboard') }}"
                    @if (request()->routeIs('dashboard', 'user.items.index') || (request()->routeIs('user.items.show') && !in_array(request()->query('catalog'), ['lost', 'found'], true))) aria-current="page" @endif
                >
                    <svg class="fb-nav-icon" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round"
                         stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z" />
                    </svg>
                    <span>Beranda</span>
                </a>

                {{-- LAPOR BARANG --}}

                
{{-- LAPOR BARANG --}}
<details class="cu-dropdown cu-report-dropdown">
    <summary class="{{ (request()->routeIs('user.reports.lost.*', 'user.reports.found.*') || (request()->routeIs('user.items.show') && in_array(request()->query('catalog'), ['lost', 'found'], true))) ? 'active' : '' }}">
        <svg class="fb-nav-icon" viewBox="0 0 24 24"
             fill="none" stroke="currentColor"
             stroke-width="1.8" stroke-linecap="round"
             stroke-linejoin="round" aria-hidden="true">
            <path d="M6 3h9l4 4v14H6z" />
            <path d="M15 3v5h4M9 13h7M9 17h7" />
        </svg>

        <span>
            {{ (request()->routeIs('user.reports.lost.*') || (request()->routeIs('user.items.show') && request()->query('catalog') === 'lost'))
                ? 'Barang Hilang'
                : ((request()->routeIs('user.reports.found.*') || (request()->routeIs('user.items.show') && request()->query('catalog') === 'found'))
                    ? 'Barang Ditemukan'
                    : 'Lapor Barang') }}
        </span>

        <svg class="fb-nav-icon" viewBox="0 0 24 24"
             fill="none" stroke="currentColor"
             stroke-width="1.8" stroke-linecap="round"
             stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6" />
        </svg>
    </summary>

    <div>
        
<a href="{{ route('user.reports.lost.create') }}" >

            Barang hilang
        </a>

        
<a href="{{ route('user.reports.found.create') }}" >

            Barang ditemukan
        </a>
    </div>
</details>

                {{-- AKTIVITAS SAYA --}}

                <a
                   
class="{{ request()->routeIs('user.reports.index', 'user.reports.show', 'user.claims.*') ? 'active' : '' }}"
  
                    
href="{{ route('user.reports.index') }}" 

                >
                    <svg class="fb-nav-icon" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round"
                         stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l4 3" />
                    </svg>
                    <span>Aktivitas Saya</span>
                </a>
            </nav>

            {{-- AKUN DAN NOTIFIKASI --}}

            <div class="cu-account">

                {{-- NOTIFIKASI --}}

                <details class="cu-dropdown cu-notice-preview">
                    <summary class="cu-bell" aria-label="Notifikasi, {{ $noticeCount }} belum dibaca">
                        @include('user.components.icon', ['icon' => 'bell'])
                        @if ($noticeCount)
                            <b aria-hidden="true">{{ min($noticeCount, 99) }}</b>
                        @endif
                    </summary>
                    <section class="cu-notice-panel fb-notice-preview" aria-labelledby="cu-notice-heading">
                        <h2 id="cu-notice-heading" class="fb-notice-preview-head">Notifikasi</h2>
                        <ul class="fb-notice-preview-list">
                            @include('user.components.notification-preview-list')
                        </ul>
                        <a class="cu-notice-all fb-notice-preview-all" href="{{ route('user.notifications.index') }}">Lihat semua notifikasi <span class="fb-notice-all-arrow" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></a>
                    </section>
                </details>

                {{-- PROFIL USER --}}

                <details class="cu-dropdown cu-profile">
                    <summary aria-label="Menu akun {{ $navUser->name }}">
                        <span class="cu-avatar" aria-hidden="true">

                            @if ($navPhoto && \Illuminate\Support\Facades\Storage::disk('public')->exists($navPhoto))
                                <img
                                    src="{{ route('user.profile.photo', ['v' => basename($navPhoto)]) }}"
                                    alt=""
                                >
                            @else
                                {{ mb_strtoupper(mb_substr(trim($navUser->name), 0, 1)) }}
                            @endif

                        </span>
                        <span class="cu-name">
                            {{ $navUser->name }}
                            <small>Civitas Akademika</small>
                        </span>
                        <svg class="cu-profile-chevron" width="14" height="14" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </summary>
                    <div>
                        <a href="{{ route('user.account.index') }}">
                            Akun
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">
                                Keluar dari akun
                            </button>
                        </form>
                    </div>

                </details>
            </div>

        </div>

    </header>

    @include('user.layouts.mobile-navigation')

    {{-- KONTEN UTAMA --}}

    <main class="cu-main" id="main">

        {{-- FLOATING NOTIFICATION USER --}}

            @if (session('success'))
                <section class="fb-activity-toast fb-user-flash-toast is-success" role="status" data-duration="8000">
                    <div class="fb-activity-toast-copy">
                        <div class="fb-activity-toast-header"><strong class="fb-activity-toast-title">Berhasil</strong></div>
                        <div class="fb-activity-toast-body"><p class="fb-activity-toast-message">{{ session('success') }}</p></div>
                    </div>
                    <button type="button" class="fb-activity-toast-close" aria-label="Tutup notifikasi">×</button>
                </section>
            @endif
            @if (session('error'))
                <section class="fb-activity-toast fb-user-flash-toast is-error" role="alert" data-sticky="true">
                    <div class="fb-activity-toast-copy">
                        <div class="fb-activity-toast-header"><strong class="fb-activity-toast-title">Terjadi kesalahan</strong></div>
                        <div class="fb-activity-toast-body"><p class="fb-activity-toast-message">{{ session('error') }}</p></div>
                    </div>
                    <button type="button" class="fb-activity-toast-close" aria-label="Tutup notifikasi">×</button>
                </section>
            @endif
            @if (session('warning'))
                <section class="fb-activity-toast fb-user-flash-toast is-warning" role="alert" data-duration="8000">
                    <div class="fb-activity-toast-copy">
                        <div class="fb-activity-toast-header"><strong class="fb-activity-toast-title">Perlu perhatian</strong></div>
                        <div class="fb-activity-toast-body"><p class="fb-activity-toast-message">{{ session('warning') }}</p></div>
                    </div>
                    <button type="button" class="fb-activity-toast-close" aria-label="Tutup notifikasi">×</button>
                </section>
            @endif
            @if (session('info'))
                <section class="fb-activity-toast fb-user-flash-toast is-info" role="status" data-duration="8000">
                    <div class="fb-activity-toast-copy">
                        <div class="fb-activity-toast-header"><strong class="fb-activity-toast-title">Informasi</strong></div>
                        <div class="fb-activity-toast-body"><p class="fb-activity-toast-message">{{ session('info') }}</p></div>
                    </div>
                    <button type="button" class="fb-activity-toast-close" aria-label="Tutup notifikasi">×</button>
                </section>
            @endif
            @if ($errors->any())
                <section class="fb-activity-toast fb-user-flash-toast is-error" role="alert" data-sticky="true">
                    <div class="fb-activity-toast-copy">
                        <div class="fb-activity-toast-header"><strong class="fb-activity-toast-title">Periksa kembali isian berikut</strong></div>
                        <div class="fb-activity-toast-body"><p class="fb-activity-toast-message">{{ $errors->first() }}</p></div>
                    </div>
                    <button type="button" class="fb-activity-toast-close" aria-label="Tutup notifikasi">×</button>
                </section>
            @endif

        @yield('content')
    </main>

    {{-- FOOTER DINAMIS --}}

    <footer class="cu-footer">
        <a class="cu-brand" href="{{ route('dashboard') }}">
            {{ $siteName }}
        </a>
        <span>{{ $institutionName }}</span>
        <small>© {{ date('Y') }}</small>
    </footer>
   
    <script src="{{ asset('js/shared/responsive-viewport.js') }}?v=20261111" defer></script>


{{-- Navigasi standar digunakan pada semua halaman agar status navbar
     desktop dan mobile selalu dirender konsisten oleh server. --}}

<script>
(() => {
    document.querySelectorAll('.fb-user-flash-toast').forEach((toast) => {
        const header = document.querySelector('.cu-header');
        const top = Math.max(16, (header?.getBoundingClientRect().bottom ?? 72) + 10);
        toast.style.setProperty('--fb-activity-toast-top', `${top}px`);
        const close = toast.querySelector('.fb-activity-toast-close');
        close?.addEventListener('click', () => toast.remove(), { once: true });
        if (toast.dataset.sticky !== 'true') {
            const duration = Math.max(1000, Number(toast.dataset.duration || 8000));
            window.setTimeout(() => toast.remove(), duration);
        }
    });

    const panel = document.querySelector('.cu-notice-preview');
    if (!panel) return;

    const bell = panel.querySelector('.cu-bell');
    const list = panel.querySelector('.fb-notice-preview-list');
    const userId = @json((string) auth()->id());
    let busy = false;
    let initialFeedLoaded = false;
    const memorySeen = new Set();

    function wasSeen(id) {
        const key = `fb:live-notification:${userId}:${id}`;
        try {
            if (localStorage.getItem(key)) return true;
            localStorage.setItem(key, '1');
            return false;
        } catch (_) {
            if (memorySeen.has(id)) return true;
            memorySeen.add(id);
            return false;
        }
    }

    function showToast(notification) {
        if (!notification?.url || !notification?.title) return;

        document.querySelectorAll('.fb-user-live-toast').forEach(node => node.remove());

        const toast = document.createElement('section');
        const haystack = `${notification.title} ${notification.message || ''} ${notification.status || ''}`.toLowerCase();
        const tone = /ditolak|rejected/.test(haystack)
            ? 'error'
            : /revisi|perlu tindakan|requested/.test(haystack)
                ? 'warning'
                : /dikonfirmasi|disetujui|confirmed|approved|selesai/.test(haystack)
                    ? 'success'
                    : 'info';

        toast.className = `fb-activity-toast fb-user-live-toast is-${tone}`;
        toast.setAttribute('role', tone === 'error' || tone === 'warning' ? 'alert' : 'status');
        toast.setAttribute('aria-live', tone === 'error' || tone === 'warning' ? 'assertive' : 'polite');

        const copy = document.createElement('div');
        copy.className = 'fb-activity-toast-copy';

        const header = document.createElement('div');
        header.className = 'fb-activity-toast-header';

        const eyebrow = document.createElement('span');
        eyebrow.className = 'fb-activity-toast-eyebrow';
        eyebrow.textContent = notification.category === 'matching' ? 'PENCOCOKAN BARANG' : 'PEMBARUAN FINDBACK';

        const title = document.createElement('strong');
        title.className = 'fb-activity-toast-title';
        title.textContent = notification.title;

        const message = document.createElement('p');
        message.className = 'fb-activity-toast-message';
        message.textContent = notification.message || 'Ada pembaruan baru pada aktivitasmu.';

        const link = document.createElement('a');
        link.className = 'fb-activity-toast-link';
        link.href = notification.url;
        link.textContent = 'Lihat detail';

        header.append(eyebrow, title);
        const body = document.createElement('div');
        body.className = 'fb-activity-toast-body';
        body.append(message, link);
        copy.append(header, body);

        const close = document.createElement('button');
        close.className = 'fb-activity-toast-close';
        close.type = 'button';
        close.setAttribute('aria-label', 'Tutup notifikasi');
        close.textContent = '×';
        close.addEventListener('click', () => toast.remove(), { once: true });

        toast.append(copy, close);
        const headerBottom = document.querySelector('.cu-header')?.getBoundingClientRect().bottom ?? 72;
        toast.style.setProperty('--fb-activity-toast-top', `${Math.max(16, headerBottom + 10)}px`);
        document.body.append(toast);
        if (tone !== 'error') window.setTimeout(() => toast.remove(), 8000);
    }

    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(@json(route('user.notifications.feed')), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store'
            });
            if (!response.ok || response.redirected) return;

            const data = await response.json();
            const incoming = Array.isArray(data.notifications) ? data.notifications : [];

            // The first response is a baseline: existing unread notices update
            // the bell and preview without replaying old toasts after navigation.
            if (initialFeedLoaded) {
                incoming.slice(0, 8).forEach(notification => {
                    if (!wasSeen(notification.id)) showToast(notification);
                });
            } else {
                incoming.forEach(notification => wasSeen(notification.id));
                initialFeedLoaded = true;
            }

            let badge = bell.querySelector('b');
            if (data.count) {
                if (!badge) {
                    badge = document.createElement('b');
                    badge.setAttribute('aria-hidden', 'true');
                    bell.append(badge);
                }
                badge.textContent = Math.min(data.count, 99);
            } else if (badge) {
                badge.remove();
            }

            bell.setAttribute('aria-label', `Notifikasi, ${data.count} belum dibaca`);
            if (!list.contains(document.activeElement) && typeof data.html === 'string') {
                list.innerHTML = data.html;
            }
        } catch (_) {
            // Keep the last rendered preview if the network is temporarily unavailable.
        } finally {
            busy = false;
        }
    }

    refresh();
    const timer = window.setInterval(refresh, 5000);
    panel.addEventListener('toggle', () => { if (panel.open) refresh(); });
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('pagehide', () => window.clearInterval(timer), { once: true });
})();
</script>

<script
    type="application/json"
    id="fb-fast-navigation"
    data-dashboard="{{ route('dashboard') }}"
    data-reports="{{ route('user.reports.index') }}"
    data-claims="{{ route('user.claims.index') }}"
    data-account="{{ route('user.account.index') }}"
></script>
<script src="{{ asset('js/user/fb-fast-navigation.js') }}?v=20261213-chat-cleanup-v2" defer></script>

    {{-- Global pagination styles are loaded last to override legacy page-specific rules. --}}
    <link rel="stylesheet" href="{{ asset('css/shared/pagination.css') }}?v=20261212-global-pagination-v2">

</body>
</html>



