<?php
namespace App\Http\Controllers\Vendor;
use App\Http\Controllers\Controller;
use App\Models\{Discount,Product};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class ShopCouponController extends Controller {
 private function shop(string $permission): int { $v=auth('vendor')->user(); abort_unless($v && $v->can($permission) && $v->shop_id,403); return (int)$v->shop_id; }
 public function index(){ $id=$this->shop('view_discounts'); $coupons=Discount::withoutGlobalScope('platform_coupons')->where('shop_id',$id)->latest()->paginate(20); $stats=DB::table('checkout_coupon_redemptions as r')->join('discounts as d','d.id','=','r.discount_id')->where('d.shop_id',$id)->selectRaw('count(*) as uses, coalesce(sum(r.amount_paise),0) as savings')->first(); $products=Product::where('shop_id',$id)->where('status',true)->orderBy('name')->get(['id','name']);return view('management.pages.shop-coupons',compact('coupons','stats','products')); }
 public function store(Request $r){$id=$this->shop('create_discounts');$r->merge(['code'=>strtoupper(trim((string)$r->input('code')))]);$d=$r->validate(['name'=>'required|string|max:150','code'=>['required','alpha_dash:ascii','max:100',Rule::unique('discounts','code')],'discount_type'=>'required|in:percentage,fixed_amount,buy_x_get_y','discount_value'=>'required_unless:discount_type,buy_x_get_y|nullable|numeric|min:0.01|max:99999999.99','product_id'=>'nullable|integer|min:1','catalog_target'=>'nullable|string|max:100','buy_quantity'=>'required_if:discount_type,buy_x_get_y|nullable|integer|min:1|max:999','get_quantity'=>'required_if:discount_type,buy_x_get_y|nullable|integer|min:1|max:999','min_purchase_amount'=>'nullable|numeric|min:0|max:99999999.99','total_usage_limit'=>'nullable|integer|min:1|max:1000000','max_usage_per_user'=>'nullable|integer|min:1|max:1000000','start_date'=>'nullable|date','end_date'=>['nullable','date','after:now',...($r->filled('start_date')?['after:start_date']:[])]]); if($d['discount_type']==='percentage' && $d['discount_value']>100) throw \Illuminate\Validation\ValidationException::withMessages(['discount_value'=>'Percentage cannot exceed 100.']); if(!empty($d['product_id']) && !Product::where('shop_id',$id)->where('status',true)->whereKey($d['product_id'])->exists())throw \Illuminate\Validation\ValidationException::withMessages(['product_id'=>'Select an active product from your own shop.']);if($d['discount_type']==='buy_x_get_y' && $d['buy_quantity']+$d['get_quantity']>1000)throw \Illuminate\Validation\ValidationException::withMessages(['buy_quantity'=>'Combined quantity must not exceed 1000.']);$target=$d['product_id']??null;$type=$target?'products':'all_products';$ids=$target?[(int)$target]:null;
 $catalog=$d['catalog_target']??'';unset($d['catalog_target'],$d['product_id']);
 if($catalog!==''){
  $parts=explode(':',$catalog);$type=$parts[0];$value=$parts[1]??'';$models=['categories'=>\App\Models\Category::class,'brands'=>\App\Models\Brand::class,'colors'=>\App\Models\Color::class,'sizes'=>\App\Models\Size::class];
  if(!ctype_digit($value) || $target)throw \Illuminate\Validation\ValidationException::withMessages(['catalog_target'=>'Choose one catalog target or one product.']);
  if($type==='custom_attributes'){$attr=\App\Models\Attribute::where('status',true)->find($value);$val=$parts[2]??'';if(!$attr||!ctype_digit($val)||!$attr->values()->where('status',true)->whereKey($val)->exists())throw \Illuminate\Validation\ValidationException::withMessages(['catalog_target'=>'Invalid attribute value.']);$ids=['attribute_id'=>(int)$value,'attribute_value_ids'=>[(int)$val]];}
  elseif(isset($models[$type]) && $models[$type]::where('status',true)->whereKey($value)->exists())$ids=[(int)$value];
  else throw \Illuminate\Validation\ValidationException::withMessages(['catalog_target'=>'Invalid catalog target.']);
 }
 if($d['discount_type']==='buy_x_get_y' && !$ids)throw \Illuminate\Validation\ValidationException::withMessages(['catalog_target'=>'Select a product or catalog target.']);if($d['discount_type']==='buy_x_get_y')$d['discount_value']=null;else {$d['buy_quantity']=null;$d['get_quantity']=null;} $coupon=new Discount($d);$coupon->shop_id=$id;$coupon->is_automatic=$r->boolean('is_automatic');$coupon->target_type=$type;$coupon->target_ids=$ids;$coupon->status=true;$coupon->save();return back()->with('success','Discount created.');}
 public function update(Request $r,int $coupon){
  $id=$this->shop('edit_discounts');
  $d=$r->validate(['name'=>'required|string|max:150','description'=>'nullable|string|max:2000']);
  DB::transaction(function()use($id,$coupon,$d){
   $offer=Discount::withoutGlobalScope('platform_coupons')->where('shop_id',$id)->lockForUpdate()->findOrFail($coupon);
   $offer->update($d);
  });
  return back()->with('success','Discount details updated. Financial terms are unchanged.');
 }
 public function enable(int $coupon){$id=$this->shop('edit_discounts');DB::transaction(function()use($id,$coupon){$d=Discount::withoutGlobalScope('platform_coupons')->where('shop_id',$id)->lockForUpdate()->findOrFail($coupon);if($d->end_date && now()->gte($d->end_date))throw \Illuminate\Validation\ValidationException::withMessages(['end_date'=>'Expired discounts cannot be enabled. Create a new offer.']);$d->update(['status'=>true]);});return back()->with('success','Discount enabled.');}
 public function disable(int $coupon){$id=$this->shop('edit_discounts');DB::transaction(function()use($id,$coupon){$d=Discount::withoutGlobalScope('platform_coupons')->where('shop_id',$id)->lockForUpdate()->findOrFail($coupon);$d->update(['status'=>false]);});return back()->with('success','Discount disabled.');}
}
