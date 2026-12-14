<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('central_chat_conversations', function (Blueprint $table): void {
            $table->foreignId('assigned_to_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->index(['status', 'assigned_to_user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('central_chat_conversations', function (Blueprint $table): void {
            $table->dropForeign(['assigned_to_user_id']);
            $table->dropIndex(['status', 'assigned_to_user_id']);
            $table->dropColumn('assigned_to_user_id');
        });
    }
};
