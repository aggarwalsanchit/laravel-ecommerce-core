<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:150']);
        $products = Product::query()
            ->storefrontVisible()
            ->with(['shop', 'mainImage', 'images'])
            ->when(
                $request->q,
                fn($q, $v) => $q->where(
                    'name',
                    'like',
                    "%{$v}%"
                )
            )
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view(
            'frontend.products.index',
            compact('products')
        );
    }

    public function show(Product $product)
    {
        $product = Product::storefrontVisible()
            ->with(['shop', 'mainImage', 'images', 'variants.color', 'variants.size'])
            ->findOrFail($product->id);

        return view(
            'frontend.products.show',
            compact('product')
        );
    }
}
