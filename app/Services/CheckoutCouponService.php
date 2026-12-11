<?php
namespace App\Services;
use App\Models\Discount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class CheckoutCouponService {
 public function quote(string $code,int $userId,array $lines,bool $lock=false): array {
   $q=Discount::withoutGlobalScope('platform_coupons')->where('code',$code)->where('is_automatic',false);$d=($lock?$q->lockForUpdate():$q)->first();
  return $this->evaluate($d,$userId,$lines);
 }
 private function evaluate(?Discount $d,int $userId,array $lines): array {
  if(!$d || !$d->status || ($d->start_date && now()->lt($d->start_date)) || ($d->end_date && now()->gte($d->end_date)) || !in_array($d->discount_type,['percentage','fixed_amount','buy_x_get_y'],true) || $d->free_shipping_only || $d->user_groups || !in_array($d->target_type,['all_products','products','categories','subcategories','brands','colors','sizes','min_purchase','holiday_special','custom_attributes'],true)) $this->fail();
  if($d->total_usage_limit!==null && $d->used_count >= $d->total_usage_limit) $this->fail();
  if($d->max_usage_per_user!==null && DB::table('checkout_coupon_redemptions')->where('discount_id',$d->id)->where('user_id',$userId)->count() >= $d->max_usage_per_user) $this->fail();
  if($d->shop_id !== null){foreach($lines as $line){if((int)$line['product']->shop_id !== (int)$d->shop_id) $this->fail();}}
  $eligible=0;$total=0;$free=0;
  if($d->discount_type==='buy_x_get_y' && (!in_array($d->target_type,['products','categories','subcategories','brands','colors','sizes','custom_attributes'],true) || !$d->buy_quantity || !$d->get_quantity || $d->buy_quantity+$d->get_quantity>1000))$this->fail();
  foreach($lines as $l){$amount=$l['paise']*$l['qty'];$total+=$amount;$ok=match($d->target_type){'colors'=>in_array($l['variant']?->color_id,array_map('intval',$d->target_ids??[]),true),'sizes'=>in_array($l['variant']?->size_id,array_map('intval',$d->target_ids??[]),true),default=>$d->isProductEligible($l['product'])};if($ok){$eligible+=$amount;if($d->discount_type==='buy_x_get_y')$free+=intdiv($l['qty'],$d->buy_quantity+$d->get_quantity)*$d->get_quantity*$l['paise'];}}
  if(!$eligible || $total < (int)round((float)$d->min_purchase_amount*100))$this->fail();
  if($d->discount_type==='buy_x_get_y'){if($free<=0 || $free>$eligible)$this->fail();return ['discount'=>$d,'amount'=>$free];}
  $value=(int)round((float)$d->discount_value*100);if($value<=0 || ($d->discount_type==='percentage' && $value>10000))$this->fail();
  $amount=$d->discount_type==='percentage'?intdiv($eligible,10000)*$value+intdiv(($eligible%10000)*$value,10000):min($eligible,$value);
  if($amount<=0)$this->fail();return ['discount'=>$d,'amount'=>$amount];
 }
 public function bestAutomatic(int $userId,array $lines,bool $lock=false): ?array {
  if (!$lines) return null;
  $shopId=$lines[0]['product']->shop_id;
  $q=Discount::withoutGlobalScope('platform_coupons')->where('is_automatic',true)->where('status',true)->where(fn($q)=>$q->whereNull('shop_id')->orWhere('shop_id',$shopId))->orderBy('id');
  $best=null;
  foreach(($lock?$q->lockForUpdate():$q)->get() as $d){
   try {$quote=$this->evaluate($d,$userId,$lines);} catch(ValidationException $e){continue;}
   if(!$best || $quote['amount']>$best['amount']) $best=$quote;
  }
  return $best;
 }
 public function redeem(array $quote,int $userId,int $orderId): void { $d=$quote['discount']; if(DB::transactionLevel()<1) throw new \LogicException('Coupon redemption requires a transaction.');
  $d=Discount::withoutGlobalScope('platform_coupons')->lockForUpdate()->findOrFail($d->id);
  $order=DB::table('orders')->where('id',$orderId)->lockForUpdate()->first();
  if(!$order || (int)$order->user_id!==$userId || (int)$order->discount_id!==(int)$d->id || ($d->shop_id!==null && (int)$d->shop_id!==(int)$order->shop_id) || $quote['amount']<=0 || (int)round((float)$order->discount_total*100)!==$quote['amount']) $this->fail();
  if(($d->total_usage_limit!==null && $d->used_count >= $d->total_usage_limit) || ($d->max_usage_per_user!==null && DB::table('checkout_coupon_redemptions')->where('discount_id',$d->id)->where('user_id',$userId)->count() >= $d->max_usage_per_user)) $this->fail();
  DB::table('checkout_coupon_redemptions')->insert(['discount_id'=>$d->id,'user_id'=>$userId,'order_id'=>$orderId,'amount_paise'=>$quote['amount'],'created_at'=>now(),'updated_at'=>now()]);$d->increment('used_count'); }
 private function fail(): never {throw ValidationException::withMessages(['coupon_code'=>'Coupon is unavailable or not eligible for this order.']);}
}
