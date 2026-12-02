<?php
namespace App\Console\Commands;
use App\Models\OrderPayment;
use App\Services\RazorpayReconciliation;
use Illuminate\Console\Command;
class ReconcileRazorpay extends Command
{
    protected $signature = 'payments:reconcile-razorpay {payment : Local order_payments ID}';
    protected $description = 'Fetch and reconcile one Razorpay payment against gateway records';
    public function handle(RazorpayReconciliation $service): int
    {
        $payment = OrderPayment::where('payment_method','razorpay')->findOrFail($this->argument('payment'));
        try { $service->sync($payment); }
        catch (\Throwable $e) { $this->error('Reconciliation failed; inspect gateway and local records securely.'); return self::FAILURE; }
        $this->info('Local payment status: '.$payment->fresh()->status);
        return self::SUCCESS;
    }
}
