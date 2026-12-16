<?php

namespace App\Support;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

final class AuthEmail
{
    public static function verification($notifiable, string $url): MailMessage
    {
        // The URL is created and signed by Laravel's VerifyEmail notification.
        return self::message($notifiable, $url, false);
    }

    public static function passwordReset($notifiable, string $token): MailMessage
    {
        // Match Laravel's own ResetPassword::resetUrl implementation, including
        // any existing URL callback. Do not regenerate or alter the broker token.
        $url = ResetPassword::$createUrlCallback
            ? call_user_func(ResetPassword::$createUrlCallback, $notifiable, $token)
            : url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

        return self::message($notifiable, $url, true);
    }

    private static function message($notifiable, string $url, bool $reset): MailMessage
    {
        $settings = AdminSettings::all();
        $siteName = trim((string) $settings['site_name']) ?: AdminSettings::DEFAULTS['site_name'];
        $siteName = preg_replace('/[\r\n]+/', ' ', $siteName);
        $institution = trim((string) $settings['institution_name']) ?: AdminSettings::DEFAULTS['institution_name'];
        $description = trim((string) $settings['site_description']) ?: AdminSettings::DEFAULTS['site_description'];
        $name = trim((string) ($notifiable->name ?? '')) ?: 'Pengguna';
        $color = AdminSettings::brandColor($settings);
        $accent = $color === '' ? '#850c2d' : self::darken($color);

        $minutes = (int) ($reset
            ? config('auth.passwords.' . config('auth.defaults.passwords') . '.expire')
            : config('auth.verification.expire', 60));

        $title = $reset ? 'Atur ulang kata sandi' : 'Verifikasi email Anda';
        $data = [
            'siteName' => $siteName,
            'tagline' => AdminSettings::tagline($settings),
            'contactEmail' => AdminSettings::contactEmail($settings),
            'contactMailto' => AdminSettings::contactMailto($settings),
            'institution' => $institution,
            'description' => $description,
            'logoUrl' => url(AdminSettings::logoUrl($settings)),
            'accent' => $accent,
            'recipientName' => $name,
            'heading' => $title,
            'intro' => $reset
                ? 'Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda. Gunakan tombol di bawah untuk membuat kata sandi baru.'
                : 'Terima kasih telah mendaftar. Verifikasi alamat email Anda untuk mengaktifkan akun dan mulai menggunakan layanan kami.',
            'actionLabel' => $reset ? 'Atur Ulang Kata Sandi' : 'Verifikasi Email',
            'actionUrl' => $url,
            'expiry' => 'Tautan berlaku selama ' . $minutes . ' menit.',
            'notice' => $reset
                ? 'Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini. Kata sandi Anda tidak akan berubah.'
                : 'Jika Anda tidak melakukan pendaftaran akun, silakan abaikan email ini.',
        ];

        return (new MailMessage)
            ->subject($title . ' | ' . $siteName)
            ->view([
                'html' => 'emails.auth-action',
                'text' => 'emails.auth-action-text',
            ], $data);
    }

    private static function darken(string $color): string
    {
        // Darken configured colors for legible white email button text.
        // A dark accent also gives white button text sufficient contrast.
        $rgb = sscanf($color, '#%02x%02x%02x');
        return sprintf('#%02x%02x%02x',
            (int) round($rgb[0] * 0.40 + 22 * 0.60),
            (int) round($rgb[1] * 0.40 + 16 * 0.60),
            (int) round($rgb[2] * 0.40 + 25 * 0.60),
        );
    }
}
