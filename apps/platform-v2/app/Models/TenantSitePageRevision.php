<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSitePageRevision extends Model
{
    protected $connection = 'tenant';

    protected $fillable = ['draft_version', 'snapshot', 'published_by_tenant_admin_id', 'published_at'];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'draft_version' => 'integer',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(TenantSitePage::class, 'tenant_site_page_id');
    }
}
