@extends('frontend.layouts.app')

@section('title', 'Checkout')

@section('content')
    <h1 class="text-2xl font-bold mb-6">Checkout</h1>

    <form action="{{ route('frontend.checkout.store') }}" method="POST" class="grid md:grid-cols-3 gap-6">
        @csrf

        {{-- Shipping --}}
        <div class="md:col-span-2 bg-white rounded-lg border p-6 space-y-4">
            <h2 class="font-semibold mb-2">Shipping Details</h2>

            <div class="grid grid-cols-2 gap-4">
                <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}"
                       placeholder="Full Name" required class="border rounded px-3 py-2 col-span-2">
                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}"
                       placeholder="Email" required class="border rounded px-3 py-2">
                <input type="text" name="phone" value="{{ old('phone') }}"
                       placeholder="Phone" required class="border rounded px-3 py-2">
                <input type="text" name="address" value="{{ old('address') }}"
                       placeholder="Address" required class="border rounded px-3 py-2 col-span-2">
                <input type="text" name="city" value="{{ old('city') }}"
                       placeholder="City" required class="border rounded px-3 py-2">
                <input type="text" name="state" value="{{ old('state') }}"
                       placeholder="State" required class="border rounded px-3 py-2">
                <input type="text" name="postal_code" value="{{ old('postal_code') }}"
                       placeholder="Postal Code" required class="border rounded px-3 py-2">
                <input type="text" name="country" value="{{ old('country', 'India') }}"
                       placeholder="Country" required class="border rounded px-3 py-2">
            </div>

            <div>
                <label class="block font-medium mb-2">Payment Method</label>
                <label class="flex items-center gap-2">
                    <input type="radio" name="payment_method" value="cod" checked>
                    Cash on Delivery
                </label>
                <label class="flex items-center gap-2 mt-1">
                    <input type="radio" name="payment_method" value="online">
                    Pay Online (Stripe / Razorpay)
                </label>
            </div>
        </div>

        {{-- Summary --}}
        <div class="bg-white rounded-lg border p-6 h-fit">
            <h2 class="font-semibold mb-4">Order Summary</h2>
            <ul class="space-y-2 text-sm">
                @foreach($cart as $item)
                    <li class="flex justify-between">
                        <span>{{ $item['name'] }} × {{ $item['qty'] }}</span>
                        <span>₹{{ number_format($item['price'] * $item['qty'], 2) }}</span>
                    </li>
                @endforeach
            </ul>
            <hr class="my-4">
            <div class="flex justify-between font-bold text-lg">
                <span>Total</span>
                <span>₹{{ number_format($total, 2) }}</span>
            </div>

            <button class="w-full mt-6 bg-blue-600 text-white py-3 rounded hover:bg-blue-700">
                Place Order
            </button>
        </div>
    </form>
@endsection