<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_support_access_grants', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 255)->index();
            $table->unsignedBigInteger('operator_id')->index();
            $table->string('operator_name', 160);
            $table->unsignedBigInteger('ticket_id')->index();
            $table->string('ticket_number', 60);
            $table->text('justification');
            $table->string('status', 20)->default('active');
            $table->timestamp('started_at')->index();
            $table->timestamp('expires_at')->index();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 40)->nullable();
            $table->timestamps();
            $table->index(['operator_id', 'status', 'expires_at'], 'platform_support_access_operator_state_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_support_access_grants');
    }
};
