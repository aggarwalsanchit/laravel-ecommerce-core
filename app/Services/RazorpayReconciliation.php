<?php
namespace App\Services;

use App\Models\{Order,OrderPayment};
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;

class RazorpayReconciliation
{
    public function sync(OrderPayment $payment): void
    {
        abort_if($payment->shared_gateway_payment_id,409,'Shared payment requires allocation-level reconciliation.');
        abort_unless(app(RazorpayService::class)->enabled(),503);
        abort_unless($payment->payment_method === 'razorpay' && $payment->gateway_reference,409);
        $api = new Api(config('razorpay.key'),config('razorpay.secret'));
        if (!$payment->transaction_id) {
            $order = $api->order->fetch($payment->gateway_reference);
            abort_unless($order['id'] === $payment->gateway_reference && $order['currency'] === 'INR' && (int)$order['amount'] === (int)round((float)$payment->amount * 100),409);
            $collection = $order->payments();
            $captured = [];
            foreach ($collection['items'] as $remote) {
                if ($remote['status'] === 'captured') $captured[] = (string)$remote['id'];
            }
            abort_if(count($captured)>1,409,'Multiple captured payments require manual review.');
            if ($captured) app(RazorpayService::class)->reconcile($payment,$captured[0]);
            $payment->refresh();
        }
        if (!$payment->transaction_id) return;
        $remote = $api->payment->fetch($payment->transaction_id);
        $amount = (int)round((float)$payment->amount * 100);
        abort_unless($remote['id'] === $payment->transaction_id && $remote['order_id'] === $payment->gateway_reference && $remote['currency'] === 'INR' && (int)$remote['amount'] === $amount,409);
        $refunded = (int)$remote['amount_refunded'];
        abort_unless($refunded >= 0 && $refunded <= $amount,409);
        if (!$refunded) return;
        DB::transaction(function () use ($payment,$refunded,$amount) {
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            $p = OrderPayment::lockForUpdate()->findOrFail($payment->id);
            abort_unless($p->transaction_id === $payment->transaction_id && in_array($p->status,['completed','partially_refunded','refunded'],true),409);
            if ($refunded <= (int)round((float)$order->refunded_amount * 100)) return;
            $status = $refunded === $amount ? 'refunded' : 'partially_refunded';
            $from = $order->payment_status;
            $p->update(['status'=>$status,'refunded_at'=>now()]);
            $order->forceFill(['payment_status'=>$status,'refunded_amount'=>$refunded/100])->save();
            $order->statusHistory()->create(['field'=>'payment_status','from'=>$from,'to'=>$status,'changed_by_type'=>'system','note'=>'Gateway refund amount reconciled']);
        },3);
    }
}
