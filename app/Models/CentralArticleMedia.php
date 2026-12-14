<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Usage index connecting central media to a published or draft article. */
class CentralArticleMedia extends Model
{
    protected $table = 'central_article_media';

    protected $fillable = ['central_article_id', 'central_media_file_id', 'usage', 'version'];

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(CentralArticle::class, 'central_article_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(CentralMediaFile::class, 'central_media_file_id');
    }
}
