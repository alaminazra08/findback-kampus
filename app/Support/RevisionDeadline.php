<?php

namespace App\Support;

use App\Models\LostFoundItem;
use Illuminate\Support\Carbon;

final class RevisionDeadline
{
    public static function days(): int
    {
        return AdminSettings::revisionDeadlineDays();
    }

    public static function from($baseTime, ?int $days = null): Carbon
    {
        $duration = max(1, min(365, $days ?? self::days()));

        return Carbon::parse($baseTime)->addDays($duration);
    }

    /**
     * Return the stored deadline, or derive it for legacy rejected reports
     * that predate revision_expires_at.
     */
    public static function forItem(LostFoundItem $item): ?Carbon
    {
        if ($item->revision_expires_at) {
            return Carbon::parse($item->revision_expires_at);
        }

        $baseTime = $item->reviewed_at ?? $item->created_at;

        return $baseTime ? self::from($baseTime) : null;
    }

    public static function remainingSeconds(?Carbon $deadline, $now = null): int
    {
        if (!$deadline) {
            return 0;
        }

        return max(0, (int) Carbon::parse($now ?? now())->diffInSeconds($deadline, false));
    }
}
