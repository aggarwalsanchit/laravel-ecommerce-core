<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Services\{ProductEngagement,EngagementDimensions,EngagementReports};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class EngagementController extends Controller {
 public function share(Request $r,int $id,ProductEngagement $s){$d=$r->validate(['platform'=>'required|in:facebook,whatsapp,threads,x,telegram,pinterest,native,copy','variant_id'=>'nullable|integer']);$p=Product::storefrontVisible()->findOrFail($id);if(isset($d['variant_id']))$p->variants()->findOrFail($d['variant_id']);$s->tryRecord($p,'share_attempt',$d['variant_id']??null,$d['platform']);return response()->noContent();}
 public function interaction(Request $r,int $id,ProductEngagement $s){
  $d=$r->validate(['event'=>'required|in:product_click,variant_select,attribute_click','variant_id'=>'required_if:event,variant_select|nullable|integer|min:1','previous_variant_id'=>'nullable|integer|min:1','attribute_row_id'=>'required_if:event,attribute_click|nullable|integer|min:1']);$p=Product::storefrontVisible()->findOrFail($id);
  if($d['event']==='product_click')$s->tryRecord($p,'product_click');
  elseif($d['event']==='attribute_click'){$row=$p->attributeValues()->findOrFail($d['attribute_row_id']);$s->tryRecord($p,'attribute_click',attributeRow:$row->id);}
  else{$v=$p->variants()->findOrFail($d['variant_id']);$old=isset($d['previous_variant_id'])?$p->variants()->findOrFail($d['previous_variant_id']):null;if($old?->id===$v->id)return response()->noContent();foreach(EngagementDimensions::selections($old?->color_id===null?null:(int)$old->color_id,$old?->size_id===null?null:(int)$old->size_id,$v->color_id===null?null:(int)$v->color_id,$v->size_id===null?null:(int)$v->size_id) as $event)$s->tryRecord($p,$event,$v->id);}
  return response()->noContent();
 }
 public function analytics(Request $r,EngagementReports $reports){
  $vendor=$r->routeIs('vendor.*');$actor=$r->user($vendor?'vendor':'admin');abort_unless($actor && $actor->can($vendor?'view_analytics':'view_reports'),403);$shop=$vendor?(int)$actor->shop_id:null;abort_if($vendor&&!$shop,403);
  $d=$r->validate(['days'=>'nullable|integer|min:1|max:90','dimension'=>'nullable|in:product,category,brand,variant,color,size,attribute,platform','shop_id'=>'nullable|integer|min:1']);if(!$vendor && isset($d['shop_id'])){$shop=(int)$d['shop_id'];abort_unless(DB::table('shops')->where('id',$shop)->exists(),404);}$shopName=$shop!==null?DB::table('shops')->where('id',$shop)->value('shop_name'):null;$days=(int)($d['days']??30);$dimension=$d['dimension']??'product';$from=today()->subDays($days-1);$to=today()->addDay();
  $q=$reports->events($from,$to,$shop);$totals=(clone $q)->selectRaw('event, COUNT(*) as total')->groupBy('event')->pluck('total','event');$pending=(clone $q)->whereNull('aggregated_at')->count();
  $rollups=$reports->rollups($from,$to,$shop);$dim=(clone $rollups)->where('dimension',$dimension);$rows=[];
  // Paginate top dimension keys using sums, then retrieve all event columns for those keys only.
  $keys=(clone $dim)->select('dimension_key')->selectRaw('MAX(dimension_label) AS label, SUM(event_count) AS total')->groupBy('dimension_key')->orderByDesc('total')->orderBy('dimension_key')->paginate(30)->withQueryString();
  $entries=(clone $dim)->whereIn('dimension_key',$keys->pluck('dimension_key'))->select('dimension_key','event')->selectRaw('SUM(event_count) AS total, SUM(quantity) AS quantity, SUM(quantity_events) AS quantity_events, SUM(amount_paise) AS amount_paise, SUM(amount_events) AS amount_events, SUM(rating_sum) AS rating_sum, SUM(rating_events) AS rating_events')->groupBy('dimension_key','event')->get()->groupBy('dimension_key');
  foreach($keys as $key)$rows[$key->dimension_key]=$entries->get($key->dimension_key,collect())->keyBy('event');
  $trends=(clone $rollups)->where('dimension','all')->select('date','event')->selectRaw('SUM(event_count) AS total')->groupBy('date','event')->orderBy('date')->get()->groupBy('date');
  $funnel=$reports->funnel($from,$to,$shop);$w=DB::table('wishlists')->join('products','products.id','=','wishlists.product_id')->whereNull('products.deleted_at');if($shop!==null)$w->where('products.shop_id',$shop);$saved=$w->count();
  $products=Product::query()->when($shop!==null,fn($q)=>$q->where('shop_id',$shop));$reviews=DB::table('product_ratings')->whereIn('product_id',(clone $products)->select('id'));$questions=DB::table('product_questions')->whereIn('product_id',(clone $products)->select('id'));
  $reviewStats=['approved'=>(clone $reviews)->where('is_approved',true)->count(),'hidden'=>(clone $reviews)->where('is_approved',false)->count(),'average'=>(clone $reviews)->where('is_approved',true)->whereBetween('rating',[1,5])->avg('rating')];$ratingDistribution=(clone $reviews)->where('is_approved',true)->whereBetween('rating',[1,5])->select('rating')->selectRaw('COUNT(*) AS total')->groupBy('rating')->pluck('total','rating');
  $questionStats=['approved'=>(clone $questions)->where('is_approved',true)->count(),'hidden'=>(clone $questions)->where('is_approved',false)->count(),'unanswered'=>(clone $questions)->where('is_answered',false)->count()];
  $compared=(clone $q)->where('event','compare_add')->select('product_id')->selectRaw('COUNT(*) AS total')->groupBy('product_id')->orderByDesc('total')->orderBy('product_id')->limit(10)->get();$names=(clone $products)->whereIn('id',$compared->pluck('product_id'))->pluck('name','id');
  return view('management.pages.engagement',compact('reviewStats','questionStats','ratingDistribution','compared','names','totals','rows','keys','trends','funnel','days','dimension','saved','pending','vendor','shop','shopName'));
 }
}
