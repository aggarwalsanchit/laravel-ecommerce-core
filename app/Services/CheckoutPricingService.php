<?php
namespace App\Services;
use App\Models\ProductTierPrice;
use Illuminate\Validation\ValidationException;
class CheckoutPricingService {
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
