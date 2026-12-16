<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_incidents', function (Blueprint $table): void {
            $table->foreignId('platform_announcement_id')
                ->nullable()
                ->after('support_ticket_id')
                ->constrained('platform_announcements')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('platform_incidents', function (Blueprint $table): void {
            $table->dropForeign(['platform_announcement_id']);
            $table->dropColumn('platform_announcement_id');
        });
    }
};
