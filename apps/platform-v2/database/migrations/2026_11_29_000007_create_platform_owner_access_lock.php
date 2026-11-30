<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('platform_owner_access_locks', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('lock_version')->default(0);
        });

        DB::connection('central')->table('platform_owner_access_locks')->insert([
            'id' => 1,
            'lock_version' => 0,
        ]);
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('platform_owner_access_locks');
    }
};
