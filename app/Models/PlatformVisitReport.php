<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformVisitReport extends Model
{
    protected $table = 'platform_visit_reports';

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    protected $fillable = [
        'platform_visit_schedule_id', 'tenant_id', 'created_by_user_id',
        'objective', 'activities', 'results', 'follow_up', 'documentation', 'reported_at',
    ];

    protected function casts(): array
    {
        return [
            'activities' => 'array',
            'results' => 'array',
            'follow_up' => 'array',
            'documentation' => 'array',
            'reported_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PlatformVisitSchedule::class, 'platform_visit_schedule_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
