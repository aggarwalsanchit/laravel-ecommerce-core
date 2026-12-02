<?php
namespace App\Services;
use App\Models\{Order,OrderPayment};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Razorpay\Api\Api;
class RazorpayRefundService {
 private function api():Api {abort_unless(app(RazorpayService::class)->enabled(),503);return new Api(config('razorpay.key'),config('razorpay.secret'));}
 private function remote(OrderPayment $p) {
  abort_if($p->shared_gateway_payment_id,409,'Shared payment refunds are deferred. Contact finance support.');
  abort_unless($p->payment_method==='razorpay' && $p->transaction_id && $p->gateway_reference,409);
  $r=$this->api()->payment->fetch($p->transaction_id);
  abort_unless($r['id']===$p->transaction_id && $r['order_id']===$p->gateway_reference && $r['currency']==='INR' && (int)$r['amount']===(int)round((float)$p->amount*100),409);
  return $r;
 }
 public function request(OrderPayment $p,int $amount,string $reason,int $admin,string $key):void {
  $remote=$this->remote($p);
  $id=DB::transaction(function()use($p,$amount,$reason,$admin,$key,$remote){
   $o=Order::lockForUpdate()->findOrFail($p->order_id);$locked=OrderPayment::lockForUpdate()->findOrFail($p->id);
   abort_if($o->source==='exchange',409,'Exchange payment requires manual resolution.');
   abort_if(DB::table('exchange_requests')->where('order_id',$o->id)->whereNotIn('status',['rejected'])->exists(),409,'Resolve the exchange before initiating a refund.');
   abort_unless($locked->transaction_id===$p->transaction_id && in_array($locked->status,['completed','partially_refunded'],true) && $remote['status']==='captured',409);
   if(DB::table('payment_refunds')->where('request_key',$key)->exists())return null;
   abort_if(DB::table('payment_refunds')->where('order_payment_id',$p->id)->whereIn('status',['submitting','unknown','pending'])->exists(),409,'Resolve the outstanding refund first.');
   $used=max((int)$remote['amount_refunded'],(int)round((float)$o->refunded_amount*100));
   abort_unless($amount>0 && $amount<=(int)$remote['amount']-$used,422,'Refund exceeds remaining amount.');
   return DB::table('payment_refunds')->insertGetId(['order_payment_id'=>$p->id,'admin_id'=>$admin,'request_key'=>$key,'amount_paise'=>$amount,'status'=>'submitting','reason'=>$reason,'created_at'=>now(),'updated_at'=>now()]);
  });
  if(!$id)return;
  try {
   $r=$remote->refund(['amount'=>$amount,'receipt'=>$key,'notes'=>['local_refund'=>$key]]);
   $this->record($p,(string)$r['id']);
  } catch(\Throwable $e){DB::table('payment_refunds')->where('id',$id)->where('status','submitting')->update(['status'=>'unknown','updated_at'=>now()]);abort(502,'Refund outcome uncertain. Do not retry; reconcile the gateway record.');}
 }
 public function record(OrderPayment $p,string $refundId):void {
  abort_if($p->shared_gateway_payment_id,409,'Shared payment refund requires allocation review.');
  $r=$this->api()->refund->fetch($refundId);
  abort_unless($r['id']===$refundId && $r['payment_id']===$p->transaction_id && $r['currency']==='INR' && (int)$r['amount']>0 && (int)$r['amount']<=(int)round((float)$p->amount*100),409);
  $status=(string)$r['status'];abort_unless(in_array($status,['pending','processed','failed'],true),409);
  DB::transaction(function()use($p,$r,$refundId,$status){
   Order::lockForUpdate()->findOrFail($p->order_id);OrderPayment::lockForUpdate()->findOrFail($p->id);
   $q=DB::table('payment_refunds');$row=(clone $q)->where('gateway_refund_id',$refundId)->first();
   $key=$r['receipt']??null;
   if(!$row && is_string($key))$row=(clone $q)->where('order_payment_id',$p->id)->where('request_key',$key)->first();
   if($row){abort_unless((int)$row->order_payment_id===$p->id && (int)$row->amount_paise===(int)$r['amount'] && (!$row->gateway_refund_id || $row->gateway_refund_id===$refundId),409);if($row->status==='processed')return;$q->where('id',$row->id)->update(['gateway_refund_id'=>$refundId,'status'=>$status,'updated_at'=>now()]);}
   else $q->insert(['order_payment_id'=>$p->id,'request_key'=>(string)Str::uuid(),'gateway_refund_id'=>$refundId,'amount_paise'=>(int)$r['amount'],'status'=>$status,'created_at'=>now(),'updated_at'=>now()]);
  });
  if($status==='processed')app(RazorpayReconciliation::class)->sync($p);
 }
 public function sync(OrderPayment $p):void {
  $remote=$this->remote($p);$skip=0;
  do {$items=$remote->refunds(['count'=>100,'skip'=>$skip])['items'];foreach($items as $r)$this->record($p,(string)$r['id']);$skip+=count($items);}while(count($items)===100 && $skip<10000);
  app(RazorpayReconciliation::class)->sync($p);
 }
}
