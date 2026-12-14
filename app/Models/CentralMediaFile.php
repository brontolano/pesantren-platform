<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/** File owned by the central Blog Pusat scope, never by a tenant. */
class CentralMediaFile extends Model
{
    use SoftDeletes;

    protected $table = 'central_media_files';

    protected $fillable = [
        'key', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'width', 'height', 'duration_seconds',
        'visibility', 'status', 'alt_text', 'uploaded_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::forceDeleted(function (CentralMediaFile $media): void {
            Storage::disk($media->disk)->delete($media->path);
        });
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function references(): HasMany
    {
        return $this->hasMany(CentralArticleMedia::class, 'central_media_file_id');
    }

    public function isReferenced(): bool
    {
        return $this->references()->exists();
    }
}
