<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'vendor_id',
        'product_name', 'product_sku', 'product_image',
        'color_id', 'size_id', 'variant_label',
        'quantity', 'unit_price', 'unit_cost',
        'discount_amount', 'tax_amount', 'line_total',
        'quantity_shipped', 'quantity_refunded', 'item_status',
        'options', 'notes',
    ];

    protected $casts = [
        'unit_price'      => 'decimal:2',
        'unit_cost'       => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'line_total'      => 'decimal:2',
        'options'         => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    // Helpers

    public function getRemainingToShipAttribute(): int
    {
        return max(0, $this->quantity - $this->quantity_shipped);
    }

    public function getRemainingToRefundAttribute(): int
    {
        return max(0, $this->quantity - $this->quantity_refunded);
    }
}