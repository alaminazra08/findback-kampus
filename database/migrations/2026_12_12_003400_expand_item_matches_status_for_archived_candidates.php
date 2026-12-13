<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The synchronization workflow stores the internal status
     * "below_threshold" for candidates that are archived by the current
     * minimum score. Some existing installations created this column as a
     * MySQL ENUM, even though the original application schema uses string.
     * Convert it to VARCHAR so workflow statuses can be extended safely.
     */
    public function up(): void
    {
        if (! Schema::hasTable('item_matches') || ! Schema::hasColumn('item_matches', 'status')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE `item_matches` MODIFY `status` VARCHAR(32) NOT NULL DEFAULT 'pending'"
            );
        }
    }

    /**
     * Intentionally do not narrow the column on rollback. Existing rows may
     * already contain statuses introduced by later application versions.
     */
    public function down(): void
    {
        // Safe no-op: retain the widened status column and all stored values.
    }
};
