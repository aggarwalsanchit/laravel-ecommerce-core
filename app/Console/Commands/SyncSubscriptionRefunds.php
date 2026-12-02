<?php
namespace App\Console\Commands;
use App\Services\SubscriptionRefundSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class SyncSubscriptionRefunds extends Command {
 protected $signature='payments:sync-subscription-refunds {id?}';
 protected $description='Synchronize verified subscription refunds and revoke fully refunded entitlements';
 public function handle(SubscriptionRefundSync $service): int {
  $failed=false;$q=DB::table('shop_subscriptions')->whereNotNull('payment_reference');
  if($this->argument('id')!==null)$q->where('id',$this->argument('id'));else $q->where('ends_at','>',now())->where('status','active');
  $q->chunkById(50,function($rows)use($service,&$failed){foreach($rows as $row){try{$total=$service->sync($row);$this->line("Subscription {$row->id}: processed refund {$total} paise");}catch(\Throwable $e){$failed=true;$this->error("Subscription {$row->id}: refund sync failed; investigate gateway records.");}}});return $failed?self::FAILURE:self::SUCCESS;
 }
}
