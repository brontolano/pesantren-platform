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
            $table->string('verification_token_hash', 64)->nullable();
            $table->timestampTz('verification_issued_at')->nullable();
            $table->timestampTz('verification_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('tenant_domains', function (Blueprint $table): void {
            $table->dropColumn(['verification_token_hash', 'verification_issued_at', 'verification_expires_at']);
        });
    }
};
