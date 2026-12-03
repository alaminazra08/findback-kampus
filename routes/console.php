<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jalankan tiap menit agar pengingat dan penghapusan mengikuti tenggat yang tersimpan per laporan.
Schedule::command('reports:expire-rejected')->everyMinute()->withoutOverlapping();
