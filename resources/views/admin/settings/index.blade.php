
@extends('admin.layouts.items')

@section('title', 'Pengaturan Sistem')
@section('breadcrumb', 'Pengaturan')

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/admin/settings-form-polish.css') }}?v=12-settings-r1">
    <link rel="stylesheet" href="{{ asset('css/admin/header-consistency.css') }}?v=2-settings-r1">
    <link rel="stylesheet"
      href="{{ asset('css/admin/admin-settings.css') }}?v=41-settings-r1">
    <link rel="stylesheet" href="{{ asset('css/admin/settings-clean-save.css') }}?v=9-settings-r1">
    <link rel="stylesheet" href="{{ asset('css/admin/settings-notifications.css') }}?v=6-settings-r1">
    <link rel="stylesheet" href="{{ asset('css/admin/settings-matching.css') }}?v=7-settings-r1">
    <link rel="stylesheet" href="{{ asset('css/admin/settings-smart-save.css') }}?v=5-settings-r1">
    <link rel="stylesheet" href="{{ asset('css/admin/settings-text-selection.css') }}?v=3-selective-policy">
    <link rel="stylesheet" href="{{ asset('css/admin/settings-deadline-layout.css') }}?v=4-deadline-day-icon">
    <link rel="stylesheet" href="{{ asset('css/admin/settings-matching-auto-sync-v2.css') }}?v=20261212-2">
@endsection

@section('content')


