<?php

namespace App\Services;

use App\Models\{ItemClaim, ItemMatch, LostFoundItem};

class ReportClosureService
{
    // Caller must hold the found item and claim locks inside a transaction.
    public function synchronize(ItemClaim $claim, LostFoundItem $found, bool $apply = true): ?int
    {
        if ($claim->status !== 'returned' || !$claim->returned_at || !$claim->user_id ||
            $found->type !== 'found' || $found->status !== 'returned' ||
            (int) $claim->lost_found_item_id !== (int) $found->id) {
            return null;
        }
        $matches = ItemMatch::query()->where('found_item_id', $found->id)
            ->where('status', 'confirmed')->lockForUpdate()->get();
        if ($matches->count() !== 1) {
            return null;
        }
        $match = $matches->first();
        $lost = LostFoundItem::query()->lockForUpdate()->find($match->lost_item_id);
        if (!$lost || $lost->type !== 'lost' || $lost->status !== 'verified' ||
            (int) $lost->user_id !== (int) $claim->user_id ||
            !$match->reviewed_at || $match->reviewed_at->gt($claim->returned_at)) {
            return null;
        }
        if (ItemMatch::query()->where('lost_item_id', $lost->id)->where('status', 'confirmed')
            ->where('id', '!=', $match->id)->exists()) {
            return null;
        }
        if ($apply) {
            $lost->update(['status' => 'returned']);
        }
        return $lost->id;
    }
}
