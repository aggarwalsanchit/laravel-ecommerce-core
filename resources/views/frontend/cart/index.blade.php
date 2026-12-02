@extends('frontend.layouts.app')

@section('title', 'Cart')

@section('content')
    <h1 class="text-2xl font-bold mb-6">Your Cart</h1>

    @foreach($invalid as $key)<form method="POST" action="{{ route('frontend.cart.remove',$key) }}">@csrf @method('DELETE')<p>Unavailable cart item. <button class="text-red-600">Remove</button></p></form>@endforeach
    @if(empty($cart))
        <div class="store-empty"><p class="text-gray-500">Your cart is empty.</p>
        <a href="{{ route('frontend.products.index') }}"
           class="inline-block mt-4 text-blue-600 hover:underline">Continue shopping →</a></div>
    @else
        <div class="bg-white rounded-lg border divide-y">
            @foreach($cart as $rowId => $item)
                <div class="store-cart-row">
                    <div class="store-cart-image w-20 h-20 bg-gray-100 rounded overflow-hidden shrink-0">
                        @if(!empty($item['image']))
                            <img src="{{ Storage::url($item['image']) }}" alt="{{ $item['name'] }}" class="w-full h-full object-cover">
                        @endif
                    </div>

                    <div class="min-w-0">
                        <p class="font-medium">{{ $item['name'] }}</p>
                        <p class="text-sm text-gray-500">₹{{ number_format($item['price'], 2) }} each</p>
                    </div>

                    <form action="{{ route('frontend.cart.update', $rowId) }}" method="POST" class="store-cart-quantity flex items-center gap-2">
                        @csrf @method('PATCH')
                        <input type="number" aria-label="Quantity for {{ $item['name'] }}" name="qty" value="{{ $item['qty'] }}" min="1" max="1000"
                               class="border rounded px-2 py-1 w-16">
                        <button class="text-sm text-blue-600 hover:underline">Update</button>
                    </form>

                    <p class="store-cart-price">
                        ₹{{ number_format($item['price'] * $item['qty'], 2) }}
                    </p>

                    <form action="{{ route('frontend.cart.remove', $rowId) }}" method="POST" class="store-cart-remove">
                        @csrf @method('DELETE')
                        <button class="text-red-600 text-sm hover:underline">Remove</button>
                    </form>
                </div>
            @endforeach
        </div>

        <div class="store-cart-summary">
            <h2 class="font-semibold text-lg">Cart summary</h2>
            <div class="store-cart-summary-line"><span>Merchandise subtotal</span><strong>₹{{ number_format($total,2) }}</strong></div>
            @foreach($shipping as $shipmentQuote)<div class="store-cart-summary-line"><span>Shipping — {{ $shipmentQuote['name'] }}</span><span>₹{{ number_format($shipmentQuote['fee']/100,2) }}</span></div>@endforeach
            <div class="store-cart-summary-line"><span>Shipping total</span><span>₹{{ number_format(array_sum(array_column($shipping,'fee'))/100,2) }}</span></div>
            <div class="store-cart-summary-line store-cart-total"><span>Estimated total before discounts</span><span>₹{{ number_format($total+array_sum(array_column($shipping,'fee'))/100,2) }}</span></div>
        </div>
@if(empty($invalid))
        <div class="mt-4 text-right">
            <a href="{{ route('frontend.checkout.index') }}"
               class="bg-blue-600 text-white px-6 py-3 rounded hover:bg-blue-700">Proceed to Checkout</a>
        </div>
        @else
            <p class="mt-4 text-red-600">Remove unavailable items before checkout.</p>
        @endif
    @endif
<p class="mt-4"><a class="text-blue-600" href="{{ route('frontend.guest.orders') }}">Find guest orders</a></p>
@endsection