<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_chat_handoffs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')
                ->constrained('central_chat_conversations')
                ->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->text('session_token_encrypted')->nullable();
            $table->string('source_host', 255);
            $table->string('destination_host', 255);
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampsTz();
            $table->index(['destination_host', 'expires_at']);
            $table->index(['conversation_id', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_chat_handoffs');
    }
};
