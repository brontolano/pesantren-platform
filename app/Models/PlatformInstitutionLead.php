<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformInstitutionLead extends Model
{
    protected $fillable = [
        'reference', 'idempotency_key', 'organization', 'institution_type', 'contact_name',
        'email', 'whatsapp', 'location', 'unit_count', 'need', 'consent', 'source', 'status',
        'processed_by_user_id', 'processed_at', 'rejection_reason', 'rejected_at',
        'accepted_at', 'activation_sent_at', 'activation_activated_at', 'previous_lead_id',
        'tenant_id', 'password_hash', 'latitude', 'longitude',
    ];

    protected $hidden = ['password_hash'];

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    protected function casts(): array
    {
        return [
            'consent' => 'boolean',
            'unit_count' => 'integer',
            'processed_at' => 'datetime',
            'rejected_at' => 'datetime',
            'accepted_at' => 'datetime',
            'activation_sent_at' => 'datetime',
            'activation_activated_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by_user_id');
    }

    public function previousLead(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_lead_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function activationTokens(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PlatformInstitutionActivationToken::class);
    }

    public function scopeNew(Builder $query): Builder
    {
        return $query->where('status', 'new');
    }

    public function scopeProcessing(Builder $query): Builder
    {
        return $query->where('status', 'processing');
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', 'accepted');
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'rejected');
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('organization', 'like', "%{$term}%")
                ->orWhere('contact_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('whatsapp', 'like', "%{$term}%");
        });
    }
}
