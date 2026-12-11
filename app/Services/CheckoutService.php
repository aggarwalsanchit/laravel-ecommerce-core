<?php
namespace App\Services;
use App\Models\{Product,Order,User,Vendor};
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class CheckoutService {
 public function line(array $item, bool $lock=false): array {
  $q=Product::storefrontVisible()->whereKey($item['id']);
  $p=($lock?$q->lockForUpdate():$q)->first();
  $qty=(int)$item['qty'];
  if(!$p || $qty<1 || $qty>1000) $this->fail('Product or quantity unavailable.');
  $v=null;
  if(!empty($item['variant_id'])) { $q=$p->variants()->whereKey($item['variant_id']); $v=($lock?$q->lockForUpdate():$q)->first(); if(!$v) $this->fail('Variant unavailable.'); }
  elseif($p->variants()->exists()) $this->fail('Select a variant.');
  $stock=$v??$p; $tracked=$v!==null || $p->track_stock;
  if($stock->stock_status!=='instock' || ($tracked && $stock->stock_quantity-CheckoutReservations::held((int)$p->id,$v?->id,$lock)<$qty)) $this->fail('Insufficient stock for '.$p->name);
  $price=app(CheckoutPricingService::class)->unitPaise($p,$v,$qty);
  if($price<0) $this->fail('Invalid price.');
  return ['id'=>$p->id,'variant_id'=>$v?->id,'qty'=>$qty,'name'=>$p->name.($v?' — '.$v->sku:''),'price'=>$price/100,'paise'=>$price,'image'=>$p->storefront_image,'product'=>$p,'variant'=>$v,'tracked'=>$tracked];
 }
 public function paymentFingerprint($shopId,array $lines,?array $quote,int $shipping): string {
  return hash('sha256',json_encode([(int)$shopId,array_map(fn($l)=>[$l['id'],$l['variant_id'],$l['qty'],$l['paise']],$lines),$quote['discount']->id??null,$quote['amount']??0,$shipping],JSON_THROW_ON_ERROR));
 }
 public function fail(string $message): never { throw ValidationException::withMessages(['cart'=>$message]); }
 public function place(User $user,int|array $addressId,array $cart,string $token,?string $coupon=null,string $method="cod"): void {
  $this->placeInternal($user,$addressId,$cart,$token,$coupon,$method);
 }
 public function placeGuest(array $address,array $cart,string $token,string $secretHash,string $method): array {
  return $this->placeInternal(null,$address,$cart,$token,null,$method,$secretHash);
 }
 public function placeInternal(?User $user,int|array $addressId,array $cart,string $token,?string $coupon,string $method,?string $secretHash=null, ?array $captured=null): array {
  return DB::transaction(function()use($user,$addressId,$cart,$token,$coupon,$method,$secretHash,$captured){
   if($user){$user=User::lockForUpdate()->findOrFail($user->id); abort_unless($user->is_active,403);
   if(DB::table('checkout_requests')->where('user_id',$user->id)->where('token',$token)->exists()) return [];
   } else { DB::table('guest_checkouts')->insertOrIgnore(['token'=>$token,'secret_hash'=>$secretHash,'created_at'=>now(),'verified_email'=>$addressId['verified_email']??null,'email_verified_at'=>isset($addressId['verified_email'])?now():null]);
   $batch=DB::table('guest_checkouts')->where('token',$token)->lockForUpdate()->first(); abort_unless(hash_equals($batch->secret_hash,$secretHash),403);
   $existing=DB::table('guest_checkout_orders')->where('token',$token)->pluck('order_id')->all(); if($existing)return $existing; }
   if($method==='razorpay' && !$captured) $this->fail('Online payment must be verified before order creation.');
   $ids=[];
   if(!$captured && !app(PaymentPreferences::class)->allows($method)) $this->fail('Payment method unavailable.');
   if(!$cart || count($cart)>100) $this->fail('Cart is empty or too large.');
   $a=$user?CheckoutAddresses::hydrate($captured && is_array($addressId) && isset($addressId['country'])?$addressId:CheckoutAddresses::selection($user,$addressId)):CheckoutAddresses::hydrate($addressId);
   $name=$user?->name??trim($a->first_name.' '.$a->last_name); $email=$user?->email??$a->email;
   $groups=[]; ksort($cart);
   foreach($cart as $item){$l=$this->line($item,true);$groups[$l['product']->shop_id][]=$l;}
   ksort($groups);
   if($captured && isset($captured['allocations']) && array_map('intval',array_keys($groups))!==array_map('intval',array_keys($captured['allocations']))) $this->fail('Payment checkout shops changed.');
   if($captured && !isset($captured['allocations']) && count($groups)!==1) $this->fail('Payment checkout shop changed.');
   if($coupon && count($groups)!==1) $this->fail("Coupons currently require a single-shop cart.");
   foreach($groups as $shopId=>$lines){
    $shop=Shop::lockForUpdate()->findOrFail($shopId);
    if($shop->account_status!=='verified'||($method==='cod' && !$shop->accepts_cod)) $this->fail('Shop is unavailable or does not accept cash on delivery.');
    app(CheckoutDeliveryPolicy::class)->assertAllowed($a,$shop);
    $owner=$shop->owner()->where('is_active',true)->first(); if(!$owner) $this->fail('Shop owner unavailable.');
    $total=0;foreach($lines as $l)$total+=$l['paise']*$l['qty'];
    if($total>999999999999) $this->fail('Order total exceeds limit.');
    $quote=!$user?null:($coupon?app(CheckoutCouponService::class)->quote($coupon,$user->id,$lines,true):app(CheckoutCouponService::class)->bestAutomatic($user->id,$lines,true));
    $discount=$quote['amount']??0;
    $shipping=BasicShipping::fee($shop,$total); $payable=$total-$discount+$shipping;
    if($payable>999999999999) $this->fail('Order total exceeds limit.');
    if($method==='razorpay' && $payable<100) $this->fail('Online payment requires at least ₹1 per shop.');
    if($captured && ($payable!==($captured['allocations'][$shopId]['amount']??$captured['amount']) || $this->paymentFingerprint($shopId,$lines,$quote,$shipping)!==($captured['allocations'][$shopId]['fingerprint']??$captured['fingerprint']??null))) $this->fail('Checkout details changed after payment; support review required.');
    $o=Order::create(['order_number'=>'ORD-'.Str::uuid(),'user_id'=>$user?->id,'shop_id'=>$shopId,'vendor_id'=>$owner->id,'customer_name'=>$name,'customer_email'=>$email,'customer_phone'=>$a->phone,'customer_phone_code'=>$a->phone_code,'customer_note'=>$a->customer_note??null,'currency'=>'INR','subtotal'=>$total/100,'discount_total'=>$discount/100,'discount_id'=>$quote['discount']->id??null,'coupon_code'=>$quote['discount']->code??null,'shipping_total'=>$shipping/100,'grand_total'=>$payable/100]);
    foreach($lines as $l){$p=$l['product'];$v=$l['variant'];$stock=$v??$p;
     if($l['tracked']) app(InventoryMovementService::class)->deduct($p,$v,$l['qty'],$o->id);
     app(ProductEngagement::class)->record($p,'order_line',$v?->id,null,$l['qty'],$l['paise']*$l['qty']/100,journey:$captured?($captured['journey']??null):ProductEngagement::journey());$o->items()->create(['product_id'=>$p->id,'vendor_id'=>$owner->id,'product_name'=>$p->name,'product_sku'=>$v?->sku??$p->sku,'product_image'=>$l['image'],'color_id'=>$v?->color_id,'size_id'=>$v?->size_id,'variant_label'=>$v?->sku,'quantity'=>$l['qty'],'unit_price'=>$l['price'],'line_total'=>$l['paise']*$l['qty']/100,'options'=>['variant_id'=>$v?->id,'tracked'=>$l['tracked'],'color_name'=>$v?->color?->name,'size_name'=>$v?->size?->name]]);
    }
    foreach(['shipping','billing'] as $type){$addr=($type==='billing' && isset($a->billing))?(object)$a->billing:$a;$o->addresses()->create(['type'=>$type,'first_name'=>$addr->first_name,'last_name'=>$addr->last_name,'email'=>$email,'phone'=>$addr->phone,'phone_code'=>$addr->phone_code,'address_line_1'=>$addr->address_line_1,'address_line_2'=>$addr->address_line_2,'city'=>$addr->city,'state'=>$addr->state?->name,'country'=>$addr->country->name,'postal_code'=>$addr->postal_code]);}
    $o->payments()->create(['payment_method'=>$method,'amount'=>$payable/100,'currency'=>'INR','status'=>'pending']);
    if($captured){$o->payments()->sole()->update(['status'=>'completed','gateway_name'=>'razorpay','gateway_reference'=>$captured['gateway_order'],'transaction_id'=>count($groups)===1?$captured['payment']:null,'shared_gateway_payment_id'=>count($groups)>1?$captured['payment']:null,'checkout_attempt_id'=>$token,'paid_at'=>now()]);$o->update(['payment_status'=>'paid','paid_amount'=>$payable/100]);}
    $terms=app(CommissionService::class)->calculate($shop,$total-$discount);
    DB::table('payment_billing_snapshots')->insert(['order_id'=>$o->id,'billing_model'=>$terms['billing_model'],'subscription_id'=>$terms['subscription_id'],'commission_rate'=>$terms['commission_rate'],'commission_paise'=>$terms['commission_amount'],'seller_paise'=>$terms['seller_earning']+$shipping,'requires_payout'=>$terms['requires_payout'],'created_at'=>now()]);
    if($quote) app(CheckoutCouponService::class)->redeem($quote,$user->id,$o->id);
    $ids[]=$o->id; if(!$user) DB::table('guest_checkout_orders')->insert(['token'=>$token,'order_id'=>$o->id]);
    $o->statusHistory()->create(['field'=>'status','to'=>'pending','changed_by_type'=>'customer']);
    if($captured){$o->statusHistory()->create(['field'=>'payment_status','from'=>'pending','to'=>'paid','changed_by_type'=>'system']);app(OrderWorkflow::class)->advance($o,'confirmed','system',null);}
   }
   if($user) DB::table('checkout_requests')->insert(['user_id'=>$user?->id,'token'=>$token]);
   return $ids;
  },3);
 }
}
