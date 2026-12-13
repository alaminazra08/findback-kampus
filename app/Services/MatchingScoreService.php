<?php

namespace App\Services;

use App\Models\LostFoundItem;
use Illuminate\Support\Str;

class MatchingScoreService
{
    /**
     * Rule-based similarity score. This is a review aid, not proof of ownership.
     *
     * We keep the configured weights:
     * - title: 40 points
     * - description: 50 points
     * - location: 10 points
     *
     * Low-information one-word titles cannot qualify by themselves. This avoids
     * creating candidates such as "ayam" or repeated test text solely because
     * the title is identical.
     */
    public function calculateScore(LostFoundItem $lost, LostFoundItem $found): array
    {
        $titleLost = $this->normalize((string) $lost->title);
        $titleFound = $this->normalize((string) $found->title);

        $descriptionLost = $this->tokens((string) $lost->description);
        $descriptionFound = $this->tokens((string) $found->description);

        $titlePoints = $this->titleScore($titleLost, $titleFound);
        $descriptionPoints = $this->descriptionScore($descriptionLost, $descriptionFound);

        [$locationPoints, $locationReason, $sameLocation] = $this->locationScore(
            (string) $lost->location,
            (string) $found->location,
        );

        $score = min(100, $titlePoints + $descriptionPoints + $locationPoints);

        // A single broad word is weak evidence. Require corroboration from the
        // description or an exact location before it can reach the 40% floor.
        $titleTokens = $this->tokens($titleLost);
        $hasSpecificTitle = count($titleTokens) >= 2;
        $hasDescriptionEvidence = $descriptionPoints > 0;
        $hasLocationEvidence = $sameLocation;

        if (!$hasSpecificTitle && !$hasDescriptionEvidence && !$hasLocationEvidence) {
            $score = min($score, 39);
        }

        // Keep the explanation order consistent across matching detail,
        // notification summaries, and regression tests.
        $reasons = [
            "Kesamaan ciri/deskripsi (+{$descriptionPoints})",
            "Nama barang mirip (+{$titlePoints})",
            $locationReason,
        ];

        if ($score < $titlePoints + $descriptionPoints + $locationPoints) {
            $reasons[] = 'Skor dibatasi karena bukti kemiripan belum cukup kuat';
        }

        return [$score, $reasons];
    }

    private function titleScore(string $left, string $right): int
    {
        return $this->weightedTokenScore($this->tokens($left), $this->tokens($right), 40);
    }

    /**
     * Weighted fuzzy-token Jaccard. Each token can match at most one token
     * on the other side, so repeated words cannot inflate the score.
     */
    private function descriptionScore(array $left, array $right): int
    {
        return $this->weightedTokenScore($left, $right, 50);
    }

    private function weightedTokenScore(array $left, array $right, int $weight): int
    {
        if ($left === [] || $right === []) {
            return 0;
        }

        $matchedRight = [];
        $matchedWeight = 0.0;

        foreach ($left as $leftToken) {
            $bestIndex = null;
            $bestSimilarity = 0.0;

            foreach ($right as $index => $rightToken) {
                if (isset($matchedRight[$index])) {
                    continue;
                }

                $similarity = $this->tokenSimilarity($leftToken, $rightToken);
                if ($similarity > $bestSimilarity) {
                    $bestSimilarity = $similarity;
                    $bestIndex = $index;
                }
            }

            if ($bestIndex !== null && $bestSimilarity >= 0.78) {
                $matchedRight[$bestIndex] = true;
                $matchedWeight += $bestSimilarity;
            }
        }

        $unionSize = count($left) + count($right) - count($matchedRight);
        if ($unionSize <= 0) {
            return 0;
        }

        return (int) round($weight * ($matchedWeight / $unionSize));
    }

    /**
     * Compare two normalized tokens using edit-distance similarity.
     *
     * Returns a value between 0 and 1. Exact tokens score 1.0; small
     * spelling variations such as "caseng" and "casengi" can still match.
     * Very short tokens are deliberately kept strict to avoid false positives.
     */
    private function tokenSimilarity(string $left, string $right): float
    {
        if ($left === $right) {
            return 1.0;
        }

        if ($left === '' || $right === '') {
            return 0.0;
        }

        $leftLength = mb_strlen($left);
        $rightLength = mb_strlen($right);

        if (min($leftLength, $rightLength) < 4) {
            return 0.0;
        }

        $maximumLength = max($leftLength, $rightLength);
        $distance = levenshtein($left, $right);

        return max(0.0, 1.0 - ($distance / $maximumLength));
    }

    private function locationScore(string $left, string $right): array
    {
        $left = $this->normalize($left);
        $right = $this->normalize($right);

        if ($left === '' || $right === '') {
            return [0, 'Lokasi belum tersedia (+0)', false];
        }

        if ($left === $right) {
            return [10, 'Lokasi sama (+10)', true];
        }

        // Partial location matches are only useful when both values contain
        // enough characters. This prevents "a" and "aa" being treated as related.
        if (
            mb_strlen($left) >= 4 &&
            mb_strlen($right) >= 4 &&
            (Str::contains($left, $right) || Str::contains($right, $left))
        ) {
            return [5, 'Lokasi berkaitan (+5)', false];
        }

        return [0, 'Lokasi berbeda (+0)', false];
    }

    private function tokens(string $value): array
    {
        $parts = preg_split(
            "/[^\p{L}\p{N}]+/u",
            $this->normalize($value),
            -1,
            PREG_SPLIT_NO_EMPTY,
        ) ?: [];

        $stopWords = [
            'dan', 'yang', 'dengan', 'barang', 'sebuah', 'ada', 'di', 'ini', 'itu',
            'warna', 'berwarna', 'memiliki', 'terdapat', 'terlihat', 'terbuat',
            'bagian', 'ukuran', 'kondisi', 'pada', 'untuk', 'dari', 'atau',
        ];

        $filtered = [];
        foreach ($parts as $word) {
            if (mb_strlen($word) < 3 || in_array($word, $stopWords, true)) {
                continue;
            }

            // Remove obvious test/noise tokens such as "aaaaaa" or "dsdsds".
            if (preg_match('/^(.)\1+$/u', $word) || preg_match('/^(..)\1+$/u', $word)) {
                continue;
            }

            $filtered[] = $word;
        }

        return array_values(array_unique($filtered));
    }

    private function normalize(string $value): string
    {
        return Str::of($value)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^\p{L}\p{N}\s]+/u', ' ')
            ->squish()
            ->toString();
    }
}
