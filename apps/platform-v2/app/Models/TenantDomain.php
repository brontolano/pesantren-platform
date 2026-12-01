<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TenantDomain extends Model
{
    protected $connection = 'central';

    protected $fillable = ['organization_id', 'domain', 'purpose', 'is_canonical', 'verified_at', 'verification_token_hash', 'verification_issued_at', 'verification_expires_at'];

    protected $hidden = ['verification_token_hash'];

    protected function casts(): array
    {
        return [
            'is_canonical' => 'boolean',
            'verified_at' => 'immutable_datetime',
            'verification_issued_at' => 'immutable_datetime',
            'verification_expires_at' => 'immutable_datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function latestWebsiteCheck(): HasOne
    {
        return $this->hasOne(TechnicalCheck::class)
            ->ofMany(['checked_at' => 'max', 'id' => 'max'], fn ($query) => $query->where('check_key', 'public_website'));
    }
}

