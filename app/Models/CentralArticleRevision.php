<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentralArticleRevision extends Model
{
    protected $table = 'central_article_revisions';

    protected $fillable = [
        'central_article_id',
        'revision_number',
        'version',
        'event',
        'snapshot',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(CentralArticle::class, 'central_article_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
