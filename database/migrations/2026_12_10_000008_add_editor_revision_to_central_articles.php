<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            $table->unsignedInteger('editor_revision')->default(1)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            $table->dropColumn('editor_revision');
        });
    }
};
