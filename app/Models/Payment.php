<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** Standardized payment statuses – bank-specific codes are mapped here. */
    const STATUS_PENDING       = 'pending';
    const STATUS_PROCESSING    = 'processing';
    const STATUS_AUTHORIZED    = 'authorized';
    const STATUS_PAID          = 'success';
    const STATUS_FAILED        = 'failed';
    const STATUS_CANCELLED     = 'cancelled';
    const STATUS_EXPIRED       = 'expired';
    const STATUS_REFUNDED      = 'refunded';
    const STATUS_PARTIAL_REFUND = 'partially_refunded';
    const STATUS_VERIFY_FAILED = 'verification_failed';
    const STATUS_UNKNOWN       = 'unknown';

    protected $fillable = [
        'order_id', 'customer_id', 'method', 'gateway', 'transaction_id', 'reference_number',
        'authority', 'gateway_reference', 'amount', 'amount_sent_to_bank', 'currency', 'status',
        'request', 'response', 'verification_json', 'callback_json',
        'error_code', 'error_message', 'ip_address', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'amount_sent_to_bank' => 'decimal:2',
            'request' => 'array',
            'response' => 'array',
            'verification_json' => 'array',
            'callback_json' => 'array',
            'paid_at' => 'datetime',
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
