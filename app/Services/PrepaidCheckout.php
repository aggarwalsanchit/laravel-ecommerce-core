<?php
namespace App\Services;
use App\Models\User;
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\{DB,Crypt};
use Razorpay\Api\Api;
class PrepaidCheckout {
 private function api():Api {abort_unless(app(RazorpayService::class)->enabled(),503);return new Api(config('razorpay.key'),config('razorpay.secret'));}
 public function start(?User $user,int|array $address,array $cart,string $token,?string $coupon,?string $secret):object {
  $s=app(CheckoutService::class);abort_unless(app(PaymentPreferences::class)->allows('razorpay'),422);
  abort_unless(str_starts_with((string)config('razorpay.key'),'rzp_test_'),503,'New prepaid checkout is test-only until live settlement and refund release checks pass.');
  $old=DB::table('checkout_payment_attempts')->where('id',$token)->first();if($old){abort_unless((int)$old->user_id===(int)$user?->id && $old->gateway_order_id && !$old->expired_at,409,'Existing payment needs review.');$previous=$this->payload($old);abort_unless($this->sameCart($previous['cart'],$cart),409);if(!$user)abort_unless(hash_equals((string)$previous['secret'],(string)$secret),403);return $old;}
  if(!$cart || count($cart)>100)$s->fail('Cart is empty or too large.');
  $amount=DB::transaction(function()use($s,$user,$address,$cart,$token,$coupon,$secret){
   if($user){$user=User::lockForUpdate()->findOrFail($user->id);abort_unless($user->is_active,403);$address=CheckoutAddresses::selection($user,$address);}
   // Each stock row stays locked until its hold and the attempt are committed.
   $groups=[];$orderedCart=$cart;ksort($orderedCart);foreach($orderedCart as $item){$line=$s->line($item,true);app(CheckoutReservations::class)->hold($token,$line);$groups[$line['product']->shop_id][]=$line;}
   ksort($groups);if(count($groups)>1 && !PaymentPreferences::multiShopTestEnabled())$s->fail('Combined online payments are available only in test mode.');
   if($coupon && count($groups)>1)$s->fail('Coupons currently require a single-shop cart.');
   $allocations=[];$amount=0;
   foreach($groups as $id=>$lines){$shop=Shop::lockForUpdate()->findOrFail($id);if(!$shop->accepts_razorpay||$shop->account_status!=='verified'||!$shop->owner()->where('is_active',true)->exists())$s->fail('Shop unavailable or does not accept online payment.');
    app(CheckoutDeliveryPolicy::class)->assertAllowed(CheckoutAddresses::hydrate($address),$shop);
    $total=array_sum(array_map(fn($l)=>$l['paise']*$l['qty'],$lines));
    $quote=$user?($coupon?app(CheckoutCouponService::class)->quote($coupon,$user->id,$lines,true):app(CheckoutCouponService::class)->bestAutomatic($user->id,$lines,true)):null;
    $shipping=BasicShipping::fee($shop,$total);$payable=$total-($quote['amount']??0)+$shipping;
    if($payable<100||$payable>999999999999)$s->fail('Invalid online payment amount per shop.');
    $allocations[$id]=['amount'=>$payable,'fingerprint'=>$s->paymentFingerprint($id,$lines,$quote,$shipping)];$amount+=$payable;
   }
   if($amount>999999999999)$s->fail('Payment exceeds limit.');
   $payload=Crypt::encryptString(json_encode(['address'=>$address,'cart'=>$cart,'coupon'=>$coupon,'secret'=>$secret,'allocations'=>$allocations,'journey'=>ProductEngagement::journey()],JSON_THROW_ON_ERROR));
   DB::table('checkout_payment_attempts')->insert(['id'=>$token,'user_id'=>$user?->id,'payload'=>$payload,'amount_paise'=>$amount,'status'=>'initializing','expires_at'=>now()->addMinutes(20),'created_at'=>now(),'updated_at'=>now()]);return $amount;
  },3);
  // Do not create a second remote order if the first request has an uncertain outcome.
  try {$remote=$this->api()->order->create(['amount'=>$amount,'currency'=>'INR','receipt'=>$token,'partial_payment'=>false]);}catch(\Throwable $e){report($e);return DB::table('checkout_payment_attempts')->where('id',$token)->first();}
  abort_unless($remote['receipt']===$token && $remote['currency']==='INR' && (int)$remote['amount']===$amount && str_starts_with((string)$remote['id'],'order_'),409);
  DB::table('checkout_payment_attempts')->where('id',$token)->where('status','initializing')->update(['gateway_order_id'=>$remote['id'],'status'=>'pending','updated_at'=>now()]);
  return DB::table('checkout_payment_attempts')->where('id',$token)->first();
 }
 private function sameCart(array $a,array $b):bool {ksort($a);ksort($b);return $a===$b;}
 public function payload(object $a):array {return json_decode(Crypt::decryptString($a->payload),true,512,JSON_THROW_ON_ERROR);}
 public function recheck(object $a):void {
  if($a->status==='completed'){
   // Shared payments are not reconciled as individual full gateway payments. Read only and flag for review.
   if($a->gateway_payment_id && DB::table('order_payments')->where('checkout_attempt_id',$a->id)->whereNotNull('shared_gateway_payment_id')->exists()){
    $remote=$this->api()->payment->fetch($a->gateway_payment_id);
    if($remote['id']!==$a->gateway_payment_id || $remote['order_id']!==$a->gateway_order_id || $remote['currency']!=='INR' || (int)$remote['amount']!==(int)$a->amount_paise || $remote['status']!=='captured' || (int)($remote['amount_refunded']??0)>0)DB::table('checkout_payment_attempts')->where('id',$a->id)->update(['financial_review'=>true,'updated_at'=>now()]);
   }
   return;
  }
  if(!$a->gateway_order_id){if($a->status==='initializing' && $a->expires_at && now()->gte(\Illuminate\Support\Carbon::parse($a->expires_at)))$this->expire($a->id);return;}
  if($a->gateway_payment_id){$this->capture($a,$a->gateway_payment_id);return;}
  $order=$this->api()->order->fetch($a->gateway_order_id);abort_unless($order['id']===$a->gateway_order_id && $order['currency']==='INR' && (int)$order['amount']===(int)$a->amount_paise,409);$payments=$order->payments();
  foreach($payments['items']??[] as $payment){if($payment['status']==='captured'){$this->capture($a,(string)$payment['id']);return;}}
  foreach($payments['items']??[] as $payment){if(in_array($payment['status'],['authorized','refunded'],true)){DB::table('checkout_payment_attempts')->where('id',$a->id)->whereIn('status',['pending','review'])->update(['status'=>'review','updated_at'=>now()]);return;}}
  foreach($payments['items']??[] as $payment)if($payment['status']==='failed'){$this->notifyFailure($a);break;}
  if($a->expires_at && now()->gte(\Illuminate\Support\Carbon::parse($a->expires_at)))$this->expire($a->id);
 }
 private function expire(string $id):void {
  DB::transaction(function()use($id){$a=DB::table('checkout_payment_attempts')->where('id',$id)->lockForUpdate()->first();
   if(!$a || !in_array($a->status,['pending','initializing'],true) || $a->gateway_payment_id || $a->expired_at)return;
   app(CheckoutReservations::class)->release($id);DB::table('checkout_payment_attempts')->where('id',$id)->update(['status'=>'expired','expired_at'=>now(),'updated_at'=>now()]);
  },3);
 }
 private function notifyFailure(object $a):void {
  if($a->failure_email_sent_at || $a->status==='completed')return;
  $lock=\Illuminate\Support\Facades\Cache::lock('prepaid-failure-mail:'.$a->id,60);if(!$lock->get())return;
  try {$current=DB::table('checkout_payment_attempts')->where('id',$a->id)->first();if(!$current || $current->failure_email_sent_at || $current->status==='completed')return;
   $user=$a->user_id?User::find($a->user_id):null;$email=$a->user_id?($user?->email_verified_at?$user->email:null):($this->payload($a)['address']['verified_email']??null);if(!$email)return;
   TransactionalMail::send($email,'checkout_payment_failed','Checkout payment attempt unsuccessful','A payment attempt did not complete. Check your account or checkout status before trying again. Reference: '.$a->id);
   DB::table('checkout_payment_attempts')->where('id',$a->id)->update(['failure_email_sent_at'=>now()]);
  }catch(\Throwable $e){report($e);}finally{$lock->release();}
 }
 public function capture(object $attempt,string $paymentId):void {
  $remote=$this->api()->payment->fetch($paymentId);
  abort_unless($remote['id']===$paymentId && $remote['order_id']===$attempt->gateway_order_id && $remote['status']==='captured' && (int)($remote['amount_refunded']??0)===0 && $remote['currency']==='INR' && (int)$remote['amount']===(int)$attempt->amount_paise,409,'Payment not captured or amount mismatch.');
  DB::transaction(function()use($attempt,$paymentId,$remote){$a=DB::table('checkout_payment_attempts')->where('id',$attempt->id)->lockForUpdate()->first();abort_unless($a->gateway_order_id===$attempt->gateway_order_id && (!$a->gateway_payment_id||$a->gateway_payment_id===$paymentId),409);if($a->status==='completed')return;DB::table('checkout_payment_attempts')->where('id',$a->id)->update(['gateway_payment_id'=>$paymentId,'instrument'=>in_array($remote['method']??null,['card','upi','netbanking','wallet','emi','paylater'],true)?$remote['method']:null,'status'=>'captured','financial_review'=>(bool)$a->financial_review || (bool)$a->expired_at,'updated_at'=>now()]);});
  try {DB::transaction(function()use($attempt,$paymentId){
   $a=DB::table('checkout_payment_attempts')->where('id',$attempt->id)->lockForUpdate()->first();if($a->status==='completed')return;
   if($a->financial_review || $a->expired_at)throw new \RuntimeException('Payment captured after expiry; manual financial review required.');
   $p=$this->payload($a);$user=$a->user_id?User::findOrFail($a->user_id):null;$address=$p['address'];
   if(!$user){foreach(['state','country'] as $key)$address[$key]=(object)$address[$key];if(isset($address['billing']))foreach(['state','country'] as $key)$address['billing'][$key]=(object)$address['billing'][$key];}
   // Release own holds atomically with actual inventory deductions. Rollback restores holds.
   app(CheckoutReservations::class)->release($a->id);
   $ids=app(CheckoutService::class)->placeInternal($user,$address,$p['cart'],$a->id,$p['coupon'],'razorpay',$p['secret']?hash('sha256',$p['secret']):null,['amount'=>(int)$a->amount_paise,'fingerprint'=>$p['fingerprint']??null,'allocations'=>$p['allocations']??null,'gateway_order'=>$a->gateway_order_id,'payment'=>$paymentId,'journey'=>$p['journey']??null]);
   if(count($ids)!==count($p['allocations']??[1]))throw new \RuntimeException('Unexpected order count');
   $allocated=DB::table('order_payments')->whereIn('order_id',$ids)->sum('amount');if((int)round((float)$allocated*100)!==(int)$a->amount_paise)throw new \RuntimeException('Payment allocation mismatch');
   if($user){DB::table('users')->where('id',$user->id)->lockForUpdate()->first();$raw=DB::table('customer_carts')->where('user_id',$user->id)->value('items');$cart=$raw?json_decode($raw,true,512,JSON_THROW_ON_ERROR):[];foreach($p['cart'] as $key=>$item)if(isset($cart[$key])&&$cart[$key]===$item)unset($cart[$key]);DB::table('customer_carts')->where('user_id',$user->id)->update(['items'=>json_encode($cart,JSON_THROW_ON_ERROR),'updated_at'=>now()]);}
   DB::table('checkout_payment_attempts')->where('id',$a->id)->update(['status'=>'completed','order_id'=>$ids[0],'updated_at'=>now()]);
  },3);}catch(\Throwable $e){report($e);DB::table('checkout_payment_attempts')->where('id',$attempt->id)->where('status','captured')->update(['status'=>'review','updated_at'=>now()]);throw $e;}
 }
}
