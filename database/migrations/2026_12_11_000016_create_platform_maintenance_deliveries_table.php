<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_maintenance_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_maintenance_window_id')
                ->constrained('platform_maintenance_windows')
                ->cascadeOnDelete();
            $table->foreignId('platform_announcement_id')
                ->nullable()
                ->constrained('platform_announcements')
                ->nullOnDelete();
            $table->string('event_key', 32);
            $table->string('channel', 16);
            $table->string('recipient_key', 160);
            $table->string('tenant_id')->nullable()->index();
            $table->string('status', 24)->default('processing'); // processing|sent|failed|not_configured|skipped
            $table->text('failure_reason')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampsTz();

            $table->unique(
                ['platform_maintenance_window_id', 'event_key', 'channel', 'recipient_key'],
                'platform_maintenance_delivery_idempotency',
            );
            $table->index(['event_key', 'channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_maintenance_deliveries');
    }
};
