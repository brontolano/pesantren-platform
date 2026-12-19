<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_operator_sessions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('operator_id')->index();
            $table->char('session_hash', 64)->unique();
            $table->text('user_agent')->nullable();
            $table->timestamp('started_at')->index();
            $table->timestamp('last_activity_at')->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();
            $table->index(['operator_id', 'last_activity_at'], 'platform_operator_sessions_activity_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_operator_sessions');
    }
};
