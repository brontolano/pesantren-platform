<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_tenant_installation_attempts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('tenant_id', 40)->index();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('status', 32)->index();
            $table->string('stage', 64);
            $table->string('failure_code', 80)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_tenant_installation_attempts');
    }
};
