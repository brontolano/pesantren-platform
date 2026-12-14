<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('platform_institution_leads', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'platform_leads_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('platform_institution_leads', function (Blueprint $table): void {
            $table->dropIndex('platform_leads_status_created_index');
        });
    }
};
