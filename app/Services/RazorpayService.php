<?php
namespace App\Services;
use App\Models\Order;
use App\Models\OrderPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Razorpay\Api\Api;
class RazorpayService {
 public function enabled():bool {return PhaseOneGatewayPolicy::permits(app()->environment(), (bool)config('release.hosted_demo'), (string)config('razorpay.key')) && (bool)config('razorpay.enabled') && filled(config('razorpay.key')) && filled(config('razorpay.secret')) && filled(config('razorpay.webhook_secret'));}
 private function api():Api {abort_unless($this->enabled(),503);return new Api(config('razorpay.key'),config('razorpay.secret'));}
 private function paise($amount):int {return (int)round((float)$amount*100);}
 public function start(Order $order):OrderPayment {
  abort_unless($this->enabled(),503);
  // The marker must commit before the remote request. Never retry creation automatically.
  if (DB::transactionLevel() !== 0) throw new \LogicException('Gateway creation requires an outermost transaction.');
  [$p,$create]=DB::transaction(function()use($order){
   $o=Order::lockForUpdate()->findOrFail($order->id);
   abort_unless($o->status==='pending' && $o->payment_status==='pending',409);
   $p=$o->payments()->where('payment_method','razorpay')->lockForUpdate()->sole();
   abort_unless($p->status==='pending' && !$p->transaction_id && $p->currency==='INR' && $this->paise($p->amount)>0 && $this->paise($p->amount)===$this->paise($o->grand_total) && $this->paise($o->paid_amount)===0 && $this->paise($o->refunded_amount)===0,409);
   if($p->gateway_reference) return [$p,false];
   abort_if($p->gatewayCreationUncertain(),409,'Payment initialization requires support review.');
   $p->update(['gateway_response'=>array_merge($p->gateway_response??[],['order_creation_uncertain'=>true])]);
   return [$p,true];
  },3);
  if(!$create) return $p;
  $remote=$this->api()->order->create(['amount'=>$this->paise($p->amount),'currency'=>'INR','receipt'=>'local-payment-'.$p->id,'partial_payment'=>false]);
  return $this->attachRemoteOrder($p, $remote);
 }
 public function recoverReference(OrderPayment $payment,string $remoteId):OrderPayment {
  $remote=$this->api()->order->fetch($remoteId);
  abort_unless((string)$remote['id']===$remoteId,409);
  return $this->attachRemoteOrder($payment,$remote);
 }
 private function attachRemoteOrder(OrderPayment $payment,$remote):OrderPayment {
  $id=(string)$remote['id'];
  abort_unless(str_starts_with($id,'order_') && $remote['receipt']==='local-payment-'.$payment->id && $remote['currency']==='INR' && (int)$remote['amount']===$this->paise($payment->amount),409,'Gateway order does not match local payment.');
  return DB::transaction(function()use($payment,$id){
   $o=Order::lockForUpdate()->findOrFail($payment->order_id);
   $p=OrderPayment::lockForUpdate()->findOrFail($payment->id);
   abort_unless($p->payment_method==='razorpay' && $p->currency==='INR' && $p->status==='pending' && $o->status==='pending' && $o->payment_status==='pending' && !$p->transaction_id && $this->paise($p->amount)===$this->paise($payment->amount) && $this->paise($p->amount)===$this->paise($o->grand_total) && $this->paise($o->paid_amount)===0 && $this->paise($o->refunded_amount)===0,409);
   abort_if($p->gateway_reference && $p->gateway_reference!==$id,409);
   abort_if(OrderPayment::where('gateway_reference',$id)->where('id','!=',$p->id)->exists(),409);
   $data=$p->gateway_response??[]; unset($data['order_creation_uncertain']);
   $p->update(['gateway_reference'=>$id,'gateway_name'=>'razorpay','gateway_response'=>$data]);
   return $p;
  },3);
 }
 public function verifyBrowser(Order $order,string $gatewayOrder,string $payment,string $signature):void {
  $p=$order->payments()->where('payment_method','razorpay')->where('gateway_reference',$gatewayOrder)->firstOrFail();
  abort_unless(hash_equals(hash_hmac('sha256',$p->gateway_reference.'|'.$payment,config('razorpay.secret')),$signature),403);
  $this->reconcile($p,$payment);
 }
 public function reconcile(OrderPayment $payment,string $remoteId):void {
  $remote=$this->api()->payment->fetch($remoteId);
  abort_unless($remote['status']==='captured' && $remote['order_id']===$payment->gateway_reference && $remote['currency']==='INR' && (int)$remote['amount']===$this->paise($payment->amount) && $remote['id']===$remoteId,409,'Payment not captured or amount mismatch.');
  DB::transaction(function()use($payment,$remoteId){
   $o=Order::lockForUpdate()->findOrFail($payment->order_id);
   $p=OrderPayment::lockForUpdate()->findOrFail($payment->id);
   abort_unless($p->gateway_reference === $payment->gateway_reference && $p->order_id === $payment->order_id && $this->paise($p->amount) === $this->paise($payment->amount),409);
   if(in_array($p->status,['completed','partially_refunded','refunded'],true) && $p->transaction_id===$remoteId)return;
   if($o->status!=='pending' || $o->payment_status!=='pending' || $p->status!=='pending' || $p->transaction_id || $this->paise($o->paid_amount)!==0 || $this->paise($o->refunded_amount)!==0){
    \Illuminate\Support\Facades\Log::warning('Captured Razorpay payment requires manual review',['order_id'=>$o->id,'payment_id'=>$p->id,'remote_payment_id'=>$remoteId,'order_status'=>$o->status,'payment_status'=>$p->status]);
    abort(409,'Captured payment requires manual review.');
   }
   abort_unless($o->status==='pending' && $o->payment_status==='pending' && $p->status==='pending' && $p->payment_method==='razorpay' && $this->paise($o->grand_total)===$this->paise($p->amount),409);
   $p->update(['status'=>'completed','transaction_id'=>$remoteId,'paid_at'=>now(),'failure_reason'=>null]);
   $o->update(['payment_status'=>'paid','paid_amount'=>$p->amount]);
   $o->statusHistory()->create(['field'=>'payment_status','from'=>'pending','to'=>'paid','changed_by_type'=>'system']);
   app(OrderWorkflow::class)->advance($o,'confirmed','system',null);
  });
 }
}
