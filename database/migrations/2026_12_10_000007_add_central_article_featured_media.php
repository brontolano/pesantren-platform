<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            $table->foreignId('featured_media_id')
                ->nullable()
                ->after('featured_image_url')
                ->constrained('central_media_files')
                ->nullOnDelete();
            $table->foreignId('draft_featured_media_id')
                ->nullable()
                ->after('draft_featured_image_url')
                ->constrained('central_media_files')
                ->nullOnDelete();
            $table->boolean('draft_featured_media_cleared')->default(false)->after('draft_featured_media_id');
        });
    }

    public function down(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            $table->dropForeign(['draft_featured_media_id']);
            $table->dropForeign(['featured_media_id']);
            $table->dropColumn(['featured_media_id', 'draft_featured_media_id', 'draft_featured_media_cleared']);
        });
    }
};
