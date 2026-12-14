<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_broadcasts', function (Blueprint $table): void {
            $table->id();
            $table->string('target_scope', 20)->default('all');
            $table->string('tenant_id')->nullable()->index();
            $table->foreignId('platform_announcement_id')
                ->nullable()
                ->constrained('platform_announcements')
                ->nullOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->string('category', 40)->default('informasi');
            $table->string('priority', 20)->default('normal');
            $table->json('channels');
            $table->string('status', 20)->default('draft'); // draft|published|withdrawn
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('updated_by_user_id')->nullable();
            $table->unsignedBigInteger('published_by_user_id')->nullable();
            $table->unsignedBigInteger('confirmed_by_user_id')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();

            $table->index(['target_scope', 'tenant_id'], 'platform_broadcast_target_index');
            $table->index(['status', 'created_at'], 'platform_broadcast_status_created_index');
        });

        Schema::create('platform_broadcast_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_broadcast_id')
                ->constrained('platform_broadcasts')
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
                ['platform_broadcast_id', 'event_key', 'channel', 'recipient_key'],
                'platform_broadcast_delivery_idempotency',
            );
            $table->index(['event_key', 'channel', 'status'], 'platform_broadcast_delivery_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_broadcast_deliveries');
        Schema::dropIfExists('platform_broadcasts');
    }
};
