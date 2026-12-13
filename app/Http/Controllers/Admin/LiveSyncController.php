<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LiveSyncController extends Controller
{
    /**
     * Lightweight state endpoint for shared hosting.
     *
     * This intentionally uses short polling instead of a persistent WebSocket
     * connection because shared cPanel hosting usually cannot run a Node/Reverb
     * daemon reliably.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $adminId = (string) $request->user()->getAuthIdentifier();

        $state = Cache::remember(
            'findback:admin-live-sync:' . $adminId,
            now()->addSeconds(2),
            function () use ($request): array {
                $user = $request->user();

                $state = [
                    'reports_pending' => 0,
                    'reports_revision' => 0,
                    'items_total' => 0,
                    'claims_pending' => 0,
                    'users_total' => 0,
                    'notifications_unread' => 0,
                    'chat_unread' => 0,
                    'markers' => [],
                ];

                if (Schema::hasTable('lost_found_items')) {
                    $items = DB::table('lost_found_items');
                    $state['items_total'] = (clone $items)->count();
                    $state['reports_pending'] = (clone $items)->where('status', 'pending')->count();
                    $state['reports_revision'] = (clone $items)
                        ->where('status', 'rejected')
                        ->where(function ($query) {
                            $query->whereNull('revision_expires_at')
                                ->orWhere('revision_expires_at', '>', now());
                        })
                        ->count();

                    $state['markers']['items'] = $this->tableMarker('lost_found_items');
                }

                if (Schema::hasTable('item_claims')) {
                    $state['claims_pending'] = DB::table('item_claims')
                        ->whereIn('status', ['pending', 'approved'])
                        ->count();
                    $state['markers']['claims'] = $this->tableMarker('item_claims');
                }

                if (Schema::hasTable('users')) {
                    $state['users_total'] = DB::table('users')->where('role', 'user')->count();
                    $state['markers']['users'] = $this->tableMarker('users');
                }

                if (Schema::hasTable('item_matches')) {
                    $state['markers']['matching'] = $this->tableMarker('item_matches');
                }

                if (Schema::hasTable('app_settings')) {
                    $state['markers']['settings'] = $this->tableMarker('app_settings');
                }

                if (method_exists($user, 'unreadNotifications')) {
                    $state['notifications_unread'] = $user->unreadNotifications()->count();
                }

                if (Schema::hasTable('chat_messages')) {
                    $chatQuery = DB::table('chat_messages')
                        ->whereNull('read_at')
                        ->whereNull('recalled_at')
                        ->whereColumn('sender_id', 'user_id');

                    $state['chat_unread'] = (clone $chatQuery)->count();
                    $state['markers']['chat'] = $this->tableMarker('chat_messages');
                }

                if (Schema::hasTable('notifications')) {
                    $state['markers']['notifications'] = DB::table('notifications')
                        ->where('notifiable_type', $user->getMorphClass())
                        ->where('notifiable_id', $user->getAuthIdentifier())
                        ->selectRaw('COUNT(*) AS total, MAX(created_at) AS latest, MAX(read_at) AS latest_read')
                        ->first();
                }

                $state['signature'] = hash('sha256', json_encode($state, JSON_UNESCAPED_UNICODE));
                return $state;
            }
        );

        return response()->json([
            'ok' => true,
            'signature' => $state['signature'],
            'state' => $state,
            'server_time' => now('Asia/Jakarta')->toIso8601String(),
        ])->header('Cache-Control', 'private, no-store, max-age=0')
          ->header('Pragma', 'no-cache');
    }

    private function tableMarker(string $table): array
    {
        $columns = Schema::getColumnListing($table);
        $marker = ['count' => DB::table($table)->count()];

        if (in_array('updated_at', $columns, true)) {
            $marker['updated_at'] = DB::table($table)->max('updated_at');
        } elseif (in_array('created_at', $columns, true)) {
            $marker['created_at'] = DB::table($table)->max('created_at');
        }

        if (in_array('id', $columns, true)) {
            $marker['max_id'] = DB::table($table)->max('id');
        }

        return $marker;
    }
}
