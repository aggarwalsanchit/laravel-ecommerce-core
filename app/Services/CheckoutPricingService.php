<?php
namespace App\Services;
use App\Models\ProductTierPrice;
use Illuminate\Validation\ValidationException;
class CheckoutPricingService {
 public function displayUnitPaise($product,$variant,int $quantity):int {
  if(!$product->relationLoaded('tierPrices'))throw new \LogicException('Display pricing requires preloaded tiers');
  $base=(int)round((float)($variant?->price??$product->price)*100);
  $tier=$product->tierPrices->filter(fn($t)=>($variant ? (int)$t->variant_id===(int)$variant->id : $t->variant_id===null) && $t->min_quantity<=$quantity && ($t->max_quantity===null || $t->max_quantity>=$quantity))->sortBy([['min_quantity','desc'],['id','asc']])->first();
  $price=$tier ? min($base,(int)round((float)$tier->price*100)) : $base;
  if($price<0)throw ValidationException::withMessages(['cart'=>'Invalid product price.']);
  return $price;
 }
 public function unitPaise($product,$variant,int $quantity): int {
  $base=(int)round((float)($variant?->price??$product->price)*100);
  $query=ProductTierPrice::where('product_id',$product->id)->where('min_quantity','<=',$quantity)->where(fn($q)=>$q->whereNull('max_quantity')->orWhere('max_quantity','>=',$quantity));
  $variantTier=$variant ? (clone $query)->where('variant_id',$variant->id)->orderByDesc('min_quantity')->orderBy('id')->first() : null;
  $tier=$variantTier ?? ($variant ? null : (clone $query)->whereNull('variant_id')->orderByDesc('min_quantity')->orderBy('id')->first());
  $price=$tier ? min($base,(int)round((float)$tier->price*100)) : $base;
  if($price<0) throw ValidationException::withMessages(['cart'=>'Invalid product price.']);
  return $price;
 }
}
