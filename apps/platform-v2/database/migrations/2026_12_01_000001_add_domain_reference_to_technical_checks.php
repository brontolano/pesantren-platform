<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('technical_checks', function (Blueprint $table): void {
            $table->foreignId('tenant_domain_id')->nullable()->after('organization_id')->constrained('tenant_domains')->cascadeOnUpdate()->nullOnDelete();
            $table->index(['tenant_domain_id', 'check_key', 'checked_at'], 'technical_checks_domain_key_checked_idx');
            $table->unique(['tenant_domain_id', 'check_key'], 'technical_checks_domain_key_unique');
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('technical_checks', function (Blueprint $table): void {
            $table->dropIndex('technical_checks_domain_key_checked_idx');
            $table->dropUnique('technical_checks_domain_key_unique');
            $table->dropConstrainedForeignId('tenant_domain_id');
        });
    }
};

