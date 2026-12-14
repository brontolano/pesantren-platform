<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_maintenance_windows', function (Blueprint $table): void {
            $table->id();
            $table->string('service_key', 80);
            $table->string('service_label', 180);
            $table->string('target_scope', 20)->default('all');
            $table->string('tenant_id')->nullable()->index();
            $table->string('title', 180);
            $table->text('description');
            $table->text('change_note')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('starts_at')->nullable()->index();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('announced_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('recovered_at')->nullable();
            $table->text('recovery_note')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('updated_by_user_id')->nullable();
            $table->unsignedBigInteger('cancelled_by_user_id')->nullable();
            $table->unsignedBigInteger('recovered_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['status', 'starts_at'], 'maintenance_status_starts_index');
            $table->index(['target_scope', 'tenant_id'], 'maintenance_target_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_maintenance_windows');
    }
};
