<?php
namespace App\Services;

use App\Models\{Order,OrderPayment};
use Illuminate\Support\Facades\DB;

class ExpireExchangePayment
{
    public function expire(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $candidate = OrderPayment::findOrFail($id);
            $link = DB::table('exchange_requests')->where('replacement_order_id',$candidate->order_id)->first();
            if (!$link) return false;
            // Same lock order as exchange management: original, exchange, replacement, payment.
            $original = Order::lockForUpdate()->findOrFail($link->order_id);
            $exchange = DB::table('exchange_requests')->where('id',$link->id)->lockForUpdate()->first();
            $order = Order::lockForUpdate()->findOrFail($candidate->order_id);
            $payment = OrderPayment::lockForUpdate()->findOrFail($id);
            if (!$exchange || $exchange->status !== 'inspected' || (int)$exchange->replacement_order_id !== (int)$order->id || (int)$exchange->shop_id !== (int)$order->shop_id || (int)$original->shop_id !== (int)$order->shop_id || (int)$exchange->order_id !== (int)$original->id) return false;
            if ($order->source !== 'exchange' || $order->status !== 'pending' || $order->fulfillment_status !== 'unfulfilled' || $order->payment_status !== 'pending' || $order->shipments()->exists() || (float)$order->paid_amount !== 0.0 || (float)$order->refunded_amount !== 0.0) return false;
            if ((int)$payment->order_id !== (int)$order->id || $payment->payment_method !== 'razorpay' || $payment->status !== 'pending' || $payment->gatewayCreationUncertain() || $payment->gateway_reference || $payment->transaction_id || $payment->created_at->gt(now()->subHours(24)) || $order->payments()->count() !== 1) return false;
            if ((int)$exchange->difference_paise <= 0 || (int)round($payment->amount*100) !== (int)$exchange->difference_paise || (int)round($order->grand_total*100) !== (int)$exchange->difference_paise) return false;
            if (DB::table('payment_refunds')->where('order_payment_id',$id)->exists()) return false;
            app(OrderCancellation::class)->restoreExpiredExchange($order);
            $reason = 'Unstarted exchange payment expired; support resolution required';
            $payment->update(['status'=>'cancelled','failure_reason'=>$reason]);
            $order->update(['status'=>'cancelled','payment_status'=>'failed','cancelled_at'=>now(),'cancellation_reason'=>$reason]);
            $order->items()->update(['item_status'=>'cancelled']);
            $order->statusHistory()->create(['field'=>'status','from'=>'pending','to'=>'cancelled','changed_by_type'=>'system','note'=>$reason]);
            $order->statusHistory()->create(['field'=>'payment_status','from'=>'pending','to'=>'failed','changed_by_type'=>'system','note'=>$reason]);
            // Keep original credit and cancelled replacement linked; do not silently discard customer entitlement.
            DB::table('exchange_status_history')->insert(['exchange_request_id'=>$exchange->id,'status'=>'replacement_payment_expired','actor_type'=>'system','created_at'=>now(),'updated_at'=>now()]);
            app(ExchangeAlerts::class)->record($original,(int)$exchange->id,'replacement_payment_expired');
            return true;
        },3);
    }
}
