<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_broadcasts', function (Blueprint $table): void {
            $table->string('delivery_dispatch_status', 20)->default('not_queued');
            $table->timestamp('delivery_dispatch_queued_at')->nullable();
            $table->timestamp('delivery_dispatch_started_at')->nullable();
            $table->timestamp('delivery_dispatch_completed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('platform_broadcasts', function (Blueprint $table): void {
            $table->dropColumn([
                'delivery_dispatch_status',
                'delivery_dispatch_queued_at',
                'delivery_dispatch_started_at',
                'delivery_dispatch_completed_at',
            ]);
        });
    }
};
