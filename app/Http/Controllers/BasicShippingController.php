<?php
namespace App\Http\Controllers;
use App\Models\Vendor\Shop;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class BasicShippingController extends Controller {
 private function admin():void {abort_unless(auth('admin')->user()?->hasRole('super_admin'),403);}
 private function vendor():Shop {$v=auth('vendor')->user();abort_unless($v?->is_active && $v->shop?->isVerified() && $v->can('manage_store_settings'),403);return $v->shop;}
 public function index(){ $this->admin();return view('management.pages.basic-shipping',['shops'=>Shop::orderBy('id')->paginate(20)]); }
 public function adminSave(Request $r,Shop $shop){$this->admin();return $this->save($r,$shop);}
 public function vendorSave(Request $r){return $this->save($r,$this->vendor());}
 private function save(Request $r,Shop $shop){$d=$r->validate(['exchanges_enabled'=>'sometimes|boolean','exchange_days'=>'sometimes|required|integer|min:1|max:30','shipping_fee'=>'required|numeric|decimal:0,2|min:0|max:100000','free_threshold'=>'nullable|numeric|decimal:0,2|min:0.01|max:10000000']);DB::transaction(function()use($shop,$d){$s=Shop::lockForUpdate()->findOrFail($shop->id);if(isset($d['exchanges_enabled'],$d['exchange_days']))$s->forceFill(['exchanges_enabled'=>$d['exchanges_enabled'],'exchange_days'=>$d['exchange_days']])->save();$s->forceFill(['shipping_fee_paise'=>(int)round($d['shipping_fee']*100),'free_shipping_threshold_paise'=>isset($d['free_threshold'])?(int)round($d['free_threshold']*100):null])->save();});if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Shipping settings saved.']); return back()->with('success','Shipping settings saved.');}
 public function adminTracking(Request $r,Order $order){abort_unless(auth('admin')->user()?->can('update_all_orders'),403);return $this->tracking($r,$order);}
 public function vendorTracking(Request $r,Order $order){$v=auth('vendor')->user();abort_unless($v?->is_active && $v->shop?->isVerified() && $v->can('update_order_status') && (int)$v->shop_id===(int)$order->shop_id,404);return $this->tracking($r,$order);}
 private function tracking(Request $r,Order $order){$d=$r->validate(['carrier'=>'required|string|max:100','tracking_number'=>'required|string|max:100','tracking_url'=>'nullable|url:https|max:255','estimated_delivery_at'=>'nullable|date_format:Y-m-d']);DB::transaction(function()use($order,$d){$o=Order::lockForUpdate()->findOrFail($order->id);abort_unless(in_array($o->status,['packed','shipped','out_for_delivery']),422,'Order is not ready for tracking.');$existing=$o->shipments()->get();abort_if($existing->count()>1 || ($existing->count()===1 && $existing->first()->service_level!=='manual'),422,'Existing shipment requires separate management.');$o->shipments()->updateOrCreate(['service_level'=>'manual'],$d);});if ($r->expectsJson()) return response()->json(['success'=>true,'message'=>'Tracking saved.']);return back()->with('success','Tracking saved.');}
}
