<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\AdminMessageNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

final class AdminAlerts
{
    public static function send(
        string $category,
        string $title,
        string $message,
        ?int $recordId = null,
        array $extraData = [],
        ?int $exceptUserId = null,
    ): void {
        // Alert admin mengikuti preferensi; keputusan untuk pelapor tetap dikirim.
        try {
            if (
                !Schema::hasTable('notifications') ||
                !AdminSettings::notificationsEnabled($category)
            ) {
                return;
            }
            User::where('role', 'admin')
                ->when($exceptUserId !== null, fn ($query) => $query->where('id', '!=', $exceptUserId))
                ->chunkById(100, function ($admins) use (
                    $title,
                    $message,
                    $category,
                    $recordId,
                    $extraData,
                ): void {
                    foreach ($admins as $admin) {
                        $notification = new AdminMessageNotification(
                            $title,
                            $message,
                            $category,
                            $recordId,
                            $extraData,
                        );

                        if ($category === 'reports' && $recordId !== null) {
                            self::notifyReportUpdate($admin, $notification, $recordId);
                        } else {
                            self::notify($admin, $notification);
                        }
                    }
                });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function notify(?User $recipient, Notification $notification): void
    {
        try {
            if ($recipient && Schema::hasTable('notifications')) {
                $recipient->notify($notification);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Keep one admin notification per report. A status change updates the
     * existing card and makes it unread again instead of creating a duplicate.
     */
    private static function notifyReportUpdate(
        User $recipient,
        AdminMessageNotification $notification,
        int $recordId,
    ): void {
        try {
            DB::transaction(function () use ($recipient, $notification, $recordId): void {
                // Pertahankan ID notifikasi paling awal sebagai ID kanonis.
                // Tautan dari halaman yang masih terbuka tidak boleh menjadi 404
                // hanya karena ada pembaruan status atau notifikasi duplikat.
                $matches = $recipient->notifications()
                    ->where('data->category', 'reports')
                    ->where('data->record_id', $recordId)
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $existing = $matches->first();
                if ($existing) {
                    $existing->forceFill([
                        'data' => $notification->toArray($recipient),
                        'read_at' => null,
                        'created_at' => now(),
                    ])->save();

                    // Jangan hapus ID lama: tautan notifikasi yang sudah dirender
                    // di browser mungkin masih mengarah ke salah satu duplikat.
                    // Duplikat tetap disimpan sebagai riwayat, tetapi ditandai dibaca.
                    $duplicateIds = $matches->skip(1)->pluck('id');
                    if ($duplicateIds->isNotEmpty()) {
                        $recipient->notifications()
                            ->whereIn('id', $duplicateIds)
                            ->update(['read_at' => now()]);
                    }

                    return;
                }

                $recipient->notify($notification);
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
