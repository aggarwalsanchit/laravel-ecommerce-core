<?php
namespace App\Services;
use App\Models\Order;
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class ExchangeReplacement {
 public function create(Order $original,object $e,string $actor,int $actorId,?string $method=null):int {
  if(DB::transactionLevel()<1) throw new \LogicException('Transaction required');
  $fail=fn()=>throw ValidationException::withMessages(['exchange'=>'Replacement cannot be fulfilled safely. Check inspection, payment, price and stock.']);
  if($e->status!=='inspected' || $e->replacement_order_id || (int)$e->difference_paise<0 || (int)$e->credit_paise<=0 || (int)$e->credit_paise+(int)$e->difference_paise!==(int)$e->replacement_paise || $original->status!=='delivered' || $original->payment_status!=='paid' || (float)$original->refunded_amount!==0.0 || (float)$original->paid_amount<(float)$original->grand_total || $original->currency!=='INR' || $original->source==='exchange') $fail();
  $item=$original->items()->findOrFail($e->order_item_id);
  if($item->quantity_refunded || (int)$item->quantity!==(int)$e->quantity || !in_array($e->inspection_condition,['resalable','damaged'],true)) $fail();
  if(DB::table('payment_refunds')->whereIn('order_payment_id',$original->payments()->pluck('id'))->whereIn('status',['submitting','unknown','pending','processed'])->exists()) $fail();
  $shop=Shop::lockForUpdate()->findOrFail($e->shop_id);
  if((int)$shop->id!==(int)$original->shop_id || !$shop->exchanges_enabled || $shop->account_status!=='verified') $fail();
  $difference=(int)$e->difference_paise;
  if($difference>0 && (!in_array($method,['cod','razorpay'],true) || !app(PaymentPreferences::class)->allows($method) || ($method==='cod' && !$shop->accepts_cod) || ($method==='razorpay' && $difference<100))) $fail();
  if($difference===0 && $method!==null) $fail();
  $owner=$shop->owner()->where('is_active',true)->first();if(!$owner)$fail();
  if($e->inspection_condition==='resalable' && !$e->stock_restored_at) app(ExchangeStockRestoration::class)->restore($original,$e);
  $l=app(CheckoutService::class)->line(['id'=>$e->replacement_product_id,'variant_id'=>$e->replacement_variant_id,'qty'=>$e->quantity],true);
  $p=$l['product'];$v=$l['variant'];
  if((int)$p->shop_id!==(int)$shop->id || $l['paise']*$l['qty']!==(int)$e->replacement_paise) $fail();
  $addresses=$original->addresses()->get();if($addresses->count()!==2 || !$addresses->contains('type','shipping') || !$addresses->contains('type','billing'))$fail();
  $o=Order::create(['order_number'=>'EX-'.Str::uuid(),'source'=>'exchange','user_id'=>$original->user_id,'shop_id'=>$shop->id,'vendor_id'=>$owner->id,'customer_name'=>$original->customer_name,'customer_email'=>$original->customer_email,'customer_phone'=>$original->customer_phone,'customer_phone_code'=>$original->customer_phone_code,'currency'=>'INR','subtotal'=>$e->replacement_paise/100,'discount_total'=>$e->credit_paise/100,'tax_total'=>0,'shipping_total'=>0,'grand_total'=>$difference/100,'paid_amount'=>0,'payment_status'=>$difference===0?'paid':($method==='cod'?'unpaid':'pending'),'status'=>'pending','customer_note'=>'Exchange credit applied; original order '.$original->order_number]);
  if($l['tracked']) app(InventoryMovementService::class)->deduct($p,$v,$l['qty'],$o->id);
  $o->items()->create(['product_id'=>$p->id,'vendor_id'=>$owner->id,'product_name'=>$p->name,'product_sku'=>$v?->sku??$p->sku,'product_image'=>$l['image'],'color_id'=>$v?->color_id,'size_id'=>$v?->size_id,'variant_label'=>$v?->sku,'quantity'=>$l['qty'],'unit_price'=>$l['price'],'line_total'=>$e->replacement_paise/100,'options'=>['variant_id'=>$v?->id,'tracked'=>$l['tracked'],'color_name'=>$v?->color?->name,'size_name'=>$v?->size?->name]]);
  foreach($addresses as $a){$data=$a->only($a->getFillable());unset($data['order_id']);$o->addresses()->create($data);}
  if(!$original->user_id){$guest=DB::table('guest_checkout_orders')->where('order_id',$original->id)->first();if(!$guest)$fail();DB::table('guest_checkout_orders')->insert(['token'=>$guest->token,'order_id'=>$o->id]);}
  if($difference>0){
   $o->payments()->create(['payment_method'=>$method,'amount'=>$difference/100,'currency'=>'INR','status'=>'pending']);
   $terms=app(CommissionService::class)->calculate($shop,$difference);
   DB::table('payment_billing_snapshots')->insert(['order_id'=>$o->id,'billing_model'=>$terms['billing_model'],'subscription_id'=>$terms['subscription_id'],'commission_rate'=>$terms['commission_rate'],'commission_paise'=>$terms['commission_amount'],'seller_paise'=>$terms['seller_earning'],'requires_payout'=>$terms['requires_payout'],'created_at'=>now()]);
  }
  $o->statusHistory()->create(['field'=>'status','to'=>'pending','changed_by_type'=>$actor,'changed_by'=>$actorId,'note'=>$difference===0?'Equal-value exchange; no new payment.':'Exchange difference payable; '.$method]);
  DB::table('exchange_requests')->where('id',$e->id)->update(['replacement_order_id'=>$o->id,'updated_at'=>now()]);
  return $o->id;
 }
}
