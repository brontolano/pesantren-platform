<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            if (!Schema::hasColumn('tenants', 'status')) {
                $table->string('status')->default('registered')->after('is_active');
            }
            if (!Schema::hasColumn('tenants', 'last_health_check_at')) {
                $table->timestampTz('last_health_check_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('tenants', 'health_check_payload')) {
                $table->json('health_check_payload')->nullable()->after('last_health_check_at');
            }
            if (!Schema::hasColumn('tenants', 'suspended_reason')) {
                $table->text('suspended_reason')->nullable()->after('health_check_payload');
            }
            if (!Schema::hasColumn('tenants', 'suspended_at')) {
                $table->timestampTz('suspended_at')->nullable()->after('suspended_reason');
            }
            if (!Schema::hasColumn('tenants', 'suspended_by_user_id')) {
                $table->foreignId('suspended_by_user_id')->nullable()->constrained('users')->nullOnDelete()->after('suspended_at');
            }
            if (!Schema::hasIndex('tenants', 'tenants_status_is_active_index')) {
                $table->index(['status', 'is_active'], 'tenants_status_is_active_index');
            }
        });

        // Backfill: is_active=true → active, is_active=false → inactive
        $central = config('tenancy.database.central_connection', config('database.default'));
        DB::connection($central)->table('tenants')
            ->where('is_active', true)
            ->update(['status' => 'active']);
        DB::connection($central)->table('tenants')
            ->where('is_active', false)
            ->update(['status' => 'inactive']);
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropIndex('tenants_status_is_active_index');
            $table->dropColumn([
                'suspended_by_user_id',
                'suspended_at',
                'suspended_reason',
                'health_check_payload',
                'last_health_check_at',
                'status',
            ]);
        });
    }
};