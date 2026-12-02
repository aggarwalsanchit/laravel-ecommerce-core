<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPayment extends Model
{
    protected $fillable = [
        'order_id', 'payment_method',
        'transaction_id', 'gateway_reference', 'gateway_name', 'checkout_attempt_id', 'shared_gateway_payment_id',
        'amount', 'currency', 'status',
        'gateway_response', 'failure_reason',
        'paid_at', 'refunded_at',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'gateway_response' => 'array',
        'paid_at'          => 'datetime',
        'refunded_at'      => 'datetime',
    ];

    public function checkoutAttempt(): BelongsTo
    {
        return $this->belongsTo(\App\Models\CheckoutPaymentAttempt::class,'checkout_attempt_id');
    }

    public function getDisplayTransactionIdAttribute(): ?string
    {
        return $this->shared_gateway_payment_id ?: $this->transaction_id;
    }

    public function gatewayCreationUncertain(): bool
    {
        return (bool) ($this->gateway_response['order_creation_uncertain'] ?? false);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function markCompleted(?string $transactionId = null): void
    {
        $this->update([
            'status'         => 'completed',
            'transaction_id' => $transactionId ?: $this->transaction_id,
            'paid_at'        => now(),
        ]);
    }

    public function markFailed(?string $reason = null): void
    {
        $this->update([
            'status'         => 'failed',
            'failure_reason' => $reason,
        ]);
    }
}