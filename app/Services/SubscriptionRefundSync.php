<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use App\Models\Vendor\Shop;
use Razorpay\Api\Api;
class SubscriptionRefundSync {
 public function sync(object $sub): int {
  abort_unless(app(RazorpayService::class)->enabled() && $sub->payment_reference,409);
  $api=new Api(config('razorpay.key'),config('razorpay.secret'));
  $p=$api->payment->fetch($sub->payment_reference);
  abort_unless($p['id']===$sub->payment_reference && $p['currency']==='INR' && (int)$p['amount']===(int)$sub->amount_paise && in_array($p['status'],['captured','refunded'],true),409);
  if($sub->gateway_order_id){abort_unless($p['order_id']===$sub->gateway_order_id,409);}else{
   abort_unless($p['invoice_id'],409);$invoice=$api->invoice->fetch($p['invoice_id']);
   abort_unless($invoice['payment_id']===$sub->payment_reference && DB::table('recurring_mandates')->where('shop_id',$sub->shop_id)->where('gateway_id',$invoice['subscription_id'])->exists(),409);
  }
  $records=[];$skip=0;
  do {$items=$p->refunds(['count'=>100,'skip'=>$skip])['items'];foreach($items as $r){abort_unless($r['payment_id']===$sub->payment_reference && $r['currency']==='INR' && (int)$r['amount']>0 && in_array($r['status'],['pending','processed','failed'],true),409);$records[$r['id']]=['amount_paise'=>(int)$r['amount'],'status'=>$r['status']];}$skip+=count($items);abort_if($skip>10000,409);}while(count($items)===100);
  return DB::transaction(function()use($sub,$records){
   Shop::whereKey($sub->shop_id)->lockForUpdate()->firstOrFail();$row=DB::table('shop_subscriptions')->where('id',$sub->id)->lockForUpdate()->first();abort_unless($row && $row->payment_reference===$sub->payment_reference,409);
   foreach($records as $id=>$data){$q=DB::table('subscription_refund_records')->where('gateway_refund_id',$id);$old=$q->first();if($old){abort_unless((int)$old->shop_subscription_id===(int)$row->id && (int)$old->amount_paise===$data['amount_paise'],409);if($old->status!=='processed')$q->update(['status'=>$data['status'],'updated_at'=>now()]);}else DB::table('subscription_refund_records')->insert($data+['gateway_refund_id'=>$id,'shop_subscription_id'=>$row->id,'created_at'=>now(),'updated_at'=>now()]);}
   $total=(int)DB::table('subscription_refund_records')->where('shop_subscription_id',$row->id)->where('status','processed')->sum('amount_paise');abort_if($total>(int)$row->amount_paise,409);
   $changes=['refunded_paise'=>$total,'refund_checked_at'=>now(),'updated_at'=>now()];if($total===(int)$row->amount_paise && $total>0)$changes['status']='refunded';DB::table('shop_subscriptions')->where('id',$row->id)->update($changes);return $total;
  },3);
 }
}
