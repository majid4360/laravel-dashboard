<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnOrder extends Model
{
    protected $table = 'returns';

    protected $fillable = [
        'order_id', 'customer_id', 'reason', 'details', 'photos',
        'status', 'refund_type', 'refund_amount', 'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'refund_amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
