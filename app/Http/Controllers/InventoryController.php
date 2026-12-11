<?php
namespace App\Http\Controllers;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class InventoryController extends Controller {
 private function context(Request $r): array {
  $admin=$r->routeIs('admin.inventory.*');
  $actor=Auth::guard($admin?'admin':'vendor')->user();
  abort_unless($actor && $actor->is_active && $actor->can($admin?'view_all_products':'view_products'),403);
  if(!$admin) abort_unless($actor->shop_id && $actor->shop && $actor->shop->account_status==='verified',403);
  return [$admin,$actor,$admin?null:$actor->shop_id];
 }
 public function index(Request $r) {
  [$admin,$actor,$shop]=$this->context($r);
  $filter=$r->validate(['status'=>'nullable|in:low,out','q'=>'nullable|string|max:100']);
  $q=Product::query()->when(!$admin,fn($q)=>$q->where('shop_id',$shop));
  if(!empty($filter['q'])) $q->where(fn($q)=>$q->where('name','like','%'.$filter['q'].'%')->orWhere('sku','like','%'.$filter['q'].'%'));
  if(!empty($filter['status'])) {
   $limit=$filter['status']==='out'?0:5;
   $q->where(fn($q)=>$q->where(fn($q)=>$q->whereDoesntHave('variants')->where('track_stock',true)->where('stock_quantity','<=',$limit))->orWhereHas('variants',fn($q)=>$q->where('stock_quantity','<=',$limit)));
  }
  $products=$q->with('variants')->orderBy('id')->paginate(20)->withQueryString();
  $movements=DB::table('checkout_inventory_movements')->when(!$admin,fn($q)=>$q->where('shop_id',$shop))->orderByDesc('id')->paginate(30,['*'],'movements')->withQueryString();
  $canEdit=$actor->can($admin?'edit_all_products':'edit_products');
  return view('management.pages.inventory',compact('admin','products','movements','canEdit'));
 }
 public function adjust(Request $r) {
  [$admin,$actor,$shop]=$this->context($r);
  abort_unless($actor->can($admin?'edit_all_products':'edit_products'),403);
  $d=$r->validate(['product_id'=>'required|integer|min:1','variant_id'=>'nullable|integer|min:1','delta'=>'required|integer|min:-1000000|max:1000000|not_in:0','reason'=>'required|string|max:255']);
  DB::transaction(function()use($admin,$actor,$shop,$d){
   $p=Product::query()->when(!$admin,fn($q)=>$q->where('shop_id',$shop))->lockForUpdate()->findOrFail($d['product_id']);
   $v=!empty($d['variant_id'])?$p->variants()->lockForUpdate()->findOrFail($d['variant_id']):null;
   if(!$v && (!$p->track_stock || $p->variants()->exists())) throw ValidationException::withMessages(['delta'=>'Select a tracked product or its variant.']);
   $stock=$v??$p; $before=(int)$stock->stock_quantity; $after=$before+(int)$d['delta'];
   if($after<0 || $after>2147483647) throw ValidationException::withMessages(['delta'=>'Resulting stock is outside the permitted range.']);
   $stock->update(['stock_quantity'=>$after,'stock_status'=>$after?'instock':'outofstock']);
   DB::table('checkout_inventory_movements')->insert(['shop_id'=>$p->shop_id,'product_id'=>$p->id,'variant_id'=>$v?->id,'order_id'=>null,'quantity_delta'=>$d['delta'],'stock_before'=>$before,'stock_after'=>$after,'reason'=>$d['reason'],'actor_type'=>$admin?'admin':'vendor','actor_id'=>$actor->id,'created_at'=>now()]);
  },3);
  if ($r->expectsJson()) return response()->json(['success'=>true,'message'=>'Stock adjusted.']);
  return back()->with('success','Stock adjusted.');
 }
}
