<?php

namespace App\Console\Commands;

use App\Models\{ItemClaim, LostFoundItem};
use App\Services\ReportClosureService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncCompletedReports extends Command
{
    protected $signature = 'reports:sync-completed {--apply : Simpan perubahan setelah pemeriksaan}';
    protected $description = 'Sinkronisasi laporan kehilangan dari serah terima yang terkonfirmasi';

    public function handle(ReportClosureService $service): int
    {
        $apply = (bool) $this->option('apply');
        $count = 0;
        ItemClaim::query()->where('status', 'returned')->whereNotNull('returned_at')
            ->chunkById(100, function ($claims) use ($service, $apply, &$count) {
                foreach ($claims as $claim) {
                    $id = DB::transaction(function () use ($claim, $service, $apply) {
                        $found = LostFoundItem::query()->lockForUpdate()->find($claim->lost_found_item_id);
                        $locked = ItemClaim::query()->lockForUpdate()->find($claim->id);
                        return $found && $locked ? $service->synchronize($locked, $found, $apply) : null;
                    }, 3);
                    if ($id !== null) {
                        $count++;
                        $this->line("Klaim {$claim->id}: laporan hilang {$id}");
                    }
                }
            });
        $this->info(($apply ? 'Disinkronkan: ' : 'Kandidat aman (tanpa perubahan): ') . $count);
        return self::SUCCESS;
    }
}
