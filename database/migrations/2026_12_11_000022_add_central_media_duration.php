<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('central_media_files', 'duration_seconds')) {
            Schema::table('central_media_files', function (Blueprint $table): void {
                $table->unsignedInteger('duration_seconds')->nullable()->after('height');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('central_media_files', 'duration_seconds')) {
            Schema::table('central_media_files', function (Blueprint $table): void {
                $table->dropColumn('duration_seconds');
            });
        }
    }
};
