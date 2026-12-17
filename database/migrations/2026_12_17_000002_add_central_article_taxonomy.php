<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $contentPath = database_path('content/blog-pusat-9.json');

        if (! is_file($contentPath)) {
            throw new RuntimeException('The central blog taxonomy payload is missing.');
        }

        $articles = json_decode((string) file_get_contents($contentPath), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($articles)) {
            throw new RuntimeException('The central blog taxonomy payload must contain an article list.');
        }

        foreach ($articles as $articleData) {
            if (! is_array($articleData) || ! is_string($articleData['slug'] ?? null)) {
                throw new RuntimeException('Every central blog taxonomy entry must include a slug.');
            }
        }

        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        $schema = Schema::connection($central);
        $missingColumns = array_filter(
            ['category', 'tags', 'draft_category', 'draft_category_cleared', 'draft_tags'],
            fn (string $column): bool => ! $schema->hasColumn('central_articles', $column),
        );

        if ($missingColumns !== []) {
            $schema->table('central_articles', function (Blueprint $table) use ($missingColumns): void {
                if (in_array('category', $missingColumns, true)) {
                    $table->string('category', 100)->nullable();
                }
                if (in_array('tags', $missingColumns, true)) {
                    $table->json('tags')->nullable();
                }
                if (in_array('draft_category', $missingColumns, true)) {
                    $table->string('draft_category', 100)->nullable();
                }
                if (in_array('draft_category_cleared', $missingColumns, true)) {
                    $table->boolean('draft_category_cleared')->default(false);
                }
                if (in_array('draft_tags', $missingColumns, true)) {
                    $table->json('draft_tags')->nullable();
                }
            });
        }

        $connection = DB::connection($central);

        foreach ($articles as $articleData) {
            $category = trim((string) ($articleData['category'] ?? ''));
            $tags = $articleData['tags'] ?? null;

            if ($category === '' || ! is_array($tags)) {
                continue;
            }

            $connection->table('central_articles')
                ->where('slug', $articleData['slug'])
                ->whereNull('category')
                ->whereNull('tags')
                ->update([
                    'category' => $category,
                    'tags' => json_encode(array_values($tags), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Preserve editorial taxonomy if application code is rolled back.
    }
};
