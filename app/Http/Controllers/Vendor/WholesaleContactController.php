<?php
namespace App\Http\Controllers\Vendor;
use App\Http\Controllers\Controller;
use App\Models\{Product,Category,Size,Color,Attribute,AttributeValue};
use App\Services\StorefrontWholesaleContacts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Validation\{Rule,ValidationException};
final class WholesaleContactController extends Controller {
 private function shop(): int {$u=auth('vendor')->user();abort_unless($u?->is_active && $u->shop?->isVerified() && $u->can('edit_products'),403);abort_unless(Schema::hasTable('shop_wholesale_contacts'),409,'Run the wholesale contact migration.');return (int)$u->shop_id;}
 private function options(int $shop,string $scope,?string $search=null,?int $id=null){
  $q=match($scope){'product'=>Product::where('shop_id',$shop),'category'=>Category::active(),'size'=>Size::active(),'color'=>Color::active(),'attribute'=>Attribute::active(),'attribute_value'=>AttributeValue::active()->whereHas('attribute',fn($q)=>$q->active()),default=>null};
  if(!$q)return collect();$field=$scope==='attribute_value'?'value':'name';
  return $q->when($id!==null,fn($q)=>$q->whereKey($id))->when($search!==null && $search!=='',fn($q)=>$q->where($field,'like','%'.$search.'%'))->orderBy($field)->limit(100)->get()->map(fn($r)=>['id'=>$r->id,'name'=>$scope==='attribute_value'?($r->attribute?->name.' — '.($r->label?:$r->value)):$r->name]);
 }
 public function index(Request $r){
  $shop=$this->shop();
  $input=$r->validate(['product_id'=>'nullable|integer|min:1']);
  $selectedProduct=isset($input['product_id'])?Product::where('shop_id',$shop)->findOrFail($input['product_id']):null;
  $rules=DB::table('shop_wholesale_contacts')->where('shop_id',$shop)->orderBy('id')->get();
  $scopes=StorefrontWholesaleContacts::SCOPES;
  $productNames=Product::where('shop_id',$shop)->whereIn('id',$rules->where('scope','product')->pluck('target_id'))->pluck('name','id');
  $selectedRule=$selectedProduct?$rules->first(fn($rule)=>$rule->scope==='product'&&(int)$rule->target_id===(int)$selectedProduct->id):null;
  return view('management.pages.wholesale-contacts',compact('rules','scopes','selectedProduct','selectedRule','productNames'));
 }
 public function search(Request $r){$shop=$this->shop();$d=$r->validate(['scope'=>['required',Rule::in(array_keys(StorefrontWholesaleContacts::SCOPES))],'q'=>'nullable|string|max:100']);return response()->json(['items'=>$this->options($shop,$d['scope'],$d['q']??null)]);}
 public function save(Request $r){$shop=$this->shop();$d=$r->validate(['scope'=>['required',Rule::in(array_keys(StorefrontWholesaleContacts::SCOPES))],'target_id'=>'nullable|integer|min:1','phone'=>['required','regex:/^\+[1-9][0-9]{7,14}$/D'],'consent'=>'accepted']);$target=$d['scope']==='all'?0:(int)($d['target_id']??0);if($d['scope']!=='all' && !$this->options($shop,$d['scope'],null,$target)->count())throw ValidationException::withMessages(['target_id'=>'Choose a valid target.']);DB::table('shop_wholesale_contacts')->upsert([['shop_id'=>$shop,'scope'=>$d['scope'],'target_id'=>$target,'phone'=>$d['phone'],'created_at'=>now(),'updated_at'=>now()]],['shop_id','scope','target_id'],['phone','updated_at']);if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Wholesale contact saved.']); return back()->with('success','Wholesale contact saved.');}
 public function destroy(int $id){$shop=$this->shop();abort_unless(DB::table('shop_wholesale_contacts')->where('shop_id',$shop)->where('id',$id)->delete(),404);if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Wholesale contact removed.']); return back()->with('success','Wholesale contact removed.');}
}
