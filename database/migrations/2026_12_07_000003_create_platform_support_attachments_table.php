<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_support_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_support_ticket_id')
                ->constrained('platform_support_tickets')
                ->cascadeOnDelete();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable()->index();
            $table->string('path')->unique();
            $table->string('original_name', 255);
            $table->string('mime', 120);
            $table->unsignedInteger('size');
            $table->string('sha256', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_support_attachments');
    }
};
