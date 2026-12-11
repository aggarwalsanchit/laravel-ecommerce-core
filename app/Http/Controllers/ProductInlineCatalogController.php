<?php
namespace App\Http\Controllers;
use App\Models\{Category,Size,Color,Brand,Attribute,AttributeValue};
use Illuminate\Http\Request;
class ProductInlineCatalogController extends Controller {
 public function lookup(Request $r){$vendor=$r->routeIs('vendor.*');$actor=auth($vendor?'vendor':'admin')->user();abort_unless($actor?->is_active && ($vendor?($actor->shop?->isVerified() && $actor->can('create_products')):$actor->can('create_products')),403);$d=$r->validate(['kind'=>'required|in:category,size,color,brand,attribute,attribute_value','name'=>'required|string|max:255','parent_id'=>'nullable|integer|min:1','attribute_id'=>'nullable|integer|min:1']);$q=match($d['kind']){'category'=>Category::active()->where('parent_id',$d['parent_id']??null),'size'=>Size::active(),'color'=>Color::active(),'brand'=>Brand::active(),'attribute'=>Attribute::active(),'attribute_value'=>AttributeValue::active()->where('attribute_id',$d['attribute_id']??0)->whereHas('attribute',fn($q)=>$q->active())};$item=$q->where($d['kind']==='attribute_value'?'value':'name',$d['name'])->first();return response()->json(['item'=>$item?->only(['id','name','code','parent_id','value','label'])]);}
}
