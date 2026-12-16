<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('module_registry', function (Blueprint $table): void {
            $table->string('version', 32)->default('1.0.0')->after('status');
            $table->string('availability_note', 500)->nullable()->after('version');
        });
    }

    public function down(): void
    {
        Schema::table('module_registry', function (Blueprint $table): void {
            $table->dropColumn(['version', 'availability_note']);
        });
    }
};
