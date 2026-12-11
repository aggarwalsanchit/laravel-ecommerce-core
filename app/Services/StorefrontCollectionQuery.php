<?php
namespace App\Services;

use App\Models\{Product,Category,Brand,Color,Size,AttributeValue};
use Illuminate\Support\Facades\DB;

final class StorefrontCollectionQuery
{
    public function choices(): array
    {
        $categories=Category::active()->orderBy('name')->get(['id','name','parent_id','level'])->keyBy('id');
        $directory=$categories->mapWithKeys(function($category) use ($categories) {
            $names=[$category->name]; $parent=$category->parent_id; $seen=[$category->id];
            while ($parent && isset($categories[$parent]) && !in_array($parent,$seen)) {
                $seen[]=$parent; $ancestor=$categories[$parent]; array_unshift($names,$ancestor->name); $parent=$ancestor->parent_id;
            }
            return [$category->id=>['label'=>implode(' / ',$names),'level'=>$category->parent_id===null?0:(int)$category->level]];
        });
        return [
            'category_directory'=>$directory,
            'categories'=>Category::active()->orderBy('name')->pluck('name','id'),
            'brands'=>Brand::active()->orderBy('name')->pluck('name','id'),
            'colors'=>Color::where('status',true)->where('approval_status','approved')->orderBy('name')->pluck('name','id'),
            'sizes'=>Size::where('status',true)->where('approval_status','approved')->orderBy('name')->pluck('name','id'),
            'attributes'=>AttributeValue::where('status',true)->whereHas('attribute',fn($q)=>$q->where('status',true)->where('approval_status','approved'))->with('attribute')->get()->mapWithKeys(fn($v)=>[$v->id=>($v->attribute->name??'Attribute').' — '.($v->label??$v->value)]),
            'products'=>Product::storefrontVisible()->orderBy('name')->get(['id','name'])->mapWithKeys(fn($p)=>[$p->id=>$p->name.' (#'.$p->id.')']),
            'shops'=>\App\Models\Vendor\Shop::where('account_status','verified')->orderBy('shop_name')->pluck('shop_name','id'),
            'banners'=>DB::table('homepage_banners')->where('is_active',true)->orderBy('sort_order')->pluck('title','id'),
        ];
    }

