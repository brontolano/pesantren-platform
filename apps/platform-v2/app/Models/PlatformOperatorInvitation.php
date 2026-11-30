<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformOperatorInvitation extends Model
{
    protected $connection = 'central';

    protected $fillable = ['name', 'email', 'role', 'token_hash', 'invited_by', 'expires_at', 'accepted_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'accepted_at' => 'immutable_datetime'];
    }

    public function isUsable(): bool
    {
        return $this->accepted_at === null && $this->expires_at?->isFuture() === true;
    }
}
