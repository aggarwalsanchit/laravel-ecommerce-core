@extends('frontend.layouts.app')

@section('title', 'Cart')

@section('content')
    <h1 class="text-2xl font-bold mb-6">Your Cart</h1>

    @if(empty($cart))
        <p class="text-gray-500">Your cart is empty.</p>
        <a href="{{ route('frontend.products.index') }}"
           class="inline-block mt-4 text-blue-600 hover:underline">Continue shopping →</a>
    @else
        <div class="bg-white rounded-lg border divide-y">
            @foreach($cart as $rowId => $item)
                <div class="p-4 flex items-center gap-4">
                    <div class="w-20 h-20 bg-gray-100 rounded overflow-hidden shrink-0">
                        @if(!empty($item['image']))
                            <img src="{{ Storage::url($item['image']) }}" class="w-full h-full object-cover">
                        @endif
                    </div>

                    <div class="flex-1">
                        <p class="font-medium">{{ $item['name'] }}</p>
                        <p class="text-sm text-gray-500">₹{{ number_format($item['price'], 2) }} each</p>
                    </div>

                    <form action="{{ route('frontend.cart.update', $rowId) }}" method="POST" class="flex items-center gap-2">
                        @csrf @method('PATCH')
                        <input type="number" name="qty" value="{{ $item['qty'] }}" min="1"
                               class="border rounded px-2 py-1 w-16">
                        <button class="text-sm text-blue-600 hover:underline">Update</button>
                    </form>

                    <p class="font-semibold w-24 text-right">
                        ₹{{ number_format($item['price'] * $item['qty'], 2) }}
                    </p>

                    <form action="{{ route('frontend.cart.remove', $rowId) }}" method="POST">
                        @csrf @method('DELETE')
                        <button class="text-red-600 text-sm hover:underline">Remove</button>
                    </form>
                </div>
            @endforeach
        </div>

        <div class="mt-6 bg-white rounded-lg border p-4 flex items-center justify-between">
            <span class="font-medium">Total</span>
            <span class="text-xl font-bold">₹{{ number_format($total, 2) }}</span>
        </div>

        <div class="mt-4 text-right">
            <a href="{{ route('frontend.checkout.index') }}"
               class="bg-blue-600 text-white px-6 py-3 rounded hover:bg-blue-700">Proceed to Checkout</a>
        </div>
    @endif
@endsection