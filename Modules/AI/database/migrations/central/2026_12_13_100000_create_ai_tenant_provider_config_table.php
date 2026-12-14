<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Konfigurasi provider AI mandiri per tenant pada koneksi pusat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_tenant_provider_config', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id')->unique();
            $table->string('provider', 64)->default('compatible');
            $table->text('endpoint')->nullable();
            $table->text('api_key')->nullable();
            $table->jsonb('models')->nullable();
            $table->jsonb('options')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamp('last_health_at')->nullable();
            $table->jsonb('last_health')->nullable();
            $table->timestamps();

            $table->index(['provider', 'is_enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_tenant_provider_config');
    }
};
