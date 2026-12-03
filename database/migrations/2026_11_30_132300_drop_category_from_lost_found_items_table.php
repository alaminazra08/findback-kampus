<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lost_found_items') && Schema::hasColumn('lost_found_items', 'category')) {
            Schema::table('lost_found_items', function (Blueprint $table): void {
                $table->dropColumn('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lost_found_items') && !Schema::hasColumn('lost_found_items', 'category')) {
            Schema::table('lost_found_items', function (Blueprint $table): void {
                $table->string('category')->nullable();
            });
        }
    }
};
