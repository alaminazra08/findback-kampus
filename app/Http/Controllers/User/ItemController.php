<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\LostFoundItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    /**
     * Menampilkan daftar barang yang sudah diverifikasi.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:lost,found'],
            'location' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $filters['search'] = trim($filters['search'] ?? '');
        $filters['location'] = trim($filters['location'] ?? '');
        $query = \App\Services\PublicItemSearch::query($filters['search']);
        if ($filters['location'] !== '') {
            $query->where('location', 'like', "%{$filters['location']}%");
        }
        if (!empty($filters['type'])) $query->where('type', $filters['type']);
        if (!empty($filters['date'])) $query->whereDate('event_date', $filters['date']);
        $sort = $request->validate(['sort' => ['nullable', 'in:new,old']])['sort'] ?? 'new';
        $direction = $sort === 'old' ? 'asc' : 'desc';
        $query->orderBy('created_at', $direction)->orderBy('id', $direction);
        // Keep public catalog pagination aligned with the 10-item FindBack standard.
        $items = $query
            ->paginate(10)
            ->appends($request->except(['per_page', 'page']))
            ->fragment('daftar-barang');
        return view('user.items.index', compact('items', 'filters', 'sort'));
    }

    /**
     * Detail barang yang sudah diverifikasi.
     */
    public function show(LostFoundItem $item): View
    {
        abort_unless($item->status === 'verified', 404);

        return view('user.items.show', compact('item'));
    }
}
