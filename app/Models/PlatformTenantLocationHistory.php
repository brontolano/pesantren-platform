<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformTenantLocationHistory extends Model
{
    protected $table = 'platform_tenant_location_histories';

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'changed_by_user_id',
        'actor_name',
        'actor_email',
        'source',
        'address',
        'latitude',
        'longitude',
        'changed_at',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'changed_at' => 'datetime',
    ];

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
