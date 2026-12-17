<?php

use App\Models\CentralArticle;
use App\Services\CentralArticleRevisionService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $contentPath = database_path('content/blog-pusat-9.json');

        if (! is_file($contentPath)) {
            throw new \RuntimeException('The central blog article payload is missing.');
        }

        $articles = json_decode((string) file_get_contents($contentPath), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($articles) || count($articles) !== 9) {
            throw new \RuntimeException('The central blog article payload must contain exactly nine articles.');
        }

        $requiredFields = [
            'title', 'slug', 'excerpt', 'meta_title', 'meta_description',
            'featured_image_url', 'featured_alt_text', 'content',
        ];
        $slugs = [];

        foreach ($articles as $article) {
            if (! is_array($article)) {
                throw new \RuntimeException('Every central blog article must be an object.');
            }

            foreach ($requiredFields as $field) {
                if (! is_string($article[$field] ?? null) || trim($article[$field]) === '') {
                    throw new \RuntimeException("Central blog article field {$field} is required.");
                }
            }

            if (mb_strlen($article['meta_title']) > 70 || mb_strlen($article['meta_description']) > 160) {
                throw new \RuntimeException('Central blog article SEO metadata exceeds CMS limits.');
            }

            $slugs[] = $article['slug'];
        }

        if (count(array_unique($slugs)) !== 9) {
            throw new \RuntimeException('The central blog article payload contains duplicate slugs.');
        }

        (new CentralArticle())->getConnection()->transaction(function () use ($articles): void {
            foreach ($articles as $articleData) {
                if (CentralArticle::query()->where('slug', $articleData['slug'])->exists()) {
                    continue;
                }

                $article = CentralArticle::query()->create([
                    'title' => $articleData['title'],
                    'slug' => $articleData['slug'],
                    'excerpt' => $articleData['excerpt'],
                    'content' => $articleData['content'],
                    'featured_image_url' => $articleData['featured_image_url'],
                    'featured_alt_text' => $articleData['featured_alt_text'],
                    'status' => 'published',
                    'published_at' => now(),
                    'meta_title' => $articleData['meta_title'],
                    'meta_description' => $articleData['meta_description'],
                ]);

                app(CentralArticleRevisionService::class)->record($article, 'published');
            }
        });
    }

    public function down(): void
    {
        // Public editorial content may have been edited after import; rollback must preserve it.
    }
};
