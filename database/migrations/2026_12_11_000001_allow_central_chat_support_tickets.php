<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_support_tickets')) {
            return;
        }

        Schema::table('platform_support_tickets', function (Blueprint $table): void {
            $table->string('tenant_id')->nullable()->change();
            $table->unsignedBigInteger('created_by_user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_support_tickets')) {
            return;
        }

        Schema::table('platform_support_tickets', function (Blueprint $table): void {
            $table->string('tenant_id')->nullable(false)->change();
            $table->unsignedBigInteger('created_by_user_id')->nullable(false)->change();
        });
    }
};
