<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    protected function cart(): array
    {
        $cart = session('cart', []);
        foreach ($cart as $key => $item) {
            $product = Product::storefrontVisible()->with(['mainImage', 'images'])->find($item['id']);
            if (!$product || $product->variants()->exists() || ($product->track_stock && $product->stock_quantity < $item['qty'])) {
                unset($cart[$key]);
                continue;
            }
            $cart[$key]['price'] = $product->price;
            $cart[$key]['name'] = $product->name;
            $cart[$key]['image'] = $product->storefront_image;
        }
        session(['cart' => $cart]);
        return $cart;
    }

    public function index()
    {
        $cart  = $this->cart();
        $total = collect($cart)->sum(fn($i) => $i['price'] * $i['qty']);
        return view('frontend.cart.index', compact('cart', 'total'));
    }

    public function add(Request $request, Product $product)
    {
        $product = Product::storefrontVisible()->with(['mainImage', 'images'])->findOrFail($product->id);
        $qty = (int) $request->validate(['qty' => 'required|integer|min:1|max:1000'])['qty'];
        $cart = $this->cart();
        $key  = 'p_' . $product->id;

        $requested = $qty + ($cart[$key]['qty'] ?? 0);
        if ($product->variants()->exists() || $requested > 1000 || ($product->track_stock && $requested > $product->stock_quantity)) {
            return back()->with('error', 'Requested product or quantity is unavailable.');
        }
        if (isset($cart[$key])) {
            $cart[$key]['qty'] += $qty;
        } else {
            $cart[$key] = [
                'id'    => $product->id,
                'name'  => $product->name,
                'price' => $product->price,
                'image' => $product->storefront_image,
                'qty'   => $qty,
            ];
        }

        session(['cart' => $cart]);

        return back()->with('success', "{$product->name} added to cart.");
    }

    public function update(Request $request, string $rowId)
    {
        $cart = $this->cart();
        if (isset($cart[$rowId])) {
            $qty = (int) $request->validate(['qty' => 'required|integer|min:1|max:1000'])['qty'];
            $product = Product::storefrontVisible()->findOrFail($cart[$rowId]['id']);
            if ($product->variants()->exists() || ($product->track_stock && $qty > $product->stock_quantity)) {
                return back()->with('error', 'Requested quantity is unavailable.');
            }
            $cart[$rowId]['qty'] = $qty;
            session(['cart' => $cart]);
        }
        return back()->with('success', 'Cart updated.');
    }

    public function remove(string $rowId)
    {
        $cart = $this->cart();
        unset($cart[$rowId]);
        session(['cart' => $cart]);
        return back()->with('success', 'Item removed.');
    }
}
