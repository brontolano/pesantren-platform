<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_institution_leads', function (Blueprint $table): void {
            if (! Schema::hasColumn('platform_institution_leads', 'tenant_id')) {
                $table->string('tenant_id')->nullable()->after('previous_lead_id');
                $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
                $table->index('tenant_id', 'platform_leads_tenant_id_index');
            }

            if (! Schema::hasColumn('platform_institution_leads', 'password_hash')) {
                $table->string('password_hash')->nullable()->after('consent');
            }
        });

        Schema::create('platform_institution_activation_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_institution_lead_id')
                ->constrained('platform_institution_leads')
                ->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('used_at')->nullable();
            $table->string('delivery_trigger', 40)->nullable();
            $table->string('delivery_status', 20)->nullable();
            $table->timestampTz('delivery_attempted_at')->nullable();
            $table->text('delivery_error')->nullable();
            $table->timestamps();

            $table->index(
                ['platform_institution_lead_id', 'revoked_at', 'used_at'],
                'platform_activation_tokens_active_index',
            );
            $table->index('expires_at', 'platform_activation_tokens_expires_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_institution_activation_tokens');

        Schema::table('platform_institution_leads', function (Blueprint $table): void {
            if (Schema::hasColumn('platform_institution_leads', 'tenant_id')) {
                $table->dropForeign(['tenant_id']);
                $table->dropIndex('platform_leads_tenant_id_index');
                $table->dropColumn('tenant_id');
            }
            if (Schema::hasColumn('platform_institution_leads', 'password_hash')) {
                $table->dropColumn('password_hash');
            }
        });
    }
};
