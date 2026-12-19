<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PlatformTenantInstallationDraft extends Model
{
    protected $fillable = [
        'actor_id',
        'step',
        'data_ciphertext',
    ];

    protected function casts(): array
    {
        return [
            'step' => 'integer',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
