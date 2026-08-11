<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id', 'order_number', 'status', 'payment_status', 'payment_method',
        'shipping_method', 'subtotal', 'discount', 'tax', 'shipping_fee', 'total',
        'coupon_code', 'tracking_number', 'tracking_carrier', 'tracking_url',
        'shipment_date', 'estimated_delivery', 'delivered_date',
        'billing_address', 'shipping_address', 'customer_notes', 'admin_notes',
        'shipping_status', 'shipping_zone', 'warehouse', 'picker', 'packing_employee', 'quality_checker',
        'shipment_number', 'driver_name', 'driver_phone', 'vehicle_number', 'delivery_otp',
        'package_weight', 'package_dimensions', 'delivery_cost', 'shipping_notes',
        'currency', 'placed_via', 'ip_address', 'user_agent', 'is_flagged', 'fraud_flags',
        'checkout_key', 'cancelled_at', 'torob_clid', 'torob_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'billing_address' => 'array',
            'shipping_address' => 'array',
            'shipment_date' => 'date',
            'estimated_delivery' => 'date',
            'delivered_date' => 'date',
            'package_weight' => 'decimal:2',
            'delivery_cost' => 'decimal:2',
            'is_flagged' => 'boolean',
            'fraud_flags' => 'array',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (!$order->order_number) {
                $prefix = StoreSetting::getValue('order_prefix', 'ORD-');
                $order->order_number = $prefix . str_pad((string) (static::withTrashed()->count() + 1), 6, '0', STR_PAD_LEFT);
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function rma(): HasOne
    {
        return $this->hasOne(ReturnOrder::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function timeline(): HasMany
    {
        return $this->hasMany(OrderTimeline::class)->latest('created_at');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest();
    }

    public function paidAmount(): float
    {
        return (float) $this->payments()
            ->whereIn('status', ['success', 'authorized'])
            ->sum('amount');
    }

    public function refundedAmount(): float
    {
        return (float) $this->refunds()->sum('amount');
    }
}
