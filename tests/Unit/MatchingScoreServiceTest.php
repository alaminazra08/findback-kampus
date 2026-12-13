<?php

namespace Tests\Unit;

use App\Models\LostFoundItem;
use App\Services\MatchingScoreService;
use PHPUnit\Framework\TestCase;

class MatchingScoreServiceTest extends TestCase
{
    private MatchingScoreService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MatchingScoreService();
    }

    private function report(string $title, string $description, string $location): LostFoundItem
    {
        return new LostFoundItem([
            'title' => $title,
            'description' => $description,
            'location' => $location,
        ]);
    }

    public function test_similar_item_titles_and_minor_description_typos_receive_a_candidate_level_score(): void
    {
        $lost = $this->report('HP Samsung A15', 'caseng biru', 'parkiran');
        $found = $this->report('Samsung A15', 'casengi biru marun', 'WC');

        [$score] = $this->service->calculateScore($lost, $found);

        $this->assertGreaterThanOrEqual(50, $score);
        $this->assertLessThanOrEqual(100, $score);
    }

    public function test_identical_specific_item_and_description_score_highly(): void
    {
        $lost = $this->report(
            'Tas Merah',
            'tas merah dengan gantungan kunci beruang dan dompet hitam',
            'Gedung Fakultas A',
        );
        $found = $this->report(
            'Tas Merah',
            'tas merah dengan gantungan kunci beruang dan dompet hitam',
            'Gedung Fakultas A',
        );

        [$score] = $this->service->calculateScore($lost, $found);

        $this->assertSame(100, $score);
    }

    public function test_single_generic_title_without_supporting_evidence_is_capped_below_forty(): void
    {
        $lost = $this->report('ayam', 'aaaaaa', 'aaaaaa');
        $found = $this->report('ayam', 'ddddd', 'dddddd');

        [$score, $reasons] = $this->service->calculateScore($lost, $found);

        $this->assertLessThan(40, $score);
        $this->assertContains(
            'Skor dibatasi karena bukti kemiripan belum cukup kuat',
            $reasons,
        );
    }

    public function test_repeated_test_text_does_not_create_a_candidate_by_itself(): void
    {
        $lost = $this->report('dsdsds', 'ssssss', 'lantai 1');
        $found = $this->report('dsdsds', 'dddddd', 'lantai 2');

        [$score] = $this->service->calculateScore($lost, $found);

        $this->assertLessThan(40, $score);
    }

    public function test_short_partial_location_values_are_not_treated_as_related(): void
    {
        $lost = $this->report('Dompet Kulit', 'dompet kulit hitam', 'a');
        $found = $this->report('Dompet Kulit', 'dompet kulit hitam', 'aa');

        [$score, $reasons] = $this->service->calculateScore($lost, $found);

        $this->assertSame(90, $score);
        $this->assertContains('Lokasi berbeda (+0)', $reasons);
    }

    public function test_same_location_with_repeated_noise_text_does_not_reach_default_candidate_threshold(): void
    {
        $lost = $this->report('ssssssss', 'aaaaaaaaaaaa', 'Gedung A');
        $found = $this->report('ssssssss', 'bbbbbbbbbbbb', 'Gedung A');

        [$score, $reasons] = $this->service->calculateScore($lost, $found);

        $this->assertSame(10, $score);
        $this->assertContains('Lokasi sama (+10)', $reasons);
        $this->assertLessThan(50, $score);
    }

    public function test_title_similarity_uses_token_overlap_not_raw_character_similarity(): void
    {
        $lost = $this->report('HP Samsung A15', 'caseng biru', 'Parkiran');
        $found = $this->report('Samsung A15', 'casengi biru marun', 'WC');

        [$score] = $this->service->calculateScore($lost, $found);

        $this->assertGreaterThanOrEqual(50, $score);
        $this->assertLessThanOrEqual(100, $score);
    }

}
