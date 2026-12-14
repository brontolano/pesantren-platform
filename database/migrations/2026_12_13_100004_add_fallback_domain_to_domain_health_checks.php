<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_domain_health_checks')
            || Schema::hasColumn('platform_domain_health_checks', 'fallback_domain')) {
            return;
        }

        Schema::table('platform_domain_health_checks', function (Blueprint $table): void {
            $table->string('fallback_domain', 255)->nullable()->after('fallback_active');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_domain_health_checks')
            || ! Schema::hasColumn('platform_domain_health_checks', 'fallback_domain')) {
            return;
        }

        Schema::table('platform_domain_health_checks', function (Blueprint $table): void {
            $table->dropColumn('fallback_domain');
        });
    }
};
