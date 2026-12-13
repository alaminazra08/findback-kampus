<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\ItemMatch;
use App\Models\LostFoundItem;
use App\Models\User;
use App\Services\MatchingSynchronizationService;
use App\Support\AdminSettings;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MatchingSynchronizationTest extends TestCase
{
    use DatabaseMigrations;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function report(string $type, string $title, string $description, string $location): LostFoundItem
    {
        $reporter = User::factory()->create();

        return LostFoundItem::create([
            'user_id' => $reporter->id,
            'title' => $title,
            'type' => $type,
            'status' => 'verified',
            'description' => $description,
            'location' => $location,
            'event_date' => '2026-12-12',
        ]);
    }

    private function setMinimumScore(int $score): void
    {
        AppSetting::updateOrCreate(
            ['setting_key' => 'matching_min_score'],
            ['setting_value' => (string) $score],
        );
    }

    public function test_sync_recalculates_pending_candidates_archives_below_threshold_and_preserves_admin_decisions(): void
    {
        $admin = $this->admin();
        $this->setMinimumScore(50);

        $lostDompet = $this->report(
            'lost',
            'Dompet kulit hitam',
            'Dompet kulit hitam berisi kartu mahasiswa dan uang tunai.',
            'Kantin Fakultas A',
        );
        $foundDompet = $this->report(
            'found',
            'Dompet kulit hitam',
            'Dompet kulit hitam berisi kartu mahasiswa dan uang tunai.',
            'Kantin Fakultas A',
        );
        $dompetMatch = ItemMatch::create([
            'lost_item_id' => $lostDompet->id,
            'found_item_id' => $foundDompet->id,
            'match_score' => 42,
            'match_reason' => 'Skor lama',
            'status' => 'pending',
        ]);

        $lostTas = $this->report(
            'lost',
            'Tas laptop',
            'Tas laptop hitam dengan resleting rusak dan tali panjang.',
            'Gedung A',
        );
        $foundTas = $this->report(
            'found',
            'Tas laptop',
            'Charger ponsel kabel putih dengan kepala USB.',
            'Gedung B',
        );
        $tasMatch = ItemMatch::create([
            'lost_item_id' => $lostTas->id,
            'found_item_id' => $foundTas->id,
            'match_score' => 90,
            'match_reason' => 'Skor lama',
            'status' => 'pending',
        ]);

        $lostKunci = $this->report('lost', 'Kunci motor', 'Kunci motor dengan gantungan merah.', 'Parkiran A');
        $foundKunci = $this->report('found', 'Kunci motor', 'Buku catatan biru dengan sampul tebal.', 'Parkiran B');
        $confirmedMatch = ItemMatch::create([
            'lost_item_id' => $lostKunci->id,
            'found_item_id' => $foundKunci->id,
            'match_score' => 17,
            'match_reason' => 'Skor historis admin',
            'status' => 'confirmed',
            'reviewed_by' => 1,
            'reviewed_at' => now(),
        ]);

        $result = app(MatchingSynchronizationService::class)->synchronize(50);

        $this->assertSame(100.0, (float) $dompetMatch->fresh()->match_score);
        $this->assertSame('pending', $dompetMatch->fresh()->status);
        $this->assertSame(40.0, (float) $tasMatch->fresh()->match_score);
        $this->assertSame('below_threshold', $tasMatch->fresh()->status);
        $this->assertSame(17.0, (float) $confirmedMatch->fresh()->match_score);
        $this->assertSame('confirmed', $confirmedMatch->fresh()->status);
        $this->assertSame('Skor historis admin', $confirmedMatch->fresh()->match_reason);
        $this->assertGreaterThanOrEqual(1, $result['archived']);
        $this->assertSame(1, $result['preserved']);

        $this->actingAs($admin)
            ->get(route('admin.matching.index'))
            ->assertOk()
            ->assertViewHas('matches', fn ($paginator) => !$paginator->getCollection()->contains('id', $tasMatch->id));

        $this->get(route('admin.matching.index', ['status' => 'below_threshold']))
            ->assertOk()
            ->assertSeeText('Arsip Kandidat')
            ->assertSee('Kandidat di bawah ambang kecocokan disimpan di sini sebagai riwayat.')
            ->assertSee('Tas laptop')
            ->assertSee('Diarsipkan')
            ->assertDontSee('Cari Pasangan Baru');

        $this->get(route('admin.matching.index'))
            ->assertOk()
            ->assertSee('Sistem membandingkan laporan barang hilang dan ditemukan')
            ->assertSee('Jalankan Pencocokan')
            ->assertDontSee('berada di arsip karena skornya di bawah ambang')
            ->assertDontSee('Pindai laporan terverifikasi');
    }

    public function test_archived_candidate_is_reactivated_when_minimum_score_is_lowered(): void
    {
        $this->admin();
        $lost = $this->report('lost', 'Dompet Hitam', 'Kartu mahasiswa warna biru.', 'Kantin A');
        $found = $this->report('found', 'Dompet Hitam', 'Buku catatan warna hijau.', 'Parkiran B');
        $match = ItemMatch::create([
            'lost_item_id' => $lost->id,
            'found_item_id' => $found->id,
            'match_score' => 88,
            'match_reason' => 'Skor sebelumnya',
            'status' => 'pending',
        ]);

        $service = app(MatchingSynchronizationService::class);
        $first = $service->synchronize(50);
        $this->assertSame('below_threshold', $match->fresh()->status);
        $this->assertSame(40.0, (float) $match->fresh()->match_score);

        $second = $service->synchronize(40);
        $this->assertSame('pending', $match->fresh()->status);
        $this->assertSame(40.0, (float) $match->fresh()->match_score);
        $this->assertSame(1, $second['reactivated']);
        $this->assertSame(1, $first['archived']);
    }

    public function test_saving_a_lower_threshold_automatically_reactivates_archived_candidates(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $this->setMinimumScore(60);
        $lost = $this->report(
            'lost',
            'Dompet Kulit Hitam',
            'Dompet kulit hitam dengan kartu mahasiswa dan uang tunai.',
            'Kantin Fakultas A',
        );
        $found = $this->report(
            'found',
            'Dompet Kulit Hitam',
            'Payung lipat berwarna biru dengan pegangan kayu.',
            'Parkiran Gedung B',
        );
        $match = ItemMatch::create([
            'lost_item_id' => $lost->id,
            'found_item_id' => $found->id,
            'match_score' => 90,
            'match_reason' => 'Skor lama',
            'status' => 'below_threshold',
        ]);

        $data = $this->validSettings(40);
        $this->actingAs($admin)
            ->putJson(route('admin.settings.update'), $data)
            ->assertOk()
            ->assertJsonPath('matching_sync.minimum_score', 40)
            ->assertJsonPath('matching_sync.reactivated', 1)
            ->assertJsonPath('matching_sync.archived', 0);

        $this->assertSame('pending', $match->fresh()->status);
        $this->assertSame(40.0, (float) $match->fresh()->match_score);
        $this->assertDatabaseHas('app_settings', [
            'setting_key' => 'matching_min_score',
            'setting_value' => '40',
        ]);
        $this->assertFalse(
            $admin->notifications()->where('data->category', 'matching')->exists(),
            'The admin who saved the setting receives the on-page toast, not a duplicate bell notification.',
        );
        $this->assertTrue(
            $otherAdmin->notifications()->where('data->category', 'matching')->exists(),
            'Other admins should still be notified about the changed candidates.',
        );
    }

    public function test_saving_a_higher_threshold_automatically_archives_candidates_and_preserves_admin_decisions(): void
    {
        $admin = $this->admin();
        $this->setMinimumScore(40);
        $lost = $this->report('lost', 'Dompet Kulit Hitam', 'Dompet kulit hitam dengan kartu mahasiswa.', 'Kantin A');
        $found = $this->report('found', 'Dompet Kulit Hitam', 'Payung lipat biru dengan pegangan kayu.', 'Parkiran B');
        $pending = ItemMatch::create([
            'lost_item_id' => $lost->id,
            'found_item_id' => $found->id,
            'match_score' => 40,
            'match_reason' => 'Skor lama',
            'status' => 'pending',
        ]);

        $confirmedLost = $this->report('lost', 'Tas Laptop', 'Tas laptop hitam dengan resleting rusak.', 'Gedung A');
        $confirmedFound = $this->report('found', 'Tas Laptop', 'Charger putih dengan kepala USB.', 'Gedung B');
        $confirmed = ItemMatch::create([
            'lost_item_id' => $confirmedLost->id,
            'found_item_id' => $confirmedFound->id,
            'match_score' => 73,
            'match_reason' => 'Riwayat keputusan Admin',
            'status' => 'confirmed',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->putJson(route('admin.settings.update'), $this->validSettings(50))
            ->assertOk()
            ->assertJsonPath('matching_sync.archived', 1)
            ->assertJsonPath('matching_sync.preserved', 1);

        $this->assertSame('below_threshold', $pending->fresh()->status);
        $this->assertSame(40.0, (float) $pending->fresh()->match_score);
        $this->assertSame('confirmed', $confirmed->fresh()->status);
        $this->assertSame(73.0, (float) $confirmed->fresh()->match_score);
        $this->assertSame('Riwayat keputusan Admin', $confirmed->fresh()->match_reason);
    }

    public function test_matching_page_no_longer_exposes_a_manual_sync_route(): void
    {
        $this->assertFalse(Route::has('admin.matching.synchronize'));
    }

    public function test_manual_matching_allows_two_runs_then_applies_fifteen_second_cooldown_after_third_run(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $this->setMinimumScore(50);
        $lost = $this->report('lost', 'Dompet kulit hitam', 'Dompet kulit hitam berisi kartu mahasiswa dan uang tunai.', 'Kantin Fakultas A');
        $found = $this->report('found', 'Dompet kulit hitam', 'Dompet kulit hitam berisi kartu mahasiswa dan uang tunai.', 'Kantin Fakultas A');

        // Click 1: run and show its result.
        $this->actingAs($admin)
            ->post(route('admin.matching.generate'))
            ->assertRedirect(route('admin.matching.index'))
            ->assertSessionHas('matching_result.title', '1 kandidat baru ditemukan')
            ->assertSessionMissing('matching_result.cooldown_until');

        // Click 2: run again normally; existing candidate is not duplicated.
        $this->post(route('admin.matching.generate'))
            ->assertRedirect(route('admin.matching.index'))
            ->assertSessionHas('matching_result.title', 'Kandidat sudah tersedia')
            ->assertSessionMissing('matching_result.cooldown_until');

        // Click 3: this run is allowed, then the 15-second cooldown starts.
        $this->post(route('admin.matching.generate'))
            ->assertRedirect(route('admin.matching.index'))
            ->assertSessionHas('matching_result.title', 'Kandidat sudah tersedia')
            ->assertSessionHas('matching_result.cooldown_seconds', 15);

        // Any further click during the cooldown is blocked.
        $this->post(route('admin.matching.generate'))
            ->assertRedirect(route('admin.matching.index'))
            ->assertSessionHas('matching_result.title', 'Tunggu sebentar');

        $this->assertDatabaseHas('item_matches', [
            'lost_item_id' => $lost->id,
            'found_item_id' => $found->id,
            'status' => 'pending',
            'match_score' => 100,
        ]);

        $this->assertSame(
            1,
            $admin->notifications()->where('data->event', 'matching_candidates_created')->count(),
        );
        $this->assertSame(
            1,
            $otherAdmin->notifications()->where('data->event', 'matching_candidates_created')->count(),
        );
    }

    public function test_confirmed_match_notifies_both_related_users_and_user_feed_exposes_open_link(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'user']);
        $finder = User::factory()->create(['role' => 'user']);

        $lost = LostFoundItem::create([
            'user_id' => $owner->id,
            'title' => 'Dompet kulit hitam',
            'type' => 'lost',
            'status' => 'verified',
            'description' => 'Dompet kulit hitam berisi kartu mahasiswa.',
            'location' => 'Kantin FST',
            'event_date' => '2026-12-12',
        ]);
        $found = LostFoundItem::create([
            'user_id' => $finder->id,
            'title' => 'Dompet kulit hitam',
            'type' => 'found',
            'status' => 'verified',
            'description' => 'Dompet kulit hitam berisi kartu mahasiswa.',
            'location' => 'Kantin FST',
            'event_date' => '2026-12-12',
        ]);
        $match = ItemMatch::create([
            'lost_item_id' => $lost->id,
            'found_item_id' => $found->id,
            'match_score' => 100,
            'match_reason' => 'Nama, deskripsi, dan lokasi cocok.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.matching.review', $match), ['action' => 'confirm'])
            ->assertRedirect(route('admin.matching.show', $match));

        foreach ([$owner, $finder] as $recipient) {
            $notice = $recipient->notifications()->where('data->category', 'matching')->first();
            $this->assertNotNull($notice);
            $this->assertSame('confirmed', $notice->data['status_key']);
            $this->assertSame($match->id, $notice->data['match_id']);
            $this->assertSame($found->id, $notice->data['item_id']);
        }

        $this->actingAs($owner)
            ->getJson(route('user.notifications.feed'))
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('notifications.0.title', 'Pasangan barang dikonfirmasi Admin')
            ->assertJsonPath('notifications.0.url', route('user.notifications.open', $owner->notifications()->first()->id));

        $ownerNotice = $owner->notifications()->firstOrFail();
        $this->get(route('user.notifications.open', $ownerNotice->id))
            ->assertRedirect(route('user.items.show', $found->id));

        $finderNotice = $finder->notifications()->firstOrFail();
        $this->actingAs($finder)
            ->get(route('user.notifications.open', $finderNotice->id))
            ->assertRedirect(route('user.reports.show', $found->id));
    }

    public function test_no_new_candidate_shows_information_without_creating_admin_notification(): void
    {
        $admin = $this->admin();
        $this->setMinimumScore(95);

        $this->report('lost', 'Dompet kulit hitam', 'Dompet berisi kartu mahasiswa.', 'Kantin FST');
        $this->report('found', 'Payung biru', 'Payung lipat dengan pegangan kayu.', 'Parkiran Gedung B');

        $this->actingAs($admin)
            ->post(route('admin.matching.generate'))
            ->assertRedirect(route('admin.matching.index'))
            ->assertSessionHas('matching_result.title', 'Tidak ada kecocokan');

        $this->assertSame(0, $admin->notifications()->where('data->category', 'matching')->count());
    }


    public function test_detail_candidate_number_matches_the_filtered_paginated_list_position(): void
    {
        $admin = $this->admin();
        $matches = [];

        // Create twelve candidates with a deterministic newest-first order.
        for ($number = 1; $number <= 12; $number++) {
            $lost = $this->report(
                'lost',
                "Barang Hilang {$number}",
                "Deskripsi barang hilang {$number}.",
                'Kantin FST',
            );
            $found = $this->report(
                'found',
                "Barang Ditemukan {$number}",
                "Deskripsi barang ditemukan {$number}.",
                'Kantin FST',
            );

            $createdAt = now()->subMinutes(12 - $number);
            $matches[$number] = ItemMatch::create([
                'lost_item_id' => $lost->id,
                'found_item_id' => $found->id,
                'match_score' => 60,
                'match_reason' => 'Nama barang mirip (+40)',
                'status' => 'pending',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.matching.index'))
            ->assertOk()
            ->assertSee('Barang Hilang 12');

        // The newest candidate is row 1 on page 1, not database ID 12.
        $this->get(route('admin.matching.show', ['match' => $matches[12]->id]))
            ->assertOk()
            ->assertSeeText('Kandidat 1');

        // Page 2 begins at global row 11; detail must preserve that numbering.
        $this->get(route('admin.matching.show', [
            'match' => $matches[2]->id,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSeeText('Kandidat 11')
            ->assertSee(route('admin.matching.index', ['page' => 2]), false);

        // A direct link to an older candidate still shows its current list rank.
        $this->get(route('admin.matching.show', ['match' => $matches[1]->id]))
            ->assertOk()
            ->assertSeeText('Kandidat 12');

        // Search results restart their visible numbering from 1.
        $this->get(route('admin.matching.show', [
            'match' => $matches[5]->id,
            'q' => 'Barang Hilang 5',
        ]))
            ->assertOk()
            ->assertSeeText('Kandidat 1');
    }

    private function validSettings(int $minimumScore): array
    {
        return [
            'site_name' => 'FindBack Kampus',
            'home_heading' => '',
            'site_description' => 'Sistem informasi barang hilang dan ditemukan di kampus',
            'institution_name' => 'Fakultas Sains dan Teknologi',
            'contact_email' => '',
            'matching_min_score' => (string) $minimumScore,
            'revision_deadline_days' => '30',
        ];
    }
}
