<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformMetricSample extends Model
{
    protected $table = 'platform_metric_samples';

    protected $fillable = [
        'metric_key',
        'value',
        'unit',
        'source',
        'measured_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'measured_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
