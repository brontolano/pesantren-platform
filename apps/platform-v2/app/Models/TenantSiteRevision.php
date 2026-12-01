<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSiteRevision extends Model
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

    public function profile(): BelongsTo
    {
        return $this->belongsTo(TenantSiteProfile::class, 'tenant_site_profile_id');
    }
}