    public function products(array $raw,int $limit=12)
    {
        $f=StorefrontLayouts::collection($raw); $limit=max(1,min(24,$limit));
        $q=Product::storefrontVisible()->with(['shop','mainImage','images','primaryCategory'])->withApprovedRatingSummary();
        if ($f['categories']) {
            $tree=Category::active()->get(['id','parent_id']);
            $ids=$tree->whereIn('id',$f['categories'])->pluck('id')->map(fn($id)=>(int)$id)->all();
            do {$old=count($ids);$ids=array_values(array_unique(array_merge($ids,$tree->whereIn('parent_id',$ids)->pluck('id')->map(fn($id)=>(int)$id)->all())));}while(count($ids)>$old);
            $q->where(fn($b)=>$b->whereIn('products.primary_category_id',$ids)->orWhereHas('categories',fn($c)=>$c->whereIn('categories.id',$ids)));
        }
        if ($f['brands']) $q->whereHas('brand',fn($b)=>$b->whereIn('brands.id',$f['brands'])->where('status',true));
        if ($f['colors'] || $f['sizes']) $q->whereHas('variants',function($v)use($f){
            if ($f['colors']) $v->whereHas('color',fn($c)=>$c->whereIn('colors.id',$f['colors'])->where('status',true)->where('approval_status','approved'));
            if ($f['sizes']) $v->whereHas('size',fn($s)=>$s->whereIn('sizes.id',$f['sizes'])->where('status',true)->where('approval_status','approved'));
        });
        if ($f['attributes']) {
            // OR within the same attribute, AND between different attributes.
            $values=AttributeValue::whereIn('id',$f['attributes'])->where('status',true)->get(['id','attribute_id'])->groupBy('attribute_id');
            if ($values->isEmpty()) $q->whereRaw('1=0');
            foreach($values as $attribute=>$rows) $q->whereHas('attributeValues',fn($v)=>$v->where('attribute_id',$attribute)->whereIn('attribute_value_id',$rows->pluck('id')));
        }
        if ($f['products']) $q->whereIn('products.id',$f['products']);
        switch($f['source']) {
            case 'manual': if (!$f['products']) $q->whereRaw('1=0'); break;
            case 'products':
                $positions=DB::table('homepage_features')->where('kind','products');
                $q->whereIn('products.id',(clone $positions)->select('target_id'))->orderBy((clone $positions)->select('sort_order')->whereColumn('target_id','products.id')->limit(1)); break;
            case 'featured': $q->where('products.is_featured',true); break;
            case 'latest': $q->orderByDesc('products.is_featured')->orderByDesc('products.created_at'); break;
            case 'new_arrivals': $q->orderByDesc('products.created_at'); break;
            case 'trending':
                $views=DB::table('product_engagement_events')->where('event','view')->where('created_at','>=',now()->subDays(30))->whereNotNull('journey_id')->groupBy('product_id')->selectRaw('product_id, COUNT(DISTINCT journey_id) as total');
                $q->whereIn('products.id',(clone $views)->select('product_id'))->orderByDesc(DB::query()->fromSub($views,'sf_rank')->select('total')->whereColumn('sf_rank.product_id','products.id')); break;
            case 'bestsellers': case 'most_ordered':
                $sales=DB::table('order_items')->join('orders','orders.id','=','order_items.order_id')->where('orders.status','delivered')->where('orders.payment_status','paid')->where('orders.refunded_amount',0)->where(fn($s)=>$s->whereNull('orders.source')->orWhere('orders.source','!=','exchange'))->groupBy('order_items.product_id')->selectRaw('order_items.product_id, '.($f['source']==='most_ordered'?'COUNT(DISTINCT order_items.order_id)':'SUM(order_items.quantity)').' as total');
                $q->whereIn('products.id',(clone $sales)->select('product_id'))->orderByDesc(DB::query()->fromSub($sales,'sf_sales')->select('total')->whereColumn('sf_sales.product_id','products.id')); break;
            case 'discounted': case 'best_value':
                $q->where(fn($p)=>$p->where(fn($s)=>$s->whereDoesntHave('variants')->whereColumn('products.compare_price','>','products.price')->where('products.price','>',0))->orWhereHas('variants',fn($v)=>$v->whereColumn('compare_price','>','price')->where('price','>',0)->where('stock_status','instock')->where('stock_quantity','>',0)));
                if ($f['source']==='best_value') $q->orderByRaw('CASE WHEN EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id=products.id) THEN COALESCE((SELECT MAX((v.compare_price-v.price)/NULLIF(v.compare_price,0)) FROM product_variants v WHERE v.product_id=products.id AND v.price>0 AND v.compare_price>v.price AND v.stock_quantity>0 AND v.stock_status=\'instock\'),0) ELSE (products.compare_price-products.price)/NULLIF(products.compare_price,0) END DESC'); break;
            case 'subscription':
                $priority=DB::table('shop_subscriptions')->where('status','active')->whereNotNull('payment_reference')->where('starts_at','<=',now())->where('ends_at','>',now())->where('priority','>',0)->groupBy('shop_id')->selectRaw('shop_id, MAX(priority) as ranking');
                $q->whereHas('shop',fn($s)=>$s->where('vendor_type','third_party'))->whereIn('products.shop_id',(clone $priority)->select('shop_id'))->orderByDesc(DB::query()->fromSub($priority,'sf_priority')->select('ranking')->whereColumn('sf_priority.shop_id','products.shop_id')); break;
        }
        return $q->orderByDesc('products.id')->limit($limit)->get();
    }
    public function directory(string $key,array $ids,int $limit)
    {
        $limit=max(1,min($key==='banners'?5:24,$limit));
        if($key==='banners') return collect($ids)->map(fn($id)=>$this->banner((int)$id))->filter()->take($limit)->values();
        if($key==='instagram') return Product::storefrontVisible()->whereIn('products.id',$ids)->with(['mainImage','images'])->get()->filter(fn($p)=>!empty($p->storefront_image))->sortBy(fn($p)=>array_search($p->id,$ids))->take($limit)->values();
        return app(HomepageFeatures::class)->query($key)->whereIn('id',$ids)->get()->sortBy(fn($p)=>array_search($p->id,$ids))->take($limit)->values();
    }
    public function banner(int $id)
    {
        return DB::table('homepage_banners')->where('id',$id)->where('is_active',true)->where(fn($q)=>$q->whereNull('starts_at')->orWhere('starts_at','<=',now()))->where(fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>',now()))->first();
    }
    public function link(array $raw): string
    {
        $f=StorefrontLayouts::collection($raw);$params=[];
        if ($f['categories']) $params['categories']=$f['categories'];
        foreach(['brands','colors','sizes'] as $k) if ($f[$k] && count($f[$k])<=20) $params[$k]=$f[$k];
        if (in_array($f['source'],['discounted','best_value'],true)) $params['sale']=1;
        if (in_array($f['source'],['bestsellers','most_ordered'],true)) $params['sort']='best-selling';
        return StorefrontPages::route('frontend.products.index',$params);
    }
}
