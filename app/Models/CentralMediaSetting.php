<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Singleton policy row for central Blog media storage. */
class CentralMediaSetting extends Model
{
    protected $table = 'central_media_settings';

    protected $fillable = ['quota_gb', 'updated_by_user_id'];

    protected function casts(): array
    {
        return ['quota_gb' => 'integer'];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.database.central_connection', parent::getConnectionName());
    }
}
