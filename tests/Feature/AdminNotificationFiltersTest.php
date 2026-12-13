<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\LostFoundItem;
use App\Notifications\AdminMessageNotification;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class AdminNotificationFiltersTest extends TestCase
{
    use DatabaseMigrations;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    public function test_category_filters_return_the_same_categories_shown_by_notification_cards(): void
    {
        $admin = $this->admin();

        $admin->notify(new AdminMessageNotification(
            'Status laporan diperbarui',
            'Laporan BRG-0001: HP Samsung A15. Status terbaru: Disetujui.',
            'reports',
        ));
        $admin->notify(new AdminMessageNotification(
            'Pengajuan klaim baru',
            'Klaim K1 untuk barang BRG-0002 menunggu pemeriksaan.',
            'claims',
        ));
        $admin->notify(new AdminMessageNotification(
            'Kandidat pencocokan baru',
            '1 kandidat baru tersedia untuk diperiksa.',
            'matching',
        ));
        // Legacy notification without a category must still be classified from
        // the same title/message text used by the notification card.
        $admin->notify(new AdminMessageNotification(
            'Pemberitahuan',
            'Laporan BRG-0003 menunggu verifikasi.',
        ));

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.stats', ['category' => 'reports']))
            ->assertOk()
            ->assertJsonPath('total', 4)
            ->assertJsonPath('list_html', fn ($html) =>
                str_contains($html, 'Status laporan diperbarui')
                && str_contains($html, 'Pemberitahuan')
                && !str_contains($html, 'Pengajuan klaim baru')
                && !str_contains($html, 'Kandidat pencocokan baru')
            );

        $this->getJson(route('admin.notifications.stats', ['category' => 'claims']))
            ->assertOk()
            ->assertJsonPath('list_html', fn ($html) =>
                str_contains($html, 'Pengajuan klaim baru')
                && !str_contains($html, 'Status laporan diperbarui')
            );

        $this->getJson(route('admin.notifications.stats', ['category' => 'system']))
            ->assertOk()
            ->assertJsonPath('list_html', fn ($html) =>
                str_contains($html, 'Kandidat pencocokan diperbarui')
                && !str_contains($html, 'Pengajuan klaim baru')
                && !str_contains($html, 'Status laporan diperbarui')
            );

        $this->getJson(route('admin.notifications.stats', ['category' => 'all']))
            ->assertOk()
            ->assertJsonPath('list_html', fn ($html) =>
                str_contains($html, 'Status laporan diperbarui')
                && str_contains($html, 'Pengajuan klaim baru')
                && str_contains($html, 'Kandidat pencocokan baru')
                && str_contains($html, 'Pemberitahuan')
            );
    }

    public function test_unread_filter_only_returns_unread_notifications(): void
    {
        $admin = $this->admin();
        $admin->notify(new AdminMessageNotification('Laporan belum dibaca', 'Laporan BRG-0001.', 'reports'));
        $read = $admin->notifications()->firstOrFail();
        $read->markAsRead();
        $admin->notify(new AdminMessageNotification('Klaim belum dibaca', 'Klaim K2.', 'claims'));

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.stats', ['category' => 'unread']))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('list_html', fn ($html) =>
                str_contains($html, 'Klaim belum dibaca')
                && !str_contains($html, 'Laporan belum dibaca')
            );
    }
    public function test_sort_order_is_consistent_with_unread_filter(): void
    {
        $admin = $this->admin();

        $admin->notify(new AdminMessageNotification(
            'Notifikasi paling lama',
            'Notifikasi lama untuk pengujian urutan.',
            'reports',
        ));
        $oldest = $admin->notifications()->firstOrFail();
        $oldest->forceFill([
            'created_at' => now()->subDays(5),
            'updated_at' => now()->subDays(5),
        ])->save();

        $admin->notify(new AdminMessageNotification(
            'Notifikasi paling baru',
            'Notifikasi baru untuk pengujian urutan.',
            'claims',
        ));
        $newest = $admin->notifications()->where('id', '!=', $oldest->id)->firstOrFail();
        $newest->forceFill([
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ])->save();

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.stats', ['category' => 'all', 'sort' => 'oldest']))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('list_html', function ($html) {
                $oldPosition = strpos($html, 'Notifikasi paling lama');
                $newPosition = strpos($html, 'Notifikasi paling baru');
                return $oldPosition !== false && $newPosition !== false && $oldPosition < $newPosition;
            });

        $this->getJson(route('admin.notifications.stats', ['category' => 'all', 'sort' => 'newest']))
            ->assertOk()
            ->assertJsonPath('list_html', function ($html) {
                $newPosition = strpos($html, 'Notifikasi paling baru');
                $oldPosition = strpos($html, 'Notifikasi paling lama');
                return $newPosition !== false && $oldPosition !== false && $newPosition < $oldPosition;
            });

        $oldest->refresh()->markAsRead();

        $this->getJson(route('admin.notifications.stats', ['category' => 'unread', 'sort' => 'oldest']))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('list_html', function ($html) {
                return str_contains($html, 'Notifikasi paling baru')
                    && !str_contains($html, 'Notifikasi paling lama');
            });

        $newest->refresh()->markAsRead();

        $this->getJson(route('admin.notifications.stats', ['category' => 'unread', 'sort' => 'oldest']))
            ->assertOk()
            ->assertJsonPath('unread', 0)
            ->assertJsonPath('list_html', fn ($html) =>
                str_contains($html, 'Belum ada notifikasi')
                    && !str_contains($html, 'Notifikasi paling lama')
                    && !str_contains($html, 'Notifikasi paling baru')
            );
    }


    public function test_report_notifications_are_grouped_into_one_card_with_latest_status(): void
    {
        $admin = $this->admin();

        $admin->notify(new AdminMessageNotification(
            'Status laporan awal',
            'Laporan BRG-0017: Samsung A15 menunggu verifikasi.',
            'reports',
            17,
            ['item_code' => 'BRG-0017', 'status_key' => 'pending', 'status_label' => 'Menunggu Verifikasi'],
        ));
        $first = $admin->notifications()->latest('created_at')->firstOrFail();
        $first->forceFill(['created_at' => now()->subMinutes(10)])->save();

        $admin->notify(new AdminMessageNotification(
            'Status laporan diperbarui',
            'Laporan BRG-0017: Samsung A15. Status terbaru: Disetujui.',
            'reports',
            17,
            ['item_code' => 'BRG-0017', 'status_key' => 'verified', 'status_label' => 'Disetujui'],
        ));
        $admin->notify(new AdminMessageNotification(
            'Laporan barang baru',
            'Laporan BRG-0018: Laptop menunggu verifikasi.',
            'reports',
            18,
            ['item_code' => 'BRG-0018', 'status_key' => 'pending', 'status_label' => 'Menunggu Verifikasi'],
        ));

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.stats', ['category' => 'reports']))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('list_html', function ($html) {
                return str_contains($html, 'Status laporan diperbarui')
                    && str_contains($html, 'Disetujui')
                    && str_contains($html, 'BRG-0018')
                    && !str_contains($html, 'Status laporan awal');
            });
    }


    public function test_matching_notification_detail_opens_pending_candidates_and_marks_notification_read(): void
    {
        $admin = $this->admin();
        $admin->notify(new AdminMessageNotification(
            'Kandidat pencocokan baru',
            '5 kandidat baru tersedia untuk diperiksa.',
            'matching',
        ));

        $notification = $admin->notifications()->firstOrFail();
        $expectedDestination = route('admin.matching.index', ['status' => 'pending']);

        $this->actingAs($admin)
            ->patch(route('admin.notifications.read', $notification->id))
            ->assertRedirect($expectedDestination);

        $this->assertNotNull($notification->fresh()->read_at);

        $this->get($expectedDestination)
            ->assertOk();
    }

    public function test_report_detail_follows_current_database_status_even_after_read(): void
    {
        $admin = $this->admin();
        $item = LostFoundItem::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Samsung A15',
            'type' => 'found',
            'status' => 'pending',
            'location' => 'Perpustakaan',
            'description' => 'Casing biru',
            'event_date' => now()->toDateString(),
        ]);
        $admin->notify(new AdminMessageNotification(
            'Laporan barang baru', 'Samsung A15', 'reports', $item->id
        ));
        $notification = $admin->notifications()->firstOrFail();
        $url = route('admin.notifications.read', $notification->id);
        $this->actingAs($admin)->patch($url)
            ->assertRedirect(route('admin.reports.verification.show', $item->id));
        $this->assertNotNull($notification->fresh()->read_at);

        foreach (['verified', 'claimed', 'returned', 'rejected', 'pending'] as $status) {
            $item->forceFill(['status' => $status])->save();
            $route = in_array($status, ['verified', 'claimed', 'returned'], true)
                ? 'admin.items.show' : 'admin.reports.verification.show';
            $this->actingAs($admin)
                ->patchJson($url)->assertOk()
                ->assertJsonPath('destination', route($route, $item->id));
        }

        $this->getJson(route('admin.notifications.stats'))
            ->assertOk()->assertJsonPath('list_html', fn ($html) => str_contains($html, $url));
        $this->actingAs($this->admin())->patch($url)->assertNotFound();
    }



    public function test_matching_notifications_are_grouped_per_day_and_opening_card_marks_that_day_read(): void
    {
        $admin = $this->admin();

        $admin->notify(new AdminMessageNotification(
            'Kandidat pencocokan baru',
            '1 kandidat baru tersedia untuk diperiksa.',
            'matching',
        ));
        $first = $admin->notifications()->latest('created_at')->firstOrFail();
        $first->forceFill(['created_at' => now('Asia/Jakarta')->startOfDay()->addHours(9)])->save();

        $admin->notify(new AdminMessageNotification(
            'Kandidat pencocokan baru',
            '3 kandidat baru tersedia untuk diperiksa.',
            'matching',
        ));
        $second = $admin->notifications()->latest('created_at')->firstOrFail();
        $second->forceFill(['created_at' => now('Asia/Jakarta')->startOfDay()->addHours(14)])->save();

        $admin->notify(new AdminMessageNotification(
            'Kandidat pencocokan baru',
            '2 kandidat baru tersedia untuk diperiksa.',
            'matching',
        ));
        $previousDay = $admin->notifications()->latest('created_at')->firstOrFail();
        $previousDay->forceFill(['created_at' => now('Asia/Jakarta')->subDay()->setTime(16, 0)])->save();

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.stats', ['category' => 'system']))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('list_html', function ($html) {
                return str_contains($html, '4 kandidat baru ditemukan dari 2 pembaruan')
                    && substr_count($html, 'Kandidat pencocokan diperbarui') === 2
                    && !str_contains($html, '1 kandidat baru tersedia')
                    && !str_contains($html, '3 kandidat baru tersedia');
            });

        $expectedDestination = route('admin.matching.index', ['status' => 'pending']);
        $this->patch(route('admin.notifications.read', $second->id))
            ->assertRedirect($expectedDestination);

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($previousDay->fresh()->read_at);

        $this->getJson(route('admin.notifications.stats', ['category' => 'system']))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('unread', 1);
    }

}
