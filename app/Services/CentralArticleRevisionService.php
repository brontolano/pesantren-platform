<?php

namespace App\Services;

use App\Models\CentralArticle;
use App\Models\CentralArticleRevision;

class CentralArticleRevisionService
{
    public function record(CentralArticle $article, string $event = 'saved'): CentralArticleRevision
    {
        $article->refresh();
        $isDraftOverlay = $article->status === 'published' && $article->hasDraftChanges();
        $payload = $isDraftOverlay ? $article->draftPayload() : [
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => $article->excerpt,
            'content' => $article->content,
            'featured_image_url' => $article->featured_image_url,
            'featured_alt_text' => $article->featured_alt_text,
            'featured_media_id' => $article->featured_media_id,
            'meta_title' => $article->meta_title,
            'meta_description' => $article->meta_description,
            'category' => $article->category,
            'tags' => $article->tags ?? [],
        ];

        $payload['status'] = $article->status;
        $payload['published_at'] = $article->published_at?->toIso8601String();

        return CentralArticleRevision::query()->updateOrCreate(
            [
                'central_article_id' => $article->getKey(),
                'revision_number' => max(1, (int) ($article->editor_revision ?? 1)),
            ],
            [
                'version' => $isDraftOverlay ? 'draft' : $article->status,
                'event' => $event,
                'snapshot' => $payload,
                'created_by_user_id' => auth()->id() ?: $article->updated_by_user_id ?: $article->created_by_user_id,
            ],
        );
    }
}
