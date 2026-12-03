<?php

namespace Tests\Feature;

use App\Models\LostFoundItem;
use App\Models\User;
use App\Support\AdminSettings;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RevisionDeadlineSettingsSyncTest extends TestCase
{
    use DatabaseMigrations;

    public function test_admin_setting_syncs_active_reports_for_one_to_365_days(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $reporter = User::factory()->create();

        $reviewedAt = now()->subHours(2);
        $item = LostFoundItem::create([
            'user_id' => $reporter->id,
            'title' => 'Dompet uji tenggat',
            'type' => 'lost',
            'location' => 'Gedung FST',
            'event_date' => now()->toDateString(),
            'description' => 'Laporan untuk pengujian sinkronisasi tenggat.',
            'status' => 'rejected',
        ]);
        $item->forceFill([
            'reviewed_at' => $reviewedAt,
            'revision_expires_at' => now()->addDays(7),
        ])->save();

        $this->actingAs($admin);

        foreach ([1, 365] as $days) {
            $payload = AdminSettings::DEFAULTS;
            $payload['revision_deadline_days'] = (string) $days;

            $this->putJson(route('admin.settings.update'), $payload)
                ->assertOk()
                ->assertJsonPath('revision_deadline_days', $days)
                ->assertJsonPath('updated_active_reports', 1);

            $expected = Carbon::parse($reviewedAt)->addDays($days);
            $actual = $item->fresh()->revision_expires_at;

            $this->assertSame($expected->timestamp, $actual->timestamp);
        }
    }
}
