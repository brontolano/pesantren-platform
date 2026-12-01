<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('organizations', function (Blueprint $table): void {
            $table->text('primary_address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('organizations', function (Blueprint $table): void {
            $table->dropColumn('primary_address');
        });
    }
};
