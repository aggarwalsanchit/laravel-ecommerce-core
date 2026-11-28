<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderShipment extends Model
{
    protected $fillable = [
        'order_id', 'carrier', 'tracking_number', 'tracking_url',
        'service_level', 'shipment_id', 'status',
        'weight', 'shipping_cost',
        'shipped_at', 'estimated_delivery_at', 'delivered_at',
        'meta',
    ];

    protected $casts = [
        'weight'                => 'decimal:2',
        'shipping_cost'         => 'decimal:2',
        'shipped_at'            => 'datetime',
        'estimated_delivery_at' => 'datetime',
        'delivered_at'          => 'datetime',
        'meta'                  => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function markInTransit(): void
    {
        $this->update(['status' => 'in_transit']);
    }

    public function markDelivered(): void
    {
        $this->update([
            'status'       => 'delivered',
            'delivered_at' => now(),
        ]);
    }
}