<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->string('component', 40); // dns, https, website, database, application, storage
            $table->string('incident_key', 120);
            $table->string('status', 20)->default('active')->index(); // active, recovering, recovered
            $table->string('impact', 20)->default('medium'); // critical, high, medium, low
            $table->string('source', 40)->default('manual');
            $table->unsignedBigInteger('support_ticket_id')->nullable()->index();
            $table->timestampTz('started_at');
            $table->timestampTz('resolved_at')->nullable()->index();
            $table->unsignedSmallInteger('consecutive_normal_results')->default(0);
            $table->unsignedSmallInteger('reopen_count')->default(0);
            $table->json('evidence')->nullable();
            $table->json('recovery_evidence')->nullable();
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'component', 'incident_key', 'status'], 'platform_incident_dedup_unique');
            $table->index(['tenant_id', 'component', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_incidents');
    }
};