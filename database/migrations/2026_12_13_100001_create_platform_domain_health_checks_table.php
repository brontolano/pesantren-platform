<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_domain_health_checks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('domain_id')->nullable()->index();
            $table->string('tenant_id')->index();
            $table->string('domain', 255);
            $table->string('domain_type', 30)->default('subdomain');
            $table->string('status', 30)->default('monitoring')->index();
            $table->timestampTz('last_checked_at')->nullable()->index();
            $table->timestampTz('first_failure_at')->nullable();
            $table->timestampTz('last_failure_at')->nullable();
            $table->timestampTz('last_success_at')->nullable();
            $table->timestampTz('https_expires_at')->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->unsignedSmallInteger('consecutive_slow')->default(0);
            $table->unsignedSmallInteger('consecutive_normal')->default(0);
            $table->unsignedInteger('response_ms')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->json('dns_addresses')->nullable();
            $table->string('active_issue_key', 120)->nullable();
            $table->json('evidence')->nullable();
            $table->boolean('fallback_active')->default(false);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'domain'], 'platform_domain_health_tenant_domain_unique');
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_domain_health_checks');
    }
};
