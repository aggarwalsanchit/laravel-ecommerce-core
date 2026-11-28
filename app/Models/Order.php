<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_number', 'invoice_number',
        'user_id', 'shop_id', 'vendor_id',
        'customer_name', 'customer_email', 'customer_phone_code', 'customer_phone',
        'status', 'payment_status', 'fulfillment_status',
        'currency', 'subtotal', 'discount_total', 'tax_total', 'shipping_total',
        'grand_total', 'paid_amount', 'refunded_amount',
        'discount_id', 'coupon_code',
        'customer_note', 'admin_note', 'cancellation_reason',
        'is_gift', 'gift_message', 'is_wholesale',
        'source',
        'confirmed_at', 'shipped_at', 'delivered_at', 'cancelled_at',
    ];

    protected $casts = [
        'is_gift'          => 'boolean',
        'is_wholesale'     => 'boolean',
        'subtotal'         => 'decimal:2',
        'discount_total'   => 'decimal:2',
        'tax_total'        => 'decimal:2',
        'shipping_total'   => 'decimal:2',
        'grand_total'      => 'decimal:2',
        'paid_amount'      => 'decimal:2',
        'refunded_amount'  => 'decimal:2',
        'confirmed_at'     => 'datetime',
        'shipped_at'       => 'datetime',
        'delivered_at'     => 'datetime',
        'cancelled_at'     => 'datetime',
    ];

    // ─────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Vendor\Shop::class, 'shop_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    public function billingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', 'billing');
    }

    public function shippingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', 'shipping');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(OrderShipment::class);
    }

    // ─────────────────────────────────────────────────────────────
    // Scopes
    // ─────────────────────────────────────────────────────────────

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForShop($query, $shopId)
    {
        return $query->where('shop_id', $shopId);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    // ─────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────

    public static function generateOrderNumber(): string
    {
        $year = now()->year;
        $last = static::whereYear('created_at', $year)
            ->orderByDesc('id')
            ->value('order_number');

        $next = $last
            ? ((int) substr($last, -6)) + 1
            : 1;

        return sprintf('ORD-%d-%06d', $year, $next);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending', 'confirmed', 'processing']);
    }

    public function markAsConfirmed(): void
    {
        $this->update([
            'status'       => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    public function markAsShipped(): void
    {
        $this->update([
            'status'     => 'shipped',
            'shipped_at' => now(),
        ]);
    }

    public function markAsDelivered(): void
    {
        $this->update([
            'status'              => 'delivered',
            'delivered_at'        => now(),
            'fulfillment_status'  => 'fulfilled',
        ]);
    }

    public function markAsCancelled(?string $reason = null): void
    {
        $this->update([
            'status'              => 'cancelled',
            'cancelled_at'        => now(),
            'cancellation_reason' => $reason,
        ]);
    }

    /**
     * Recalculate totals from items (call after adding/removing items).
     */
    public function recalculateTotals(): void
    {
        $subtotal = $this->items()->sum('line_total');

        $this->update([
            'subtotal'    => $subtotal,
            'grand_total' => $subtotal
                - $this->discount_total
                + $this->tax_total
                + $this->shipping_total,
        ]);
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }
}