<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_visit_schedules')) {
            return;
        }

        Schema::table('platform_visit_schedules', function (Blueprint $table): void {
            if (Schema::hasColumn('platform_visit_schedules', 'created_by_user_id')) {
                $table->dropForeign(['created_by_user_id']);
                $table->unsignedBigInteger('created_by_user_id')->nullable()->change();
            }

            if (! Schema::hasColumn('platform_visit_schedules', 'created_by_tenant_user_id')) {
                $table->unsignedBigInteger('created_by_tenant_user_id')->nullable()->index();
            }

            if (! Schema::hasColumn('platform_visit_schedules', 'created_by_tenant_user_snapshot')) {
                $table->json('created_by_tenant_user_snapshot')->nullable();
            }

            if (! Schema::hasColumn('platform_visit_schedules', 'cancelled_by_tenant_user_id')) {
                $table->unsignedBigInteger('cancelled_by_tenant_user_id')->nullable()->index();
            }

            if (! Schema::hasColumn('platform_visit_schedules', 'cancelled_by_tenant_user_snapshot')) {
                $table->json('cancelled_by_tenant_user_snapshot')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_visit_schedules')) {
            return;
        }

        if (DB::table('platform_visit_schedules')->whereNull('created_by_user_id')->exists()) {
            throw new \RuntimeException('Migration actor tenant tidak dapat di-rollback selama masih ada permintaan yang dibuat akun tenant.');
        }

        Schema::table('platform_visit_schedules', function (Blueprint $table): void {
            if (Schema::hasColumn('platform_visit_schedules', 'created_by_user_id')) {
                $table->unsignedBigInteger('created_by_user_id')->nullable(false)->change();
                $table->foreign('created_by_user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
            }

            foreach ([
                'created_by_tenant_user_id',
                'created_by_tenant_user_snapshot',
                'cancelled_by_tenant_user_id',
                'cancelled_by_tenant_user_snapshot',
            ] as $column) {
                if (Schema::hasColumn('platform_visit_schedules', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
