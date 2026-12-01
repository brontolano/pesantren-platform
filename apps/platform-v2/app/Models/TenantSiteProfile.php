<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantSiteProfile extends Model
{
    protected $connection = 'tenant';

    protected $fillable = ['draft_profile', 'draft_version', 'published_revision_id', 'published_at'];

    protected function casts(): array
    {
        return [
            'draft_profile' => 'array',
            'draft_version' => 'integer',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(TenantSiteRevision::class);
    }

    public function publishedRevision(): BelongsTo
    {
        return $this->belongsTo(TenantSiteRevision::class, 'published_revision_id');
    }
}
