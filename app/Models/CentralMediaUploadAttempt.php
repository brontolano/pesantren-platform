<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Server-side retry state for one temporary central media registration. */
class CentralMediaUploadAttempt extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXHAUSTED = 'exhausted';

    public const STATUS_REGISTERED = 'registered';

    public const STATUS_EXPIRED = 'expired';

    protected $table = 'central_media_upload_attempts';

    protected $fillable = [
        'token', 'disk', 'path', 'original_name', 'alt_text', 'status', 'attempts',
        'failure_reason', 'central_media_file_id', 'uploaded_by_user_id', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(CentralMediaFile::class, 'central_media_file_id');
    }
}
