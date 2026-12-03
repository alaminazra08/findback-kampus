<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    public function __construct(private readonly \App\Services\StatisticsReportService $reports)
    {
    }

    public function index(Request $request)
    {
        $period = $this->period($request);
        $data = $this->reports->reportData($period);

        // Halaman statistik menelusuri seluruh laporan pada periode terpilih,
        // bukan hanya delapan baris pertama. Pagination menjaga halaman tetap ringan.
        $recentPaginator = $this->reports
            ->itemsForPeriod($period)
            ->select('id', 'title', 'type', 'status', 'location', 'created_at', 'photo_path')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $data['recent'] = $recentPaginator->getCollection();
        $data['recentPaginator'] = $recentPaginator;

        return view('admin.statistics.index', $data);
    }

    public function printReport(Request $request)
    {
        $period = $this->period($request);
        $data = $this->reports->reportData($period);
        $data['reports'] = $this->reports
            ->itemsForPeriod($period)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $data['settings'] = \App\Support\AdminSettings::all();
        $data['generatedAt'] = now()->timezone('Asia/Jakarta');
        $data['periodLabel'] = [
            '7' => '7 hari',
            '30' => '30 hari',
            '90' => '90 hari',
            '365' => '365 hari (12 bulan)',
            'all' => 'Semua data',
        ][$period];
        $data['since'] = $this->reports->since($period);
        return response()
            ->view('admin.statistics.print', $data)
            ->header('Cache-Control', 'private, no-store');
    }

    public function downloadPdf(Request $request)
    {
        $period = $this->period($request);
        $data = $this->reports->reportData($period);
        $data['reports'] = $this->reports
            ->itemsForPeriod($period)
            ->select([
                'lost_found_items.id',
                'lost_found_items.title',
                'lost_found_items.type',
                'lost_found_items.location',
                'lost_found_items.status',
                'lost_found_items.created_at',
            ])
            ->addSelect([
                'reporter_name' => \Illuminate\Support\Facades\DB::table('users')
                    ->select('name')
                    ->whereColumn('users.id', 'lost_found_items.user_id')
                    ->limit(1),
            ])
            ->orderBy('lost_found_items.created_at')
            ->orderBy('lost_found_items.id')
            ->get();
        $data['settings'] = \App\Support\AdminSettings::all();
        $data['generatedAt'] = now()->timezone('Asia/Jakarta');
        $data['periodLabel'] = [
            '7' => '7 hari',
            '30' => '30 hari',
            '90' => '90 hari',
            '365' => '365 hari',
            'all' => 'Semua data',
        ][$period];
        $since = $this->reports->since($period);
        $data['periodRange'] = $since
            ? $since->timezone('Asia/Jakarta')->format('d/m/Y') . ' – ' . $data['generatedAt']->format('d/m/Y')
            : null;

        $pdf = Pdf::loadView('admin.statistics.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
                'chroot' => public_path(),
            ]);
        $pdf->render();
        $document = $pdf->getDomPDF();
        $document->getCanvas()->page_text(
            475, 815, 'Halaman {PAGE_NUM} / {PAGE_COUNT}',
            $document->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.35, 0.27, 0.31],
        );

        return $pdf->download('findback-laporan-admin-' . $period . '-' . now()->format('Ymd-His') . '.pdf');
    }

    public function downloadBoard(Request $request)
    {
        $period = $this->period($request);
        $query = $this->reports
            ->itemsForPeriod($period)
            ->where('status', 'verified')
            ->whereIn('type', ['lost', 'found']);
        // Barang yang telah mendapat pemilik tidak lagi diumumkan sebagai tersedia.
        $query->whereNotExists(function ($claims): void {
            $claims
                ->selectRaw('1')
                ->from('item_claims')
                ->whereColumn('item_claims.lost_found_item_id', 'lost_found_items.id')
                ->whereIn('item_claims.status', ['approved', 'returned']);
        });
        $query->whereNotExists(function ($matches): void {
            $matches
                ->selectRaw('1')
                ->from('item_matches')
                ->join('lost_found_items as found', 'found.id', '=', 'item_matches.found_item_id')
                ->whereColumn('item_matches.lost_item_id', 'lost_found_items.id')
                ->where('item_matches.status', 'confirmed')
                ->whereIn('found.status', ['claimed', 'returned']);
        });
        $items = $query
            ->select(['id', 'title', 'type', 'location', 'event_date', 'description', 'photo_path'])
            // Kelompokkan semua barang hilang lebih dahulu, lalu barang ditemukan.
            ->orderByRaw("CASE WHEN type = 'lost' THEN 0 WHEN type = 'found' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) {
                $item->board_photo = $this->boardPhotoData($item->photo_path);
                return $item;
            });
        // Gabungkan barang hilang dan ditemukan dalam satu alur kartu.
        // Query di atas sudah mengurutkan barang hilang lebih dahulu,
        // lalu barang ditemukan; setiap halaman diisi maksimal 9 kartu (3x3).
        // Dengan demikian, jenis berikutnya langsung mengisi ruang kosong
        // setelah jenis sebelumnya tanpa membuat halaman terpisah.
        $pages = $items->chunk(9)->map(function ($chunk) {
            return ['items' => $chunk->values()];
        })->values();
        if ($pages->isEmpty()) {
            $pages = collect([['items' => collect()]]);
        }
        return Pdf::loadView('admin.statistics.board', [
            'pages' => $pages,
            'total' => $items->count(),
            'settings' => \App\Support\AdminSettings::all(),
            'generatedAt' => now()->timezone('Asia/Jakarta'),
            'periodLabel' => [
                '7' => '7 hari',
                '30' => '30 hari',
                '90' => '90 hari',
                '365' => '365 hari',
                'all' => 'Semua data',
            ][$period],
        ])
            ->setPaper([0, 0, 607.5, 1080])
            ->setOptions([
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
                'chroot' => public_path(),
            ])
            ->download('findback-papan-informasi-tv-' . now()->format('Ymd-His') . '.pdf');
    }

    private function period(Request $request): string
    {
        $validated = $request->validate(['period' => ['nullable', 'in:7,30,90,365,all']]);
        return (string) ($validated['period'] ?? '30');
    }

    private function boardPhotoData(?string $photoPath): ?string
    {
        if (!$photoPath) {
            return null;
        }

        $candidates = [
            public_path(ltrim(str_replace('\\', '/', $photoPath), '/')),
            public_path('storage/' . ltrim(str_replace('\\', '/', $photoPath), '/')),
        ];

        foreach ($candidates as $absolutePath) {
            if (!is_file($absolutePath) || !is_readable($absolutePath)) {
                continue;
            }

            $mime = mime_content_type($absolutePath) ?: 'image/jpeg';

            return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absolutePath));
        }

        return null;
    }
}
