<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_metric_samples')) {
            return;
        }

        // Sebelum keputusan C, seluruh sample site_visits hanya berasal dari
        // host pusat. Pindahkan ke kunci eksplisit agar histori tetap terbaca.
        DB::table('platform_metric_samples')
            ->where('metric_key', 'site_visits')
            ->update(['metric_key' => 'site_visits_central']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_metric_samples')) {
            return;
        }

        DB::table('platform_metric_samples')
            ->where('metric_key', 'site_visits_central')
            ->update(['metric_key' => 'site_visits']);
    }
};
