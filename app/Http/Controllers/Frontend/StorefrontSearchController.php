<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\{Product,Category};
use App\Services\{StorefrontSearch,StorefrontCardData};
use Illuminate\Http\Request;

final class StorefrontSearchController extends Controller
{
    public function index(Request $request, StorefrontCardData $cards)
    {
        $term=trim($request->validate(['q'=>'nullable|string|max:150'])['q']??'');
        $query=Product::storefrontVisible()->with(['mainImage','images','primaryCategory']);
        $intent=StorefrontSearch::filter($query,$term);
        StorefrontSearch::rank($query,$term,$intent);
        $products=$query->orderByDesc('is_bestseller')->orderByDesc('is_featured')->latest('products.id')->limit(4)->get();
        $sfCards=$cards->forProducts($products,StorefrontSearch::matchingVariants($products,$intent));
        $categoryIds=Product::storefrontVisible()->whereNotNull('primary_category_id')->select('primary_category_id');
        $categories=Category::active()->whereIn('id',$categoryIds)->orderBy('name')->limit(7)->get(['id','name']);
        $history=array_slice(array_values(array_filter((array)$request->session()->get('sf_search_history',[]),'is_string')),0,6);
        return response()->view('storefront.catalog.search-results',compact('term','products','sfCards','categories','history'))->header('Cache-Control','private, no-store');
    }
}
