<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\{RazorpayService,SubscriptionReconciliation};
use Razorpay\Api\Api;
class RecoverSubscriptionOrder extends Command {
 protected $signature='payments:recover-subscription-order {id} {gateway}';
 protected $description='Attach an existing verified gateway order to an unresolved prepaid subscription';
 public function handle(SubscriptionReconciliation $reconciliation):int {
  $id=filter_var($this->argument('id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$gateway=(string)$this->argument('gateway');
  if(!$id||!preg_match('/^order_[A-Za-z0-9]+$/D',$gateway)||!app(RazorpayService::class)->enabled())return self::FAILURE;
  $row=DB::table('shop_subscriptions')->find($id);
  if(!$row||$row->status!=='pending'||!$row->gateway_creation_started_at||$row->gateway_order_id)return self::FAILURE;
  try {
   $order=(new Api(config('razorpay.key'),config('razorpay.secret')))->order->fetch($gateway);
   if($order['id']!==$gateway||$order['receipt']!=='subscription-'.$id||$order['currency']!=='INR'||(int)$order['amount']!==(int)$row->amount_paise)throw new \RuntimeException('Order mismatch');
   if(!$this->confirm('Confirm this existing order belongs to this installation and subscription?'))return self::FAILURE;
   if(DB::table('shop_subscriptions')->where('id',$id)->where('status','pending')->whereNull('gateway_order_id')->whereNotNull('gateway_creation_started_at')->update(['gateway_order_id'=>$gateway,'updated_at'=>now()])!==1)throw new \RuntimeException('Concurrent change');
   $this->info($reconciliation->reconcile(DB::table('shop_subscriptions')->find($id)));return self::SUCCESS;
  }catch(\Throwable $e){$this->error('Review existing gateway order and local intent. No new order created.');return self::FAILURE;}
 }
}
