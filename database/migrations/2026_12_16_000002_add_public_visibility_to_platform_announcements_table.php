<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_announcements', function (Blueprint $table): void {
            $table->boolean('public_visible')->default(false)->index()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('platform_announcements', function (Blueprint $table): void {
            $table->dropColumn('public_visible');
        });
    }
};
