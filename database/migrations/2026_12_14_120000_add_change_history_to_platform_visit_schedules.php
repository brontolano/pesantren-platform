<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_visit_schedules')
            || Schema::hasColumn('platform_visit_schedules', 'change_history')) {
            return;
        }

        Schema::table('platform_visit_schedules', function (Blueprint $table): void {
            $table->json('change_history')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_visit_schedules')
            || ! Schema::hasColumn('platform_visit_schedules', 'change_history')) {
            return;
        }

        Schema::table('platform_visit_schedules', function (Blueprint $table): void {
            $table->dropColumn('change_history');
        });
    }
};
