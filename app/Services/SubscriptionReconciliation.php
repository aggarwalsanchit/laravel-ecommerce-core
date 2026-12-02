<?php
namespace App\Services;

use Razorpay\Api\Api;

class SubscriptionReconciliation
{
    public function reconcile(object $sub): string
    {
        if (!app(RazorpayService::class)->enabled()) {
            throw new \RuntimeException('Gateway unavailable.');
        }
        $api = new Api(config('razorpay.key'), config('razorpay.secret'));
        if (!$sub->gateway_order_id) return 'unstarted';
        $order = $api->order->fetch($sub->gateway_order_id);
        if ($order['id'] !== $sub->gateway_order_id || $order['currency'] !== 'INR' || (int)$order['amount'] !== (int)$sub->amount_paise) {
            throw new \RuntimeException('Gateway order mismatch.');
        }
        if (!$sub->payment_reference) {
            $payments = $order->payments();
            foreach ($payments['items'] as $payment) {
                if ($payment['status'] === 'captured' && (int)($payment['amount_refunded'] ?? 0) === 0) {
                    app(SubscriptionPaymentService::class)->capture($sub, $payment['id']);
                    return 'verified';
                }
                if ((int)($payment['amount_refunded'] ?? 0) > 0) return 'review-refund';
            }
            return 'pending';
        }
        $payment = $api->payment->fetch($sub->payment_reference);
        if ($payment['id'] !== $sub->payment_reference || $payment['order_id'] !== $sub->gateway_order_id || $payment['currency'] !== 'INR' || (int)$payment['amount'] !== (int)$sub->amount_paise) {
            throw new \RuntimeException('Gateway payment mismatch.');
        }
        $refunded = (int)($payment['amount_refunded'] ?? 0);
        if ($refunded > 0) return 'review-refund';
        return 'verified';
    }
}
