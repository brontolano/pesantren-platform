<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class PlatformOperatorSession extends Model
{
    protected $fillable = [
        'operator_id',
        'session_hash',
        'user_agent',
        'started_at',
        'last_activity_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
