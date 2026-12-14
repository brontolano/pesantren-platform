<?php

namespace Modules\AI\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Audit append-only untuk lifecycle knowledge resmi platform. */
class PlatformKnowledgeAudit extends Model
{
    public $timestamps = false;

    protected $table = 'platform_knowledge_audits';

    protected $fillable = [
        'platform_knowledge_source_id',
        'action',
        'from_status',
        'to_status',
        'actor_user_id',
        'note',
        'meta',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(PlatformKnowledgeSource::class, 'platform_knowledge_source_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
