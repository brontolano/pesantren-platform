<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['platform_announcements', 'platform_broadcasts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->text('impact_summary')->nullable()->after('body');
                $table->text('action_required')->nullable()->after('impact_summary');
                $table->string('support_note', 500)->nullable()->after('action_required');
            });
        }
    }

    public function down(): void
    {
        foreach (['platform_broadcasts', 'platform_announcements'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn(['impact_summary', 'action_required', 'support_note']);
            });
        }
    }
};
