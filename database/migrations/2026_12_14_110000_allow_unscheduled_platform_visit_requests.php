<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_visit_schedules') || ! Schema::hasColumn('platform_visit_schedules', 'scheduled_at')) {
            return;
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE platform_visit_schedules ALTER COLUMN scheduled_at DROP NOT NULL');
            return;
        }

        Schema::table('platform_visit_schedules', function (Blueprint $table): void {
            $table->timestampTz('scheduled_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_visit_schedules') || ! Schema::hasColumn('platform_visit_schedules', 'scheduled_at')) {
            return;
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE platform_visit_schedules ALTER COLUMN scheduled_at SET NOT NULL');
            return;
        }

        Schema::table('platform_visit_schedules', function (Blueprint $table): void {
            $table->timestampTz('scheduled_at')->nullable(false)->change();
        });
    }
};
