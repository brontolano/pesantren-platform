<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_support_access_grants', function (Blueprint $table): void {
            $table->string('operator_session_hash', 64)->nullable()->after('operator_id');
            $table->string('scope', 60)->default('diagnostics_read_only')->after('ticket_number');
        });
    }

    public function down(): void
    {
        Schema::table('platform_support_access_grants', function (Blueprint $table): void {
            $table->dropColumn(['scope', 'operator_session_hash']);
        });
    }
};
