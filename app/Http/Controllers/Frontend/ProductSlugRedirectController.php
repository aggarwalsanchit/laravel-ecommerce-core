<?php
namespace App\Http\Controllers\Frontend;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ProductSlugRedirectController
{
    public function redirect(Request $request)
    {
        $old = $request->route('product');
        abort_unless(is_string($old), 404);
        $id = DB::table('product_slug_aliases')->where('slug', $old)->value('product_id');
        $product = Product::storefrontVisible()->findOrFail($id);
        $query = $request->query();
        $url = route($request->route()->getName(), ['product' => $product->slug]);
        return redirect()->to($url.($query ? '?'.http_build_query($query) : ''), 301);
    }
}
