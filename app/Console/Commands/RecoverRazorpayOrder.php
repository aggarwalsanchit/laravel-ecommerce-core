<?php
namespace App\Console\Commands;

use App\Models\OrderPayment;
use App\Services\{RazorpayService,RazorpayReconciliation};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RecoverRazorpayOrder extends Command
{
    protected $signature = 'payments:recover-order {payment : Local order payment ID} {remote : Verified Razorpay order ID}';
    protected $description = 'Attach a verified existing remote order, then reconcile; never create a new gateway order';

    public function handle(RazorpayService $gateway, RazorpayReconciliation $reconciliation): int
    {
        $payment = OrderPayment::findOrFail($this->argument('payment'));
        if (!$this->confirm('Confirm the remote order belongs to this installation and payment, using the gateway dashboard.')) return self::FAILURE;
        try {
            $payment = $gateway->recoverReference($payment, (string) $this->argument('remote'));
            Log::notice('Razorpay order reference recovered', ['payment_id'=>$payment->id,'gateway_order_id'=>$payment->gateway_reference]);
            $reconciliation->sync($payment);
            $this->info('Reference verified and attached; current payment status: '.$payment->fresh()->status);
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Recovery or reconciliation requires manual review; no new remote order was created.');
            return self::FAILURE;
        }
    }
}
