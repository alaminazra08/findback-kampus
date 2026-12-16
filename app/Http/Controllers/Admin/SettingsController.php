<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\LostFoundItem;
use App\Services\MatchingSynchronizationService;
use App\Support\AdminAlerts;
use App\Support\AdminSettings;
use App\Support\RevisionDeadline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;

class SettingsController extends Controller
{
    public function index()
    {
        // Tabel wajib sudah dibuat sesuai SQL modul Pengaturan.
        abort_unless(Schema::hasTable('app_settings'), 503, 'Tabel app_settings belum tersedia.');

        $settings = AdminSettings::all(tableExists: true);
        request()->attributes->set(AdminSettings::class . '.branding', $settings);

        $system = [
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
        ];

        return view('admin.settings.index', compact('settings', 'system'));
    }

    public function update(Request $request, MatchingSynchronizationService $matchingSynchronizer)
    {
        abort_unless(Schema::hasTable('app_settings'), 503, 'Tabel app_settings belum tersedia.');

        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'site_tagline' => ['nullable', 'string', 'max:60'],
            'home_heading' => ['nullable', 'string', 'max:120'],
            'site_description' => ['present', 'nullable', 'string', 'max:500'],
            'institution_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'brand_logo_upload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=1600,max_height=1600'],
            'brand_logo_reset' => ['nullable', 'boolean'],
            'social_banner_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:width=1200,height=630'],
            'social_banner_reset' => ['nullable', 'boolean'],
            'matching_min_score' => ['required', 'integer', 'between:0,100'],
            'revision_deadline_days' => ['required', 'integer', 'between:1,365'],
        ]);

        $upload = $request->file('brand_logo_upload');
        $bannerUpload = $request->file('social_banner_upload');
        $newLogo = null;
        $newBanner = null;
        $oldBanner = null;
        $oldLogo = null;
        $updatedActiveReports = 0;
        $matchingSyncResult = null;
        try {
            if ($upload) {
                $newLogo = $upload->store('branding', 'public');
                if (!$newLogo) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'brand_logo_upload' => 'Logo gagal disimpan. Coba lagi.',
                    ]);
                }
                $data['brand_logo'] = $newLogo;
            } elseif ($request->boolean('brand_logo_reset')) {
                $data['brand_logo'] = '';
            }

            if ($bannerUpload) {
                $newBanner = $bannerUpload->store('branding/social', 'public');
                if (!$newBanner) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'social_banner_upload' => 'Banner gagal disimpan. Coba lagi.',
                    ]);
                }
                $data['social_banner'] = $newBanner;
            } elseif ($request->boolean('social_banner_reset')) {
                $data['social_banner'] = '';
            }

            unset($data['brand_logo_upload'], $data['brand_logo_reset'],
                $data['social_banner_upload'], $data['social_banner_reset']);
            // Perubahan dibandingkan nilai efektif (termasuk default), bukan sekadar
            // keberadaan baris database. Tidak mencatat nilai sensitif pada log.
            $transactionResult = DB::transaction(function () use (
                $data,
                &$oldLogo,
                &$oldBanner,
                &$updatedActiveReports,
                &$matchingSyncResult,
                $matchingSynchronizer,
            ): array {
                $stored = AppSetting::query()
                    ->whereIn('setting_key', array_keys(AdminSettings::DEFAULTS))
                    ->lockForUpdate()
                    ->pluck('setting_value', 'setting_key')
                    ->all();
                $previous = array_replace(AdminSettings::DEFAULTS, $stored);
                $oldLogo = $previous['brand_logo'];
                $oldBanner = $previous['social_banner'];
                $changed = [];

                foreach ($data as $key => $submittedValue) {
                    $value = (string) $submittedValue;
                    if ((string) $previous[$key] !== $value) {
                        $changed[] = $key;
                    }
                    // Hindari UPDATE berulang jika tidak ada perubahan.
                    if (!array_key_exists($key, $stored) || (string) $stored[$key] !== $value) {
                        AppSetting::query()->updateOrCreate(
                            ['setting_key' => $key],
                            ['setting_value' => $value],
                        );
                    }
                }

                // Sinkronkan seluruh laporan yang masih aktif. Satu kebijakan tenggat
                // dipakai bersama oleh antrean admin, detail pelapor, dan scheduler.
                // Tenggat dihitung dari waktu penolakan awal (bukan waktu tombol Simpan).
                if (array_key_exists('revision_deadline_days', $data)) {
                    $deadlineDays = max(1, min(365, (int) $data['revision_deadline_days']));

                    LostFoundItem::query()
                        ->where('status', 'rejected')
                        ->where(function ($query) {
                            $query->whereNull('revision_expires_at')
                                ->orWhere('revision_expires_at', '>', now());
                        })
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->chunkById(100, function ($items) use ($deadlineDays, &$updatedActiveReports) {
                            foreach ($items as $item) {
                                $baseTime = $item->reviewed_at ?? $item->created_at ?? now();
                                $newDeadline = RevisionDeadline::from($baseTime, $deadlineDays);

                                $item->forceFill([
                                    'revision_expires_at' => $newDeadline,
                                    'revision_reminder_sent_at' => null,
                                    'revision_final_warning_sent_at' => null,
                                ])->save();

                                $updatedActiveReports++;
                            }
                        });
                }

                // A changed threshold is applied to existing candidates as part
                // of the same database transaction as the setting update. This
                // keeps the saved threshold and candidate statuses consistent.
                if (in_array('matching_min_score', $changed, true)) {
                    $matchingSyncResult = $matchingSynchronizer->synchronize(
                        max(0, min(100, (int) $data['matching_min_score'])),
                    );

                    if (!empty($matchingSyncResult['too_many_pairs'])) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'matching_min_score' => sprintf(
                                'Ambang belum diubah karena terdapat %s kombinasi laporan. Batas sinkronisasi saat ini %s kombinasi. Coba lagi setelah jumlah laporan terverifikasi lebih sedikit.',
                                number_format((int) $matchingSyncResult['total_pairs'], 0, ',', '.'),
                                number_format(MatchingSynchronizationService::MAX_PAIRS, 0, ',', '.'),
                            ),
                        ]);
                    }
                }

                return [
                    'changed_keys' => $changed,
                    'matching_sync' => $matchingSyncResult,
                ];
            });
            $changedKeys = $transactionResult['changed_keys'];
            $matchingSyncResult = $transactionResult['matching_sync'];

        } catch (\Throwable $error) {
            if ($newLogo) {
                Storage::disk('public')->delete($newLogo);
            }
            if ($newBanner) {
                Storage::disk('public')->delete($newBanner);
            }
            throw $error;
        }

        if (in_array('brand_logo', $changedKeys, true)
            && preg_match('~\Abranding/[A-Za-z0-9]+\.(png|jpg|jpeg|webp)\z~i', (string) $oldLogo)) {
            Storage::disk('public')->delete($oldLogo);
        }

        if (in_array('social_banner', $changedKeys, true)
            && AdminSettings::isSocialBannerPath((string) $oldBanner)) {
            Storage::disk('public')->delete($oldBanner);
        }

        // Log sesudah commit database supaya perubahan yang gagal tidak tercatat sukses.
        foreach ($changedKeys as $key) {
            Log::info('FindBack admin setting changed', [
                'actor_id' => $request->user()->id,
                'setting_key' => $key,
                'changed' => true,
            ]);
        }

        $matchingSyncMessage = null;
        if (is_array($matchingSyncResult)) {
            if (empty($matchingSyncResult['ready'])) {
                $matchingSyncMessage = sprintf(
                    'Ambang %d%% berhasil disimpan. Sinkronisasi kandidat lama belum dapat dilakukan karena ditemukan %d laporan hilang dan %d laporan ditemukan yang terverifikasi.',
                    (int) $data['matching_min_score'],
                    (int) ($matchingSyncResult['lost_count'] ?? 0),
                    (int) ($matchingSyncResult['found_count'] ?? 0),
                );
            } else {
                $changeSummary = [];
                if ((int) $matchingSyncResult['created'] > 0) {
                    $changeSummary[] = number_format((int) $matchingSyncResult['created'], 0, ',', '.') . ' kandidat baru';
                }
                if ((int) $matchingSyncResult['reactivated'] > 0) {
                    $changeSummary[] = number_format((int) $matchingSyncResult['reactivated'], 0, ',', '.') . ' aktif kembali';
                }
                if ((int) $matchingSyncResult['archived'] > 0) {
                    $changeSummary[] = number_format((int) $matchingSyncResult['archived'], 0, ',', '.') . ' masuk arsip';
                }
                if ($changeSummary === [] && (int) $matchingSyncResult['updated'] > 0) {
                    $changeSummary[] = number_format((int) $matchingSyncResult['updated'], 0, ',', '.') . ' kandidat diperbarui';
                }
                if ($changeSummary === []) {
                    $changeSummary[] = 'tidak ada perubahan kandidat';
                }

                $matchingSyncMessage = sprintf(
                    'Ambang %d%% diterapkan; %s. Keputusan Admin tetap aman.',
                    (int) $data['matching_min_score'],
                    implode(', ', $changeSummary),
                );

                if (!empty($matchingSyncResult['changed'])) {
                    AdminAlerts::send(
                        'matching',
                        'Ambang pencocokan diperbarui',
                        $matchingSyncMessage,
                        $matchingSyncResult['match_ids'][0]
                            ?? $matchingSyncResult['archived_match_ids'][0]
                            ?? null,
                        [
                            'match_ids' => $matchingSyncResult['match_ids'],
                            'archived_match_ids' => $matchingSyncResult['archived_match_ids'],
                            'report_ids' => $matchingSyncResult['report_ids'],
                            'top_matches' => $matchingSyncResult['top_matches'],
                            'sync_summary' => [
                                'minimum_score' => (int) $data['matching_min_score'],
                                'created' => $matchingSyncResult['created'],
                                'reactivated' => $matchingSyncResult['reactivated'],
                                'updated' => $matchingSyncResult['updated'],
                                'archived' => $matchingSyncResult['archived'],
                                'preserved' => $matchingSyncResult['preserved'],
                            ],
                        ],
                        (int) $request->user()->id,
                    );
                }
            }
        }

        if ($matchingSyncMessage !== null && $updatedActiveReports > 0) {
            $matchingSyncMessage .= sprintf(
                ' Tenggat juga diperbarui untuk %d laporan.',
                $updatedActiveReports,
            );
        }

        if ($request->expectsJson()) {
            $savedDays = AdminSettings::revisionDeadlineDays();
            $syncMessage = $matchingSyncMessage ?? ($updatedActiveReports > 0
                ? "Durasi {$savedDays} hari berhasil diterapkan pada {$updatedActiveReports} laporan yang masih aktif."
                : "Pengaturan berhasil disimpan. Durasi {$savedDays} hari berlaku untuk laporan yang ditolak berikutnya.");

            return response()->json([
                'message' => $syncMessage,
                'revision_deadline_days' => $savedDays,
                'updated_active_reports' => $updatedActiveReports,
                'matching_sync' => $matchingSyncResult ? [
                    'ready' => (bool) ($matchingSyncResult['ready'] ?? false),
                    'minimum_score' => (int) $data['matching_min_score'],
                    'evaluated' => (int) ($matchingSyncResult['evaluated'] ?? 0),
                    'created' => (int) ($matchingSyncResult['created'] ?? 0),
                    'reactivated' => (int) ($matchingSyncResult['reactivated'] ?? 0),
                    'updated' => (int) ($matchingSyncResult['updated'] ?? 0),
                    'archived' => (int) ($matchingSyncResult['archived'] ?? 0),
                    'preserved' => (int) ($matchingSyncResult['preserved'] ?? 0),
                ] : null,
            ]);
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', $matchingSyncMessage ?? 'Pengaturan berhasil disimpan.');
    }
}
