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
            $table->text('mfa_secret')->nullable();
            $table->text('mfa_recovery_codes')->nullable();
            $table->unsignedBigInteger('mfa_last_counter')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('platform_operators', function (Blueprint $table): void {
            $table->dropColumn(['mfa_secret', 'mfa_recovery_codes', 'mfa_last_counter']);
        });
    }
};
