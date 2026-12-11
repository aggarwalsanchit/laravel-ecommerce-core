<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
class ComparisonController extends Controller
{
    private function ids(Request $request): array
    {
        return array_slice(array_values(array_unique(array_filter(array_map('intval', (array)$request->session()->get('comparison', []))))),0,4);
    }
    public function index(Request $request)
    {
        $ids=$this->ids($request);
        $products=Product::storefrontVisible()->whereIn('id',$ids)->with(['brand','shop','mainImage','images','variants.color','variants.size','attributeValues.attribute','attributeValues.attributeValue'])->withAvg(['ratings as approved_rating'=>fn($q)=>$q->where('is_approved',true)],'rating')->withCount(['ratings as approved_reviews'=>fn($q)=>$q->where('is_approved',true)])->get()->sortBy(fn($p)=>array_search($p->id,$ids))->values();
        $request->session()->put('comparison',$products->modelKeys());
        $specs=[];
        foreach($products as $product){
            foreach($product->attributeValues as $value){
                $attribute=$value->attribute;
                if(!$attribute || !$attribute->status || $attribute->approval_status!=='approved') continue;
                if($value->attribute_value_id && (!$value->attributeValue || !$value->attributeValue->status)) continue;
                $label=$value->attributeValue?->label ?: ($value->attributeValue?->value ?? $value->value);
                if($label===null || $label==='') continue;
                $specs[$attribute->id]['name']=$attribute->name;
                $specs[$attribute->id]['values'][$product->id][]=(string)$label;
            }
        }
        $sfCards=\App\Services\StorefrontPages::active()?app(\App\Services\StorefrontCardData::class)->forProducts($products):[];
        return response()->view(\App\Services\StorefrontPages::view('frontend.products.compare'),compact('products','specs','sfCards'))->header('Cache-Control','private, no-store');
    }
    public function add(Request $request,int $id)
    {
        $product=Product::storefrontVisible()->findOrFail($id);
        $ids=Product::storefrontVisible()->whereIn('id',$this->ids($request))->pluck('id')->map(fn($id)=>(int)$id)->all();
        if(!in_array($id,$ids,true) && count($ids)>=4) return redirect()->route('frontend.compare.index')->with('error','Compare up to four products. Remove one first.');
        if (!in_array($id,$ids,true)) {
            try { app(\App\Services\ProductEngagement::class)->record($product,'compare_add'); } catch (\Throwable $e) { report($e); }
        }
        $request->session()->put('comparison',array_values(array_unique([...$ids,$id])));
        return redirect()->route('frontend.compare.index');
    }
    public function remove(Request $request,int $id)
    {
        $request->session()->put('comparison',array_values(array_diff($this->ids($request),[$id])));
        return redirect()->route('frontend.compare.index');
    }
    public function clear(Request $request)
    {
        $request->session()->forget('comparison');
        return redirect()->route('frontend.compare.index');
    }
}
