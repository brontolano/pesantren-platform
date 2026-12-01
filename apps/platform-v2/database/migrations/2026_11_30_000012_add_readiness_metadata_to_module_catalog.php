<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('module_catalog_items', function (Blueprint $table): void {
            $table->string('primary_users', 190)->nullable();
            $table->json('prerequisites')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('module_catalog_items', function (Blueprint $table): void {
            $table->dropColumn(['primary_users', 'prerequisites']);
        });
    }
};
