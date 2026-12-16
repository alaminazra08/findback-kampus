<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#780d2e">
    <meta name="description" content="Verifikasi alamat email akun FindBack Kampus.">
    <title>Verifikasi Email | FindBack Kampus</title>
    <link rel="icon" href="{{ asset('favicon.png') }}">
    <style>
        :root {
            color-scheme: light;
            --wine: #780d2e;
            --wine-dark: #451326;
            --rose: #a91549;
            --ink: #351725;
            --muted: #786b73;
            --line: #f0dce4;
            --soft: #fff7fa;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html {
            width: 100%;
            min-height: 100%;
            overflow-x: clip;
            background: #fcf8fa;
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        body {
            width: 100%;
            min-width: 320px;
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            overflow-x: clip;
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            background:
                radial-gradient(ellipse at 7% 8%, rgba(245, 207, 222, .72), transparent 34%),
                radial-gradient(ellipse at 95% 90%, rgba(220, 213, 250, .48), transparent 32%),
                linear-gradient(135deg, #fffafb 0%, #f8f3f7 55%, #fff 100%);
        }

        button { font: inherit; }

        .verify-page {
            position: relative;
            isolation: isolate;
            display: grid;
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
            place-items: center;
            padding: clamp(22px, 5vh, 42px) 16px;
            overflow: clip;
        }

        .verify-page::before,
        .verify-page::after {
            position: absolute;
            z-index: -1;
            width: 420px;
            height: 420px;
            border: 1px solid rgba(151, 17, 62, .07);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .verify-page::before {
            top: -270px;
            left: -220px;
            box-shadow: 0 0 0 34px rgba(151, 17, 62, .022), 0 0 0 70px rgba(151, 17, 62, .015);
        }

        .verify-page::after {
            right: -270px;
            bottom: -280px;
            border-color: rgba(91, 56, 145, .07);
            box-shadow: 0 0 0 38px rgba(91, 56, 145, .02);
        }

        .verify-wrap {
            position: relative;
            z-index: 1;
            width: min(100%, 620px);
            min-width: 0;
            margin-inline: auto;
        }

        /* One unified brand panel: logo and wordmark belong to the same box. */
        .brand {
            display: flex;
            width: fit-content;
            max-width: 100%;
            min-width: 0;
            align-items: center;
            justify-content: center;
            gap: 13px;
            margin: 0 auto 20px;
            padding: 10px 19px 10px 11px;
            background: rgba(255, 255, 255, .94);
            border: 1px solid rgba(240, 220, 228, .96);
            border-radius: 19px;
            box-shadow: 0 10px 30px rgba(69, 19, 38, .075);
        }

        .brand img {
            display: block;
            flex: 0 0 48px;
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .brand-copy {
            display: grid;
            min-width: 0;
            gap: 3px;
            text-align: left;
        }

        .brand-copy strong {
            color: var(--wine-dark);
            font-size: clamp(16px, 2.3vw, 19px);
            font-weight: 850;
            line-height: 1.2;
            letter-spacing: -.035em;
        }

        .brand-copy span {
            color: #927d87;
            font-size: clamp(8px, 1.5vw, 10px);
            font-weight: 800;
            line-height: 1.4;
            letter-spacing: .12em;
            overflow-wrap: anywhere;
        }

        .card {
            width: 100%;
            min-width: 0;
            padding: clamp(26px, 5vw, 44px);
            text-align: center;
            background: rgba(255, 255, 255, .97);
            border: 1px solid rgba(238, 218, 227, .96);
            border-radius: clamp(22px, 3vw, 29px);
            box-shadow: 0 26px 75px rgba(68, 17, 39, .105), 0 3px 12px rgba(68, 17, 39, .03);
            -webkit-backdrop-filter: blur(12px);
            backdrop-filter: blur(12px);
        }

        .icon-wrap {
            display: grid;
            width: 70px;
            height: 70px;
            margin: 0 auto 21px;
            place-items: center;
            color: var(--wine);
            background: linear-gradient(145deg, #fff0f5, #f8dfe9);
            border: 1px solid #f2d5e0;
            border-radius: 23px;
        }

        .icon-wrap svg { width: 34px; height: 34px; }

        .eyebrow {
            display: inline-flex;
            max-width: 100%;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #a31546;
            font-size: 10px;
            font-weight: 850;
            letter-spacing: .17em;
            line-height: 1.5;
            text-transform: uppercase;
        }

        .eyebrow::before, .eyebrow::after {
            flex: 0 0 17px;
            width: 17px;
            height: 1px;
            background: #e7b8ca;
            content: "";
        }

        h1 {
            margin: 12px 0 11px;
            color: var(--wine-dark);
            font-size: clamp(27px, 4.5vw, 35px);
            line-height: 1.16;
            letter-spacing: -.045em;
            overflow-wrap: anywhere;
        }

        .intro {
            max-width: 480px;
            margin: 0 auto;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .email-panel {
            display: flex;
            width: 100%;
            min-width: 0;
            align-items: center;
            gap: 12px;
            margin: 24px 0 18px;
            padding: 14px 16px;
            text-align: left;
            background: linear-gradient(110deg, #fff9fb, #fff);
            border: 1px solid var(--line);
            border-radius: 16px;
        }

        .email-icon {
            display: grid;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            place-items: center;
            color: var(--wine);
            background: #fbeaf0;
            border-radius: 13px;
        }

        .email-icon svg { width: 19px; height: 19px; }

        .email-copy {
            display: grid;
            flex: 1 1 auto;
            min-width: 0;
            gap: 3px;
        }

        .email-copy small {
            color: #9a8790;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .email-copy strong {
            color: #4b1c2e;
            font-size: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .status {
            display: flex;
            width: 100%;
            min-width: 0;
            align-items: flex-start;
            gap: 10px;
            margin: 16px 0;
            padding: 12px 14px;
            color: #286641;
            text-align: left;
            background: #f0faf3;
            border: 1px solid #cce8d4;
            border-radius: 13px;
            font-size: 13px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .status svg {
            flex: 0 0 18px;
            width: 18px;
            height: 18px;
            margin-top: 1px;
        }

        .steps {
            display: grid;
            width: 100%;
            min-width: 0;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px;
            margin: 23px 0 20px;
            padding: 15px 8px;
            background: #fcf8fa;
            border: 1px solid #f3e7ec;
            border-radius: 16px;
        }

        .step {
            display: grid;
            min-width: 0;
            justify-items: center;
            gap: 7px;
            color: #877781;
            font-size: 11px;
            line-height: 1.45;
            text-align: center;
        }

        .step-label { min-width: 0; overflow-wrap: anywhere; }

        .step-num {
            display: grid;
            width: 26px;
            height: 26px;
            place-items: center;
            color: #94133d;
            background: #f7e4ec;
            border-radius: 50%;
            font-size: 11px;
            font-weight: 850;
        }

        .step:first-child .step-num { color: #fff; background: #8d1239; }

        .hint {
            max-width: 480px;
            margin: 0 auto 17px;
            color: #887780;
            font-size: 12px;
            line-height: 1.7;
        }

        .actions { display: grid; width: 100%; gap: 9px; }
        .actions form { width: 100%; min-width: 0; margin: 0; }

        .primary {
            display: flex;
            width: 100%;
            min-width: 0;
            min-height: 52px;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px 16px;
            color: #fff;
            background: linear-gradient(110deg, #790d30, #a41148);
            border: 0;
            border-radius: 14px;
            box-shadow: 0 11px 23px rgba(121, 13, 48, .19);
            font-size: 14px;
            font-weight: 800;
            line-height: 1.4;
            text-align: center;
            cursor: pointer;
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .primary span { min-width: 0; overflow-wrap: anywhere; }
        .primary svg { flex: 0 0 18px; width: 18px; height: 18px; }
        .primary:hover { transform: translateY(-1px); box-shadow: 0 14px 27px rgba(121, 13, 48, .24); }
        .primary:focus-visible, .logout:focus-visible { outline: 3px solid rgba(164, 17, 72, .28); outline-offset: 3px; }

        .logout-form { margin: 0; }
        .logout {
            display: inline-flex;
            max-width: 100%;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 14px;
            color: #8e2346;
            background: transparent;
            border: 0;
            font-size: 13px;
            font-weight: 750;
            cursor: pointer;
        }

        .footer {
            margin: 17px 0 0;
            color: #a18e97;
            font-size: 10px;
            letter-spacing: .04em;
            line-height: 1.6;
            text-align: center;
        }

        @media (max-width: 600px) {
            .verify-page {
                place-items: start center;
                padding: max(18px, env(safe-area-inset-top)) 13px max(22px, env(safe-area-inset-bottom));
            }

            .verify-wrap { width: min(100%, 440px); }

            .brand {
                gap: 10px;
                margin-bottom: 15px;
                padding: 9px 15px 9px 9px;
                border-radius: 16px;
            }

            .brand img { flex-basis: 43px; width: 43px; height: 43px; }
            .brand-copy strong { font-size: 16px; }
            .brand-copy span { font-size: 8px; letter-spacing: .105em; }

            .card { padding: 25px clamp(15px, 5vw, 23px); border-radius: 22px; }
            .icon-wrap { width: 64px; height: 64px; margin-bottom: 17px; border-radius: 20px; }
            .icon-wrap svg { width: 31px; height: 31px; }
            .eyebrow { gap: 6px; font-size: 9px; letter-spacing: .13em; }
            .eyebrow::before, .eyebrow::after { flex-basis: 12px; width: 12px; }
            h1 { margin: 11px 0 10px; font-size: clamp(25px, 7vw, 31px); }
            .intro { font-size: 13px; line-height: 1.72; }
            .email-panel { gap: 10px; margin: 20px 0 15px; padding: 11px; }
            .email-copy strong { font-size: 13px; }
            .status { padding: 11px; font-size: 12px; }
            .steps { gap: 2px; margin: 19px 0 16px; padding: 12px 4px; }
            .step { gap: 6px; font-size: 10px; }
            .step-num { width: 25px; height: 25px; }
            .hint { margin-bottom: 14px; font-size: 11px; }
            .primary { min-height: 50px; padding: 12px 10px; font-size: 13px; }
            .footer { margin-top: 14px; font-size: 9px; }
        }

        @media (max-width: 360px) {
            .verify-page { padding-right: 10px; padding-left: 10px; }
            .card { padding-right: 13px; padding-left: 13px; }
            .brand-copy span { letter-spacing: .07em; }
            .step { font-size: 9px; }
            .steps { padding-right: 2px; padding-left: 2px; }
        }

        @media (max-height: 700px) and (min-width: 601px) {
            .verify-page { place-items: start center; padding-top: 20px; padding-bottom: 20px; }
            .brand { margin-bottom: 13px; }
            .card { padding-top: 27px; padding-bottom: 27px; }
            .icon-wrap { margin-bottom: 15px; }
            .steps { margin-top: 17px; margin-bottom: 15px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition: none !important; }
        }
    </style>
</head>
<body>
<main class="verify-page">
    <div class="verify-wrap">
        <header class="brand" aria-label="{{ $fbBrand['site_name'] }}">
            <img src="{{ \App\Support\AdminSettings::logoUrl($fbBrand) }}" alt="Logo {{ $fbBrand['site_name'] }}">
            <span class="brand-copy">
                <strong>{{ $fbBrand['site_name'] }}</strong>
                @if (\App\Support\AdminSettings::tagline($fbBrand) !== '')
                    <span>{{ \App\Support\AdminSettings::tagline($fbBrand) }}</span>
                @endif
            </span>
        </header>

        <section class="card" aria-labelledby="verify-title">
            <div class="icon-wrap" aria-hidden="true">
                <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="7" width="24" height="18" rx="4"/>
                    <path d="m5 9 11 8 11-8"/>
                    <path d="m11.5 20 3 3 6-7"/>
                </svg>
            </div>

            <span class="eyebrow">Keamanan akun FindBack</span>
            <h1 id="verify-title">Satu langkah lagi!</h1>
            <p class="intro">Pastikan alamat email Anda benar-benar milik Anda. Buka email verifikasi dari FindBack Kampus, lalu tekan tombol verifikasi untuk mengaktifkan akun.</p>

            <div class="email-panel">
                <span class="email-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                        <path d="m3 7 9 6 9-6"/>
                    </svg>
                </span>
                <span class="email-copy">
                    <small>Email pendaftaran</small>
                    <strong>{{ auth()->user()->email }}</strong>
                </span>
            </div>

            @if (session('status'))
                <div class="status" role="status" aria-live="polite">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 3 3 5-6"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <div class="steps" aria-label="Tahapan verifikasi email">
                <div class="step"><span class="step-num">1</span><span class="step-label">Buka kotak<br>masuk email</span></div>
                <div class="step"><span class="step-num">2</span><span class="step-label">Tekan tombol<br>verifikasi</span></div>
                <div class="step"><span class="step-num">3</span><span class="step-label">Akun siap<br>digunakan</span></div>
            </div>

            <p class="hint">Belum menerima email? Periksa folder spam atau kirim ulang tautan verifikasi.</p>

            <div class="actions">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="primary" type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 3 10 14"/>
                            <path d="m21 3-7 18-4-7-7-4 18-7Z"/>
                        </svg>
                        <span>Kirim ulang email verifikasi</span>
                    </button>
                </form>

                <form class="logout-form" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10 17l5-5-5-5M15 12H3"/>
                            <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                        </svg>
                        Keluar dari akun
                    </button>
                </form>
            </div>
        </section>

        <p class="footer">FAKULTAS SAINS DAN TEKNOLOGI · UIN IMAM BONJOL PADANG</p>
    </div>
</main>
</body>
</html>
