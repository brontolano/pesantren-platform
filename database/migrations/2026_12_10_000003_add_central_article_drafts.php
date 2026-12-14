<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            if (! Schema::hasColumn('central_articles', 'draft_title')) {
                $table->string('draft_title', 255)->nullable();
            }
            if (! Schema::hasColumn('central_articles', 'draft_slug')) {
                $table->string('draft_slug', 255)->nullable();
            }
            if (! Schema::hasColumn('central_articles', 'draft_excerpt')) {
                $table->string('draft_excerpt', 500)->nullable();
            }
            if (! Schema::hasColumn('central_articles', 'draft_content')) {
                $table->longText('draft_content')->nullable();
            }
            if (! Schema::hasColumn('central_articles', 'draft_featured_image_url')) {
                $table->string('draft_featured_image_url', 2048)->nullable();
            }
            if (! Schema::hasColumn('central_articles', 'draft_meta_title')) {
                $table->string('draft_meta_title', 70)->nullable();
            }
            if (! Schema::hasColumn('central_articles', 'draft_meta_description')) {
                $table->string('draft_meta_description', 160)->nullable();
            }
            if (! Schema::hasColumn('central_articles', 'draft_updated_at')) {
                $table->timestampTz('draft_updated_at')->nullable();
            }
            if (! Schema::hasColumn('central_articles', 'draft_updated_by_user_id')) {
                $table->foreignId('draft_updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('central_articles', function (Blueprint $table): void {
            $table->dropForeign(['draft_updated_by_user_id']);
            $table->dropColumn([
                'draft_title', 'draft_slug', 'draft_excerpt', 'draft_content',
                'draft_featured_image_url', 'draft_meta_title', 'draft_meta_description',
                'draft_updated_at', 'draft_updated_by_user_id',
            ]);
        });
    }
};