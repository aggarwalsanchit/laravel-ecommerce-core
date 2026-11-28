<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_history';

    protected $fillable = [
        'order_id', 'field', 'from', 'to',
        'changed_by', 'changed_by_type', 'note', 'notify_customer',
    ];

    protected $casts = [
        'notify_customer' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Who changed it — admin, vendor, or customer.
     * Note: `changed_by_type` stores the string type (admin/vendor/system/customer).
     */
    public function changedBy(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'changed_by_type', 'changed_by');
    }

    public static function log(
        Order $order,
        string $field,
        ?string $from,
        string $to,
        ?int $changedBy = null,
        ?string $changedByType = 'system',
        ?string $note = null,
        bool $notify = false
    ): self {
        return static::create([
            'order_id'         => $order->id,
            'field'            => $field,
            'from'             => $from,
            'to'               => $to,
            'changed_by'       => $changedBy,
            'changed_by_type'  => $changedByType,
            'note'             => $note,
            'notify_customer'  => $notify,
        ]);
    }
}