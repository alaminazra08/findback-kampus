<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('lost_found_items', 'resolution_photo_path')) {
            Schema::table('lost_found_items', function (Blueprint $table): void {
                $table->string('resolution_photo_path')->nullable();
            });
        }

        if (!Schema::hasColumn('lost_found_items', 'resolution_description')) {
            Schema::table('lost_found_items', function (Blueprint $table): void {
                $table->text('resolution_description')->nullable();
            });
        }

        if (!Schema::hasColumn('lost_found_items', 'resolution_confirmed_at')) {
            Schema::table('lost_found_items', function (Blueprint $table): void {
                $table->timestamp('resolution_confirmed_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['resolution_confirmed_at', 'resolution_description', 'resolution_photo_path'] as $column) {
            if (Schema::hasColumn('lost_found_items', $column)) {
                Schema::table('lost_found_items', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
