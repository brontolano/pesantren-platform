<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformInstitutionLead extends Model
{
    protected $fillable = [
        'reference', 'idempotency_key', 'organization', 'institution_type', 'contact_name',
        'email', 'whatsapp', 'location', 'unit_count', 'need', 'consent', 'source', 'status',
    ];

    protected function casts(): array
    {
        return ['consent' => 'boolean'];
    }
}
