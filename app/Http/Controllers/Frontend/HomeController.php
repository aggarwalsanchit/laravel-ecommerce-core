<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\{HomepageSections,HomepageFeatures};
use Illuminate\Support\Facades\DB;
class HomeController extends Controller {
 public function index(HomepageSections $config,HomepageFeatures $featured){
  $settings=\App\Models\WebsiteSetting::current();
  $mode=$settings?->frontend_display_mode ?? 'laravel';
  if($mode==='coming_soon') return response()->view('frontend.coming-soon',compact('settings'))->header('X-Robots-Tag','noindex, nofollow')->header('Cache-Control','private, no-store');
  if($mode==='storefront' && config('storefront.enabled')) {
   $layouts=app(\App\Services\StorefrontLayouts::class);
   if($layouts->available($layouts->catalog())) return redirect()->route('frontend.storefront.home');
  }
  $sections=$config->all()->filter(fn($s)=>$s->enabled);
  $data=$this->sectionData($sections,$featured);
  return view('frontend.home',compact('sections','data'));
 }
 public function sectionData($sections,HomepageFeatures $featured,bool $paginateLatest=true):array {
  $data=[];$now=now();
  foreach($sections as $s){$key=$s->section_key;$limit=max(1,min($key==='banners'?5:24,(int)$s->item_limit));
   if($key==='banners'){$data[$key]=DB::table('homepage_banners')->where('is_active',true)->where(fn($q)=>$q->whereNull('starts_at')->orWhere('starts_at','<=',$now))->where(fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>',$now))->orderBy('sort_order')->orderBy('id')->limit($limit)->get();continue;}
   if(in_array($key,HomepageFeatures::KINDS,true)){$data[$key]=$featured->selected($key,$limit);continue;}
   $q=Product::storefrontVisible()->with(['shop','mainImage','images'])->withApprovedRatingSummary();
   if($key==='discounted'){$q->whereDoesntHave('variants')->whereColumn('products.compare_price','>','products.price')->where('products.price','>',0);}
   if($key==='latest'){$q->orderByDesc('is_featured')->latest()->orderByDesc('id');$data[$key]=$paginateLatest?$q->paginate($limit):$q->limit($limit)->get();continue;}
   if($key==='bestsellers'){$sales=DB::table('order_items')->join('orders','orders.id','=','order_items.order_id')->where('orders.status','delivered')->where('orders.payment_status','paid')->where('orders.refunded_amount',0)->where(fn($q)=>$q->whereNull('orders.source')->orWhere('orders.source','!=','exchange'))->groupBy('order_items.product_id')->selectRaw('order_items.product_id, SUM(order_items.quantity) as units');$q->joinSub($sales,'homepage_sales',fn($j)=>$j->on('products.id','=','homepage_sales.product_id'))->select('products.*')->withApprovedRatingSummary()->orderByDesc('homepage_sales.units');}
   if($key==='subscription'){$priority=DB::table('shop_subscriptions')->where('status','active')->whereNotNull('payment_reference')->where('starts_at','<=',$now)->where('ends_at','>',$now)->where('priority','>',0)->groupBy('shop_id')->selectRaw('shop_id, MAX(priority) as ranking');$q->whereHas('shop',fn($q)=>$q->where('vendor_type','third_party'))->whereIn('products.shop_id',(clone $priority)->select('shop_id'))->orderByDesc(DB::query()->fromSub($priority,'hp')->select('ranking')->whereColumn('hp.shop_id','products.shop_id')->limit(1));}
   $data[$key]=$q->orderByDesc('products.id')->limit($limit)->get();
  }
  return $data;
 }
}
