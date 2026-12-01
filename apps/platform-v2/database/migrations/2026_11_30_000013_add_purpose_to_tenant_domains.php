<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('tenant_domains', function (Blueprint $table): void {
            $table->string('purpose', 16)->default('login')->after('domain');
            $table->index(['organization_id', 'purpose', 'verified_at'], 'tenant_domains_org_purpose_verified_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('tenant_domains', function (Blueprint $table): void {
            $table->dropIndex('tenant_domains_org_purpose_verified_idx');
            $table->dropColumn('purpose');
        });
    }
};
