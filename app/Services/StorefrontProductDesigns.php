<?php
namespace App\Services;
use App\Models\{Product,Discount,OrderItem};
use Illuminate\Support\Facades\{DB,Schema,View};
class StorefrontProductDesigns {
 public const LAYOUTS=['default'=>'Default product detail','buyxy'=>'Buy X Get Y','frequently'=>'Frequently bought together','volume'=>'Volume discount'];
 public const CARD_BADGES=['featured'=>'Featured','trending'=>'Trending','new'=>'New','hot'=>'Hot'];
 public const REFERENCES=['default'=>'product-detail','buyxy'=>'product-buyX-getY','frequently'=>'product-frequently-bought-together','volume'=>'product-volume-discount','out'=>'product-out-of-stock','progress'=>'product-available','timer'=>'product-countdown-timer','look'=>'product-buy-the-look'];
 public function available(): bool {return config('storefront.enabled') && View::exists('storefront.products.show') && Schema::hasTable('storefront_product_designs');}
 public function defaults():array {return ['layout'=>'default','card_promotion'=>'none','card_badges'=>null,'card_tag_ids'=>null,'card_tag_display'=>'single','progress'=>true,'timer'=>false,'offer_id'=>null,'look'=>false,'look_ids'=>[],'frequently_ids'=>[]];}
 public function current(int $id):array {
  $raw=json_decode((string)DB::table('storefront_product_designs')->where('product_id',$id)->value('configuration'),true);
  $data=array_replace($this->defaults(),is_array($raw)?$raw:[]);if(!isset(self::LAYOUTS[$data['layout']]))$data['layout']='default';return $data;
 }
 /** An explicit empty selection hides editorial badges; older configurations inherit existing product flags. */
 public function cardBadges(Product $p,array $settings):array {
  $selected=$settings['card_badges']??null;
  if(!is_array($selected))$selected=array_keys(array_filter(['featured'=>(bool)$p->is_featured,'new'=>(bool)$p->is_new,'hot'=>(bool)$p->is_bestseller]));
  return array_slice(array_values(array_intersect(array_keys(self::CARD_BADGES),$selected)),0,1);
 }
 public function offers(Product $p){return Discount::withoutGlobalScope('platform_coupons')->where(fn($q)=>$q->whereNull('shop_id')->orWhere('shop_id',$p->shop_id))->whereIn('discount_type',['percentage','fixed_amount','buy_x_get_y'])->where('free_shipping_only',false)->where('status',true);}
 public function matchingOffers(Product $p,array $settings){
  return $this->offers($p)->where(fn($q)=>$q->whereNull('start_date')->orWhere('start_date','<=',now()))->where(fn($q)=>$q->whereNull('end_date')->orWhere('end_date','>',now()))->orderBy('id')->get()->filter(fn($d)=>$this->eligibleOffer($p,$d))->sortBy(fn($d)=>(int)$d->id===(int)($settings['offer_id']??0)?0:1)->values();
 }
 public function activeOffer(Product $p,array $settings):?Discount {return $this->matchingOffers($p,$settings)->first();}
 public function eligibleOffer(Product $p,Discount $d):bool {
  if(($d->shop_id!==null && (int)$d->shop_id!==(int)$p->shop_id) || !in_array($d->target_type,['all_products','products','categories','subcategories','brands','colors','sizes','min_purchase','holiday_special','custom_attributes'],true) || !$d->isProductEligible($p) || $d->free_shipping_only || !in_array($d->discount_type,['percentage','fixed_amount','buy_x_get_y'],true))return false;
  if(!$d->status || $d->user_groups || ($d->start_date && now()->lt($d->start_date)) || ($d->end_date && now()->gte($d->end_date)) || ($d->total_usage_limit!==null && $d->used_count >= $d->total_usage_limit))return false;
  if($d->discount_type==='buy_x_get_y' && (!in_array($d->target_type,['products','categories','subcategories','brands','colors','sizes','custom_attributes'],true) || !$d->buy_quantity || !$d->get_quantity || $d->buy_quantity+$d->get_quantity>1000))return false;
  if($d->discount_type!=='buy_x_get_y' && ($d->discount_value<=0 || ($d->discount_type==='percentage' && $d->discount_value>100)))return false;
  return (bool)($d->is_automatic || $d->code);
 }

 public function related(Product $p,array $ids){return Product::storefrontVisible()->where('shop_id',$p->shop_id)->whereKey(array_slice(array_map('intval',$ids),0,8))->where('id','!=',$p->id)->with(['mainImage','images','variants.color','variants.size','tierPrices'])->get()->sortBy(fn($r)=>array_search($r->id,$ids))->values();}
 public function inventory(Product $p):array {
  $holds=DB::table('checkout_stock_reservations')->where('product_id',$p->id)->selectRaw('variant_key, SUM(quantity) as held')->groupBy('variant_key')->pluck('held','variant_key');
  $sold=OrderItem::query()->where('product_id',$p->id)->whereHas('order',fn($q)=>$q->where('status','delivered')->where('payment_status','paid'))->selectRaw('color_id,size_id,SUM(CASE WHEN quantity > COALESCE(quantity_refunded,0) THEN quantity-COALESCE(quantity_refunded,0) ELSE 0 END) as sold')->groupBy('color_id','size_id')->get();
  $rows=[];$variants=$p->variants;
  foreach($variants->isEmpty()?collect([$p]):$variants as $v){$key=$variants->isEmpty()?0:$v->id;$tracked=$key!==0 || $p->track_stock;$available=$tracked?max(0,(int)$v->stock_quantity-(int)($holds[$key]??0)):null;$inStock=$v->stock_status==='instock' && (!$tracked || $available>0);if(!$inStock && $tracked)$available=0;
   $units=$key===0?(int)$sold->sum('sold'):(int)$sold->filter(fn($r)=>$r->color_id==$v->color_id && $r->size_id==$v->size_id)->sum('sold');
   // Historical order items lack a dedicated variant column; avoid assigning an ambiguous color/size pair twice.
   if($key && $variants->filter(fn($x)=>$x->color_id==$v->color_id && $x->size_id==$v->size_id)->count()>1)$units=null;
   $rows[$key]=['available'=>$available,'sold'=>$units,'inStock'=>$inStock,'price'=>app(CheckoutPricingService::class)->displayUnitPaise($p,$key?$v:null,1)/100,'comparePrice'=>$v->compare_price===null?null:(float)$v->compare_price,'image'=>$key?$v->image_url:null];
  }return $rows;
 }
}
