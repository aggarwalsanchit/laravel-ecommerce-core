<?php
namespace App\Http\Controllers\Vendor;
use App\Http\Controllers\Controller;
use App\Models\Discount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class ShopCouponController extends Controller {
 private function shop(string $permission): int { $v=auth('vendor')->user(); abort_unless($v && $v->can($permission) && $v->shop_id,403); return (int)$v->shop_id; }
 public function index(){ $id=$this->shop('view_discounts'); $coupons=Discount::withoutGlobalScope('platform_coupons')->where('shop_id',$id)->latest()->paginate(20); $stats=DB::table('checkout_coupon_redemptions as r')->join('discounts as d','d.id','=','r.discount_id')->where('d.shop_id',$id)->selectRaw('count(*) as uses, coalesce(sum(r.amount_paise),0) as savings')->first(); return view('management.pages.shop-coupons',compact('coupons','stats')); }
 public function store(Request $r){$id=$this->shop('create_discounts');$r->merge(['code'=>strtoupper(trim((string)$r->input('code')))]);$d=$r->validate(['name'=>'required|string|max:150','code'=>['required','alpha_dash:ascii','max:100',Rule::unique('discounts','code')],'discount_type'=>'required|in:percentage,fixed_amount','discount_value'=>'required|numeric|min:0.01|max:99999999.99','min_purchase_amount'=>'nullable|numeric|min:0|max:99999999.99','total_usage_limit'=>'nullable|integer|min:1|max:1000000','max_usage_per_user'=>'nullable|integer|min:1|max:1000000','end_date'=>'nullable|date|after:now']); if($d['discount_type']==='percentage' && $d['discount_value']>100) throw \Illuminate\Validation\ValidationException::withMessages(['discount_value'=>'Percentage cannot exceed 100.']); $coupon=new Discount($d);$coupon->shop_id=$id;$coupon->is_automatic=$r->boolean('is_automatic');$coupon->target_type='all_products';$coupon->status=true;$coupon->save();return back()->with('success','Coupon created.');}
 public function disable(int $coupon){$id=$this->shop('edit_discounts');DB::transaction(function()use($id,$coupon){$d=Discount::withoutGlobalScope('platform_coupons')->where('shop_id',$id)->lockForUpdate()->findOrFail($coupon);$d->update(['status'=>false]);});return back()->with('success','Coupon disabled.');}
}
