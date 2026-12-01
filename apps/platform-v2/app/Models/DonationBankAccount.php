<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonationBankAccount extends Model
{
    protected $connection = 'central';

    protected $fillable = ['bank_name', 'account_name', 'account_number', 'logo_path', 'instructions', 'sort_order', 'is_active', 'created_by', 'updated_by'];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
