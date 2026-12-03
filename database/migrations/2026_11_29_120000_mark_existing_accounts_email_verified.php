<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Akun yang sudah ada sebelum fitur ini dipasang tetap dapat digunakan.
        // Akun baru setelah migrasi wajib menyelesaikan verifikasi email.
        DB::table('users')->whereNull('email_verified_at')->update([
            'email_verified_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Tidak mengosongkan email_verified_at agar rollback tidak menonaktifkan akun lama.
    }
};
