<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemClaim;
use App\Models\ItemMatch;
use App\Models\LostFoundItem;
use App\Notifications\MatchConfirmedNotification;
use App\Support\AdminAlerts;
use App\Support\AdminSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class MatchingController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:all,pending,confirmed,rejected,below_threshold'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? 'all';
        $search = trim($filters['q'] ?? '');

        // Keep the ordering deterministic so the number shown in the list and
        // the number calculated on the detail page always refer to the same row.
        $query = $this->candidateListQuery($status, $search)
            ->with(['lostItem', 'foundItem', 'reviewer'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $counts = ItemMatch::query()
            ->whereIn('status', ['pending', 'confirmed', 'rejected'])
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $archivedCount = ItemMatch::query()->where('status', 'below_threshold')->count();

        return view('admin.matching.index', [
            'matches' => $query->paginate(10)->withQueryString(),
            'status' => $status,
            'search' => $search,
            'archivedCount' => $archivedCount,
            'stats' => [
                'all' => $counts->sum(),
                'pending' => (int) $counts->get('pending', 0),
                'confirmed' => (int) $counts->get('confirmed', 0),
                'rejected' => (int) $counts->get('rejected', 0),
            ],
        ]);
    }

    public function show(Request $request, ItemMatch $match): View
    {
        $match->load(['lostItem.reporter', 'foundItem.reporter', 'reviewer']);
        $history = \App\Support\ItemJourney::forMatch($match);
        $relatedClaim = null;
        if ($match->status === 'confirmed' && $match->lostItem?->user_id && $match->foundItem) {
            $relatedClaim = ItemClaim::query()
                ->where('lost_found_item_id', $match->found_item_id)
                ->where('user_id', $match->lostItem->user_id)
                ->orderByRaw("CASE status WHEN 'returned' THEN 0 WHEN 'approved' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END")
                ->latest('id')
                ->first();
        }

        // Links opened from the candidate list retain its filters. Notifications
        // and direct links may not have them, so use the matching list's default
        // scope (or the archive scope for an archived candidate).
        $allowedStatuses = ['all', 'pending', 'confirmed', 'rejected', 'below_threshold'];
        $status = (string) $request->query(
            'status',
            $match->status === 'below_threshold' ? 'below_threshold' : 'all',
        );
        if (! in_array($status, $allowedStatuses, true)) {
            $status = $match->status === 'below_threshold' ? 'below_threshold' : 'all';
        }
        $search = trim((string) $request->query('q', ''));
        $candidateQuery = $this->candidateListQuery($status, $search);

        // If an old notification points to a candidate outside the supplied
        // filter, fall back to its appropriate default list instead of showing
        // a misleading position.
        if (! (clone $candidateQuery)->whereKey($match->getKey())->exists()) {
            $status = $match->status === 'below_threshold' ? 'below_threshold' : 'all';
            $candidateQuery = $this->candidateListQuery($status, '');
        }

        // The index is ordered by created_at DESC, then id DESC. Count records
        // before this candidate to reproduce the same 1-based list number,
        // independent of pagination (page 2 starts at 11, page 3 at 21, etc.).
        $candidateNumber = (clone $candidateQuery)
            ->where(function ($before) use ($match) {
                $before->where('created_at', '>', $match->created_at)
                    ->orWhere(function ($sameTimestamp) use ($match) {
                        $sameTimestamp->where('created_at', '=', $match->created_at)
                            ->where('id', '>', $match->id);
                    });
            })
            ->count() + 1;

        return view('admin.matching.show', [
            'match' => $match,
            'history' => $history,
            'relatedClaim' => $relatedClaim,
            'candidateNumber' => $candidateNumber,
        ]);
    }

    /**
     * Build the same filtered candidate set for the index and detail numbering.
     */
    private function candidateListQuery(string $status, string $search): \Illuminate\Database\Eloquent\Builder
    {
        $query = ItemMatch::query();

        if ($status === 'all') {
            // Kandidat di bawah ambang ditampilkan terpisah melalui filter arsip.
            $query->whereIn('status', ['pending', 'confirmed', 'rejected']);
        } else {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas(
                    'lostItem',
                    fn ($item) => $item
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%"),
                )->orWhereHas(
                    'foundItem',
                    fn ($item) => $item
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%"),
                );

                if (ctype_digit($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        return $query;
    }

    /**
     * Generate likely pairs from verified reports only. This is rule-based
     * similarity, not ownership verification or machine-learning prediction.
     */
    public function generate(Request $request): RedirectResponse
    {
        // Allow two consecutive manual runs. Starting from the third run,
        // apply a 15-second per-admin cooldown. The server remains authoritative
        // so repeated clicks, multiple tabs, and direct POST requests are covered.
        $adminId = (int) $request->user()->id;
        $cooldownKey = "admin:matching:cooldown:{$adminId}";
        $attemptKey = "admin:matching:attempts:{$adminId}";

        $storedUntil = (int) Cache::get($cooldownKey, 0);
        if ($storedUntil > now()->timestamp) {
            $remaining = max(1, $storedUntil - now()->timestamp);

            return redirect()->route('admin.matching.index')->with('matching_result', [
                'tone' => 'warning',
                'title' => 'Tunggu sebentar',
                'message' => sprintf(
                    'Batas percobaan pencocokan tercapai. Silakan tunggu %d detik sebelum menjalankan pencocokan kembali.',
                    $remaining,
                ),
                'cooldown_seconds' => $remaining,
                'cooldown_until' => $storedUntil,
            ]);
        }

        // Count only requests made within a short burst window. The first and
        // second clicks run normally; the third click also runs, then starts
        // the 15-second cooldown for subsequent clicks.
        Cache::add($attemptKey, 0, now()->addMinute());
        $attemptCount = (int) Cache::increment($attemptKey);
        $cooldownUntil = null;

        if ($attemptCount >= 3) {
            $cooldownUntil = now()->addSeconds(15);
            Cache::put($cooldownKey, $cooldownUntil->timestamp, $cooldownUntil);
            Cache::forget($attemptKey);
        }

        $cooldownResult = $cooldownUntil
            ? ['cooldown_seconds' => 15, 'cooldown_until' => $cooldownUntil->timestamp]
            : [];

        $created = 0;
        $existing = 0;
        $evaluated = 0;
        $qualified = 0;
        $createdMatchIds = [];
        $createdReportIds = [];
        $qualifiedMatchDetails = [];
        $minimumScore = AdminSettings::minimumScore();

        $eligible = LostFoundItem::query()
            ->where('status', 'verified')
            ->whereIn('type', ['lost', 'found'])
            ->orderBy('id')
            ->get(['id', 'user_id', 'type', 'title', 'description', 'location']);

        $lost = $eligible->where('type', 'lost')->values();
        $found = $eligible->where('type', 'found')->values();

        if ($lost->isEmpty() || $found->isEmpty()) {
            return redirect()->route('admin.matching.index')->with('matching_result', [
                'tone' => 'info',
                'title' => 'Laporan terverifikasi belum lengkap',
                'message' => sprintf(
                    'Ditemukan %d laporan hilang dan %d laporan ditemukan yang terverifikasi. Kedua jenis laporan harus tersedia sebelum pencocokan dapat dijalankan.',
                    $lost->count(),
                    $found->count(),
                ),
            ] + $cooldownResult);
        }

        $totalPairs = $lost->count() * $found->count();

        // Keep synchronous execution bounded for shared hosting. The unique
        // database index remains the final protection against duplicate pairs.
        if ($totalPairs > 25000) {
            return redirect()->route('admin.matching.index')->with('matching_result', [
                'tone' => 'error',
                'title' => 'Pencocokan belum dapat dijalankan',
                'message' => sprintf(
                    'Ada %s kombinasi laporan (%s hilang × %s ditemukan). Batas proses sekali jalan adalah 25.000 kombinasi. Kurangi jumlah laporan terverifikasi atau jalankan pencocokan bertahap.',
                    number_format($totalPairs, 0, ',', '.'),
                    number_format($lost->count(), 0, ',', '.'),
                    number_format($found->count(), 0, ',', '.'),
                ),
            ] + $cooldownResult);
        }

        foreach ($lost as $lostItem) {
            foreach ($found as $foundItem) {
                $evaluated++;

                [$score, $reasons] = $this->calculateScore($lostItem, $foundItem);
                if ($score < $minimumScore) {
                    continue;
                }

                $qualified++;
                $candidateDetail = [
                    'match_id' => 0,
                    'lost_item_id' => (int) $lostItem->id,
                    'found_item_id' => (int) $foundItem->id,
                    'lost_title' => (string) $lostItem->title,
                    'found_title' => (string) $foundItem->title,
                    'score' => (int) $score,
                ];

                // Existing records (especially confirmed/rejected decisions)
                // are intentionally preserved. Re-running matching is idempotent.
                $inserted = ItemMatch::query()->insertOrIgnore([
                    'lost_item_id' => $lostItem->id,
                    'found_item_id' => $foundItem->id,
                    'match_score' => $score,
                    'match_reason' => implode('; ', $reasons),
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $matchId = ItemMatch::query()
                    ->where('lost_item_id', $lostItem->id)
                    ->where('found_item_id', $foundItem->id)
                    ->value('id');

                $candidateDetail['match_id'] = (int) ($matchId ?? 0);
                $qualifiedMatchDetails[] = $candidateDetail;

                if (!$inserted) {
                    $existing++;
                    continue;
                }

                $created++;
                if ($matchId) {
                    $createdMatchIds[] = (int) $matchId;
                }

                $createdReportIds[] = (int) $lostItem->id;
                $createdReportIds[] = (int) $foundItem->id;
            }
        }

        usort($qualifiedMatchDetails, fn (array $a, array $b) => $b['score'] <=> $a['score']);
        $topMatchDetails = array_slice($qualifiedMatchDetails, 0, 3);

        if ($created > 0) {
            $createdMatchIds = array_values(array_unique($createdMatchIds));
            $createdReportIds = array_values(array_unique($createdReportIds));

            AdminAlerts::send(
                'matching',
                'Kandidat pencocokan baru ditemukan',
                sprintf(
                    '%s kandidat baru ditemukan dari proses pencocokan. Buka daftar kandidat untuk memeriksa dan mengambil keputusan.',
                    number_format($created, 0, ',', '.'),
                ),
                $createdMatchIds[0] ?? null,
                [
                    'event' => 'matching_candidates_created',
                    'source' => 'matching_run',
                    'match_ids' => $createdMatchIds,
                    'report_ids' => $createdReportIds,
                    'top_matches' => $topMatchDetails,
                    'candidate_count' => $created,
                    'created_by' => (int) $request->user()->id,
                ],
                // Every admin, including the admin who started this run, gets
                // the same persistent system notification. The initiating admin
                // also sees the immediate result toast on the matching page.
                null,
            );
        }

        if ($created > 0) {
            $title = "{$created} kandidat baru ditemukan";
            $tone = 'success';
            $message = sprintf(
                'Pemeriksaan selesai. %s kandidat baru ditemukan dari %s pasangan yang dibandingkan.',
                number_format($created, 0, ',', '.'),
                number_format($evaluated, 0, ',', '.'),
            );
            if ($existing > 0) {
                $message .= ' ' . number_format($existing, 0, ',', '.') . ' kandidat sudah tersedia dan tidak dibuat ulang.';
            }
        } elseif ($qualified > 0) {
            $title = 'Kandidat sudah tersedia';
            $tone = 'info';
            $message = sprintf(
                'Pemeriksaan selesai. %s kandidat memenuhi ambang dan sudah tersimpan; tidak ada data duplikat.',
                number_format($qualified, 0, ',', '.'),
            );
        } else {
            $title = 'Tidak ada kecocokan';
            $tone = 'info';
            $message = sprintf(
                'Belum ada barang yang cocok dengan laporan yang tersedia pada ambang minimum %d%%.',
                $minimumScore,
            );
        }

        return redirect()->route('admin.matching.index')->with('matching_result', [
            'tone' => $tone,
            'title' => $title,
            'message' => $message,
            'evaluated' => $evaluated,
            'qualified' => $qualified,
            'created' => $created,
            'existing' => $existing,
            'minimum_score' => $minimumScore,
            'match_ids' => $createdMatchIds,
        ] + $cooldownResult);
    }

    public function review(Request $request, ItemMatch $match): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:confirm,reject'],
            'rejection_reason' => [
                'required_if:action,reject',
                'nullable',
                'string',
                'min:5',
                'max:1000',
            ],
        ]);

        $error = DB::transaction(function () use ($match, $validated): ?string {
            // Semua kandidat dengan laporan yang sama berbagi kunci ini.
            $items = LostFoundItem::query()
                ->whereIn('id', [$match->lost_item_id, $match->found_item_id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $locked = ItemMatch::query()->lockForUpdate()->findOrFail($match->id);
            if ($locked->status !== 'pending') {
                return 'Kandidat ini sudah diperiksa sebelumnya.';
            }

            $lostItem = $items->get($locked->lost_item_id);
            $foundItem = $items->get($locked->found_item_id);
            if (
                !$lostItem ||
                !$foundItem ||
                $lostItem->type !== 'lost' ||
                $foundItem->type !== 'found' ||
                $lostItem->status !== 'verified' ||
                $foundItem->status !== 'verified'
            ) {
                return 'Status laporan berubah. Kandidat hanya dapat diproses bila kedua laporan masih terverifikasi.';
            }

            if ($validated['action'] === 'confirm') {
                $conflict = ItemMatch::query()
                    ->where('status', 'confirmed')
                    ->where('id', '!=', $locked->id)
                    ->where(function ($query) use ($locked) {
                        $query
                            ->where('lost_item_id', $locked->lost_item_id)
                            ->orWhere('found_item_id', $locked->found_item_id);
                    })
                    ->orderBy('id')
                    ->first(['id', 'lost_item_id', 'found_item_id']);
                if ($conflict) {
                    $sharedReport = $conflict->lost_item_id == $locked->lost_item_id
                        ? $locked->lost_item_id
                        : $locked->found_item_id;

                    return "Kandidat ini tidak bisa dikonfirmasi. Laporan {$sharedReport} sudah dipasangkan pada kandidat {$conflict->id} yang telah dikonfirmasi.";
                }
            }

            [$score, $reasons] = $this->calculateScore($lostItem, $foundItem);
            $reason = implode('; ', $reasons);

            $locked->update([
                'match_score' => $score,
                'status' => $validated['action'] === 'confirm' ? 'confirmed' : 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'match_reason' =>
                    $validated['action'] === 'reject'
                        ? $reason .
                            '; Alasan penolakan admin: ' .
                            trim($validated['rejection_reason'])
                        : $reason,
            ]);

            if ($validated['action'] === 'confirm') {
                $finder = $foundItem->reporter;
                $owner = $lostItem->reporter;
                if ($owner?->role === 'user' && $owner->id !== $finder?->id) {
                    $owner->notify(new MatchConfirmedNotification($foundItem->id, $lostItem->title, true, (int) $locked->id));
                }
                if ($finder?->role === 'user') {
                    $finder->notify(new MatchConfirmedNotification($foundItem->id, $foundItem->title, false, (int) $locked->id));
                }
            }

            return null;
        }, 3);

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()
            ->route('admin.matching.show', $match)
            ->with('decision_rejected', $validated['action'] === 'reject')
            ->with(
                'success',
                $validated['action'] === 'confirm'
                    ? 'Pasangan laporan dikonfirmasi. Status barang tidak diubah; lakukan verifikasi kepemilikan sebelum serah terima.'
                    : 'Kandidat pencocokan ditolak.',
            );
    }

    private function calculateScore(LostFoundItem $lost, LostFoundItem $found): array
    {
        return app(\App\Services\MatchingScoreService::class)->calculateScore($lost, $found);
    }
}
