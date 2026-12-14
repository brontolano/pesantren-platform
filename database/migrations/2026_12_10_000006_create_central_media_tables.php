<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_media_files', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('disk', 100);
            $table->string('path', 2048)->unique();
            $table->string('original_name', 255);
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size_bytes');
            $table->string('visibility', 16)->default('private');
            $table->string('status', 16)->default('ready');
            $table->text('alt_text')->nullable();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['status', 'mime_type']);
        });

        Schema::create('central_article_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('central_article_id')->constrained('central_articles')->cascadeOnDelete();
            $table->foreignId('central_media_file_id')->constrained('central_media_files')->restrictOnDelete();
            $table->string('usage', 32)->default('body');
            $table->string('version', 16)->default('draft');
            $table->timestampsTz();
            $table->unique(
                ['central_article_id', 'central_media_file_id', 'usage', 'version'],
                'central_article_media_usage_unique',
            );
            $table->index(['central_article_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_article_media');
        Schema::dropIfExists('central_media_files');
    }
};
