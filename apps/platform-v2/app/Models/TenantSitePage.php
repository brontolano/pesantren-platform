<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantSitePage extends Model
{
    protected $connection = 'tenant';

    protected $fillable = ['slug', 'draft_snapshot', 'draft_version', 'published_revision_id', 'published_at'];

    protected function casts(): array
    {
        return [
            'draft_snapshot' => 'array',
            'draft_version' => 'integer',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(TenantSitePageRevision::class);
    }

    public function publishedRevision(): BelongsTo
    {
        return $this->belongsTo(TenantSitePageRevision::class, 'published_revision_id');
    }
}
