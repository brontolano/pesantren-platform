<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_maintenance_windows', function (Blueprint $table): void {
            if (! Schema::hasColumn('platform_maintenance_windows', 'channels')) {
                $table->jsonb('channels')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('platform_maintenance_windows', function (Blueprint $table): void {
            if (Schema::hasColumn('platform_maintenance_windows', 'channels')) {
                $table->dropColumn('channels');
            }
        });
    }
};
