<?php

namespace App\Services;

use App\Models\ItemMatch;
use App\Models\LostFoundItem;
use Illuminate\Support\Facades\DB;

/**
 * Reconciles stored matching candidates with the current minimum score.
 * Admin decisions (confirmed/rejected) are historical records and are never
 * recalculated or changed by this service.
 */
final class MatchingSynchronizationService
{
    public const MAX_PAIRS = 25000;

    public function synchronize(int $minimumScore): array
    {
        $eligible = LostFoundItem::query()
            ->where('status', 'verified')
            ->whereIn('type', ['lost', 'found'])
            ->orderBy('id')
            ->get(['id', 'user_id', 'type', 'title', 'description', 'location']);

        $lost = $eligible->where('type', 'lost')->values();
        $found = $eligible->where('type', 'found')->values();
        $totalPairs = $lost->count() * $found->count();

        if ($lost->isEmpty() || $found->isEmpty()) {
            return [
                'ready' => false,
                'lost_count' => $lost->count(),
                'found_count' => $found->count(),
                'evaluated' => 0,
                'qualified' => 0,
                'created' => 0,
                'reactivated' => 0,
                'updated' => 0,
                'archived' => 0,
                'preserved' => 0,
                'changed' => false,
                'match_ids' => [],
                'report_ids' => [],
                'top_matches' => [],
            ];
        }

        if ($totalPairs > self::MAX_PAIRS) {
            return [
                'ready' => true,
                'too_many_pairs' => true,
                'total_pairs' => $totalPairs,
                'lost_count' => $lost->count(),
                'found_count' => $found->count(),
            ];
        }

        return DB::transaction(function () use ($lost, $found, $minimumScore): array {
            $lostIds = $lost->pluck('id')->all();
            $foundIds = $found->pluck('id')->all();

            $existingMatches = ItemMatch::query()
                ->whereIn('lost_item_id', $lostIds)
                ->whereIn('found_item_id', $foundIds)
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (ItemMatch $match): string => $this->pairKey(
                    (int) $match->lost_item_id,
                    (int) $match->found_item_id,
                ));

            $evaluated = 0;
            $qualified = 0;
            $created = 0;
            $reactivated = 0;
            $updated = 0;
            $archived = 0;
            $preserved = 0;
            $changedMatchIds = [];
            $archivedMatchIds = [];
            $changedReportIds = [];
            $topMatches = [];
            $scorer = app(MatchingScoreService::class);

            foreach ($lost as $lostItem) {
                foreach ($found as $foundItem) {
                    $evaluated++;
                    $key = $this->pairKey((int) $lostItem->id, (int) $foundItem->id);
                    /** @var ItemMatch|null $match */
                    $match = $existingMatches->get($key);

                    // Never alter an explicit admin decision or its historical score.
                    if ($match && in_array($match->status, ['confirmed', 'rejected'], true)) {
                        $preserved++;
                        continue;
                    }

                    [$score, $reasons] = $scorer->calculateScore($lostItem, $foundItem);
                    $reason = implode('; ', $reasons);

                    if ($score >= $minimumScore) {
                        $qualified++;
                        $topMatches[] = [
                            'match_id' => (int) ($match?->id ?? 0),
                            'lost_item_id' => (int) $lostItem->id,
                            'found_item_id' => (int) $foundItem->id,
                            'lost_title' => (string) $lostItem->title,
                            'found_title' => (string) $foundItem->title,
                            'score' => (int) $score,
                        ];

                        if (!$match) {
                            $match = ItemMatch::query()->create([
                                'lost_item_id' => $lostItem->id,
                                'found_item_id' => $foundItem->id,
                                'match_score' => $score,
                                'match_reason' => $reason,
                                'status' => 'pending',
                            ]);
                            $existingMatches->put($key, $match);
                            $created++;
                            $this->rememberChangedPair(
                                $changedMatchIds,
                                $changedReportIds,
                                $match,
                            );
                            continue;
                        }

                        $wasArchived = $match->status === 'below_threshold';
                        $scoreChanged = (float) $match->match_score !== (float) $score;
                        $reasonChanged = (string) $match->match_reason !== $reason;
                        $changes = [];

                        if ($scoreChanged) {
                            $changes['match_score'] = $score;
                        }
                        if ($reasonChanged) {
                            $changes['match_reason'] = $reason;
                        }
                        if ($wasArchived) {
                            $changes['status'] = 'pending';
                            $changes['reviewed_by'] = null;
                            $changes['reviewed_at'] = null;
                        }

                        if ($changes !== []) {
                            $match->update($changes);
                            $updated++;
                            if ($wasArchived) {
                                $reactivated++;
                            }
                            $this->rememberChangedPair(
                                $changedMatchIds,
                                $changedReportIds,
                                $match,
                            );
                        }

                        continue;
                    }

                    // A previously active, unreviewed candidate no longer meets
                    // the configured threshold. Archive it without deleting it.
                    if ($match && in_array($match->status, ['pending', 'below_threshold'], true)) {
                        $wasPending = $match->status === 'pending';
                        $scoreChanged = (float) $match->match_score !== (float) $score;
                        $reasonChanged = (string) $match->match_reason !== $reason;
                        $changes = [
                            'status' => 'below_threshold',
                        ];

                        if ($scoreChanged) {
                            $changes['match_score'] = $score;
                        }
                        if ($reasonChanged) {
                            $changes['match_reason'] = $reason;
                        }

                        if ($wasPending || $scoreChanged || $reasonChanged) {
                            $match->update($changes);
                            $updated++;
                            if ($wasPending) {
                                $archived++;
                            }
                            $archivedMatchIds[] = (int) $match->id;
                            $changedReportIds[] = (int) $match->lost_item_id;
                            $changedReportIds[] = (int) $match->found_item_id;
                        }
                    }
                }
            }

            usort($topMatches, fn (array $left, array $right): int => $right['score'] <=> $left['score']);
            $topMatches = array_slice($topMatches, 0, 3);

            return [
                'ready' => true,
                'too_many_pairs' => false,
                'lost_count' => $lost->count(),
                'found_count' => $found->count(),
                'evaluated' => $evaluated,
                'qualified' => $qualified,
                'created' => $created,
                'reactivated' => $reactivated,
                'updated' => $updated,
                'archived' => $archived,
                'preserved' => $preserved,
                'changed' => ($created + $reactivated + $updated) > 0,
                'match_ids' => array_slice(array_values(array_unique($changedMatchIds)), 0, 500),
                'archived_match_ids' => array_slice(array_values(array_unique($archivedMatchIds)), 0, 500),
                'report_ids' => array_slice(array_values(array_unique($changedReportIds)), 0, 500),
                'top_matches' => $topMatches,
            ];
        }, 3);
    }

    private function pairKey(int $lostId, int $foundId): string
    {
        return $lostId . ':' . $foundId;
    }

    private function rememberChangedPair(array &$matchIds, array &$reportIds, ItemMatch $match): void
    {
        $matchIds[] = (int) $match->id;
        $reportIds[] = (int) $match->lost_item_id;
        $reportIds[] = (int) $match->found_item_id;
    }
}
