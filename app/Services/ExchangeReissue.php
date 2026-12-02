<?php
namespace App\Services;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
class ExchangeReissue {
 public function run(Order $original, object $e, string $actor, int $actorId, string $method): int {
  abort_unless(DB::transactionLevel()>0 && $e->status==='inspected' && $e->replacement_order_id && (int)$e->difference_paise>0,409);
  $old=Order::lockForUpdate()->findOrFail($e->replacement_order_id);
  $payments=$old->payments()->lockForUpdate()->get();
  $payment=$payments->first();
  $reason='Unstarted exchange payment expired; support resolution required';
  abort_unless($old->source==='exchange' && (int)$old->shop_id===(int)$e->shop_id && $old->status==='cancelled' && $old->payment_status==='failed' && $old->fulfillment_status==='unfulfilled' && $old->cancellation_reason===$reason && !$old->shipments()->exists() && (float)$old->paid_amount===0.0 && (float)$old->refunded_amount===0.0 && (int)round($old->grand_total*100)===(int)$e->difference_paise,409,'Only safely expired replacements can be reissued.');
  abort_unless($payments->count()===1 && $payment->payment_method==='razorpay' && $payment->status==='cancelled' && $payment->failure_reason===$reason && !$payment->gatewayCreationUncertain() && !$payment->gateway_reference && !$payment->transaction_id && (int)round($payment->amount*100)===(int)$e->difference_paise && !DB::table('payment_refunds')->where('order_payment_id',$payment->id)->exists(),409);
  abort_unless(DB::table('exchange_status_history')->where('exchange_request_id',$e->id)->where('status','replacement_payment_expired')->exists(),409);
  DB::table('exchange_replacement_attempts')->insert(['exchange_request_id'=>$e->id,'order_id'=>$old->id,'created_at'=>now()]);
  DB::table('exchange_requests')->where('id',$e->id)->update(['replacement_order_id'=>null]);
  $e->replacement_order_id=null;
  $id=app(ExchangeReplacement::class)->create($original,$e,$actor,$actorId,$method);
  DB::table('exchange_status_history')->insert(['exchange_request_id'=>$e->id,'status'=>'replacement_reissued','actor_type'=>$actor,'actor_id'=>$actorId,'created_at'=>now(),'updated_at'=>now()]);
  app(ExchangeAlerts::class)->record($original,(int)$e->id,'replacement_reissued');
  return $id;
 }
}
