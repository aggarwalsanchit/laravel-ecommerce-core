<?php
namespace App\Console\Commands;
use App\Models\OrderPayment;
use App\Services\{RazorpayReconciliation,RazorpayService};
use Illuminate\Console\Command;

class ReviewAbandonedPayments extends Command
{
    protected $signature = 'payments:review-abandoned {--hours=24} {--sync : Reconcile captured payments before reporting}';
    protected $description = 'Report aged pending Razorpay payments without cancelling gateway-started orders';
    public function handle(RazorpayReconciliation $service, RazorpayService $gateway): int
    {
        $hours = filter_var($this->option('hours'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>8760]]);
        if ($hours === false) { $this->error('Hours must be 1–8760.'); return self::FAILURE; }
        if ($this->option('sync') && !$gateway->enabled()) { $this->error('Gateway disabled.'); return self::FAILURE; }
        $pending=0; $recovered=0; $errors=0;
        OrderPayment::where('payment_method','razorpay')->where('status','pending')->where('created_at','<=',now()->subHours($hours))->chunkById(50,function($rows) use($service,&$pending,&$recovered,&$errors){
            foreach($rows as $p){
                if($this->option('sync') && $p->gateway_reference){
                    try { $service->sync($p); $p->refresh(); }
                    catch(\Throwable $e){ $errors++; $this->warn('Reconciliation requires review: payment '.$p->id); continue; }
                    if($p->status!=='pending'){ $recovered++; continue; }
                }
                $pending++;
                $this->line('Payment '.$p->id.' | Order '.$p->order_id.' | '.($p->gatewayCreationUncertain() ? 'Gateway creation uncertain: do not cancel or retry' : ($p->gateway_reference || $p->transaction_id ? 'Gateway reference present: manual review' : 'No gateway reference: existing expiry checks apply')));
            }
        });
        $this->info("Pending: $pending; reconciled: $recovered; errors: $errors");
        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
