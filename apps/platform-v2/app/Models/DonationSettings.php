<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonationSettings extends Model
{
    protected $connection = 'central';

    protected $fillable = ['automatic_requests_enabled', 'cadence_months', 'message', 'updated_by'];

    protected function casts(): array
    {
        return ['automatic_requests_enabled' => 'boolean', 'cadence_months' => 'integer'];
    }
}
