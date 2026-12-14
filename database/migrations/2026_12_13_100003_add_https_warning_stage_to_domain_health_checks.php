<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_domain_health_checks')
            || Schema::hasColumn('platform_domain_health_checks', 'https_warning_stage')) {
            return;
        }

        Schema::table('platform_domain_health_checks', function (Blueprint $table): void {
            $table->unsignedSmallInteger('https_warning_stage')->nullable()->after('https_expires_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_domain_health_checks')
            || ! Schema::hasColumn('platform_domain_health_checks', 'https_warning_stage')) {
            return;
        }

        Schema::table('platform_domain_health_checks', function (Blueprint $table): void {
            $table->dropColumn('https_warning_stage');
        });
    }
};
