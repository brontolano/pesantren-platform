<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_chat_conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('session_hash', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16)->default('ai'); // ai|handoff|closed
            $table->timestampTz('handoff_at')->nullable();
            $table->timestampTz('last_activity_at')->nullable();
            $table->timestampTz('consented_at')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'last_activity_at']);
            $table->index('user_id');
        });

        Schema::create('central_chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('central_chat_conversations')->cascadeOnDelete();
            $table->string('sender', 16); // guest|ai|agent|system
            $table->text('body_redacted');
            $table->jsonb('meta')->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['conversation_id', 'created_at']);
            $table->index(['conversation_id', 'sender', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_chat_messages');
        Schema::dropIfExists('central_chat_conversations');
    }
};
