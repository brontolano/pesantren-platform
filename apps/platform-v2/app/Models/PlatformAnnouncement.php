<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformAnnouncement extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'organization_id', 'created_by_operator_id', 'audience', 'title', 'body', 'category',
        'urgency', 'state', 'starts_at', 'expires_at', 'published_at',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(PlatformOperator::class, 'created_by_operator_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(AnnouncementReceipt::class);
    }

    public function recipientOrganizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'announcement_recipients', 'platform_announcement_id', 'organization_id')
            ->withPivot('created_at');
    }
}
