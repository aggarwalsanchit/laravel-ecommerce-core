<?php
namespace App\Console\Commands;

use App\Models\OrderPayment;
use App\Services\{ExpireUnstartedPayment,RazorpayReconciliation,RazorpayRefundService,RazorpayService};
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\{Cache,DB,Log};

class MaintainRazorpay extends Command
{
    protected $signature = 'payments:maintain-razorpay {--expire : Enable cancellation of unstarted payments} {--limit=20 : Maximum rows per category (1-200)} {--inspect : Read-only count of eligible rows; no gateway requests or mutations}';
    protected $description = 'Reconcile bounded rotating batches of online payments and optionally expire unstarted checkouts';

    public function handle(RazorpayReconciliation $reconcile, RazorpayRefundService $refunds, ExpireUnstartedPayment $expiry): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>200]]);
        if ($limit === false) { $this->error('Limit must be between 1 and 200.'); return self::FAILURE; }
        if ($this->option('inspect')) {
            $base = OrderPayment::where('payment_method','razorpay')->whereNull('shared_gateway_payment_id');
            $this->line('Gateway enabled: '.(app(RazorpayService::class)->enabled()?'yes':'no'));
            $this->line('Pending with gateway reference: '.(clone $base)->whereNotNull('gateway_reference')->where('status','pending')->count());
            $this->line('Pending without gateway reference: '.(clone $base)->whereNull('gateway_reference')->where('status','pending')->count());
            return self::SUCCESS;
        }
        $lock = Cache::lock('marketplace:razorpay-maintenance:v2:lock', 7200);
        if (!$lock->get()) { $this->warn('Payment maintenance already running.'); return self::SUCCESS; }
        $checked=0; $expired=0; $errors=0;
        try {
            $base = OrderPayment::where('payment_method','razorpay')->whereNull('shared_gateway_payment_id');
            if (app(RazorpayService::class)->enabled()) {
                $sync = function (OrderPayment $payment) use ($reconcile,$refunds,&$checked) {
                    $reconcile->sync($payment);
                    $payment->refresh();
                    if ($payment->transaction_id) $refunds->sync($payment);
                    $checked++;
                };
                $this->batch((clone $base)->whereNotNull('gateway_reference')->where('status','pending'), 'pending', $limit, $sync, $errors);
                $this->batch((clone $base)->whereNotNull('gateway_reference')->whereIn('status',['completed','partially_refunded','refunded'])->where(function ($q) {
                    $q->where('updated_at','>=',now()->subDays(30))->orWhereIn('id',DB::table('payment_refunds')->whereIn('status',['submitting','unknown','pending'])->select('order_payment_id'));
                }), 'settled', $limit, $sync, $errors);
            } else { $this->warn('Gateway disabled; remote reconciliation skipped.'); }
            if ($this->option('expire')) {
                $this->batch((clone $base)->where('status','pending')->whereNull('gateway_reference')->whereNull('transaction_id')->where('created_at','<=',now()->subHours(24)), 'unstarted', $limit, function (OrderPayment $payment) use ($expiry,&$expired) {
                    if ($expiry->expire($payment->id)) $expired++;
                }, $errors);
            }
        } finally { $lock->release(); }
        $this->info("Reconciled: $checked; expired: $expired; errors: $errors");
        return $errors ? self::FAILURE : self::SUCCESS;
    }

    private function batch(Builder $query, string $category, int $limit, callable $operation, int &$errors): void
    {
        $key = 'marketplace:razorpay-maintenance:v2:cursor:'.$category;
        $cursor = max(0,(int)Cache::get($key,0));
        $rows = (clone $query)->where('id','>',$cursor)->orderBy('id')->limit($limit)->get();
        if ($rows->isEmpty() && $cursor > 0) {
            Cache::forever($key,0);
            $rows = (clone $query)->orderBy('id')->limit($limit)->get();
        }
        // A soft budget stops starting more records, not a timeout on a gateway request already in progress.
        $deadline = microtime(true) + 30;
        $attempted = 0;
        foreach ($rows as $payment) {
            if ($attempted > 0 && microtime(true) >= $deadline) break;
            try { $operation($payment); }
            catch (\Throwable $e) {
                $errors++;
                $status = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $e->getStatusCode() : null;
                $context = ['payment_id'=>$payment->id,'category'=>$category,'exception_type'=>get_class($e),'http_status'=>$status,'exception_code'=>$e->getCode()];
                Log::warning('Razorpay maintenance payment requires review', $context);
                $this->warn('Payment '.$payment->id.' requires review ('.$category.', '.class_basename($e).($status ? ', HTTP '.$status : '').').');
            }
            // Move past failures too; they will be revisited on the next rotation.
            Cache::forever($key,(int)$payment->id);
            $attempted++;
        }
        if ($attempted === $rows->count() && $rows->count() < $limit) Cache::forever($key,0);
        $this->line($category.': '.$attempted.' row(s) attempted.');
    }
}
