<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemClaim;
use App\Models\ItemMatch;
use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.notifications.index', $this->notificationPage($request));
    }

    public function stats(Request $request): \Illuminate\Http\JsonResponse
    {
        $page = $this->notificationPage($request);

        return response()->json([
            'total' => $page['totalCount'],
            'unread' => $page['unreadCount'],
            'today' => $page['notificationsToday'],
            'date' => now('Asia/Jakarta')->toDateString(),
            'list_html' => view('admin.notifications.partials.live-list', $page)->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function notificationPage(Request $request): array
    {
        $filters = $request->validate([
            'category' => ['nullable', 'in:all,unread,reports,claims,registrations,system'],
            'q' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);

        $category = $filters['category'] ?? 'all';
        $search = trim($filters['q'] ?? '');
        $sort = $filters['sort'] ?? 'newest';
        $user = $request->user();

        // Ambil notifikasi milik admin, lalu satukan notifikasi laporan berdasarkan
        // record_id. Untuk setiap laporan, hanya perubahan paling baru yang tampil.
        // Ini juga merapikan notifikasi lama yang sebelumnya sudah terlanjur ganda.
        $allNotifications = DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->get();

        $latestByReport = [];
        $matchingByDay = [];
        $otherNotifications = collect();

        foreach ($allNotifications as $notification) {
            $data = $notification->data ?? [];
            $categoryKey = $data['category'] ?? null;
            $isReport = $categoryKey === 'reports'
                && (int) ($data['record_id'] ?? 0) > 0;

            if ($isReport) {
                $recordId = (int) $data['record_id'];
                $current = $latestByReport[$recordId] ?? null;
                $notificationIsUnread = $notification->read_at === null;
                $currentIsUnread = $current !== null && $current->read_at === null;

                // Notifikasi kanonis yang belum dibaca harus menang atas salinan
                // historis yang sudah dibaca, sekalipun salinan itu punya timestamp
                // lebih baru. Ini menjaga ID tautan utama tetap stabil.
                if (
                    $current === null
                    || ($notificationIsUnread && !$currentIsUnread)
                    || (
                        $notificationIsUnread === $currentIsUnread
                        && (
                            $notification->created_at->gt($current->created_at)
                            || (
                                $notification->created_at->equalTo($current->created_at)
                                && strcmp((string) $notification->id, (string) $current->id) > 0
                            )
                        )
                    )
                ) {
                    $latestByReport[$recordId] = $notification;
                }
                continue;
            }

            // Semua pemberitahuan kandidat pencocokan pada tanggal yang sama
            // ditampilkan sebagai satu kartu ringkasan, bukan kartu berulang.
            if ($categoryKey === 'matching') {
                $day = $notification->created_at->copy()
                    ->timezone('Asia/Jakarta')
                    ->toDateString();
                $matchingByDay[$day] ??= collect();
                $matchingByDay[$day]->push($notification);
                continue;
            }

            $otherNotifications->push($notification);
        }

        $matchingDailyCards = collect();
        foreach ($matchingByDay as $day => $dailyNotifications) {
            $latest = $dailyNotifications->sort(function ($left, $right): int {
                $comparison = $left->created_at->getTimestamp() <=> $right->created_at->getTimestamp();
                return $comparison === 0
                    ? strcmp((string) $left->id, (string) $right->id)
                    : $comparison;
            })->last();

            if (!$latest) {
                continue;
            }

            $card = clone $latest;
            $activityCount = $dailyNotifications->count();
            $candidateCount = 0;
            foreach ($dailyNotifications as $entry) {
                $entryData = $entry->data ?? [];
                $explicitCount = $entryData['candidate_count']
                    ?? $entryData['sync_summary']['created']
                    ?? null;

                if (is_numeric($explicitCount)) {
                    $candidateCount += max(0, (int) $explicitCount);
                    continue;
                }

                $message = html_entity_decode(
                    (string) ($entryData['message'] ?? ''),
                    ENT_QUOTES | ENT_HTML5,
                    'UTF-8',
                );
                if (preg_match('/(\\d+)\\s*kandidat\\s+baru\\b/iu', $message, $matches) === 1) {
                    $candidateCount += max(0, (int) $matches[1]);
                }
            }
            $dayLabel = date('d/m/Y', strtotime($day));
            $data = $latest->data ?? [];
            $sourceTitles = $dailyNotifications
                ->map(fn ($entry) => trim((string) ($entry->data['title'] ?? '')))
                ->filter()
                ->unique()
                ->values()
                ->all();
            $data['title'] = 'Kandidat pencocokan diperbarui';
            $data['message'] = $candidateCount > 0
                ? $candidateCount . ' kandidat baru ditemukan dari ' . $activityCount
                    . ' pembaruan pada ' . $dayLabel . '. Buka daftar kandidat untuk memeriksa semuanya.'
                : $activityCount . ' aktivitas pencocokan baru tercatat pada '
                    . $dayLabel . '. Buka daftar kandidat untuk memeriksa semuanya.';
            $data['category'] = 'matching';
            $card->setAttribute('data', $data);
            $card->setAttribute(
                'read_at',
                $dailyNotifications->contains(fn ($entry) => $entry->read_at === null)
                    ? null
                    : $latest->read_at
            );
            $card->setAttribute('grouped_notification_ids', $dailyNotifications->pluck('id')->all());
            $card->setAttribute('grouped_source_titles', $sourceTitles);
            $card->setAttribute('grouped_search_text', $dailyNotifications->map(
                fn ($entry) => implode(' ', [
                    $entry->data['title'] ?? '',
                    $entry->data['message'] ?? '',
                ])
            )->implode(' '));
            $matchingDailyCards->push($card);
        }

        $notifications = $otherNotifications
            ->concat(array_values($latestByReport))
            ->concat($matchingDailyCards)
            ->values()
            ->each(function ($notification): void {
                $data = $notification->data ?? [];
                $raw = $data['category'] ?? null;
                $text = mb_strtolower(
                    (string) ($data['title'] ?? '') . ' ' . (string) ($data['message'] ?? '')
                );

                $notification->display_category = match (true) {
                    $raw === 'reports' || str_contains($text, 'laporan') => 'reports',
                    $raw === 'claims' || str_contains($text, 'klaim') => 'claims',
                    $raw === 'users'
                        || str_contains($text, 'registrasi')
                        || str_contains($text, 'pengguna baru')
                        || str_contains($text, 'terdaftar') => 'registrations',
                    $raw === 'matching' => 'system',
                    default => 'system',
                };
            });

        // Statistik mengikuti jumlah kartu yang benar-benar ditampilkan, bukan
        // jumlah baris notifikasi historis yang sudah digabungkan.
        $todayStart = now('Asia/Jakarta')->startOfDay();
        $tomorrowStart = $todayStart->copy()->addDay();
        $totalCount = $notifications->count();
        $unreadCount = $notifications->whereNull('read_at')->count();
        $notificationsToday = $notifications
            ->filter(function ($notification) use ($todayStart, $tomorrowStart): bool {
                $createdAt = $notification->created_at->copy()->timezone('Asia/Jakarta');
                return $createdAt->gte($todayStart) && $createdAt->lt($tomorrowStart);
            })
            ->count();

        if ($category === 'unread') {
            $notifications = $notifications->filter(fn ($notification) => $notification->read_at === null);
        } elseif (in_array($category, ['reports', 'claims', 'registrations', 'system'], true)) {
            $notifications = $notifications->filter(
                fn ($notification) => $notification->display_category === $category
            );
        }

        if ($search !== '') {
            $searchLower = mb_strtolower($search);
            $reportId = null;
            if (preg_match('/\bBRG-(\d+)\b/i', $search, $matches) === 1) {
                $reportId = (int) $matches[1];
            }

            $claimIds = $reportId
                ? ItemClaim::query()->where('lost_found_item_id', $reportId)->pluck('id')->map(fn ($id) => (int) $id)->all()
                : [];

            $notifications = $notifications->filter(function ($notification) use (
                $searchLower,
                $reportId,
                $claimIds,
            ): bool {
                $data = $notification->data ?? [];
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $data['title'] ?? '',
                    $data['message'] ?? '',
                    $data['item_code'] ?? '',
                    $data['status_label'] ?? '',
                    $notification->grouped_search_text ?? '',
                ], fn ($value) => is_scalar($value))));
                if (str_contains($haystack, $searchLower)) {
                    return true;
                }

                if ($reportId === null) {
                    return false;
                }

                $recordId = (int) ($data['record_id'] ?? 0);
                return (($data['category'] ?? null) === 'reports' && $recordId === $reportId)
                    || (($data['category'] ?? null) === 'claims' && in_array($recordId, $claimIds, true));
            });
        }

        $direction = $sort === 'oldest' ? 'asc' : 'desc';
        $notifications = $notifications
            ->sort(function ($left, $right) use ($direction): int {
                $comparison = $left->created_at->getTimestamp() <=> $right->created_at->getTimestamp();
                if ($comparison === 0) {
                    $comparison = strcmp((string) $left->id, (string) $right->id);
                }
                return $direction === 'asc' ? $comparison : -$comparison;
            })
            ->values();

        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $filteredTotal = $notifications->count();
        $paginator = new LengthAwarePaginator(
            $notifications->forPage($currentPage, $perPage)->values(),
            $filteredTotal,
            $perPage,
            $currentPage,
            [
                'path' => route('admin.notifications.index'),
                'query' => $request->query(),
            ],
        );

        // Semua kartu memiliki tujuan detail, baik sudah dibaca maupun belum.
        // Dropdown, pusat notifikasi, dan aksi real-time memakai pemetaan yang sama.
        $readLinks = self::destinations($paginator->getCollection());

        return [
            'notifications' => $paginator,
            'category' => $category,
            'search' => $search,
            'sort' => $sort,
            'totalCount' => $totalCount,
            'unreadCount' => $unreadCount,
            'notificationsToday' => $notificationsToday,
            'readLinks' => $readLinks,
        ];
    }

    public function feed(): \Illuminate\Http\Response
    {
        return response()->view('admin.partials.notification-bell')
            ->header('Cache-Control', 'private, no-store');
    }

    public function markAsRead(Request $request, string $id): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $destination = $this->destination($notification);

        if (($notification->data['category'] ?? null) === 'matching') {
            // Satu kartu mewakili seluruh aktivitas pencocokan pada hari yang sama.
            // Saat dibuka, tandai semua notifikasi pembentuk kartu itu sebagai dibaca.
            $notificationDay = $notification->created_at->copy()
                ->timezone('Asia/Jakarta')
                ->toDateString();

            $request->user()->notifications()
                ->where('data->category', 'matching')
                ->get()
                ->filter(fn ($entry) => $entry->created_at->copy()
                    ->timezone('Asia/Jakarta')
                    ->toDateString() === $notificationDay)
                ->each(fn ($entry) => $entry->markAsRead());
        } else {
            $notification->markAsRead();
        }

        if ($request->expectsJson()) {
            return response()->json(['destination' => $destination]);
        }

        return redirect()->to($destination);
    }

    private const DESTINATIONS = [
        'reports' => ['admin.reports.verification.show', 'admin.items.index'],
        'claims' => ['admin.claims.show', 'admin.claims.index'],
        'chat' => ['admin.chat.show', 'admin.chat.index'],
        'users' => ['admin.users.show', 'admin.users.index'],
    ];

    private static function destinationRecords(string $category): Builder
    {
        return match ($category) {
            'reports' => LostFoundItem::query(),
            'claims' => ItemClaim::query(),
            'chat', 'users' => User::query()->where('role', 'user'),
        };
    }

    public static function destinations(Collection $notifications): array
    {
        $idsByCategory = [];
        foreach ($notifications as $notification) {
            $category = $notification->data['category'] ?? null;
            $id = (int) ($notification->data['record_id'] ?? 0);
            if (is_string($category) && isset(self::DESTINATIONS[$category]) && $id) {
                $idsByCategory[$category][] = $id;
            }
        }

        $existing = [];
        foreach ($idsByCategory as $category => $ids) {
            $records = self::destinationRecords($category)->whereKey(array_unique($ids));
            $existing[$category] = $category === 'reports'
                ? $records->pluck('status', 'id')->all()
                : array_fill_keys($records->pluck('id')->all(), true);
        }

        $links = [];
        foreach ($notifications as $notification) {
            $links[$notification->id] = self::destination($notification, $existing);
        }
        return $links;
    }

    // Only routes owned by the admin application are allowed as destinations.
    public static function destination($notification, ?array $existing = null): string
    {
        $data = $notification->data ?? [];
        $category = $data['category'] ?? null;
        $id = (int) ($data['record_id'] ?? 0);
        if ($category === 'reports') {
            $status = $existing === null && $id
                ? self::destinationRecords($category)->whereKey($id)->value('status')
                : ($existing[$category][$id] ?? null);

            return match ($status) {
                null => route('admin.items.index'),
                'verified', 'claimed', 'returned' => route('admin.items.show', $id),
                default => route('admin.reports.verification.show', $id),
            };
        }

        if (is_string($category) && isset(self::DESTINATIONS[$category])) {
            [$detail, $fallback] = self::DESTINATIONS[$category];
            $exists = $id && ($existing === null
                ? self::destinationRecords($category)->whereKey($id)->exists()
                : isset($existing[$category][$id]));

            return $exists ? route($detail, $id) : route($fallback);
        }
        if ($category === 'matching') {
            // Satu notifikasi dapat mewakili beberapa pasangan sekaligus.
            // Untuk notifikasi gabungan, arahkan ke daftar kandidat agar admin
            // dapat memilih pasangan yang benar, bukan selalu pasangan pertama.
            $matchIds = array_values(array_filter(
                array_map('intval', (array) ($data['match_ids'] ?? [])),
                fn (int $matchId): bool => $matchId > 0,
            ));
            $archivedMatchIds = array_values(array_filter(
                array_map('intval', (array) ($data['archived_match_ids'] ?? [])),
                fn (int $matchId): bool => $matchId > 0,
            ));

            if (count($matchIds) > 1) {
                return route('admin.matching.index', ['status' => 'pending']);
            }

            // If this synchronization only archived candidates, open the archive
            // rather than an empty pending queue.
            if ($matchIds === [] && count($archivedMatchIds) > 1) {
                return route('admin.matching.index', ['status' => 'below_threshold']);
            }

            // A single changed candidate opens its detail page.
            $targetId = $matchIds[0] ?? $archivedMatchIds[0] ?? $id;
            if ($targetId > 0 && ItemMatch::query()->whereKey($targetId)->exists()) {
                return route('admin.matching.show', $targetId);
            }

            if (($data['sync_summary']['archived'] ?? 0) > 0 && $matchIds === []) {
                return route('admin.matching.index', ['status' => 'below_threshold']);
            }

            return route('admin.matching.index', ['status' => 'pending']);
        }
        $title = mb_strtolower((string) ($data['title'] ?? ''));
        $message = mb_strtolower((string) ($data['message'] ?? ''));
        $combined = $title . ' ' . $message;

        if (str_contains($combined, 'klaim')) {
            return route('admin.claims.index');
        }
        if (str_contains($combined, 'pencocokan') || str_contains($combined, 'kandidat')) {
            return route('admin.matching.index', ['status' => 'pending']);
        }
        if (str_contains($combined, 'pesan') || str_contains($combined, 'chat')) {
            return route('admin.chat.index');
        }
        if (str_contains($combined, 'laporan') || str_contains($combined, 'verifikasi')) {
            return route('admin.items.index');
        }

        return route('admin.dashboard');
    }

    public function markAllAsRead(Request $request): RedirectResponse|\Illuminate\Http\Response
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back();
    }
}
