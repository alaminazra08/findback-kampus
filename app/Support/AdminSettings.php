<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Schema;

final class AdminSettings
{
    public const DEFAULTS = [
        'site_name' => 'FindBack Kampus',
        'site_tagline' => '',
        'social_banner' => '',
        'site_description' => 'Sistem informasi barang hilang dan ditemukan di kampus',
        'institution_name' => 'Fakultas Sains dan Teknologi',
        'contact_email' => '',
        'home_heading' => '',
        'brand_logo' => '',
        'brand_color' => '',
        'matching_min_score' => '50',
        'revision_deadline_days' => '30',
        'notification_reports' => '1',
        'notification_claims' => '1',
        'notification_matching' => '1',
    ];

    public static function all(?bool $tableExists = null): array
    {
        if (!($tableExists ?? Schema::hasTable('app_settings'))) {
            return self::DEFAULTS;
        }
        return array_replace(
            self::DEFAULTS,
            AppSetting::query()
                ->whereIn('setting_key', array_keys(self::DEFAULTS))
                ->pluck('setting_value', 'setting_key')
                ->all(),
        );
    }

    public static function logoUrl(array $settings, string $fallback = 'images/logo-findback.png'): string
    {
        $path = (string) ($settings['brand_logo'] ?? '');
        if (!preg_match('~\Abranding/[A-Za-z0-9]+\.(png|jpg|jpeg|webp)\z~i', $path)) {
            return asset($fallback);
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    }

    public static function brandColor(array $settings): string
    {
        $color = (string) ($settings['brand_color'] ?? '');

        return preg_match('/^#[0-9a-f]{6}$/iD', $color) ? $color : '';
    }

    public const DEFAULT_CONTACT_EMAIL = 'lab-publikasi.saintek@uinib.ac.id';

    public static function tagline(array $settings): string
    {
        return trim((string) ($settings['site_tagline'] ?? ''));
    }

    public static function contactEmail(array $settings): string
    {
        $email = trim((string) ($settings['contact_email'] ?? ''));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : self::DEFAULT_CONTACT_EMAIL;
    }

    public static function contactMailto(array $settings): string
    {
        return 'mailto:' . str_replace('%40', '@', rawurlencode(self::contactEmail($settings)));
    }

    public static function isSocialBannerPath(string $path): bool
    {
        return (bool) preg_match('~\Abranding/social/[A-Za-z0-9]+\.(png|jpg|jpeg)\z~i', $path);
    }

    public static function socialBannerUrl(array $settings): ?string
    {
        $path = (string) ($settings['social_banner'] ?? '');

        return self::isSocialBannerPath($path)
            ? url(\Illuminate\Support\Facades\Storage::disk('public')->url($path))
            : null;
    }

    public static function minimumScore(): int
    {
        return max(0, min(100, (int) self::all()['matching_min_score']));
    }

    public static function revisionDeadlineDays(): int
    {
        return max(1, min(365, (int) self::all()['revision_deadline_days']));
    }

    public static function notificationsEnabled(string $category): bool
    {
        return (self::all()['notification_' . $category] ?? '0') === '1';
    }
}
