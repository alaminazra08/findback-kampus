<?php

namespace App\Services;

use App\Models\LostFoundItem;
use Illuminate\Database\Eloquent\Builder;

class PublicItemSearch
{
    public static function query(string $search = ''): Builder
    {
        $query = LostFoundItem::where('status', 'verified');
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        return $query;
    }
}
