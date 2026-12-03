
@extends('user.layouts.campus')

@section('title', 'Detail Laporan Saya')

@section('content')
<link rel="stylesheet" href="{{ asset('css/report-cycle.css') }}?v=13">
<script src="{{ asset('js/report-history-live.js') }}?v=1" defer></script>
<link rel="stylesheet" href="{{ asset('css/report-history-timeline.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/user/report-resolution.css') }}?v=20261201-14">
<script src="{{ asset('js/user/report-resolution-modal.js') }}?v=20261202-1" defer></script>

<link rel="stylesheet" href="{{ asset('css/user/report-detail-compact.css') }}?v=20261130-2">
<link rel="stylesheet" href="{{ asset('css/user/activity-detail-compact-shared.css') }}?v=20261128-1">
<link rel="stylesheet" href="{{ asset('css/user/revision-deadline-responsive.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/user/report-revision-modal.css') }}?v=20261202-7">
<script src="{{ asset('js/user/report-revision-modal.js') }}?v=20261202-6" defer></script>
<script src="{{ asset('js/revision-deadline-live.js') }}?v=1" defer></script>
<div class="fb-detail-page fb-report-compact">

    @include('user.components.activity-back', ['backRoute' => 'user.reports.index', 'backLabel' => 'Kembali ke Riwayat Laporan'])

    @if (session('success'))
        <div class="fb-resolution-alert" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="fb-resolution-alert is-error" role="alert">
            <strong>Periksa kembali bukti yang dikirim:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <header class="fb-detail-heading">
        <div>
            <div class="fb-report-title-row">
                <h1>Detail Laporan</h1>
                @if ($report->status === 'pending' && $report->revisions->whereNull('closed_at')->isNotEmpty())
                    <span class="fb-detail-status amber">
                        Menunggu perbaikan Anda
                    </span>
                @else
                    @include('user.components.status', [
                        'status' => $report->status, 'reportType' => $report->type
                    ])
                @endif
            </div>
            <p>Laporan {{ \App\Support\WorkflowStatus::code((int) $report->id) }} · {{ $report->created_at?->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}</p>
        </div>
    </header>

    @php
        $openRevision = $report->status === 'pending'
            ? $report->revisions->firstWhere('closed_at', null)
            : null;

        $revisionDeadline = $report->status === 'rejected'
            ? \App\Support\RevisionDeadline::forItem($report)
            : null;
        $canFixRejected = $report->status === 'rejected'
            && (!$revisionDeadline || now()->lessThanOrEqualTo($revisionDeadline));
    @endphp

    {{-- Informasi laporan dan riwayat --}}
    <div class="fb-detail-grid">

        {{-- Kartu informasi barang --}}
        <div class="fb-report-left">
        <section class="fb-detail-card fb-detail-information">

            <h2 class="fb-report-section-title">Informasi Laporan</h2>

            @if ($report->status === 'returned')
                <p role="status" style="color:#176342;overflow-wrap:anywhere;margin:12px 0;">
                    {{ $report->type === 'lost' ? 'Barang berhasil dikembalikan. Laporan selesai dan tetap tersimpan dalam riwayat Anda.' : 'Barang telah diserahterimakan kepada pemilik. Laporan tetap tersimpan dalam riwayat Anda.' }}
                </p>
            @endif
            <div class="fb-detail-item">

                {{-- Foto barang --}}
                <div class="fb-detail-photo">
                    @if ($report->photo_path)
                        <a class="fb-report-photo-trigger" href="{{ asset('storage/' . $report->photo_path) }}" data-claim-preview="Foto Barang" aria-haspopup="dialog" aria-label="Perbesar foto barang" title="Perbesar foto barang">
                            <img src="{{ asset('storage/' . $report->photo_path) }}" alt="{{ $report->title }}">
                            <span class="fb-report-photo-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5M7.5 10.5h6M10.5 7.5v6"/></svg></span>
                        </a>
                    @else
                        <div class="fb-detail-placeholder">
                            <span>Foto belum tersedia</span><small>Pelapor tidak melampirkan foto.</small>
                        </div>
                    @endif
                </div>

                {{-- Informasi barang --}}
                <div class="fb-detail-item-content">

                    <h2>{{ $report->title }}</h2>

                    <p class="fb-detail-description">
                        {{ $report->description }}
                    </p>

                    <dl class="fb-detail-facts">

                        {{-- Jenis barang --}}
                        <div>
                            <dt>
                                <svg xmlns="http://www.w3.org/2000/svg"
     width="16"
     height="16"
     viewBox="0 0 24 24"
     fill="none"
     stroke="currentColor"
     stroke-width="1.7"
     stroke-linecap="round"
     stroke-linejoin="round">
    <path d="M20.59 13.41 11 3.83V3H4v7h.83l9.58 9.59a2 2 0 0 0 2.83 0l3.35-3.35a2 2 0 0 0 0-2.83Z"/>
    <circle cx="7.5" cy="7.5" r=".8"/>
</svg>
                                Jenis
                            </dt>

                            <dd>
                                {{ $report->type === 'lost' ? 'Barang hilang' : 'Barang ditemukan' }}
                            </dd>
                        </div>

                        {{-- Lokasi --}}
                        <div>
                            <dt>
                                <svg viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0z"/>
                                    <circle cx="12" cy="10" r="2.5"/>
                                </svg>
                                Lokasi
                            </dt>

                            <dd>{{ $report->location }}</dd>
                        </div>

                        {{-- Tanggal --}}
                        <div>
                            <dt>
                                <svg viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                                    <path d="M16 3v4M8 3v4M3 10h18"/>
                                </svg>
                                Tanggal
                            </dt>

                            <dd>
                                {{ $report->event_date?->locale('id')->translatedFormat('j M Y') ?? '-' }}
                            </dd>
                        </div>

                    </dl>
                </div>
            </div>

            {{-- Alasan penolakan --}}
            @if ($report->status === 'rejected' && $revisionDeadline)
                @php
                    $revisionSecondsLeft = \App\Support\RevisionDeadline::remainingSeconds($revisionDeadline);
                    $revisionDaysLeft = intdiv($revisionSecondsLeft, 86400);
                    $revisionHoursLeft = intdiv($revisionSecondsLeft % 86400, 3600);
                    $revisionMinutesLeft = intdiv($revisionSecondsLeft % 3600, 60);
                    $revisionTimeLeft = $revisionDaysLeft > 0
                        ? $revisionDaysLeft . ' hari' . ($revisionHoursLeft > 0 ? ' ' . $revisionHoursLeft . ' jam' : '') . ' tersisa'
                        : ($revisionHoursLeft > 0
                            ? $revisionHoursLeft . ' jam' . ($revisionMinutesLeft > 0 ? ' ' . $revisionMinutesLeft . ' menit' : '') . ' tersisa'
                            : ($revisionMinutesLeft > 0 ? $revisionMinutesLeft . ' menit tersisa' : 'Kurang dari 1 menit tersisa'));
                @endphp
                <div class="fb-detail-notice fb-revision-deadline-notice"
                    data-fb-revision-deadline
                    data-deadline-url="{{ route('user.reports.deadline', $report) }}">
                    <div class="fb-revision-deadline-heading">
                        <span class="fb-revision-deadline-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="3" y="5" width="18" height="16" rx="3"/>
                                <path d="M8 3v4M16 3v4M3 10h18M8 14h3M8 17h6"/>
                            </svg>
                        </span>
                        <div>
                            <strong>Batas waktu perbaikan</strong>
                            <small>Durasi <span data-fb-revision-days>{{ \App\Support\AdminSettings::revisionDeadlineDays() }}</span> hari kalender sesuai pengaturan sistem</small>
                        </div>
                    </div>
                    <p class="fb-revision-deadline-date">Perbaiki sebelum <strong data-fb-revision-deadline-date>{{ $revisionDeadline->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB</strong></p>
                    <p class="fb-revision-deadline-remaining">
                        <strong data-fb-revision-countdown data-deadline="{{ $revisionDeadline->timestamp }}">
                            {{ $revisionSecondsLeft > 0 ? $revisionTimeLeft : 'Tenggat perbaikan telah berakhir' }}
                        </strong>
                        @if ($revisionSecondsLeft > 0)
                            . Jika melewati tenggat, laporan akan dihapus permanen.
                        @else
                            . Hubungi admin jika terdapat kekeliruan.
                        @endif
                    </p>
                </div>
            @endif
            @if ($report->rejection_reason)
                <div class="fb-detail-notice">
                    <strong>Alasan penolakan</strong>
                    <p>{{ $report->rejection_reason }}</p>
                </div>
            @endif

            {{-- Permintaan perbaikan --}}
            @foreach ($report->revisions->whereNull('closed_at') as $revision)
                <div class="fb-detail-notice">
                    <strong>Permintaan perbaikan dari Admin</strong>
                    <p>{{ $revision->note }}</p>
                </div>
            @endforeach

        @if ($openRevision || $canFixRejected)
        <section class="fb-revision-launch-card" aria-labelledby="fb-revision-launch-title">
            <span class="fb-revision-launch-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m14 4 6 6M4 20l4.2-.8L19 8.4a2.1 2.1 0 0 0-3-3L5.2 16.2 4 20Z"/>
                    <path d="M13 5 19 11"/>
                </svg>
            </span>
            <div class="fb-revision-launch-copy">
                <strong id="fb-revision-launch-title">Laporan perlu diperbaiki</strong>
                <span>Perbarui informasi sesuai catatan admin, lalu kirim kembali untuk diperiksa.</span>
            </div>
            <button type="button" class="fb-revision-open-button" data-revision-open
                aria-haspopup="dialog" aria-expanded="false" aria-controls="fb-revision-dialog">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m14 4 6 6M4 20l4.2-.8L19 8.4a2.1 2.1 0 0 0-3-3L5.2 16.2 4 20Z"/>
                    <path d="M13 5 19 11"/>
                </svg>
                Perbaiki Sekarang
            </button>
        </section>
        @endif

        </section>

        @if ($report->type === 'lost' && $report->status === 'verified')
            <section class="fb-resolution-card fb-resolution-compact" aria-labelledby="fb-resolution-title">
                <div class="fb-resolution-compact-copy">
                    <span class="fb-resolution-compact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 7 9-4 9 4-9 4-9-4Z"/>
                            <path d="M3 7v10l9 4 9-4V7"/>
                            <path d="M12 11v10"/>
                            <path d="m16 14 2 2 4-4"/>
                        </svg>
                    </span>
                    <div class="fb-resolution-compact-text">
                        <strong id="fb-resolution-title">Barang sudah Anda terima?</strong>
                        <small>Konfirmasikan penerimaan agar laporan ini selesai.</small>
                    </div>
                </div>
                <button type="button" class="fb-resolution-open" data-resolution-open aria-haspopup="dialog" aria-expanded="false" aria-controls="fb-resolution-dialog">
                    <span aria-hidden="true">✓</span> Konfirmasi Penerimaan
                </button>
            </section>

            <div class="fb-resolution-modal" id="fb-resolution-dialog" aria-hidden="true">
                <div class="fb-resolution-backdrop" data-resolution-close></div>
                <section class="fb-resolution-dialog" role="dialog" aria-modal="true" aria-labelledby="fb-resolution-modal-title" aria-describedby="fb-resolution-modal-description" tabindex="-1">
                    <header class="fb-resolution-modal-header">
                        <div class="fb-resolution-modal-heading">
                            <span class="fb-resolution-icon" aria-hidden="true">✓</span>
                            <div>
                                <h2 id="fb-resolution-modal-title">Konfirmasi Penerimaan</h2>
                                <p id="fb-resolution-modal-description">Pastikan barang sudah benar-benar Anda terima.</p>
                            </div>
                        </div>
                        <button type="button" class="fb-resolution-modal-close" data-resolution-close aria-label="Tutup formulir">×</button>
                    </header>

                    <div class="fb-resolution-modal-content">
                        <div class="fb-resolution-info-note">
                            <span class="fb-resolution-note-icon" aria-hidden="true">i</span>
                            <span>Unggah foto dan isi keterangan singkat. Status laporan menjadi <strong>Selesai</strong> setelah dikirim.</span>
                        </div>
                        <form method="POST" action="{{ route('user.reports.resolve', $report) }}" enctype="multipart/form-data" class="fb-resolution-form">
                            @csrf
                            <div class="fb-resolution-field fb-resolution-photo-field">
                                <span>Foto barang yang sudah diterima <b>*</b></span>
                                <div class="fb-resolution-photo-layout">
                                    <label class="fb-resolution-upload" data-resolution-dropzone>
                                        <input type="file" name="resolution_photo" accept="image/jpeg,image/png,image/webp" required data-resolution-file>
                                        <span class="fb-resolution-upload-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M4 15.5v3A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-3"/></svg>
                                        </span>
                                        <span class="fb-resolution-upload-copy">
                                            <strong>Pilih foto bukti penerimaan</strong>
                                            <small>Klik untuk memilih foto</small>
                                            <small class="fb-resolution-upload-meta">JPG, PNG, WebP · Maks. 5 MB</small>
                                        </span>
                                    </label>
                                    <div class="fb-resolution-selected-file" data-resolution-preview hidden>
                                        <span class="fb-resolution-selected-file-icon" aria-hidden="true">FILE</span>
                                        <span class="fb-resolution-selected-file-name" data-resolution-file-name>Nama file</span>
                                        <button type="button" class="fb-resolution-selected-file-remove" data-resolution-remove aria-label="Hapus file">Hapus</button>
                                    </div>
                                </div>
                                <small class="fb-resolution-file-error" data-resolution-file-error role="alert" aria-live="polite" hidden></small>
                                @error('resolution_photo')<small class="fb-resolution-error">{{ $message }}</small>@enderror
                            </div>
                            <label class="fb-resolution-field">
                                <span>Deskripsi / keterangan <b>*</b></span>
                                <div class="fb-resolution-textarea-wrap">
                                    <textarea name="resolution_description" rows="4" minlength="10" maxlength="300" required placeholder="Contoh: Saya menerima kembali barang di area kampus setelah menghubungi penemu." data-resolution-description>{{ old('resolution_description') }}</textarea>
                                    <small class="fb-resolution-counter" data-resolution-counter aria-live="polite">0/300</small>
                                </div>
                                @error('resolution_description')<small class="fb-resolution-error">{{ $message }}</small>@enderror
                            </label>
                            <div class="fb-resolution-modal-actions">
                                <button type="button" class="fb-resolution-cancel" data-resolution-close>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                    <span>Batal</span>
                                </button>
                                <button class="fb-resolution-submit" type="submit" data-resolution-submit>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                                    <span>Kirim Konfirmasi</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        @elseif ($report->type === 'lost' && $report->status === 'returned' && $report->resolution_photo_path)
            <section class="fb-resolution-card fb-resolution-complete">
                <div class="fb-resolution-complete-heading"><span class="fb-resolution-icon" aria-hidden="true">✓</span><div><strong>Barang Sudah Diterima</strong><small>Laporan ini telah selesai dikonfirmasi oleh Anda.</small></div></div>
                <div class="fb-resolution-proof">
                    <a href="{{ asset('storage/' . $report->resolution_photo_path) }}" target="_blank" rel="noopener">
                        <img src="{{ asset('storage/' . $report->resolution_photo_path) }}" alt="Bukti barang telah diterima">
                    </a>
                    <div><strong>Keterangan penerimaan</strong><p>{{ $report->resolution_description }}</p><small>Dikonfirmasi {{ $report->resolution_confirmed_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i') }} WIB</small></div>
                </div>
            </section>
        @endif

    @if ($openRevision || $canFixRejected)
        @php
            $revisionFeedback = $canFixRejected
                ? $report->rejection_reason
                : $openRevision?->note;
        @endphp



        <div class="fb-revision-modal" id="fb-revision-dialog" aria-hidden="true" data-auto-open="{{ $errors->any() ? 'true' : 'false' }}">
            <button type="button" class="fb-revision-backdrop" data-revision-close aria-label="Tutup popup"></button>
            <section class="fb-revision-dialog" role="dialog" aria-modal="true"
                aria-labelledby="fb-revision-modal-title" aria-describedby="fb-revision-modal-description" tabindex="-1">
                <header class="fb-revision-modal-header">
                    <div class="fb-revision-modal-heading">
                        <span class="fb-revision-modal-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m14 4 6 6M4 20l4.2-.8L19 8.4a2.1 2.1 0 0 0-3-3L5.2 16.2 4 20Z"/>
                                <path d="M13 5 19 11"/>
                            </svg>
                        </span>
                        <div>
                            <h2 id="fb-revision-modal-title">Perbaiki Laporan</h2>
                            <p id="fb-revision-modal-description">Lengkapi atau perbaiki informasi sesuai catatan admin.</p>
                        </div>
                    </div>
                    <button type="button" class="fb-revision-modal-close" data-revision-close aria-label="Tutup formulir">×</button>
                </header>

                <div class="fb-revision-modal-content">
                    {{-- Alasan penolakan sudah ditampilkan pada Informasi Laporan.
                         Di modal, tampilkan hanya catatan perbaikan aktif dari Admin. --}}
                    @if ($revisionFeedback && !$canFixRejected)
                        <div class="fb-revision-feedback">
                            <span class="fb-revision-feedback-icon" aria-hidden="true">i</span>
                            <div>
                                <strong>Catatan perbaikan dari Admin</strong>
                                <p>{{ $revisionFeedback }}</p>
                                @if ($openRevision)
                                    <small>Diminta oleh {{ $openRevision->requester_name }} · {{ $openRevision->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i') }} WIB</small>
                                @endif
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('user.reports.revision', $report) }}"
                        enctype="multipart/form-data" id="report-revision-form" class="fb-revision-form">
                        @csrf
                        <input type="hidden" name="revision_id" value="{{ $openRevision?->id ?? 0 }}">

                        <div class="fb-revision-fields">
                            <label class="fb-revision-field">
                                <span>Nama barang <b>*</b></span>
                                <span class="fb-revision-input-wrap">
                                    @include('user.components.icon', ['icon' => 'tag'])
                                    <input name="title" type="text" required minlength="2" maxlength="100" pattern="(?=.*\p{L})[\p{L}\p{N}\s().-]{2,100}" title="Nama barang wajib mengandung huruf; angka boleh digunakan untuk tipe atau seri. Gunakan hanya huruf, angka, spasi, titik, tanda hubung, atau kurung (2–100 karakter)." value="{{ old('title', $report->title) }}">
                                </span>
                            </label>

                            <label class="fb-revision-field">
                                <span>Lokasi <b>*</b></span>
                                <span class="fb-revision-input-wrap">
                                    @include('user.components.icon', ['icon' => 'pin'])
                                    <input name="location" required maxlength="255" value="{{ old('location', $report->location) }}">
                                </span>
                            </label>

                            <label class="fb-revision-field fb-revision-field-full">
                                <span>Tanggal kejadian <b>*</b></span>
                                <span class="fb-revision-input-wrap">
                                    @include('user.components.icon', ['icon' => 'calendar'])
                                    <input type="date" name="event_date" required max="{{ today()->toDateString() }}"
                                        value="{{ old('event_date', $report->event_date?->format('Y-m-d')) }}">
                                </span>
                            </label>

                            <label class="fb-revision-field fb-revision-field-full">
                                <span>Deskripsi barang <b>*</b></span>
                                <div class="fb-revision-textarea-wrap fb-revision-counter-wrap fb-description-counter-wrap fb-revision-input-wrap fb-revision-input-wrap-textarea">
                                    @include('user.components.icon', ['icon' => 'note'])
                                    <textarea name="description" required maxlength="300" rows="2"
                                        data-revision-description data-description-counter>{{ old('description', $report->description) }}</textarea>
                                    <small class="fb-revision-description-counter" data-revision-description-counter data-description-count
                                        aria-live="polite">{{ mb_strlen(old('description', $report->description ?? '')) }}/300</small>
                                </div>
                            </label>

                            <div class="fb-revision-field fb-revision-field-full">
                                <span>Ganti foto <small>(opsional bila foto lama masih sesuai)</small></span>
                                <div class="fb-revision-photo-row">
                                    <label class="fb-revision-upload" for="fb-revision-photo">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"/>
                                        </svg>
                                        <strong data-revision-file-label>Pilih foto baru</strong>
                                        <small>JPG, PNG, WEBP · Maks. 5 MB</small>
                                        <input id="fb-revision-photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @required($report->type === 'found' && !$report->photo_path)>
                                    </label>
                                </div>
                            </div>

                            <label class="fb-revision-field fb-revision-field-full">
                                <span>Catatan perbaikan <b>*</b></span>
                                <div class="fb-revision-textarea-wrap fb-revision-counter-wrap">
                                    <textarea name="response_note" required minlength="10" maxlength="300" rows="2"
                                        data-revision-response-note placeholder="Jelaskan bagian yang telah diperbaiki.">{{ old('response_note') }}</textarea>
                                    <small class="fb-revision-description-counter" data-revision-response-counter
                                        aria-live="polite">{{ mb_strlen(old('response_note', '')) < 10 ? mb_strlen(old('response_note', '')) . '/10 karakter minimum' : mb_strlen(old('response_note', '')) . '/300' }}</small>
                                </div>
                            </label>
                        </div>

                        <label class="fb-revision-confirm">
                            <input type="checkbox" name="confirmation" value="1" required @checked(old('confirmation'))>
                            <span>Saya telah memeriksa kebenaran informasi dan foto laporan ini.</span>
                        </label>

                        <div class="fb-revision-modal-actions">
                            <button type="button" class="fb-revision-cancel" data-revision-close>Batal</button>
                            <button type="submit" class="fb-revision-submit" data-revision-submit>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="M22 2 11 13"/>
                                </svg>
                                <span data-submit-label>Kirim Perbaikan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

    @endif


        </div>
        <div class="fb-detail-history">
            @include('shared.report-history', [
                'historyTitle' => 'Lacak Laporan',
                'historyDescription' => 'Riwayat aktivitas laporan Anda.',
            ])
        </div>
    </div>

    @include('user.components.activity-photo-preview')
@include('shared.description-counter')
</div>
@endsection
