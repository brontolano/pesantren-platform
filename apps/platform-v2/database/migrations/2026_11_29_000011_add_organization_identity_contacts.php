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
            $table->string('official_name', 160)->nullable();
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_email', 190)->nullable();
            $table->string('contact_phone', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('organizations', function (Blueprint $table): void {
            $table->dropColumn(['official_name', 'contact_name', 'contact_email', 'contact_phone']);
        });
    }
};
