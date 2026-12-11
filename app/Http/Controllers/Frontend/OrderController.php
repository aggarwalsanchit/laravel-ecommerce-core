<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\{CheckoutService,PersistentCart};
use Illuminate\Http\Request;
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user('web')->orders()->with('shop')->latest()->paginate(10);
        return view(\App\Services\StorefrontPages::view('frontend.orders.index'), compact('orders'));
    }
    public function show(Request $request, Order $order)
    {
        abort_unless($request->user('web') && (int)$order->user_id === (int)$request->user('web')->id, 403);
        $order->load(['items','shippingAddress','shop','payments','statusHistory']);
        return view(\App\Services\StorefrontPages::view('frontend.orders.show'), compact('order'));
    }
    public function reorder(Request $request, Order $order, PersistentCart $cart, CheckoutService $checkout)
    {
        abort_unless($request->user('web') && (int)$order->user_id === (int)$request->user('web')->id, 403);
        $cart->change($request, function(array $items) use ($order,$checkout) {
            foreach ($order->items as $line) {
                if (!$line->product_id || ($line->variant_label && empty($line->options['variant_id']))) $checkout->fail('An original product or variant is no longer available.');
                $variant = $line->options['variant_id'] ?? null;
                $key = 'p_'.$line->product_id.($variant ? '_v_'.$variant : '');
                $item = ['id'=>$line->product_id,'variant_id'=>$variant,'qty'=>(int)$line->quantity+($items[$key]['qty']??0)];
                $checkout->line($item);
                $items[$key]=$item;
                if(count($items)>100) $checkout->fail('Cart supports up to 100 different items.');
            }
            return $items;
        });
        return redirect()->route('frontend.cart.index')->with('success','Order items added at current prices. Review your cart before checkout.');
    }

 public function cancel(Request $r, Order $order, \App\Services\OrderCancellation $service) { abort_unless($r->user('web') && $order->user_id !== null && (int)$order->user_id === (int)$r->user('web')->id,403); $d=$r->validate(['cancellation_reason'=>'required|string|max:500']); $service->cancel($order,$d['cancellation_reason'],'customer'); return back()->with('success','Order cancelled. Any collected payment must be refunded separately.'); }
}
