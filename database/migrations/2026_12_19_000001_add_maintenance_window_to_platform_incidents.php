<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_incidents', function (Blueprint $table): void {
            $table->foreignId('platform_maintenance_window_id')
                ->nullable()
                ->constrained('platform_maintenance_windows')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('platform_incidents', function (Blueprint $table): void {
            $table->dropForeign(['platform_maintenance_window_id']);
            $table->dropColumn('platform_maintenance_window_id');
        });
    }
};
