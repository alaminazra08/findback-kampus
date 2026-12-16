<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>{{ $heading }} | {{ $siteName }}</title>
    <style>
        :root { color-scheme: light dark; supported-color-schemes: light dark; }
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        @media only screen and (max-width: 480px) {
            .outer-pad { padding: 12px 10px !important; }
            .content-pad { padding: 24px 20px !important; }
            .brand-pad { padding: 18px 20px !important; }
            .mail-heading { font-size: 24px !important; line-height: 31px !important; }
            .action-button { display: block !important; }
        }
        @media (prefers-color-scheme: dark) {
            .mail-bg { background-color: #161419 !important; }
            .mail-card { background-color: #252229 !important; border-color: #49434b !important; }
            .mail-copy, .mail-heading { color: #f5f0f3 !important; }
            .mail-muted { color: #d0c6ce !important; }
            .mail-note { background-color: #312c34 !important; border-color: #59505c !important; }
            .mail-link { color: #f1b9cb !important; }
            .mail-divider { border-color: #49434b !important; }
        }
    </style>
</head>
<body class="mail-bg" style="margin:0;padding:0;background-color:#f5f1f3;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" class="mail-bg" style="background-color:#f5f1f3;">
        <tr><td align="center" class="outer-pad" style="padding:30px 14px;">
            <!--[if mso]><table role="presentation" width="600" cellspacing="0" cellpadding="0"><tr><td><![endif]-->
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;table-layout:fixed;">
                <tr><td class="brand-pad" align="center" bgcolor="{{ $accent }}" style="background-color:{{ $accent }};padding:24px 28px;border-radius:14px 14px 0 0;color:#ffffff;">
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center">
                        <tr>
                            <td width="56" valign="middle" style="width:56px;padding-right:12px;">
                                <img src="{{ $logoUrl }}" alt="" width="52" height="52" style="display:block;width:52px;height:52px;object-fit:contain;background-color:#ffffff;border-radius:10px;">
                            </td>
                            <td valign="middle" align="left" style="color:#ffffff;word-break:break-word;">
                                <div style="font-size:21px;font-weight:bold;line-height:27px;color:#ffffff;">{{ $siteName }}</div>
                                @if ($tagline !== '')
                                    <div style="font-size:13px;line-height:19px;color:#ffffff;">{{ $tagline }}</div>
                                @endif
                                <div style="font-size:12px;line-height:18px;color:#ffffff;">{{ $institution }}</div>
                            </td>
                        </tr>
                    </table>
                </td></tr>
                <tr><td class="mail-card content-pad mail-copy" bgcolor="#ffffff" style="background-color:#ffffff;color:#29232a;border:1px solid #e7dce1;border-top:0;padding:32px;border-radius:0 0 14px 14px;font-size:16px;line-height:25px;overflow-wrap:anywhere;">
                    <h1 class="mail-heading" style="margin:0 0 20px;text-align:center;color:#29232a;font-size:28px;line-height:36px;">{{ $heading }}</h1>
                    <p style="margin:0 0 12px;font-weight:bold;">Halo, {{ $recipientName }}!</p>
                    <p style="margin:0 0 24px;">{{ $intro }}</p>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px;">
                        <tr><td align="center">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="max-width:100%;">
                                <tr><td align="center" bgcolor="{{ $accent }}" style="border-radius:8px;background-color:{{ $accent }};">
                                    <a class="action-button" href="{{ $actionUrl }}" style="display:inline-block;padding:15px 24px;border:1px solid {{ $accent }};border-radius:8px;background-color:{{ $accent }};color:#ffffff;font-size:16px;font-weight:bold;line-height:22px;text-decoration:none;">{{ $actionLabel }}</a>
                                </td></tr>
                            </table>
                        </td></tr>
                    </table>
                    <p class="mail-muted" style="margin:0 0 22px;font-size:14px;line-height:21px;color:#62545e;text-align:center;">{{ $expiry }}</p>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px;">
                        <tr><td class="mail-note mail-copy" style="padding:14px 16px;background-color:#f9f5f7;border:1px solid #eadfe4;border-radius:8px;color:#41343d;font-size:14px;line-height:21px;">
                            <strong>Keamanan akun</strong><br>{{ $notice }}
                        </td></tr>
                    </table>
                    <p class="mail-muted" style="margin:0 0 20px;font-size:14px;line-height:21px;color:#62545e;overflow-wrap:anywhere;">Butuh bantuan? <a class="mail-link" href="{{ $contactMailto }}" style="color:{{ $accent }};text-decoration:underline;">{{ $contactEmail }}</a></p>
                    <p style="margin:0 0 20px;">Salam hangat,<br><strong>Tim {{ $siteName }}</strong></p>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="table-layout:fixed;">
                        <tr><td class="mail-divider mail-muted" style="border-top:1px solid #eadfe4;padding-top:16px;color:#62545e;font-size:12px;line-height:19px;overflow-wrap:anywhere;word-break:break-all;">
                            Jika tombol tidak berfungsi, salin tautan berikut ke browser:<br>
                            <a class="mail-link" href="{{ $actionUrl }}" style="color:{{ $accent }};text-decoration:underline;overflow-wrap:anywhere;word-break:break-all;">{{ $actionUrl }}</a>
                        </td></tr>
                    </table>
                </td></tr>
                <tr><td align="center" class="mail-muted" style="padding:20px 12px 0;color:#62545e;font-size:12px;line-height:19px;overflow-wrap:anywhere;">
                    <strong>{{ $siteName }}</strong><br>
                    {{ $description }}<br>
                    {{ $institution }}<br>
                    &copy; {{ now()->year }} {{ $siteName }}
                </td></tr>
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
        </td></tr>
    </table>
</body>
</html>
