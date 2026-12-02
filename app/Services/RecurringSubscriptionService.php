<?php
namespace App\Services;
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Razorpay\Api\Api;
class RecurringSubscriptionService {
 public const TERMINAL=['cancelled','completed','expired'];
 public static function open(int $shopId){return DB::table('recurring_mandates')->where('shop_id',$shopId)->whereNotIn('status',self::TERMINAL);}
 private function api(): Api {abort_unless(app(RazorpayService::class)->enabled(),503);return new Api(config('razorpay.key'),config('razorpay.secret'));}
 public function start(Shop $shop,int $planId,string $cycle): object {
  abort_unless(app(PaymentPreferences::class)->allows('razorpay'),503);
  $api=$this->api();
  // Resume only a known, remotely verified authorization for the same plan.
  $existing=self::open((int)$shop->id)->latest('id')->first();
  if($existing){
   abort_unless($shop->isVerified() && $shop->isThirdParty(),403);
   abort_unless($existing->gateway_id && $existing->status==='created' && (int)$existing->subscription_plan_id===$planId && $existing->cycle===$cycle,409,'Existing mandate requires review.');
   $remote=$api->subscription->fetch($existing->gateway_id);
   abort_unless($remote['id']===$existing->gateway_id && $remote['status']==='created',409,'Authorization is no longer open. Synchronize mandate status.');
   $fresh=DB::table('recurring_mandates')->find($existing->id);
   abort_unless($fresh && $fresh->status==='created' && $fresh->gateway_id===$existing->gateway_id,409);
   return $fresh;
  }
  if(DB::transactionLevel()!==0)throw new \LogicException('Gateway creation requires an outermost transaction.');
  $row=DB::transaction(function()use($shop,$planId,$cycle){
   $s=Shop::whereKey($shop->id)->lockForUpdate()->firstOrFail();abort_unless($s->isVerified()&&$s->isThirdParty(),403);
   abort_if(self::open((int)$s->id)->exists(),409,'Existing mandate requires review.');
   abort_if(DB::table('shop_subscriptions')->where('shop_id',$s->id)->where(fn($q)=>$q->where('status','pending')->orWhere(fn($q)=>$q->where('status','active')->where('ends_at','>',now())))->exists(),409,'Resolve pending or active prepaid subscription first.');
   $p=DB::table('subscription_plans')->where('id',$planId)->where('active',true)->first();abort_unless($p,404);
   $id=DB::table('recurring_mandates')->insertGetId(['shop_id'=>$s->id,'subscription_plan_id'=>$p->id,'plan_name'=>$p->name,'cycle'=>$cycle,'amount_paise'=>$cycle==='monthly'?$p->monthly_paise:$p->yearly_paise,'priority'=>$p->priority,'status'=>'creating','created_at'=>now(),'updated_at'=>now()]);return DB::table('recurring_mandates')->find($id);
  });
  // Persist intent before remote calls; uncertain responses must not be retried blindly.
  $plan=$api->plan->create(['period'=>$cycle,'interval'=>1,'item'=>['name'=>$row->plan_name,'amount'=>(int)$row->amount_paise,'currency'=>'INR']]);
  $remote=$api->subscription->create(['plan_id'=>$plan['id'],'total_count'=>$cycle==='monthly'?12:5,'quantity'=>1,'customer_notify'=>1,'notes'=>['local_mandate_id'=>(string)$row->id]]);
  DB::table('recurring_mandates')->where('id',$row->id)->update(['gateway_id'=>$remote['id'],'status'=>'created','updated_at'=>now()]);return DB::table('recurring_mandates')->find($row->id);
 }
 public function cancel(Shop $shop): void {
  $row=self::open((int)$shop->id)->latest('id')->first();abort_unless($row&&$row->gateway_id,409);
  abort_if(in_array($row->status,['cancel_requested','cancel_submitting'],true),409,'Cancellation already requested; synchronize or review it.');
  // Persist cancellation intent before remote call. An uncertain response is not retried blindly.
  abort_unless(DB::table('recurring_mandates')->where('id',$row->id)->where('status',$row->status)->update(['status'=>'cancel_submitting','updated_at'=>now()])===1,409);
  $remote=$this->api()->subscription->fetch($row->gateway_id)->cancel(['cancel_at_cycle_end'=>1]);
  DB::table('recurring_mandates')->where('id',$row->id)->where('status','cancel_submitting')->update(['status'=>'cancel_requested','updated_at'=>now()]);
  app(BusinessAlerts::class)->owner((int)$shop->id,'Subscription cancellation requested','Future renewal cancellation was requested. Verified paid benefits remain until expiry.','mandate-cancel:'.$row->id);
 }
 public function syncStatus(object $row): string {
  abort_unless(is_string($row->gateway_id) && $row->gateway_id !== '',409);
  $remote=$this->api()->subscription->fetch($row->gateway_id);
  $status=(string)$remote['status'];
  abort_unless($remote['id']===$row->gateway_id && in_array($status,['created','authenticated','active','pending','halted','cancelled','completed','expired','paused'],true),409);
  // Optimistic compare-and-swap: do not overwrite a concurrent cancellation request.
  $next=in_array($row->status,['cancel_requested','cancel_submitting'],true) && !in_array($status,['cancelled','completed','expired'],true) ? $row->status : $status;
  if(in_array($row->status,self::TERMINAL,true) && !in_array($status,self::TERMINAL,true))return $row->status;
  if($next!==$row->status) DB::transaction(function()use($row,$next){
   $changed=DB::table('recurring_mandates')->where('id',$row->id)->where('gateway_id',$row->gateway_id)->where('status',$row->status)->where('updated_at',$row->updated_at)->update(['status'=>$next,'updated_at'=>now()]);
   if($changed){$title=match($next){'pending','halted'=>'Subscription renewal needs attention','cancelled','completed','expired'=>'Subscription mandate ended','active'=>'Subscription mandate active',default=>'Subscription mandate updated'};
    app(BusinessAlerts::class)->owner((int)$row->shop_id,$title,'Recurring authorization status: '.$next.'. Only verified paid periods grant subscription benefits.');}
  });
  return $status;
 }
 public function event(array $data): void {
  $sub=$data['payload']['subscription']['entity']??[];$id=$sub['id']??null;if(!is_string($id))return;
  $row=DB::table('recurring_mandates')->where('gateway_id',$id)->first();if(!$row)return;
  $event=$data['event'];
  if($event!=='subscription.charged'){ $this->syncStatus($row); return; } // Only captured charges grant entitlement.
  $payment=$data['payload']['payment']['entity']['id']??null;abort_unless(is_string($payment),400);
  $api=$this->api();$p=$api->payment->fetch($payment);
  abort_unless($p['status']==='captured'&&$p['currency']==='INR'&&(int)$p['amount']===(int)$row->amount_paise&&(int)($p['amount_refunded']??0)===0&&$p['invoice_id'],409);
  $invoice=$api->invoice->fetch($p['invoice_id']);abort_unless($invoice['subscription_id']===$id&&$invoice['payment_id']===$payment,409);
  $start=(int)($sub['current_start']??0);$end=(int)($sub['current_end']??0);abort_unless($start>0&&$end>$start&&$end-$start<=370*86400,409);
  DB::transaction(function()use($row,$payment,$start,$end){
   $shop=Shop::whereKey($row->shop_id)->lockForUpdate()->firstOrFail();
   if(DB::table('shop_subscriptions')->where('payment_reference',$payment)->exists())return;
   abort_unless($shop->isVerified()&&$shop->isThirdParty(),409);
   abort_if(DB::table('shop_subscriptions')->where('shop_id',$shop->id)->where('status','active')->whereNotNull('payment_reference')->where('starts_at','<',Carbon::createFromTimestamp($end))->where('ends_at','>',Carbon::createFromTimestamp($start))->exists(),409,'Overlapping paid periods require review.');
   $subscriptionId=DB::table('shop_subscriptions')->insertGetId(['shop_id'=>$row->shop_id,'subscription_plan_id'=>$row->subscription_plan_id,'plan_name'=>$row->plan_name,'cycle'=>$row->cycle,'amount_paise'=>$row->amount_paise,'priority'=>$row->priority,'status'=>'active','payment_reference'=>$payment,'starts_at'=>Carbon::createFromTimestamp($start),'ends_at'=>Carbon::createFromTimestamp($end),'created_at'=>now(),'updated_at'=>now()]);
   app(BusinessAlerts::class)->owner((int)$row->shop_id,'Subscription renewal paid','Verified recurring payment received for '.$row->plan_name.'. Paid period ends '.Carbon::createFromTimestamp($end)->toDateTimeString().'.','subscription-paid:'.$payment,['subscription_receipt_id'=>$subscriptionId]);
  });
 }
}
