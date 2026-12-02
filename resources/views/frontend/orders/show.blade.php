@extends('frontend.layouts.app')

@section('title', 'Order ' . $order->order_number)

@section('content')
@if($order->user_id !== null)
    @include('frontend.account.navigation')
@else
    <a href="{{ route('frontend.guest.orders') }}" class="text-blue-600 hover:underline print:hidden">Back to guest orders</a>
@endif

    <h1 class="text-2xl font-bold mb-4">{{ $order->order_number }}</h1>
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
                        <td class="py-2">{{ $item->product_name }} @if($item->variant_label)<span class="text-gray-500">({{ $item->variant_label }})</span>@endif</td>
                        <td>{{ $order->currency }} {{ number_format($item->unit_price, 2) }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-right">{{ $order->currency }} {{ number_format($item->line_total, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right font-bold pt-3">Total</td>
                        <td class="text-right font-bold pt-3">{{ $order->currency }} {{ number_format($order->grand_total, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="bg-white border rounded-lg p-4 text-sm">
            <h2 class="font-semibold mb-3">Shipping</h2>
            <p>Shipping: ₹{{ number_format($order->shipping_total,2) }}</p>
@foreach($order->shipments as $shipment)<p>Courier: {{ $shipment->carrier }} — {{ $shipment->tracking_number }} @if($shipment->estimated_delivery_at) | Estimated delivery: {{ $shipment->estimated_delivery_at->format('d M Y') }} @endif @if(str_starts_with((string)$shipment->tracking_url,'https://')) <a href="{{ $shipment->tracking_url }}" target="_blank" rel="noopener noreferrer">Track shipment</a>@endif</p>@endforeach
<p>{{ $order->customer_name }}</p><p>{{ $order->customer_phone }}</p><p>{{ $order->shippingAddress?->formatted }}</p>
            <h2 class="font-semibold mt-4 mb-2">Billing address</h2><p>{{ $order->billingAddress?->formatted }}</p>
            <h2 class="font-semibold mt-4 mb-2">Payment</h2>
            <p>Status: {{ ucfirst($order->payment_status) }}</p>
            @if($order->status==='pending' && $order->payment_status==='pending' && $order->payments->contains('payment_method','razorpay') && !app(\App\Services\RazorpayService::class)->enabled())<p>Online payment is not configured. Contact support.</p>@endif
            @if($order->status==='pending' && $order->payment_status==='pending' && $order->payments->contains('payment_method','razorpay') && app(\App\Services\RazorpayService::class)->enabled())<form method="POST" action="{{ route('frontend.payment.start',$order) }}">@csrf<button class="bg-blue-600 text-white rounded px-4 py-2" type="submit">Pay online with Razorpay</button></form>@endif
            <p>Order Status: {{ ucfirst($order->status) }}</p>
        </div>
    </div>
<div class="bg-white border rounded-lg p-4 mt-6">
<h2 class="font-semibold mb-3">Order status history</h2>
<ol class="space-y-3">
@forelse($order->statusHistory->where('field','status') as $event)
<li class="border-b pb-2"><span class="font-medium">{{ ucfirst(str_replace('_',' ',$event->to)) }}</span><p class="text-sm text-gray-500">{{ $event->created_at?->format('d M Y, h:i A') }}</p></li>
@empty<li>{{ ucfirst(str_replace('_',' ',$order->status)) }}</li>@endforelse
</ol>
</div>
@if($order->status==='delivered')<a class="inline-block mt-4 text-blue-600 print:hidden" href="{{ route('frontend.exchange.index',$order) }}">Replace / Exchange Product</a>@endif
<div class="flex flex-wrap gap-3 mt-4 print:hidden">
@if($order->user_id !== null)
<form method="POST" action="{{ route('frontend.orders.reorder',$order) }}">@csrf<button class="bg-blue-600 text-white rounded px-4 py-2">Add items to cart again</button></form>
@endif
<a class="bg-green-700 text-white rounded px-4 py-2" href="{{ route($order->user_id === null ? 'frontend.guest.receipt' : 'frontend.orders.receipt',$order) }}">Download order bill / receipt (PDF)</a>
</div>
<div class="bg-white border rounded-lg p-4 mt-6 print:hidden">
@if(session('success'))<p class="text-green-700">{{ session('success') }}</p>@endif
@foreach($errors->all() as $error)<p class="text-red-600">{{ $error }}</p>@endforeach
@if(app(\App\Services\OrderCancellation::class)->eligible($order))
<form method="POST" action="{{ route($order->user_id === null ? 'frontend.guest.cancel' : 'frontend.orders.cancel',$order) }}">@csrf
<label for="cancellation_reason" class="block font-medium">Cancellation reason</label>
<textarea id="cancellation_reason" name="cancellation_reason" required maxlength="500" class="border rounded w-full p-2"></textarea>
<p class="text-sm text-gray-500">Any collected payment requires separate refund processing.</p>
<button class="bg-red-600 text-white rounded px-4 py-2">Cancel order</button></form>
@elseif($order->status === 'cancelled')<p>Cancelled: {{ $order->cancellation_reason }}</p>
@if(in_array($order->payment_status,['paid','partially_refunded']))<p>Refund not completed. Contact support.</p>@endif
@endif
</div>
@endsection