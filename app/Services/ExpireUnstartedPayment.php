<?php
namespace App\Services;

use App\Models\{Order,OrderPayment};
use Illuminate\Support\Facades\DB;

class ExpireUnstartedPayment
{
    public function expire(int $id): bool
    {
        $candidate = OrderPayment::findOrFail($id);
        if (Order::findOrFail($candidate->order_id)->source === 'exchange') return app(ExpireExchangePayment::class)->expire($id);
        return DB::transaction(function () use ($id) {
            $candidate = OrderPayment::findOrFail($id);
            $order = Order::lockForUpdate()->findOrFail($candidate->order_id);
            $payment = OrderPayment::lockForUpdate()->findOrFail($id);
            if ($order->source === 'exchange') return false; // Requires exchange-specific resolution.
            if ($order->status !== 'pending' || $order->payment_status !== 'pending' || $payment->payment_method !== 'razorpay' || $payment->status !== 'pending' || $payment->gatewayCreationUncertain() || $payment->gateway_reference || $payment->transaction_id || $payment->created_at->gt(now()->subHours(24))) return false;
            if ($order->payments()->count() !== 1 || (float)$order->paid_amount !== 0.0 || $order->shipments()->exists()) return false;
            app(OrderCancellation::class)->cancel($order, 'Unstarted online payment expired', 'system');
            return true;
        },3);
    }
}
