<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\{CheckoutService,PersistentCart,ProductEngagement};
use Illuminate\Http\Request;
class CartController extends Controller {
 public function index(CheckoutService $s){
  $cart=[];$invalid=[];foreach(session('cart',[]) as $key=>$item){try{$cart[$key]=$s->line($item);}catch(\Illuminate\Validation\ValidationException $e){$invalid[]=$key;}}
  $total=collect($cart)->sum(fn($l)=>$l['price']*$l['qty']);$shipping=\App\Services\BasicShipping::quote($cart);
  $data=compact('shipping','cart','total','invalid');
  if(\App\Services\StorefrontPages::active()){
   $code=trim((string)(request()->validate(['coupon_code'=>'nullable|string|max:100'])['coupon_code'] ?? ''));
   $discount=0;$appliedCode='';$couponError=null;$couponCards=[];$customer=request()->user('web');
   $groups=collect($cart)->groupBy(fn($line)=>$line['product']->shop_id);
   $service=app(\App\Services\CheckoutCouponService::class);
   if($customer && !$invalid && $groups->isNotEmpty()){
    try {
     if($code!=='' && $groups->count()!==1)$s->fail('Coupons currently require a single-shop cart.');
     foreach($groups as $group){$quote=$code!==''?$service->quote($code,$customer->id,$group->values()->all()):$service->bestAutomatic($customer->id,$group->values()->all());$discount+=$quote['amount']??0;}
     $appliedCode=$code;
    } catch(\Illuminate\Validation\ValidationException $e){$couponError=collect($e->errors())->flatten()->first()??'Coupon not available.';$discount=0;}
   } elseif($code!=='') $couponError='Sign in and remove unavailable items before applying a coupon.';
   // Advertised offers are visible before sign-in. CheckoutCouponService remains the authority on redemption.
   if($groups->isNotEmpty()){
    $offers=\App\Models\Discount::withoutGlobalScope('platform_coupons')
     ->where('status',true)->where('is_featured',true)->where('is_automatic',false)
     ->whereNotNull('code')->where('code','!=','')->where('free_shipping_only',false)->where(fn($q)=>$q->whereNull('user_groups')->orWhereJsonLength('user_groups',0))
     ->whereIn('discount_type',['percentage','fixed_amount','buy_x_get_y'])
     ->whereIn('target_type',['all_products','products','categories','subcategories','colors','sizes','min_purchase','holiday_special','custom_attributes'])
     ->where(fn($q)=>$q->whereNull('shop_id')->orWhereIn('shop_id',$groups->keys()->all()))
     ->where(fn($q)=>$q->whereNull('start_date')->orWhere('start_date','<=',now()))
     ->where(fn($q)=>$q->whereNull('end_date')->orWhere('end_date','>=',now()))
     ->where(fn($q)=>$q->whereNull('total_usage_limit')->orWhereColumn('used_count','<','total_usage_limit'))
     ->latest('id')->limit(60)->get();
    foreach($offers as $offer){
     $related=collect($cart)->contains(function($line)use($offer){
      if($offer->shop_id!==null && (int)$offer->shop_id!==(int)$line['product']->shop_id)return false;
      return match($offer->target_type){
       'colors'=>in_array($line['variant']?->color_id,array_map('intval',$offer->target_ids??[]),true),
       'sizes'=>in_array($line['variant']?->size_id,array_map('intval',$offer->target_ids??[]),true),
       default=>$offer->isProductEligible($line['product']),
      };
     });
     if(!$related)continue;
     $value=(float)$offer->discount_value;
     $label=match($offer->discount_type){
      'percentage'=>$value>0 && $value<=100?rtrim(rtrim(number_format($value,2,'.',''),'0'),'.').'% OFF':null,
      'fixed_amount'=>$value>0?'₹'.number_format($value,2).' OFF':null,
      'buy_x_get_y'=>$offer->target_type==='products' && $offer->buy_quantity>0 && $offer->get_quantity>0 && $offer->buy_quantity+$offer->get_quantity<=1000?'Buy '.$offer->buy_quantity.' Get '.$offer->get_quantity.' Free':null,
      default=>null,
     };
     if(!$label)continue;
     $eligible=false;
     if($customer && !$invalid && $groups->count()===1){
      try{$service->quote($offer->code,$customer->id,$groups->first()->values()->all());$eligible=true;}catch(\Illuminate\Validation\ValidationException $e){}
     }
     $couponCards[]=['code'=>$offer->code,'name'=>$offer->name,'label'=>$label,'minimum'=>(float)$offer->min_purchase_amount,'eligible'=>$eligible];
    }
    // Prioritize coupons that can be used immediately, but keep other relevant public offers visible.
    $couponCards=collect($couponCards)->sortByDesc('eligible')->take(20)->values()->all();
   }
   $threshold=null;$sizeOptions=[];
   if($groups->count()===1 && !$invalid)$threshold=\App\Models\Vendor\Shop::whereKey($groups->keys()->first())->value('free_shipping_threshold_paise');
   foreach($cart as $key=>$line){
    $variant=$line['variant'];
    if(!$variant || !$variant->size_id)continue;
    $sizeOptions[$key]=$line['product']->variants()->with('size')->where('color_id',$variant->color_id)->whereNotNull('size_id')->orderBy('sort_order')->orderBy('id')->get()->filter(fn($v)=>$v->size!==null)->map(fn($v)=>['id'=>$v->id,'name'=>$v->size->name,'available'=>$v->id===$variant->id || ($v->stock_status==='instock' && $v->stock_quantity>= $line['qty'])])->all();
   }
   $data+=compact('code','discount','appliedCode','couponError','couponCards','threshold','sizeOptions');
  }
  return view(\App\Services\StorefrontPages::view('frontend.cart.index'),$data);
 }
 public function add(Request $r,Product $product,CheckoutService $s,PersistentCart $store){$d=$r->validate(['qty'=>'required|integer|min:1|max:1000','variant_id'=>'nullable|integer|min:1','buy_now'=>'nullable|boolean']);$key='p_'.$product->id.(!empty($d['variant_id'])?'_v_'.$d['variant_id']:'');$store->change($r,function($cart)use($d,$key,$product,$s){$item=['id'=>$product->id,'variant_id'=>$d['variant_id']??null,'qty'=>$d['qty']+($cart[$key]['qty']??0)];$s->line($item);$cart[$key]=$item;if(count($cart)>100)$s->fail('Cart supports up to 100 different items.');return $cart;});app(ProductEngagement::class)->tryRecord($product,'cart_add',$d['variant_id']??null,qty:(int)$d['qty']);if(\App\Services\StorefrontPages::active() && $r->expectsJson() && empty($d['buy_now']))return response()->json(['ok'=>true,'count'=>\App\Services\StorefrontCardData::cartCount()]);return !empty($d['buy_now'])?redirect()->route('frontend.checkout.index')->with('success','Added to cart. Review checkout before placing the order.'):back()->with('success','Added to cart.')->with('sf_cart_added',\App\Services\StorefrontPages::active());}
 public function update(Request $r,string $rowId,CheckoutService $s,PersistentCart $store){
  $rules=['qty'=>'required|integer|min:1|max:1000'];
  if(\App\Services\StorefrontPages::active())$rules['variant_id']='sometimes|required|integer|min:1';
  $d=$r->validate($rules);$before=null;$after=null;
  $store->change($r,function($cart)use($rowId,$d,$s,&$before,&$after){
   abort_unless(isset($cart[$rowId]),404);$before=$cart[$rowId];$item=$before;$item['qty']=(int)$d['qty'];
   if(isset($d['variant_id']) && (int)$d['variant_id']!==(int)($before['variant_id']??0)){
    $product=Product::storefrontVisible()->findOrFail($before['id']);
    $old=$product->variants()->find($before['variant_id']??0);$new=$product->variants()->find($d['variant_id']);
    if(!$old || !$new || !$old->size_id || !$new->size_id || $old->color_id!==$new->color_id)$s->fail('Choose an available size for the same color.');
    $item['variant_id']=$new->id;$key='p_'.$product->id.'_v_'.$new->id;
    if(isset($cart[$key]))$s->fail('This size is already in your cart. Adjust the quantity on that item instead.');
    $s->line($item);unset($cart[$rowId]);$cart[$key]=$item;
   }else{$s->line($item);$cart[$rowId]=$item;}
   $after=$item;return $cart;
  });
  if($before && $after && ($p=Product::find($after['id']))){
   $events=app(ProductEngagement::class);
   if(($before['variant_id']??null)!==($after['variant_id']??null)){
    $events->tryRecord($p,'cart_remove',$before['variant_id']??null,qty:(int)$before['qty']);
    $events->tryRecord($p,'cart_add',$after['variant_id']??null,qty:(int)$after['qty']);
   }elseif($delta=\App\Services\EngagementDimensions::cartDelta((int)$before['qty'],(int)$after['qty']))$events->tryRecord($p,$delta[0],$after['variant_id']??null,qty:$delta[1]);
  }
  if(\App\Services\StorefrontPages::active() && $r->expectsJson())return response()->json(['ok'=>true,'count'=>\App\Services\StorefrontCardData::cartCount()]);
  return back();
 }
 public function remove(Request $r,string $rowId,PersistentCart $store){$removed=null;$store->change($r,function($cart)use($rowId,&$removed){$removed=$cart[$rowId]??null;unset($cart[$rowId]);return $cart;});if(!session('cart'))$r->session()->forget('sf_cart_note');if($removed && ($p=Product::find($removed['id']))){$v=$p->variants()->whereKey($removed['variant_id']??0)->value('id');app(ProductEngagement::class)->tryRecord($p,'cart_remove',$v,qty:(int)$removed['qty']);}if(\App\Services\StorefrontPages::active() && $r->expectsJson())return response()->json(['ok'=>true,'count'=>\App\Services\StorefrontCardData::cartCount()]);return back();}
}
