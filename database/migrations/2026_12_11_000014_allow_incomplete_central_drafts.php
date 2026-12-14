<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            $table->string('title', 255)->nullable()->change();
            $table->string('slug', 255)->nullable()->change();
            $table->text('content')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            $table->string('title', 255)->nullable(false)->change();
            $table->string('slug', 255)->nullable(false)->change();
            $table->text('content')->nullable(false)->change();
        });
    }
};
