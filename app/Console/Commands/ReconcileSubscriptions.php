<?php
namespace App\Console\Commands;

use App\Services\SubscriptionReconciliation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcileSubscriptions extends Command
{
    protected $signature = 'payments:reconcile-subscriptions {id?}';
    protected $description = 'Recover captured prepaid subscription payments and flag refunds for review';

    public function handle(SubscriptionReconciliation $service): int
    {
        $failed = false;
        $query = DB::table('shop_subscriptions')->whereNotNull('gateway_order_id');
        if ($this->argument('id') !== null) {
            $query->where('id', $this->argument('id'));
        } else {
            $query->where(function ($q) {
                $q->where('status', 'pending')->orWhere(function ($q) {
                    $q->where('status', 'active')->where('ends_at', '>', now());
                });
            });
        }
        $query->chunkById(50, function ($rows) use ($service, &$failed) {
            foreach ($rows as $row) {
                try {
                    $result = $service->reconcile($row);
                    $this->line("Subscription {$row->id}: {$result}");
                    if ($result === 'review-refund') {
                        $failed = true;
                        \Illuminate\Support\Facades\Log::warning('Subscription refund requires entitlement review', ['subscription_id' => $row->id]);
                    }
                } catch (\Throwable $e) {
                    $failed = true;
                    $this->error("Subscription {$row->id}: reconciliation failed; review gateway and local records.");
                }
            }
        });
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
