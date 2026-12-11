<?php
namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\{Product,Category,Brand,Color,Size};
use App\Models\Vendor\Shop;
use App\Services\{StorefrontProductDesigns,StorefrontCardData,CheckoutService,StorefrontSearch};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StorefrontCatalogController extends Controller
{
    public function index(Request $request, StorefrontCardData $cards) { return $this->catalog($request,$cards); }
    public function shop(Request $request, string $slug, StorefrontCardData $cards) {
        $shop=Shop::where('shop_slug',$slug)->where('account_status','verified')->firstOrFail();
        return $this->catalog($request,$cards,$shop);
    }
    private function catalog(Request $request, StorefrontCardData $cards, ?Shop $shop=null) {
        $d=$request->validate(['q'=>'nullable|string|max:150','category'=>'nullable|integer|min:1','categories'=>'nullable|array|max:100','categories.*'=>'integer|min:1|distinct','brand'=>'nullable|integer|min:1','brands'=>'nullable|array|max:20','brands.*'=>'integer|min:1|distinct','colors'=>'nullable|array|max:20','colors.*'=>'integer|min:1|distinct','sizes'=>'nullable|array|max:20','sizes.*'=>'integer|min:1|distinct','min'=>'nullable|numeric|min:0|max:999999999','max'=>'nullable|numeric|min:0|max:999999999','availability'=>'nullable|in:in,out','stock'=>'nullable|array|max:2','stock.*'=>'in:in,out|distinct','sale'=>'nullable|boolean','sort'=>['nullable',Rule::in(['latest','best-selling','a-z','z-a','price_asc','price_desc'])],'layout'=>'nullable|in:2,3,list','page'=>'nullable|integer|min:1|max:100000']);
        if(isset($d['min'],$d['max']) && $d['max']<$d['min'])throw \Illuminate\Validation\ValidationException::withMessages(['max'=>'Maximum price must be at least the minimum price.']);
        $q=Product::storefrontVisible()->with(['shop','mainImage','images','variants.color','variants.size'])->withApprovedRatingSummary();
        if($shop)$q->where('products.shop_id',$shop->id);
        $catalogScope=Product::storefrontVisible();
        if($shop)$catalogScope->where('products.shop_id',$shop->id);
        $tree=Category::active()->orderBy('order')->orderBy('name')->get(['id','name','parent_id']);
        $children=$tree->groupBy(fn($c)=>(int)$c->parent_id);
        $descendants=function(int $id)use($children){
            $seen=[];$pending=[$id];
            while($pending){$current=array_pop($pending);if(isset($seen[$current]))continue;$seen[$current]=true;foreach($children->get($current,collect()) as $child)$pending[]=(int)$child->id;}
            return array_keys($seen);
        };
        $categoryFilter=static function($builder,array $ids){$builder->where(fn($b)=>$b->whereIn('products.primary_category_id',$ids)->orWhereHas('categories',fn($c)=>$c->whereIn('categories.id',$ids)->where('categories.status',true)->where('categories.approval_status','approved')));};
        $searchIntent=[];
        if(trim((string)($d['q']??''))!==''){$searchIntent=StorefrontSearch::filter($q,$d['q'],$d);StorefrontSearch::remember($request,$d['q']);}
        // Search constraints already combine color, size, price and stock on a single variant.
        if($searchIntent)StorefrontSearch::filter($catalogScope,$d['q']);
        $categorySelection=array_values(array_unique(array_map('intval',array_merge($d['categories']??[],empty($d['category'])?[]:[$d['category']]))));
        if($categorySelection){$ids=[];foreach($categorySelection as $id){if($tree->contains('id',$id))$ids=array_merge($ids,$descendants($id));}$categoryFilter($q,array_values(array_unique($ids)));}
        $stockSelection=array_values(array_unique(array_merge($d['stock']??[],empty($d['availability'])?[]:[$d['availability']])));
        $brandIds=array_unique(array_merge($d['brands']??[],empty($d['brand'])?[]:[$d['brand']]));
        if($brandIds)$q->whereHas('brand',fn($b)=>$b->whereIn('brands.id',$brandIds)->where('status',true));
        if(!$searchIntent && (!empty($d['colors']) || !empty($d['sizes'])))$q->whereHas('variants',function($v)use($d){
            if(!empty($d['colors']))$v->whereHas('color',fn($c)=>$c->whereIn('colors.id',$d['colors'])->where('status',true)->where('approval_status','approved'));
            if(!empty($d['sizes']))$v->whereHas('size',fn($s)=>$s->whereIn('sizes.id',$d['sizes'])->where('status',true)->where('approval_status','approved'));
        });
        $listedPrice="COALESCE((SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id=products.id AND pv.stock_status='instock' AND pv.stock_quantity>0),(SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id=products.id),products.price)";
        if(!$searchIntent && isset($d['min']))$q->whereRaw($listedPrice.' >= ?',[$d['min']]);
        if(!$searchIntent && isset($d['max']))$q->whereRaw($listedPrice.' <= ?',[$d['max']]);
        // Use the same conservative hold semantics as CheckoutReservations; checkout still revalidates.
        $available=function($p){$p->where(function($s){$s->whereDoesntHave('variants')->where('products.stock_status','instock')->where(function($t){$t->where('products.track_stock',false)->orWhereRaw('products.stock_quantity > COALESCE((SELECT SUM(r.quantity) FROM checkout_stock_reservations r WHERE r.product_id=products.id AND r.variant_key=0),0)');});})->orWhereHas('variants',fn($v)=>$v->where('stock_status','instock')->whereRaw('product_variants.stock_quantity > COALESCE((SELECT SUM(r.quantity) FROM checkout_stock_reservations r WHERE r.product_id=product_variants.product_id AND r.variant_key=product_variants.id),0)'));};
        if(!$searchIntent && $stockSelection===['in'])$q->where($available);
        if(!$searchIntent && $stockSelection===['out'])$q->whereNot($available);
        if(!empty($d['sale']))$q->where(fn($sale)=>$sale->where(fn($simple)=>$simple->whereDoesntHave('variants')->whereColumn('products.compare_price','>','products.price')->where('products.price','>',0))->orWhereHas('variants',fn($v)=>$v->whereColumn('compare_price','>','price')->where('price','>',0)));
        switch($d['sort']??'latest'){
            case 'price_asc':$q->orderByRaw($listedPrice.' ASC');break;
            case 'price_desc':$q->orderByRaw($listedPrice.' DESC');break;
            case 'a-z':$q->orderBy('products.name');break;
            case 'z-a':$q->orderByDesc('products.name');break;
            case 'best-selling':$sales=DB::table('order_items')->join('orders','orders.id','=','order_items.order_id')->where('orders.status','delivered')->where('orders.payment_status','paid')->groupBy('order_items.product_id')->selectRaw('order_items.product_id,SUM(GREATEST(order_items.quantity-COALESCE(order_items.quantity_refunded,0),0)) AS units');$q->leftJoinSub($sales,'sf_sales',fn($j)=>$j->on('products.id','=','sf_sales.product_id'))->orderByRaw('COALESCE(sf_sales.units,0) DESC');break;
            default:if($searchIntent)StorefrontSearch::rank($q,$d['q'],$searchIntent);$q->orderByDesc('products.created_at');
        }
        $products=$q->orderByDesc('products.id')->paginate(9)->withQueryString();
        if($products->currentPage()>$products->lastPage())return redirect()->to($products->url($products->lastPage()));
        $sfCards=$cards->forProducts($products->getCollection(),StorefrontSearch::matchingVariants($products->getCollection(),$searchIntent));
        // Facets cover the visible catalog (and the selected seller), not unrelated seeded attributes.
        $menu=\App\Services\StorefrontMenu::instance();
        $config=$menu->shopCategories();
        $directory=$config['mode']==='level'?$menu->categoryChoices():[];
        $categories=$tree->filter(fn($c)=>match($config['mode']) {
            'selected'=>in_array((int)$c->id,$config['ids'],true),
            'level'=>($directory[$c->id]['level']??0)===$config['level'],
            'all'=>true,
            default=>$c->parent_id===null,
        })->values();
        // Keep an explicitly linked category visible and removable, even outside configured facets.
        $categories=$categories->concat($tree->whereIn('id',$categorySelection))->unique('id')->values();
        $categoryNames=$tree->pluck('name','id')->all();$categoryCounts=[];$selectedRoots=[];
        foreach($categories as $category){$ids=$descendants((int)$category->id);$countQuery=clone $catalogScope;$categoryFilter($countQuery,$ids);$categoryCounts[$category->id]=$countQuery->count();if(in_array((int)$category->id,$categorySelection,true))$selectedRoots[]=(int)$category->id;}
        $stockCount=(clone $catalogScope)->where($available)->count();
        $availabilityCounts=['in'=>$stockCount,'out'=>(clone $catalogScope)->count()-$stockCount];
        $priceMax=max(1,(int)ceil((float)((clone $catalogScope)->selectRaw('MAX('.$listedPrice.') AS sf_max_price')->first()?->sf_max_price??0)),(int)ceil((float)($d['max']??0)),(int)ceil((float)($d['min']??0)));
        $visibleIds=(clone $catalogScope)->reorder()->select('products.id');
        $variantScope=DB::table('product_variants')->whereIn('product_id',clone $visibleIds);
        $brands=Brand::where('status',true)->whereIn('id',(clone $catalogScope)->reorder()->select('products.brand_id'))->orderBy('name')->get(['id','name']);
        $colors=Color::where('status',true)->where('approval_status','approved')->whereIn('id',(clone $variantScope)->select('color_id'))->orderBy('name')->get(['id','name','code']);
        $sizes=Size::where('status',true)->where('approval_status','approved')->whereIn('id',(clone $variantScope)->select('size_id'))->orderBy('name')->get(['id','name'])->sortBy(fn($size)=>[array_search(strtoupper($size->name),['XXS','XS','S','M','L','XL','XXL','2XL','3XL','4XL'],true)===false?100:array_search(strtoupper($size->name),['XXS','XS','S','M','L','XL','XXL','2XL','3XL','4XL'],true),$size->name])->values();
        $action=$shop?route('frontend.storefront.shops.show',$shop->shop_slug):route('frontend.storefront.products.index');
        return response()->view($request->header('X-Storefront-Fragment')==='catalog' ? 'storefront.catalog.shop-content' : 'storefront.catalog.index',compact('products','sfCards','categories','brands','colors','sizes','shop','d','action','categoryCounts','selectedRoots','categorySelection','categoryNames','stockSelection','availabilityCounts','priceMax'))->header('Cache-Control','private, no-store')->header('Vary','X-Storefront-Fragment');
    }
    public function quick(Product $product, StorefrontProductController $details, ProductController $legacy, \App\Services\StorefrontLayouts $layouts, \App\Services\HomepageSections $sections, StorefrontProductDesigns $designs) {
        return $details->show($product,$legacy,$layouts,$sections,$designs,true);
    }
    private function cartLines(CheckoutService $checkout): array {
        $cart=[];$invalid=[];
        foreach((array)session('cart',[]) as $key=>$item){try{$cart[$key]=$checkout->line($item);}catch(\Illuminate\Validation\ValidationException $e){$invalid[$key]=$item;}}
        return [$cart,$invalid];
    }
    public function cart(CheckoutService $checkout, StorefrontCardData $cards) {
        [$cart,$invalid]=$this->cartLines($checkout);
        $total=collect($cart)->sum(fn($line)=>$line['paise']*$line['qty']);
        $shipping=\App\Services\BasicShipping::quote($cart);
        $shopIds=collect($cart)->pluck('product.shop_id')->unique();
        $threshold=null;
        if($shopIds->count()===1 && !$invalid)$threshold=Shop::whereKey($shopIds->first())->value('free_shipping_threshold_paise');
        $recommendations=Product::storefrontVisible()->whereNotIn('id',collect($cart)->pluck('id'))->with(['mainImage','images'])->orderByDesc('is_featured')->latest('id')->limit(4)->get();
        $sfCards=$cards->forProducts($recommendations);
        $countries=\App\Models\Country::active()->with(['states'=>fn($q)=>$q->active()->orderBy('name')->select('id','country_id','name')])->orderBy('name')->get(['id','name','iso2']);
        $selectedCountry=$countries->firstWhere('iso2','IN')??$countries->first();
        return response()->view('storefront.catalog.cart-drawer-content',compact('cart','invalid','total','shipping','recommendations','threshold','sfCards','countries','selectedCountry'))->header('Cache-Control','private, no-store');
    }
    public function saveNote(Request $request) {
        $data=$request->validate(['note'=>'nullable|string|max:1000']);
        abort_if(!session('cart'),422,'Your cart is empty.');
        $request->session()->put('sf_cart_note',trim((string)($data['note']??'')));
        return response()->json(['ok'=>true,'message'=>'Note saved.']);
    }
    public function estimateShipping(Request $request, CheckoutService $checkout) {
        $data=$request->validate(['country'=>'required|integer|min:1','state'=>'nullable|integer|min:1','postal_code'=>'required|string|max:30']);
        $country=\App\Models\Country::active()->findOrFail($data['country']);
        $states=$country->states()->active();
        if((isset($data['state']) && !(clone $states)->whereKey($data['state'])->exists()) || (!isset($data['state']) && $states->exists()))throw \Illuminate\Validation\ValidationException::withMessages(['state'=>'Choose a valid state.']);
        if($country->iso2==='IN' && !preg_match('/^[1-9][0-9]{5}$/D',trim($data['postal_code'])))throw \Illuminate\Validation\ValidationException::withMessages(['postal_code'=>'Enter a valid six-digit PIN code.']);
        [$cart,$invalid]=$this->cartLines($checkout);
        if(!$cart || $invalid)$checkout->fail('Review unavailable items in your cart before estimating shipping.');
        $fee=array_sum(array_column(\App\Services\BasicShipping::quote($cart),'fee'));
        return response()->json(['ok'=>true,'formatted'=>'₹'.number_format($fee/100,2)]);
    }
}
