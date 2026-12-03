{{-- FindBack Kampus - Formulir Pelaporan Barang --}}

<style>
    /* Barang hilang = marun */
    .cu-form-wrap {
        --main: #990d3d;
        --dark: #851333;
        --soft: #fff1f3;
        --line: #f0ced8;
        --glow: rgba(139, 10, 51, 0.16);
        --title: #3b0a1a;
    }
    /* Barang ditemukan = HIJAU terang */
    .cu-form-wrap.found {
        --main: #21734c;
        --dark: #174c35;
        --soft: #edf7f1;
        --line: #cde6d6;
        --glow: rgba(22, 163, 74, 0.18);
        --title: #14401f;
    }

    /* Hilangkan biru bawaan browser */
    .cu-form-wrap { accent-color: var(--main); }
    .cu-form-wrap input,
    .cu-form-wrap textarea { caret-color: var(--main); }
    .cu-form-wrap *:focus-visible { outline: 2px solid var(--main) !important; outline-offset: 2px; }
    .cu-form-wrap ::selection { background: var(--soft); color: var(--dark); }

    .cu-form-wrap .cu-svg {
        width: 20px; height: 20px; flex: none;
        fill: none; stroke: currentColor; stroke-width: 1.8;
        stroke-linecap: round; stroke-linejoin: round;
    }
    .cu-form-wrap .req { color: #e11d1d !important; font-weight: 700; }

    /* Judul halaman */
    .cu-form-wrap .cu-title h1 { color: var(--title) !important; }
    .cu-form-wrap .cu-round,
    .cu-form-wrap .cu-round.green,
    .cu-form-wrap .cu-round.red { background: var(--main) !important; color: #fff !important; }

    /* Kartu putih */
    .cu-form-wrap form.cu-report-form,
    .cu-form-wrap .cu-panel {
        background: #ffffff !important;
        border: 1px solid #e5e5e5 !important;
        border-radius: 22px !important;
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.06) !important;
    }

    /* Langkah 1-2-3 */
    .cu-form-wrap .cu-steps li { color: #222 !important; }
    .cu-form-wrap .cu-steps li span { background: var(--soft) !important; color: var(--main) !important; }
    .cu-form-wrap .cu-steps .active {
        color: var(--main) !important;
        background: transparent !important;
        background-color: transparent !important;
        background-image: none !important;
        box-shadow: none !important;
    }
    .cu-form-wrap .cu-steps .active span { background: var(--main) !important; color: #fff !important; }
    .cu-form-wrap .cu-steps li::before,
    .cu-form-wrap .cu-steps li::after { border-color: var(--main) !important; background-color: var(--main) !important; }

    /* Judul bagian */
    .cu-form-wrap .cu-sechead {
        display: flex; align-items: center; gap: 14px;
        background: var(--soft);
        border-left: 5px solid var(--main);
        border-radius: 12px;
        padding: 14px 18px;
        margin-bottom: 20px;
    }
    .cu-form-wrap .cu-sechead .cu-chip {
        width: 46px; height: 46px; border-radius: 12px;
        background: #fff; color: var(--main);
        display: grid; place-items: center;
    }
    .cu-form-wrap .cu-sechead h2 { margin: 0 !important; color: var(--main) !important; font-size: 20px; }
    .cu-form-wrap .cu-sechead p { margin: 2px 0 0 !important; color: #444 !important; font-size: 14px; }

    /* Label & kotak isian putih dengan ikon */
    .cu-form-wrap .cu-fields label { color: #1f1f1f !important; font-weight: 700; }
    .cu-form-wrap .cu-ic { position: relative; display: block; margin-top: 8px; font-weight: 400; }
    .cu-form-wrap .cu-ic > .cu-svg,
    .cu-form-wrap .cu-ic > .cu-icon {
        position: absolute; left: 14px; top: 15px;
        width: 18px; height: 18px;
        color: var(--main); pointer-events: none;
    }
    .cu-form-wrap .cu-ic.cu-ic-textarea > .cu-svg,
    .cu-form-wrap .cu-ic.cu-ic-textarea > .cu-icon {
        top: 14px;
    }
    .cu-form-wrap .cu-fields input,
    .cu-form-wrap .cu-fields textarea {
        width: 100%;
        background: #ffffff !important;
        background-color: #ffffff !important;
        border: 1.5px solid var(--line) !important;
        border-radius: 14px !important;
        color: #222 !important;
        padding: 13px 14px 13px 46px !important;
        box-shadow: none !important;
    }
    .cu-form-wrap .cu-fields input::placeholder,
    .cu-form-wrap .cu-fields textarea::placeholder { color: #8a8f98 !important; }
    .cu-form-wrap .cu-fields input:focus,
    .cu-form-wrap .cu-fields textarea:focus {
        outline: none !important;
        border-color: var(--main) !important;
        box-shadow: 0 0 0 4px var(--glow) !important;
    }

    /* Upload foto */
    .cu-form-wrap .cu-upload {
        background: #fff !important;
        border: 2px dashed var(--line) !important;
        color: var(--main) !important;
    }
    .cu-form-wrap .cu-upload strong { color: var(--main) !important; }
    .cu-form-wrap .cu-upload:hover { background: var(--soft) !important; border-color: var(--main) !important; }

    /* Tombol */
    .cu-form-wrap .cu-btn:not(.light),
    .cu-form-wrap .cu-btn.green:not(.light) {
        background: var(--main) !important;
        background-image: none !important;
        border-color: var(--main) !important;
        color: #fff !important;
        border-radius: 14px !important;
        box-shadow: 0 3px 10px var(--glow) !important;
    }
    .cu-form-wrap .cu-btn:not(.light):hover { background: var(--dark) !important; }
    .cu-form-wrap .cu-btn.light {
        background: #fff !important;
        border: 1.5px solid var(--line) !important;
        color: var(--main) !important;
        border-radius: 14px !important;
        font-weight: 700;
    }

    /* Kolom kosong = merah */
    .cu-form-wrap .cu-fields input.is-invalid,
    .cu-form-wrap .cu-fields textarea.is-invalid {
        border: 1.5px solid #d92d20 !important;
        background: #fff5f5 !important;
        box-shadow: 0 0 0 3px rgba(217, 45, 32, 0.12) !important;
    }
    .cu-form-wrap .cu-upload.is-invalid { border-color: #d92d20 !important; background: #fff5f5 !important; }
    .cu-field-error { display: block; margin-top: 4px; color: #d92d20; font-size: 12px; font-weight: 500; }

    /* ===== HIJAU TERANG: khusus laporan ditemukan (paksa menimpa CSS lain) ===== */

    /* Langkah 1-2-3: yang aktif (Isi informasi) */
    .cu-form-wrap.found .cu-steps li.active,
    .cu-form-wrap.found .cu-steps .active {
        background: transparent !important;
        background-color: transparent !important;
        background-image: none !important;
        box-shadow: none !important;
        color: #174c35 !important;
    }
    .cu-form-wrap.found .cu-steps li.active span {
        background: #21734c !important;
        color: #fff !important;
    }
    /* Nomor langkah yang belum aktif */
    .cu-form-wrap.found .cu-steps li:not(.active) span {
        background: #e2f2e7 !important;
        color: #21734c !important;
    }

    /* Kotak "Informasi Barang" */
    .cu-form-wrap.found .cu-sechead {
        background: #edf7f1 !important;
        background-color: #edf7f1 !important;
        background-image: none !important;
        border-left: 5px solid #21734c !important;
    }
    .cu-form-wrap.found .cu-sechead .cu-chip {
        background: #ffffff !important;
        color: #21734c !important;
    }
    .cu-form-wrap.found .cu-sechead h2 {
        color: #174c35 !important;
    }
    .cu-form-wrap.found .cu-sechead p,
    .cu-form-wrap.found .cu-sechead .cu-muted {
        color: #3f5f4a !important;
    }

    /* Compact layout shared by both report types; no wizard behavior changes. */
    .cu-form-wrap { --main:#781330; --dark:#5c1025; --soft:#fbf3f5; --line:#ead5dc; --title:#781330; max-width:840px; min-width:0; }
    .cu-form-wrap.found { --main:#245345; --dark:#183d32; --soft:#f0f6f3; --line:#d5e4dc; --title:#245345; }
    /* Tombol kembali mengikuti navigasi teks pada halaman detail: tanpa kotak. */
    .cu-form-wrap .cu-back-link {
        display:inline-flex; align-items:center; justify-content:flex-start; gap:8px;
        width:auto; max-width:100%; min-height:44px;
        padding:0; margin:0 0 8px;
        border:0; border-radius:0;
        background:transparent; box-shadow:none; color:var(--main)!important;
        font-size:13px; font-weight:600; line-height:1.4;
        text-decoration:none; white-space:normal;
        transition:color .18s ease;
    }
    .cu-form-wrap .cu-back-link:hover {
        background:transparent; border-color:transparent; color:var(--dark)!important;
        text-decoration:underline; text-underline-offset:3px;
    }
    .cu-form-wrap .cu-back-link svg {
        width:18px; height:18px; flex:none;
    }
    .cu-form-wrap .cu-back-link:focus-visible {
        outline:2px solid var(--main); outline-offset:3px;
    }
    /* Tanggal memakai satu ikon kalender native di sisi kanan (tanpa ikon dekoratif ganda). */
    .cu-form-wrap .cu-fields .cu-date-field { display:block; min-width:0; width:100%; }
    .cu-form-wrap .cu-fields input[type="date"] {
        display:block; width:100%; min-width:0; max-width:100%;
        padding-left:12px!important; padding-right:12px!important;
        color-scheme:light; box-sizing:border-box; cursor:pointer;
    }
    .cu-form-wrap .cu-fields input[type="date"]::-webkit-calendar-picker-indicator {
        cursor:pointer; opacity:.82; margin:0; padding:2px;
    }
    .cu-form-wrap .cu-title { margin:0 0 18px!important; gap:12px; align-items:center; }
    .cu-form-wrap .cu-title h1 { font-size:clamp(21px, 3vw, 28px)!important; margin:0 0 4px!important; line-height:1.25; }
    .cu-form-wrap .cu-title p { font-size:13px!important; line-height:1.5; margin:0!important; }
    .cu-form-wrap .cu-title .cu-round { width:46px; height:46px; flex:0 0 46px; }
    .cu-form-wrap form.cu-report-form { padding:22px!important; border-radius:18px!important; box-shadow:0 4px 18px #00000008!important; }
    .cu-form-wrap .cu-steps { margin:0 0 16px!important; padding:0 0 14px!important; gap:8px; }
    .cu-form-wrap .cu-steps li { justify-content:center; min-width:0; font-size:12px; }
    .cu-form-wrap .cu-steps li span { flex:none; width:26px; height:26px; }
    .cu-form-wrap.found .cu-steps li.active span { background:var(--main)!important; }
    .cu-form-wrap.found .cu-steps li:not(.active) span { background:var(--soft)!important; color:var(--main)!important; }
    .cu-form-wrap .cu-sechead, .cu-form-wrap.found .cu-sechead { padding:10px 12px; gap:10px; margin-bottom:16px; background:var(--soft)!important; border-left:3px solid var(--main)!important; }
    .cu-form-wrap .cu-sechead .cu-chip { width:36px; height:36px; flex:0 0 36px; color:var(--main)!important; }
    .cu-form-wrap .cu-sechead h2 { font-size:17px!important; color:var(--main)!important; }
    .cu-form-wrap .cu-sechead p { font-size:12px!important; line-height:1.5; }
    .cu-form-wrap .cu-fields { grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; margin:0; }
    .cu-form-wrap .cu-fields label { min-width:0; font-size:13px!important; line-height:1.4; }
    .cu-form-wrap .cu-ic { margin-top:6px; }
    .cu-form-wrap .cu-fields input, .cu-form-wrap .cu-fields textarea { box-sizing:border-box; min-width:0; max-width:100%; min-height:46px!important; padding:10px 12px 10px 38px!important; font-size:14px!important; border-radius:10px!important; }
    .cu-form-wrap .cu-fields textarea { min-height:88px!important; resize:vertical; }
    .cu-form-wrap .cu-ic > .cu-svg, .cu-form-wrap .cu-ic > .cu-icon { left:12px; top:13px; width:18px; height:18px; }
    .cu-form-wrap .cu-ic.cu-ic-textarea > .cu-svg, .cu-form-wrap .cu-ic.cu-ic-textarea > .cu-icon { top:12px; }
    .cu-form-wrap .cu-actions { margin-top:16px; padding-top:14px; gap:8px; }
    .cu-form-wrap .cu-actions .cu-btn { min-height:44px; padding:9px 16px; border-radius:10px!important; }
    .cu-form-wrap .cu-upload { padding:18px; margin:12px 0; gap:8px; }
    .cu-form-wrap .cu-upload > .cu-icon { color:var(--main); }
    .cu-form-wrap .cu-upload input::file-selector-button { background:var(--main); }
    .cu-form-wrap .cu-preview:not([hidden]) { display:block; max-height:200px; }
    .cu-form-wrap .cu-review div { grid-template-columns:minmax(100px, 30%) minmax(0,1fr); gap:8px; padding:8px 0; }
    .cu-form-wrap .cu-note:not([role="alert"]) { background:var(--soft); border-color:var(--line); color:var(--dark); padding:12px; margin:14px 0; }
    .cu-form-wrap .cu-check input { accent-color:var(--main); }
    @media(max-width:640px) {
        .cu-form-wrap { padding-bottom:16px; }
        .cu-form-wrap .cu-back-link { min-height:42px; padding:9px 12px; margin-bottom:14px; font-size:12px; }
        .cu-form-wrap form.cu-report-form { padding:14px!important; }
        .cu-form-wrap .cu-fields { grid-template-columns:minmax(0,1fr); gap:12px; }
        .cu-form-wrap .cu-fields input, .cu-form-wrap .cu-fields textarea { font-size:16px!important; }
        .cu-form-wrap .cu-steps li { flex-direction:column; gap:5px; font-size:11px; text-align:center; }
        .cu-form-wrap .cu-actions { justify-content:stretch; flex-wrap:wrap; }
        .cu-form-wrap .cu-actions > :not([hidden]) { flex:1 1 auto; }
        .cu-form-wrap .cu-review div { grid-template-columns:minmax(0,1fr); gap:3px; }
    }


    /* Final field alignment: keep every leading icon visible and reserve its space. */
    .cu-form-wrap .cu-fields .cu-ic { position:relative; display:block; width:100%; min-width:0; }
    .cu-form-wrap .cu-fields .cu-ic > .cu-icon,
    .cu-form-wrap .cu-fields .cu-ic > .cu-svg {
        z-index:4;
        display:block;
        position:absolute;
        left:12px;
        top:50%;
        transform:translateY(-50%);
        width:18px;
        height:18px;
        color:var(--main);
        pointer-events:none;
    }
    .cu-form-wrap .cu-fields .cu-ic.cu-ic-textarea > .cu-icon,
    .cu-form-wrap .cu-fields .cu-ic.cu-ic-textarea > .cu-svg {
        top:12px;
        transform:none;
    }
    .cu-form-wrap .cu-fields .cu-ic input:not([type="date"]),
    .cu-form-wrap .cu-fields .cu-ic textarea {
        padding-left:40px!important;
    }
    .cu-form-wrap .cu-fields .cu-ic input[type="date"] {
        padding-left:12px!important;
        padding-right:12px!important;
        text-indent:0;
        appearance:auto;
        -webkit-appearance:auto;
    }
    /* Jangan tampilkan ikon kiri pada field tanggal; ikon native kanan adalah satu-satunya pemicu kalender. */
    .cu-form-wrap .cu-fields .cu-date-field > .cu-icon,
    .cu-form-wrap .cu-fields .cu-date-field > .cu-svg { display:none!important; }
    .cu-form-wrap .cu-fields .fb-description-counter-wrap { position:relative; display:block; width:100%; min-width:0; }
    .cu-form-wrap .cu-fields .fb-description-counter-wrap textarea { padding-left:40px!important; }
    @media(max-width:640px) {
        .cu-form-wrap .cu-fields .cu-ic > .cu-icon,
        .cu-form-wrap .cu-fields .cu-ic > .cu-svg { left:12px; width:18px; height:18px; }
        .cu-form-wrap .cu-fields .cu-ic input:not([type="date"]),
        .cu-form-wrap .cu-fields .cu-ic textarea,
        .cu-form-wrap .cu-fields .cu-ic input[type="date"],
        .cu-form-wrap .cu-fields .fb-description-counter-wrap textarea { padding-left:40px!important; }
        .cu-form-wrap .cu-fields .cu-ic input[type="date"] {
            padding-left:12px!important; padding-right:12px!important;
        }
    }
    .cu-form-wrap .cu-optional{color:#777;font-size:12px;font-weight:600;margin-left:4px}
    .cu-form-wrap .cu-upload{max-width:100%;min-width:0}
    .cu-form-wrap .cu-upload>span{overflow-wrap:anywhere}
    @media(max-width:560px){.cu-form-wrap .cu-upload{padding:18px 12px}.cu-form-wrap .cu-sechead{gap:10px;padding:12px}.cu-form-wrap .cu-sechead h2{font-size:17px}.cu-form-wrap .cu-sechead p{font-size:12px}}
</style>

<div class="cu-form-wrap fb-report-kind-{{ $kind }} {{ $kind === 'found' ? 'found' : '' }}">
    <a class="cu-back-link" href="{{ route('user.reports.' . $kind . '.create') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m12 19-7-7 7-7M5 12h14"/>
        </svg>
        <span>Kembali ke Daftar Barang {{ $kind === 'found' ? 'Ditemukan' : 'Hilang' }}</span>
    </a>
    <header class="cu-title cu-title-icon"><span
            class="cu-round {{ $kind === 'found' ? 'green' : 'red' }}">@include('user.components.icon', ['icon' => $kind === 'found' ? 'box' : 'search'])</span>
        <div>
            <h1>{{ $heading }}</h1>
            <p>{{ $kind === 'found' ? 'Bantu barang yang kamu temukan kembali ke pemiliknya.' : 'Ceritakan barang yang hilang di lingkungan Fakultas Sains dan Teknologi.' }}
            </p>
        </div>
    </header>
    <form class="cu-panel cu-report-form" data-wizard method="POST" enctype="multipart/form-data"
        action="{{ route('user.reports.' . $kind . '.store') }}">@csrf
        @if ($errors->any())
            <div class="cu-note" role="alert">
                <strong>Periksa kembali isian laporanmu</strong>
                <ul>
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <ol class="cu-steps" aria-label="Tahap pelaporan">
            <li class="active"><span>1</span>Isi informasi</li>
            <li><span>2</span>Upload foto</li>
            <li><span>3</span>Periksa & kirim</li>
        </ol>

        <section data-step="0">
            <div class="cu-sechead">
                <span class="cu-chip"><svg class="cu-svg" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg></span>
                <div>
                    <h2>Informasi Barang</h2>
                    <p class="cu-muted">Kolom bertanda <span class="req">*</span> wajib diisi.</p>
                </div>
            </div>
            <div class="cu-fields">
                <label class="full">Nama barang <span class="req">*</span>
                    <span class="cu-ic">@include('user.components.icon', ['icon' => 'tag'])
                    <input name="title" type="text" required minlength="2" maxlength="100" pattern="(?=.*\p{L})[\p{L}\p{N}\s().-]{2,100}"
                        title="Nama barang wajib mengandung huruf; angka boleh digunakan untuk tipe atau seri. Gunakan hanya huruf, angka, spasi, titik, tanda hubung, atau kurung (2–100 karakter)."
                        value="{{ old('title') }}" placeholder="Contoh: iPhone 15 Pro Max atau Dompet Eiger"></span>
                </label>
                <label class="full">Deskripsi barang <span class="req">*</span>
                    <span class="cu-ic cu-ic-textarea">@include('user.components.icon', ['icon' => 'note'])
                    <span class="fb-description-counter-wrap">
                        <textarea name="description" required maxlength="300" rows="4" data-description-counter
                            placeholder="Tulis warna, merek, ukuran, dan ciri khas (stiker, goresan, isi barang)...">{{ old('description') }}</textarea>
                        <small class="fb-description-counter" data-description-count aria-live="polite">0/300</small>
                    </span></span>
                </label>
                <label>Lokasi {{ $kind === 'found' ? 'ditemukan' : 'terakhir' }} <span class="req">*</span>
                    <span class="cu-ic">@include('user.components.icon', ['icon' => 'pin'])
                    <input name="location" required maxlength="255" value="{{ old('location') }}"
                        placeholder="Contoh: Lab Komputer lantai 2"></span>
                </label>
                <label>Tanggal {{ $kind === 'found' ? 'ditemukan' : 'hilang' }} <span class="req">*</span>
                    <span class="cu-ic cu-date-field">
                        <input type="date" name="event_date" max="{{ today()->toDateString() }}" required
                            aria-label="Tanggal {{ $kind === 'found' ? 'ditemukan' : 'hilang' }}"
                            title="Pilih tanggal {{ $kind === 'found' ? 'ditemukan' : 'hilang' }}"
                            value="{{ old('event_date') }}">
                    </span>
                </label>
            </div>
        </section>

        <section data-step="1" hidden>
            <div class="cu-sechead">
                <span class="cu-chip"><svg class="cu-svg" viewBox="0 0 24 24"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg></span>
                <div>
                    <h2>Foto Barang</h2>
                    <p class="cu-muted">Gunakan foto yang jelas. JPG, PNG, atau WEBP, maksimal 5 MB. {{ $kind === 'found' ? 'Foto wajib diunggah untuk laporan barang ditemukan.' : 'Foto opsional. Kamu tetap dapat mengirim laporan tanpa foto.' }}</p>
                </div>
            </div>
            <label class="cu-upload" for="cu-report-photo">@include('user.components.icon', ['icon' => 'upload'])<strong>Pilih foto barang @if ($kind === 'found')<span class="req">*</span>@else<span class="cu-optional">(Opsional)</span>@endif</strong><span>{{ $kind === 'found' ? 'Foto membantu admin memeriksa barang yang ditemukan.' : 'Jika tidak memiliki foto, laporan tetap dapat dikirim dan akan ditampilkan dengan ilustrasi pengganti.' }}</span><input id="cu-report-photo" type="file" name="photo"
                    accept="image/jpeg,image/png,image/webp" @required($kind === 'found') data-preview data-max="5242880"></label><img
                class="cu-preview" alt="Pratinjau foto barang" hidden>
            <p class="cu-file-info" role="status"></p>
        </section>

        <section data-step="2" hidden>
            <div class="cu-sechead">
                <span class="cu-chip"><svg class="cu-svg" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg></span>
                <div>
                    <h2>Periksa Laporanmu</h2>
                    <p class="cu-muted">Pastikan semua informasi sudah benar sebelum dikirim.</p>
                </div>
            </div>
            <div class="cu-review" data-review></div>
            <div class="cu-note"><strong>Menunggu verifikasi admin</strong>
                <p>Laporan belum langsung dipublikasikan. Admin akan memeriksa informasi dan foto terlebih dahulu.</p>
            </div><label class="cu-check"><input type="checkbox" name="confirmation" value="1" required> Saya
                memastikan informasi laporan ini benar.</label>
        </section>

        <div class="cu-actions"><a class="cu-btn light"
                href="{{ route('user.reports.' . $kind . '.create') }}">Batal</a><button type="button"
                class="cu-btn light" data-prev hidden>Kembali</button><button type="button"
                class="cu-btn {{ $kind === 'found' ? 'green' : '' }}" data-next>Lanjutkan →</button><button
                type="submit" class="cu-btn {{ $kind === 'found' ? 'green' : '' }}" data-submit hidden>Kirim laporan
                →</button>
        </div>
    </form>
@include('shared.description-counter')
</div>