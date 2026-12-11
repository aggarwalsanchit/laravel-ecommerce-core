<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\{StorefrontWishlist, StorefrontCardData};
use Illuminate\Http\Request;

final class StorefrontWishlistController extends Controller
{
    public function index(Request $request, StorefrontWishlist $wishlist, StorefrontCardData $cards)
    {
        $products = Product::storefrontVisible()->whereIn('products.id', $wishlist->ids($request))->with(['shop','mainImage','images'])->orderByDesc('products.id')->paginate(12);
        if ($products->isEmpty() && $products->currentPage()>1) return redirect()->route('frontend.storefront.wishlist');
        $sfCards = $cards->forProducts($products->getCollection());
        return response()->view('storefront.pages.account.wishlist', compact('products','sfCards'))->header('Cache-Control','private, no-store');
    }
    public function add(Request $request, int $id, StorefrontWishlist $wishlist)
    {
        $wishlist->change($request,$id,true);
        return $request->expectsJson()
            ? response()->json(['ok'=>true, 'product_id'=>$id, 'saved'=>true])->header('Cache-Control','private, no-store')
            : back();
    }
    public function remove(Request $request, int $id, StorefrontWishlist $wishlist)
    {
        $wishlist->change($request,$id,false);
        return $request->expectsJson()
            ? response()->json(['ok'=>true, 'product_id'=>$id, 'saved'=>false])->header('Cache-Control','private, no-store')
            : back();
    }
}
