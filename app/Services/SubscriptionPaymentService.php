<?php
namespace App\Services;
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;
class SubscriptionPaymentService {
 private function api(): Api { abort_unless(app(RazorpayService::class)->enabled(),503); return new Api(config('razorpay.key'),config('razorpay.secret')); }
 public function start(Shop $shop,int $id): object {
  if(DB::transactionLevel()!==0)throw new \LogicException('Gateway creation requires an outermost transaction.');
  $sub=DB::transaction(function()use($shop,$id){
   $s=Shop::whereKey($shop->id)->lockForUpdate()->firstOrFail();
   abort_unless($s->isVerified() && $s->isThirdParty(),403);
   $sub=DB::table('shop_subscriptions')->where('shop_id',$s->id)->where('id',$id)->lockForUpdate()->first();
   abort_unless($sub && $sub->status==='pending',409);
   if(!$sub->gateway_order_id){
    abort_unless(app(PaymentPreferences::class)->allows('razorpay'),503);
    abort_unless(DB::table('subscription_plans')->where('id',$sub->subscription_plan_id)->where('active',true)->exists(),409);
    abort_if($sub->gateway_creation_started_at,409,'Gateway order creation requires reconciliation before retry.');
    DB::table('shop_subscriptions')->where('id',$id)->update(['gateway_creation_started_at'=>now(),'updated_at'=>now()]);
   }
   return $sub;
  });
  if($sub->gateway_order_id)return $sub;
  $remote=$this->api()->order->create(['amount'=>(int)$sub->amount_paise,'currency'=>'INR','receipt'=>'subscription-'.$id,'partial_payment'=>false]);
  abort_unless(is_string($remote['id']) && str_starts_with($remote['id'],'order_') && $remote['receipt']==='subscription-'.$id && $remote['currency']==='INR' && (int)$remote['amount']===(int)$sub->amount_paise,409,'Gateway order mismatch.');
  abort_unless(DB::table('shop_subscriptions')->where('id',$id)->where('status','pending')->whereNull('gateway_order_id')->whereNotNull('gateway_creation_started_at')->update(['gateway_order_id'=>$remote['id'],'updated_at'=>now()])===1,409);
  return DB::table('shop_subscriptions')->find($id);
 }
 public function capture(object $sub,string $payment): void {
  $remote=$this->api()->payment->fetch($payment);
  abort_unless($remote['id']===$payment && $remote['order_id']===$sub->gateway_order_id && $remote['currency']==='INR' && (int)$remote['amount']===(int)$sub->amount_paise && $remote['status']==='captured' && (int)($remote['amount_refunded']??0)===0,409);
  DB::transaction(function()use($sub,$payment){
   $shop=Shop::whereKey($sub->shop_id)->lockForUpdate()->firstOrFail();
   $row=DB::table('shop_subscriptions')->where('id',$sub->id)->lockForUpdate()->first();
   if($row->payment_reference===$payment)return;
   abort_unless($row->status==='pending' && $row->gateway_order_id===$sub->gateway_order_id,409);
   // A suspended or converted shop needs manual review, not automatic benefits.
   abort_unless($shop->isVerified() && $shop->isThirdParty(),409);
   $end=DB::table('shop_subscriptions')->where('shop_id',$shop->id)->where('status','active')->where('ends_at','>',now())->max('ends_at');
   $start=$end?\Illuminate\Support\Carbon::parse($end):now();
   $until=$row->cycle==='yearly'?$start->copy()->addYearNoOverflow():$start->copy()->addMonthNoOverflow();
   DB::table('shop_subscriptions')->where('id',$row->id)->update(['status'=>'active','payment_reference'=>$payment,'starts_at'=>$start,'ends_at'=>$until,'updated_at'=>now()]);
   app(BusinessAlerts::class)->owner((int)$shop->id,'Subscription payment confirmed','Verified payment received for '.$row->plan_name.'. Paid period: '.$start->toDateTimeString().' to '.$until->toDateTimeString().'.','subscription-paid:'.$payment,['subscription_receipt_id'=>$row->id]);
  });
 }
}
