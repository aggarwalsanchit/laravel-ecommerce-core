<?php
namespace App\Http\Controllers\Vendor;
use App\Http\Controllers\Controller;
use App\Models\Vendor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class DeliverySettingsController extends Controller {
 public function save(Request $request) {
  $vendor=$request->user('vendor');
  abort_unless($vendor?->is_active && $vendor->shop?->isVerified() && $vendor->can('manage_store_settings'),403);
  $data=$request->validate(['pattern'=>['required','regex:/^(?:default|same_district|same_state|other_state|[1-9][0-9]{5}|[1-9][0-9]{0,4}\*)$/D'],'action'=>'required|in:save,remove','serviceable'=>'required_if:action,save|boolean','min_days'=>'required_if:action,save|integer|min:0|max:90','max_days'=>'required_if:action,save|integer|gte:min_days|max:90']);
  DB::transaction(function()use($vendor,$data){
   $shop=Shop::whereKey($vendor->shop_id)->lockForUpdate()->firstOrFail();
   $fresh=$vendor->fresh();
   abort_unless($fresh?->is_active && (int)$fresh->shop_id===(int)$shop->id && $fresh->can('manage_store_settings') && $shop->isVerified() && $shop->vendor_delivery_enabled,403);
   $key=['shop_id'=>$shop->id,'pattern'=>$data['pattern']];
   if($data['action']==='remove') DB::table('storefront_vendor_delivery_policies')->where($key)->delete();
   else DB::table('storefront_vendor_delivery_policies')->upsert([$key+['serviceable'=>$data['serviceable'],'min_days'=>$data['min_days'],'max_days'=>$data['max_days'],'created_at'=>now(),'updated_at'=>now()]],['shop_id','pattern'],['serviceable','min_days','max_days','updated_at']);
  });
  return $request->expectsJson()?response()->json(['success'=>true,'message'=>'Delivery settings saved.']):back()->with('success','Delivery settings saved.');
 }
}
