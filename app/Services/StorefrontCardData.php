<?php
namespace App\Services;
use App\Models\{Product,Discount};
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Database\Eloquent\Collection;
final class StorefrontCardData {
    public static function cartCount(): int {return (int)collect((array)session('cart',[]))->sum(fn($item)=>max(0,(int)($item['qty']??0)));}
    public function forProducts(iterable $products, array $searchVariants=[]): array {
        $products=new Collection(collect($products)->filter(fn($p)=>$p instanceof Product)->unique('id')->values()->all());
        if($products->isEmpty())return [];
        $products->loadMissing(['variants.color','variants.size','images','mainImage','tierPrices']);
        $configs=Schema::hasTable('storefront_product_designs')?DB::table('storefront_product_designs')->whereIn('product_id',$products->modelKeys())->pluck('configuration','product_id'):collect();
        $settings=$configs->map(fn($v)=>json_decode((string)$v,true)?:[]);
        $offerIds=$settings->filter(fn($s)=>in_array($s['card_promotion']??'none',['timer','strip'],true))->pluck('offer_id')->filter()->unique();
        $offers=Discount::withoutGlobalScope('platform_coupons')->whereIn('id',$offerIds)->get()->keyBy('id');
        $timed=Discount::withoutGlobalScope('platform_coupons')->where('status',true)->where('free_shipping_only',false)->whereIn('discount_type',['percentage','fixed_amount','buy_x_get_y'])->whereNotNull('end_date')->where('end_date','>',now())->where(fn($q)=>$q->whereNull('start_date')->orWhere('start_date','<=',now()))->where(fn($q)=>$q->whereNull('shop_id')->orWhereIn('shop_id',$products->pluck('shop_id')->filter()->unique()->all()))->orderBy('end_date')->orderBy('id')->get();
        $result=[];$designs=app(StorefrontProductDesigns::class);$tags=app(StorefrontProductTags::class);$tagRows=$tags->rowsForSettings($settings);
        foreach($products as $p){$s=$settings->get($p->id,[]);$mode=$s['card_promotion']??'none';$offer=$offers->get($s['offer_id']??0);$active=$offer && $designs->eligibleOffer($p,$offer);
            $stock=$p->variants->isEmpty()?($p->stock_status==='instock' && (!$p->track_stock || $p->stock_quantity>0)):$p->variants->contains(fn($v)=>$v->stock_status==='instock' && $v->stock_quantity>0);
            $eligibleTimed=fn($d)=>$stock && $designs->eligibleOffer($p,$d) && (!in_array($d->target_type,['colors','sizes'],true) || $p->variants->contains(fn($v)=>$v->stock_status==='instock' && $v->stock_quantity>0 && in_array((int)($d->target_type==='colors'?$v->color_id:$v->size_id),array_map('intval',$d->target_ids??[]),true)));
            $timer=$timed->first(fn($d)=>(int)$d->id===(int)($s['offer_id']??0) && $eligibleTimed($d)) ?? $timed->first($eligibleTimed);
            if($timer){$offer=$timer;$mode='timer';$active=true;}elseif($mode==='timer'){$active=false;}$image=$p->images->first(fn($i)=>$i->image && $i->image!==$p->mainImage?->image);$hover=$image?->image;
            $match=isset($searchVariants[$p->id])?$p->variants->firstWhere('id',$searchVariants[$p->id]):null;
            $displayVariants=$match?collect([$match]):$p->variants;
            $result[$p->id]=['search_variant'=>$match?->id,'search_image'=>$match?->image_url,'variant'=>$p->variants->isNotEmpty(),'mode'=>$active?$mode:'none','offer'=>$active?$offer:null,'hover'=>$hover?(str_starts_with($hover,'products/')?$hover:'products/'.$hover):null,'badges'=>$tags->forProduct($p,$s,$tagRows),'tag_display'=>$tags->displayMode($s), 'price'=>$this->price($p,$displayVariants), 'colors'=>$this->colors($p,$displayVariants), 'sizes'=>$this->sizes($p,$displayVariants)];}
        return $result;
    }
    private function price(Product $product, iterable $variants): array {
        $rows=collect($variants);
        if($rows->isEmpty()) $rows=collect([null]);
        else { $inStock=$rows->filter(fn($v)=>$v->stock_status==='instock' && (int)$v->stock_quantity>0); if($inStock->isNotEmpty())$rows=$inStock; }
        $pricing=app(CheckoutPricingService::class);
        $prices=$rows->map(function($variant) use ($product,$pricing){
            $current=$pricing->displayUnitPaise($product,$variant,1)/100;
            $original=(float)($variant ? $variant->compare_price : $product->compare_price);
            return ['current'=>$current,'original'=>$current>0 && $original>$current?$original:null];
        })->sortBy('current')->values();
        $first=$prices->first();
        // Only show the crossed-out price when the cheapest choices agree on it.
        $same=$prices->where('current',$first['current']);
        if($same->pluck('original')->unique()->count()>1)$first['original']=null;
        $first['from']=$prices->pluck('current')->unique()->count()>1;
        $quantityPrices=app(StorefrontQuantityPrices::class);$all=$prices->pluck('current')->all();$hasTiers=false;
        foreach($rows as $variant){$tiers=$quantityPrices->rows($product,$variant,$quantityPrices->limit($product,$variant));if($tiers){$hasTiers=true;foreach($tiers as $tier)$all[]=$tier['price'];}}
        if($hasTiers && min($all)<max($all)){$first=['current'=>min($all),'maximum'=>max($all),'original'=>null,'from'=>false];}
        return $first;
    }
    private function colors(Product $product, iterable $variants): array {
        return collect($variants)->filter(fn($v)=>$v->color!==null)->groupBy('color_id')->map(function($variants) use ($product){
            $color=$variants->first()->color;
            $hex=strtoupper((string)$color->code);
            if(!preg_match('/^#[0-9A-F]{6}$/D',$hex))$hex=null;
            $image=$variants->first(fn($v)=>!empty($v->image))?->image_url;
            return ['id'=>(int)$color->id,'name'=>$color->name,'hex'=>$hex,'image'=>$image,'price'=>$this->price($product,$variants)];
        })->values()->all();
    }
    private function sizes(Product $product, iterable $variants): array {
        return collect($variants)->filter(fn($v)=>$v->size!==null)->groupBy('size_id')->map(function($variants){
            $size=$variants->first()->size;
            return ['id'=>(int)$size->id,'name'=>$size->name,'colors'=>$variants->pluck('color_id')->filter()->unique()->map(fn($id)=>(int)$id)->values()->all()];
        })->values()->all();
    }
}
