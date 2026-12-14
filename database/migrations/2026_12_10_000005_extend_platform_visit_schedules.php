<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_visit_schedules', function (Blueprint $table): void {
            if (! Schema::hasColumn('platform_visit_schedules', 'needs')) {
                $table->json('needs')->nullable();
            }
            if (! Schema::hasColumn('platform_visit_schedules', 'location')) {
                $table->text('location')->nullable();
            }
            if (! Schema::hasColumn('platform_visit_schedules', 'original_scheduled_at')) {
                $table->timestampTz('original_scheduled_at')->nullable();
            }
            if (! Schema::hasColumn('platform_visit_schedules', 'pending_scheduled_at')) {
                $table->timestampTz('pending_scheduled_at')->nullable();
            }
            if (! Schema::hasColumn('platform_visit_schedules', 'cancelled_at')) {
                $table->timestampTz('cancelled_at')->nullable();
            }
            if (! Schema::hasColumn('platform_visit_schedules', 'cancelled_by_user_id')) {
                $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('platform_visit_schedules', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable();
            }
            if (! Schema::hasColumn('platform_visit_schedules', 'support_ticket_id')) {
                $table->unsignedBigInteger('support_ticket_id')->nullable()->index();
            }
        });

        Schema::create('platform_visit_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_visit_schedule_id')->constrained('platform_visit_schedules')->cascadeOnDelete();
            $table->string('tenant_id');
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->text('objective')->nullable();
            $table->json('activities')->nullable();
            $table->json('results')->nullable();
            $table->json('follow_up')->nullable();
            $table->json('documentation')->nullable();
            $table->timestampTz('reported_at');
            $table->timestampsTz();

            $table->index(['tenant_id', 'reported_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_visit_reports');
        Schema::table('platform_visit_schedules', function (Blueprint $table): void {
            $table->dropForeign(['cancelled_by_user_id']);
            $table->dropColumn([
                'needs', 'location', 'original_scheduled_at', 'pending_scheduled_at', 'cancelled_at',
                'cancelled_by_user_id', 'cancellation_reason', 'support_ticket_id',
            ]);
        });
    }
};