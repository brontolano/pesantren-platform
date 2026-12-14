<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_maintenance_windows', function (Blueprint $table): void {
            if (! Schema::hasColumn('platform_maintenance_windows', 'delivery_revision')) {
                $table->unsignedInteger('delivery_revision')->default(1)->after('channels');
            }
        });
    }

    public function down(): void
    {
        Schema::table('platform_maintenance_windows', function (Blueprint $table): void {
            if (Schema::hasColumn('platform_maintenance_windows', 'delivery_revision')) {
                $table->dropColumn('delivery_revision');
            }
        });
    }
};
