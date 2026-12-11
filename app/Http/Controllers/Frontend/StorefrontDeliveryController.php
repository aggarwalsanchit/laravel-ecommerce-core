<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\StorefrontDeliveryEstimate;
use Illuminate\Http\Request;
class StorefrontDeliveryController extends Controller {
    public function estimate(Request $r) {
        $d = $r->validate(['pin'=>'required|regex:/^[1-9][0-9]{5}$/','product_id'=>'nullable|integer|min:1']);
        $product = isset($d['product_id']) ? Product::storefrontVisible()->with('shop')->findOrFail($d['product_id']) : null;
        return response()->json(app(StorefrontDeliveryEstimate::class)->decision($d['pin'], (int)($product?->shop_id ?? 0), $product?->shop?->shop_postal_code, (int)($product?->preparation_days ?? 0)))->header('Cache-Control','private, no-store');
    }
}