<div class="fb-settings">

    {{-- PUSTAKA IKON SVG --}}
    <svg xmlns="http://www.w3.org/2000/svg"
         aria-hidden="true"
         width="0"
         height="0"
         class="fb-svg-symbols">

        <symbol id="fb-i-settings" viewBox="0 0 24 24">
            <path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/>
            <path d="M19.4 15a1.7 1.7 0 0 0 .34 1.84l-1.9 1.9A1.7 1.7 0 0 0 16 18.4a1.7 1.7 0 0 0-1.5 1.6h-5A1.7 1.7 0 0 0 8 18.4a1.7 1.7 0 0 0-1.84.34l-1.9-1.9A1.7 1.7 0 0 0 4.6 15 1.7 1.7 0 0 0 3 13.5v-3A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.34-1.84l1.9-1.9A1.7 1.7 0 0 0 8 5.6 1.7 1.7 0 0 0 9.5 4h5A1.7 1.7 0 0 0 16 5.6a1.7 1.7 0 0 0 1.84-.34l1.9 1.9A1.7 1.7 0 0 0 19.4 9a1.7 1.7 0 0 0 1.6 1.5v3a1.7 1.7 0 0 0-1.6 1.5Z"/>
        </symbol>

        <symbol id="fb-i-app" viewBox="0 0 24 24">
            <rect x="3" y="3" width="18" height="18" rx="3"/>
            <path d="M3 9h18"/>
            <path d="M8 6h.01M12 6h.01"/>
            <rect x="7" y="13" width="4" height="4" rx="1"/>
            <path d="M15 13h3M15 17h3"/>
        </symbol>

        <symbol id="fb-i-search" viewBox="0 0 24 24">
            <circle cx="10.5" cy="10.5" r="6.5"/>
            <path d="m16 16 5 5"/>
            <path d="m8 10 2 2 4-4"/>
        </symbol>

        <symbol id="fb-i-bell" viewBox="0 0 24 24">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
            <path d="M10 21h4"/>
            <path d="M19.5 3.5a9 9 0 0 1 2 4"/>
            <path d="M4.5 3.5a9 9 0 0 0-2 4"/>
        </symbol>

        <symbol id="fb-i-report" viewBox="0 0 24 24">
            <path d="M8 3h8l5 5v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h4"/>
            <path d="M16 3v5h5"/>
            <path d="M7 13h10M7 17h7"/>
        </symbol>

        <symbol id="fb-i-claim" viewBox="0 0 24 24">
            <rect x="3" y="7" width="18" height="14" rx="2"/>
            <path d="M8 7V5a4 4 0 0 1 8 0v2"/>
            <path d="m9 14 2 2 4-4"/>
        </symbol>

        <symbol id="fb-i-match" viewBox="0 0 24 24">
            <path d="M8 3H5a2 2 0 0 0-2 2v3"/>
            <path d="M16 3h3a2 2 0 0 1 2 2v3"/>
            <path d="M3 16v3a2 2 0 0 0 2 2h3"/>
            <path d="M21 16v3a2 2 0 0 1-2 2h-3"/>
            <circle cx="11" cy="11" r="4"/>
            <path d="m14 14 4 4"/>
        </symbol>

        <symbol id="fb-i-info" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 11v5M12 8h.01"/>
        </symbol>

        <symbol id="fb-i-calendar" viewBox="0 0 24 24">
            <rect x="3" y="5" width="18" height="16" rx="3"/>
            <path d="M8 3v4M16 3v4M3 10h18"/>
            <path d="M8 14h3M8 17h6"/>
        </symbol>
        <symbol id="fb-i-layers" viewBox="0 0 24 24">
            <path d="m12 3 9 5-9 5-9-5 9-5Z"/>
            <path d="m3 12 9 5 9-5"/>
            <path d="m3 16 9 5 9-5"/>
        </symbol>

        <symbol id="fb-i-code" viewBox="0 0 24 24">
            <path d="m8 8-4 4 4 4"/>
            <path d="m16 8 4 4-4 4"/>
            <path d="m14 4-4 16"/>
        </symbol>

        <symbol id="fb-i-database" viewBox="0 0 24 24">
            <ellipse cx="12" cy="5" rx="9" ry="3"/>
            <path d="M3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5"/>
            <path d="M3 12c0 1.7 4 3 9 3s9-1.3 9-3"/>
        </symbol>

        <symbol id="fb-i-save" viewBox="0 0 24 24">
            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/>
            <path d="M7 3v6h10V4"/>
            <rect x="7" y="14" width="10" height="7" rx="1"/>
        </symbol>

        <symbol id="fb-i-check" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"/>
            <path d="m8 12 3 3 5-6"/>
        </symbol>

        <symbol id="fb-i-warning" viewBox="0 0 24 24">
            <path d="m12 3 10 18H2L12 3Z"/>
            <path d="M12 9v5M12 17h.01"/>
        </symbol>

    </svg>

    <div class="fb-work-heading fb-settings-heading">
        <div>
            <p class="fb-settings-kicker">ADMINISTRASI · FINDBACK KAMPUS</p>
            <h1>Pengaturan <span>Sistem</span></h1>
            <p>Kelola identitas aplikasi, pencocokan barang, dan tenggat perbaikan laporan.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="fb-settings-toast is-visible" role="status" aria-live="polite" aria-atomic="true">
            <span class="fb-settings-toast-icon" aria-hidden="true">✓</span>
            <span class="fb-settings-toast-copy">
                <strong>Pengaturan berhasil disimpan</strong>
                <small>{{ session('success') }}</small>
            </span>
        </div>
    @endif

    {{-- PESAN ERROR --}}
    @if ($errors->any())
        <div class="fb-settings-alert error" role="alert">
            <svg class="fb-settings-inline-icon" aria-hidden="true">
                <use href="#fb-i-warning"/>
            </svg>

            <div>
                <strong>Periksa kembali data yang dimasukkan:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- FORM --}}
    <form method="POST" enctype="multipart/form-data"
          action="{{ route('admin.settings.update') }}"
          class="fb-settings-form fb-settings-sheet fb-settings-separated">

        @csrf
        @method('PUT')

        {{-- IDENTITAS APLIKASI --}}
        <details class="fb-settings-card fb-settings-section" name="fb-settings-sections" aria-labelledby="general-title">
            <summary><h2 id="general-title">Identitas Aplikasi</h2></summary>
            <div class="fb-settings-section-content">
                <div class="fb-settings-section-help"><p>
                        Identitas yang digunakan pada halaman aplikasi dan dokumen laporan.
                    </p></div>

                <div class="fb-settings-fields fb-settings-identity-fields">
                    <div class="fb-settings-identity-column">
                        <label class="fb-settings-field">
                            <span>Nama aplikasi <b></b></span>
                            <input type="text"
                                   name="site_name"
                                   maxlength="100"
                                   required
                                   value="{{ old('site_name', $settings['site_name']) }}">
                        </label>

                        <label class="fb-settings-field">
                            <span>Tagline aplikasi (opsional)</span>
                            <input type="text" name="site_tagline" maxlength="60"
                                   value="{{ old('site_tagline', $settings['site_tagline']) }}"
                                   placeholder="Masukkan tagline aplikasi">
                            <small class="fb-settings-help">Kosongkan untuk menyembunyikan tagline pada website, preview tautan, dan email akun.</small>
                        </label>

                        <label class="fb-settings-field">
                            <span>Judul Beranda</span>
                            <input type="text" name="home_heading" maxlength="120"
                                   value="{{ old('home_heading', $settings['home_heading']) }}"
                                   placeholder="Barang Hilang? Temukan Kembali Bersama FindBack.">
                            <small class="fb-settings-help">Judul besar pada halaman publik. Kosongkan untuk memakai judul bawaan.</small>
                        </label>
                    </div>

                    <div class="fb-settings-identity-column">
                        <label class="fb-settings-field">
                            <span>Nama institusi <b></b></span>
                            <input type="text"
                                   name="institution_name"
                                   maxlength="150"
                                   required
                                   value="{{ old('institution_name', $settings['institution_name']) }}">
                        </label>

                        <label class="fb-settings-field">
    <span>Email kontak</span>
    <input type="email"
           name="contact_email"
           maxlength="255"
           value="{{ old('contact_email', $settings['contact_email'] ?? '') }}"
           placeholder="email@institusi.ac.id">
    <small class="fb-settings-help">Tujuan ikon Email FST dan alamat bantuan email akun. Kosongkan untuk memakai email resmi FST.</small>
