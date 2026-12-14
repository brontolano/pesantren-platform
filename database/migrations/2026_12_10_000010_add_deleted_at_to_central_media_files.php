<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('central_media_files', 'deleted_at')) {
            Schema::table('central_media_files', function (Blueprint $table): void {
                $table->softDeletesTz();
                $table->index('deleted_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('central_media_files', 'deleted_at')) {
            Schema::table('central_media_files', function (Blueprint $table): void {
                $table->dropIndex(['deleted_at']);
                $table->dropSoftDeletesTz();
            });
        }
    }
};
