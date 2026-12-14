<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_institution_leads', function (Blueprint $table): void {
            if (! Schema::hasColumn('platform_institution_leads', 'processed_by_user_id')) {
                $table->foreignId('processed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('platform_institution_leads', 'processed_at')) {
                $table->timestampTz('processed_at')->nullable();
            }
            if (! Schema::hasColumn('platform_institution_leads', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
            if (! Schema::hasColumn('platform_institution_leads', 'rejected_at')) {
                $table->timestampTz('rejected_at')->nullable();
            }
            if (! Schema::hasColumn('platform_institution_leads', 'accepted_at')) {
                $table->timestampTz('accepted_at')->nullable();
            }
            if (! Schema::hasColumn('platform_institution_leads', 'activation_sent_at')) {
                $table->timestampTz('activation_sent_at')->nullable();
            }
            if (! Schema::hasColumn('platform_institution_leads', 'activation_activated_at')) {
                $table->timestampTz('activation_activated_at')->nullable();
            }
            if (! Schema::hasColumn('platform_institution_leads', 'previous_lead_id')) {
                $table->foreignId('previous_lead_id')->nullable()->constrained('platform_institution_leads')->nullOnDelete();
            }
            if (! Schema::hasIndex('platform_institution_leads', 'platform_institution_leads_status_location_index')) {
                $table->index(['status', 'location'], 'platform_institution_leads_status_location_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('platform_institution_leads', function (Blueprint $table): void {
            $table->dropIndex('platform_institution_leads_status_location_index');
            $table->dropForeign(['previous_lead_id']);
            $table->dropForeign(['processed_by_user_id']);
            $table->dropColumn([
                'processed_by_user_id',
                'processed_at',
                'rejection_reason',
                'rejected_at',
                'accepted_at',
                'activation_sent_at',
                'activation_activated_at',
                'previous_lead_id',
            ]);
        });
    }
};