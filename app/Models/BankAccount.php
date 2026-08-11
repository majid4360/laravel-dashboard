<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $fillable = [
        'bank_name',
        'cart_number',
        'terminal_id',
        'gate_number',
        'user_name',
        'password',
        'compute_to_irr',
        'direct_redirect',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'compute_to_irr' => 'boolean',
            'direct_redirect' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
