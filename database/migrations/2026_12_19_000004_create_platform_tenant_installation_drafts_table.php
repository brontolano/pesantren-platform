<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_tenant_installation_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('step')->default(1);
            $table->text('data_ciphertext');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_tenant_installation_drafts');
    }
};
