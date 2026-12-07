<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Editorial content owned by Pesantren.online, never by a tenant. */
class CentralArticle extends Model
{
    protected $table = 'central_articles';

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'featured_image_url', 'status',
        'published_at', 'meta_title', 'meta_description',
        'created_by_user_id', 'updated_by_user_id', 'published_by_user_id',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
