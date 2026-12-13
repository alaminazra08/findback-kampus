<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StatisticsExportTest extends TestCase
{
    public function test_unused_csv_and_html_print_routes_are_not_registered(): void
    {
        $this->assertFalse(Route::has('admin.statistics.export.csv'));
        $this->assertFalse(Route::has('admin.statistics.print'));
    }

    public function test_pdf_statistics_exports_remain_available(): void
    {
        $this->assertTrue(Route::has('admin.statistics.export.pdf'));
        $this->assertTrue(Route::has('admin.statistics.export.board'));
        $this->assertTrue(Route::has('admin.statistics.index'));
    }
}
