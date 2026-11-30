<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
