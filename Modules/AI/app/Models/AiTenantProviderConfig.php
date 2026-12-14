<?php

namespace Modules\AI\Models;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Konfigurasi provider AI mandiri tenant pada koneksi pusat. */
class AiTenantProviderConfig extends Model
{
    protected $table = 'ai_tenant_provider_config';

    protected $fillable = [
        'tenant_id',
        'provider',
        'endpoint',
        'api_key',
        'models',
        'options',
        'is_enabled',
        'last_health_at',
        'last_health',
    ];

    protected $hidden = ['api_key'];

    protected $casts = [
        'api_key' => 'encrypted',
        'models' => 'array',
        'options' => 'array',
        'is_enabled' => 'boolean',
        'last_health_at' => 'datetime',
        'last_health' => 'array',
    ];

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }
}
