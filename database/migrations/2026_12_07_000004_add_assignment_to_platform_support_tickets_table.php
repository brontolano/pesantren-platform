<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('platform_support_tickets', 'assigned_to_user_id')) {
            Schema::table('platform_support_tickets', function (Blueprint $table): void {
                $table->unsignedBigInteger('assigned_to_user_id')->nullable()->index()->after('created_by_user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('platform_support_tickets', 'assigned_to_user_id')) {
            Schema::table('platform_support_tickets', function (Blueprint $table): void {
                $table->dropColumn('assigned_to_user_id');
            });
        }
    }
};
