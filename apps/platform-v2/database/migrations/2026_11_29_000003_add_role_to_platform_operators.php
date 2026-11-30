<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('platform_operators', function (Blueprint $table): void {
            $table->string('role', 24)->default('operations')->index();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('platform_operators', function (Blueprint $table): void {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
