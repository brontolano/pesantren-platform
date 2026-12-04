<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('platform_institution_leads', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->string('idempotency_key', 80)->unique();
            $table->string('organization');
            $table->string('institution_type');
            $table->string('contact_name');
            $table->string('email');
            $table->string('whatsapp', 30);
            $table->string('location');
            $table->unsignedInteger('unit_count')->nullable();
            $table->text('need');
            $table->boolean('consent');
            $table->string('source')->nullable();
            $table->string('status')->default('new');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_institution_leads');
    }
};
