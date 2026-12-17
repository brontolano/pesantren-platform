<?php

namespace App\Models;

use App\Services\CentralMediaAttachmentProvider;
use Filament\Forms\Components\RichEditor\Models\Concerns\InteractsWithRichContent;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Editorial content owned by Pesantren.online, never by a tenant. */
class CentralArticle extends Model implements HasRichContent
{
    use InteractsWithRichContent;

    protected $table = 'central_articles';

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'featured_image_url', 'featured_alt_text', 'featured_media_id', 'status', 'editor_revision',
        'published_at', 'meta_title', 'meta_description', 'category', 'tags',
        'created_by_user_id', 'updated_by_user_id', 'published_by_user_id',
        'draft_title', 'draft_slug', 'draft_excerpt', 'draft_content',
        'draft_featured_image_url', 'draft_featured_alt_text', 'draft_featured_media_id', 'draft_featured_media_cleared', 'draft_meta_title', 'draft_meta_description',
        'draft_category', 'draft_category_cleared', 'draft_tags', 'draft_updated_at', 'draft_updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'draft_updated_at' => 'datetime',
            'draft_featured_media_cleared' => 'boolean',
            'draft_category_cleared' => 'boolean',
            'tags' => 'array',
            'draft_tags' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $article): void {
            $article->editor_revision = max(1, (int) ($article->editor_revision ?? 1));
        });

        static::updating(function (self $article): void {
            if (! $article->isDirty('editor_revision')) {
                $article->editor_revision = (int) ($article->getOriginal('editor_revision') ?: 1) + 1;
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'scheduled'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPubliclyAvailable(): bool
    {
        return in_array($this->status, ['published', 'scheduled'], true)
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function hasDraftChanges(): bool
    {
        return $this->draft_updated_at !== null
            || $this->draft_content !== null
            || $this->draft_featured_alt_text !== null
            || $this->draft_featured_media_id !== null
            || (bool) $this->draft_featured_media_cleared
            || $this->draft_category !== null
            || (bool) $this->draft_category_cleared
            || $this->draft_tags !== null;
    }

    public function mediaReferences(): HasMany
    {
        return $this->hasMany(CentralArticleMedia::class, 'central_article_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CentralArticleRevision::class, 'central_article_id')
            ->latest('revision_number');
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(CentralMediaFile::class, 'featured_media_id');
    }

    public function draftFeaturedMedia(): BelongsTo
    {
        return $this->belongsTo(CentralMediaFile::class, 'draft_featured_media_id');
    }

    public function featuredImageUrl(): ?string
    {
        if ($this->featuredMedia !== null) {
            return route('public.blog.media', ['key' => $this->featuredMedia->key]);
        }

        $legacy = trim((string) $this->featured_image_url);
        if ($legacy === '') {
            return null;
        }

        return Str::startsWith($legacy, ['http://', 'https://', '/'])
            ? $legacy
            : asset('storage/'.ltrim($legacy, '/'));
    }

    public function featuredImageAltText(): string
    {
        $articleAlt = trim((string) $this->featured_alt_text);
        if ($articleAlt !== '') {
            return $articleAlt;
        }

        $mediaAlt = trim((string) $this->featuredMedia?->alt_text);

        return $mediaAlt !== '' ? $mediaAlt : 'Sampul: '.$this->title;
    }

    public function draftPayload(): array
    {
        return [
            'title' => $this->draft_title ?? $this->title,
            'slug' => $this->draft_slug ?? $this->slug,
            'excerpt' => $this->draft_excerpt ?? $this->excerpt,
            'content' => $this->draft_content ?? $this->content,
            'featured_image_url' => $this->draft_featured_image_url ?? $this->featured_image_url,
            'featured_alt_text' => $this->draft_featured_alt_text !== null
                ? $this->draft_featured_alt_text
                : $this->featured_alt_text,
            'featured_media_id' => $this->draft_featured_media_cleared
                ? null
                : ($this->draft_featured_media_id ?? $this->featured_media_id),
            'meta_title' => $this->draft_meta_title ?? $this->meta_title,
            'meta_description' => $this->draft_meta_description ?? $this->meta_description,
            'category' => $this->draft_category_cleared ? null : ($this->draft_category ?? $this->category),
            'tags' => $this->draft_tags ?? $this->tags ?? [],
        ];
    }

    protected function setUpRichContent(): void
    {
        $this->registerRichContent('content')
            ->fileAttachmentProvider(new CentralMediaAttachmentProvider(app(\App\Services\CentralMediaLibrary::class)))
            ->customBlocks([
                \App\Filament\RichContent\CentralEmbedBlock::class,
                \App\Filament\RichContent\CentralMediaBlock::class,
                \App\Filament\RichContent\CentralGalleryBlock::class,
            ])
            ->fileAttachmentsVisibility('private');
    }
}
