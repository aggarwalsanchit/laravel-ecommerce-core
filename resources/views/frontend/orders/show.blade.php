@extends('frontend.layouts.app')

@section('title', 'Order #' . $order->id)

@section('content')
    <h1 class="text-2xl font-bold mb-4">Order #{{ $order->id }}</h1>
    <p class="text-sm text-gray-500 mb-6">Placed on {{ $order->created_at->format('d M Y, h:i A') }}</p>

    <div class="grid md:grid-cols-3 gap-6">
        <div class="md:col-span-2 bg-white border rounded-lg p-4">
            <h2 class="font-semibold mb-3">Items</h2>
            <table class="w-full text-sm">
                <thead class="text-left text-gray-500 border-b">
                    <tr><th class="py-2">Product</th><th>Price</th><th>Qty</th><th class="text-right">Subtotal</th></tr>
                </thead>
                <tbody>
                @foreach($order->items as $item)
                    <tr class="border-b last:border-0">
                        <td class="py-2">{{ $item->product_name }}</td>
                        <td>₹{{ number_format($item->price, 2) }}</td>
                        <td>{{ $item->qty }}</td>
                        <td class="text-right">₹{{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right font-bold pt-3">Total</td>
                        <td class="text-right font-bold pt-3">₹{{ number_format($order->total, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="bg-white border rounded-lg p-4 text-sm">
            <h2 class="font-semibold mb-3">Shipping</h2>
            <p>{{ $order->name }}</p>
            <p>{{ $order->phone }}</p>
            <p class="mt-2">{{ $order->address }}</p>
            <p>{{ $order->city }}, {{ $order->state }} {{ $order->postal_code }}</p>
            <p>{{ $order->country }}</p>

            <h2 class="font-semibold mt-4 mb-2">Payment</h2>
            <p>Method: {{ strtoupper($order->payment_method) }}</p>
            <p>Status: {{ ucfirst($order->payment_status) }}</p>
            <p>Order Status: {{ ucfirst($order->status) }}</p>
        </div>
    </div>
@endsection