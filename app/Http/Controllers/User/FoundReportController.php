<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Models\LostFoundItem;
use App\Services\ReportSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FoundReportController extends Controller
{
    public function create(Request $request): View
    {
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $sort = $request->query('sort') === 'oldest' ? 'oldest' : 'newest';
        $items = LostFoundItem::where('status', 'verified')->where('type', 'found')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->orderBy('event_date', $sort === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', 'desc')->paginate(12)->appends(compact('search', 'sort'));

        return view('user.reports.gallery', ['items' => $items, 'kind' => 'found', 'search' => $search, 'sort' => $sort]);
    }
    public function form(): View
    {
        return view('user.reports.found-create');
    }

    public function store(
        StoreReportRequest $request,
        ReportSubmissionService $submissions,
    ): RedirectResponse {
        try {
            $submissions->submit(
                $request->user(),
                'found',
                $request->validated(),
                $request->file('photo'),
            );
        } catch (\Throwable $exception) {
            report($exception);
            return back()
                ->withInput()
                ->with('error', 'Laporan gagal disimpan. Silakan coba kembali.');
        }
        return redirect()
            ->route('user.reports.index')
            ->with(
                'success',
                'Laporan barang ditemukan berhasil dikirim dan menunggu verifikasi Admin.',
            );
    }
}
