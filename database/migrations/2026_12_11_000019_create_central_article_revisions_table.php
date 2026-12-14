<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_article_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('central_article_id')->constrained('central_articles')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->string('version', 20);
            $table->string('event', 40)->default('saved');
            $table->json('snapshot');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['central_article_id', 'revision_number']);
            $table->index(['central_article_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_article_revisions');
    }
};