</label>
<div class="fb-settings-field fb-settings-logo-field">
                            <label for="brand-logo-upload" class="fb-settings-logo-label">Logo situs</label>
                            <input id="brand-logo-upload" type="file" name="brand_logo_upload"
                                   accept="image/png,image/jpeg,image/webp">
                            <small>PNG, JPG, atau WebP. Maksimal 2 MB dan 1600 × 1600 piksel.</small>
                            <label class="fb-brand-reset"><input type="checkbox" name="brand_logo_reset" value="1" @checked(old('brand_logo_reset'))> Gunakan logo bawaan</label>
                        </div>
                    </div>

                    <div class="fb-settings-field full fb-settings-logo-field">
                        <label for="social-banner-upload" class="fb-settings-logo-label">Banner media sosial (opsional)</label>
                        <input id="social-banner-upload" type="file" name="social_banner_upload"
                               accept="image/jpeg,image/png">
                        <small class="fb-settings-help">JPG atau PNG, tepat 1200 × 630 piksel, maksimal 2 MB. Gambar digunakan saat tautan beranda dibagikan; judul dan tagline preview tetap mengikuti pengaturan.</small>
                        <label class="fb-brand-reset"><input type="checkbox" name="social_banner_reset" value="1" @checked(old('social_banner_reset'))> Gunakan preview bawaan</label>
                    </div>

                    <label class="fb-settings-field full">
                        <span>Deskripsi aplikasi</span>
                        <small class="fb-settings-help">
                            Ditampilkan pada halaman utama publik dan Dashboard Pengguna.
                        </small>

                        <textarea name="site_description"
                                  maxlength="500"
                                  rows="3">{{ old('site_description', $settings['site_description']) }}</textarea>
                    </label>
                </div>
            </div>
        </details>

        {{-- PREFERENSI PENCOCOKAN --}}
        <details class="fb-settings-card fb-settings-section" name="fb-settings-sections" aria-labelledby="matching-title">
            <summary><h2 id="matching-title">Preferensi Pencocokan</h2></summary>
            <div class="fb-settings-section-content">
                <div class="fb-settings-section-help"><p>
                        Atur batas skor kandidat pencocokan barang hilang dan ditemukan. Perubahan akan diterapkan otomatis setelah pengaturan disimpan.
                    </p></div>

            

            <div class="fb-settings-matching-layout">

                <label class="fb-settings-field compact">
                    <span>
                        Skor minimum kandidat (0–100%)
                        <b></b>
                    </span>

                    <div class="fb-settings-score">
                        <input type="number"
                               name="matching_min_score"
                               data-fb-auto-sync-threshold
                               min="0"
                               max="100"
                               step="1"
                               required
                               value="{{ old('matching_min_score', $settings['matching_min_score']) }}">

                        <strong>%</strong>
                    </div>
                </label>

                <div class="fb-settings-score-preview">
                    <div class="fb-settings-score-heading">
                        <span>Ambang batas kandidat</span>
                        <strong data-fb-score-value>
                            {{ old('matching_min_score', $settings['matching_min_score']) }}%
                        </strong>
                    </div>

                    <progress
                        class="fb-settings-progress"
                        data-fb-score-progress
                        max="100"
                        value="{{ old('matching_min_score', $settings['matching_min_score']) }}">
                    </progress>

                    <div class="fb-settings-score-scale">
                        <span>0% · Longgar</span>
                        <span>100% · Ketat</span>
                    </div>
                </div>

            </div>

            <div class="fb-settings-note fb-settings-matching-note fb-settings-auto-sync-note" role="note" aria-label="Informasi Pencocokan">
                <strong class="fb-settings-matching-note-title">
                    <svg class="fb-settings-svg" aria-hidden="true"><use href="#fb-i-info"/></svg>
                    Informasi Pencocokan
                </strong>
                <p>Setelah menekan Simpan Pengaturan, sistem otomatis menghitung ulang kandidat lama. Kandidat yang memenuhi ambang akan diaktifkan, kandidat di bawah ambang akan diarsipkan, dan keputusan Admin yang sudah dibuat tetap dipertahankan.</p>
            </div>
            </div>
        </details>

        {{-- TENGGAT PERBAIKAN LAPORAN --}}
        @php
            $deadlineDays = max(1, min(365, (int) old('revision_deadline_days', $settings['revision_deadline_days'] ?? 30)));
        @endphp
        <details class="fb-settings-card fb-settings-section fb-settings-deadline-section" name="fb-settings-sections" aria-labelledby="revision-deadline-title">
            <summary><h2 id="revision-deadline-title">Tenggat Perbaikan Laporan</h2></summary>
            <div class="fb-settings-section-content fb-settings-deadline-content">
                <div class="fb-settings-section-help fb-settings-deadline-intro">
                    <p>Atur berapa lama pelapor diberi kesempatan untuk memperbaiki laporan setelah admin menolaknya.</p>
                </div>

                <div class="fb-settings-deadline-layout">
                    <label class="fb-settings-field compact fb-settings-deadline-field">
                        <span>Batas waktu perbaikan (1–365 hari) <b></b></span>
                        <div class="fb-settings-deadline-input-row">
                            <input
                                type="number"
                                id="revision-deadline-value"
                                name="revision_deadline_days"
                                min="1"
                                max="365"
                                step="1"
                                inputmode="numeric"
                                required
                                value="{{ $deadlineDays }}"
                                aria-describedby="revision-deadline-help">

                            <div class="fb-settings-deadline-unit" aria-hidden="true">
                                <svg class="fb-settings-deadline-unit-icon" viewBox="0 0 24 24">
                                    <use href="#fb-i-calendar"></use>
                                </svg>
                                <span>Hari</span>
                            </div>
                        </div>
                        <small class="fb-settings-help" id="revision-deadline-help">Masukkan durasi antara 1–365 hari. Durasi ini berlaku untuk laporan aktif yang masih menunggu perbaikan dan laporan yang ditolak berikutnya.</small>
                    </label>

                    <div class="fb-settings-note fb-settings-matching-note fb-settings-deadline-note" role="note" aria-label="Informasi Tenggat Perbaikan">
                        <strong class="fb-settings-matching-note-title">
                            <svg class="fb-settings-svg" aria-hidden="true"><use href="#fb-i-info"/></svg>
                            Informasi Tenggat
                        </strong>
                        <p>Pelapor diberikan waktu <strong><span id="revision-deadline-preview">{{ $deadlineDays }}</span> hari</strong> sejak admin meminta perbaikan. Saat disimpan, durasi baru juga diterapkan pada laporan yang masih aktif menunggu perbaikan. Tenggat dihitung sejak waktu penolakan awal.</p>
                    </div>
                </div>
            </div>
        </details>
        {{-- TOMBOL SIMPAN --}}
        <div class="fb-settings-footer-actions">
            <span data-settings-state role="status"></span>

            <button type="submit" class="fb-settings-button">
                <svg class="fb-settings-inline-icon" aria-hidden="true">
                    <use href="#fb-i-save"/>
                </svg>
                <span>Simpan Pengaturan</span>
            </button>

        </div>

    </form>

    <details class="fb-settings-technical fb-settings-technical-inline" name="fb-settings-sections" aria-labelledby="system-title">
        <summary id="system-title">Informasi Sistem</summary>
        <dl>
            <div><dt>Framework</dt><dd>Laravel {{ $system['laravel'] }}</dd></div>
            <div><dt>Versi PHP</dt><dd>{{ $system['php'] }}</dd></div>
        </dl>
    </details>
    <script src="{{ asset('js/admin/settings-panels.js') }}?v=1"></script>
    <script>
    (() => {
        const valueInput = document.getElementById('revision-deadline-value');
        const preview = document.getElementById('revision-deadline-preview');
        if (!valueInput) return;

        // Input yang terlihat adalah satu-satunya sumber nilai yang dikirim ke server.
        const updateDeadline = () => {
            const raw = valueInput.value.trim();
            const days = Number(raw);
            const valid = raw !== '' && Number.isInteger(days) && days >= 1 && days <= 365;

            if (preview) preview.textContent = valid ? String(days) : '—';
            valueInput.setCustomValidity(valid ? '' : 'Masukkan bilangan bulat antara 1 sampai 365 hari.');
        };

        valueInput.addEventListener('input', updateDeadline);
        valueInput.addEventListener('change', updateDeadline);
        updateDeadline();
    })();
    </script>



</div>

@endsection
