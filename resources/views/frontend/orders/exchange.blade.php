@extends('frontend.layouts.app')
@section('title','Product exchange')
@section('content')
<div class="max-w-4xl mx-auto p-4 space-y-4">
<a class="text-blue-600" href="{{ route($order->user_id === null ? 'frontend.guest.show' : 'frontend.orders.show',$order) }}">Back to order</a>
<h1 class="text-2xl font-bold">Exchange — {{ $order->order_number }}</h1>
@if(session('success'))<p class="text-green-700">{{ session('success') }}</p>@endif
@foreach($errors->all() as $error)<p class="text-red-600">{{ $error }}</p>@endforeach
@foreach($items as $item)<div class="border rounded p-3">{{ $item->product_name }} × {{ $item->quantity }} @if(isset($requests[$item->id]))<p>Status: {{ $requests[$item->id]->status }} — {{ $requests[$item->id]->replacement_name }}; quoted difference ₹{{ number_format($requests[$item->id]->difference_paise/100,2) }}</p>@if($replacement=$replacements->get($requests[$item->id]->replacement_order_id))<p>Replacement: <a class="text-blue-600" href="{{ route($order->user_id === null ? 'frontend.guest.show' : 'frontend.orders.show',$replacement) }}">{{ $replacement->order_number }}</a> — {{ $replacement->status }} · Payment: {{ $replacement->payment_status }}</p>@foreach($replacement->shipments as $shipment)<p>{{ $shipment->carrier }} — {{ $shipment->tracking_number }} — {{ $shipment->status }}</p>@endforeach @endif@if($requests[$item->id]->rejection_reason)<p>Rejection reason: {{ $requests[$item->id]->rejection_reason }}</p>@endif@elseif(isset($credits[$item->id]))<p>Exchange credit ₹{{ number_format($credits[$item->id]/100,2) }}</p>@else<p>Not currently eligible</p>@endif</div>@endforeach
@if($credits)
<p>Exchange the entire order line for the same quantity. Prices and availability are checked when submitting; no stock is reserved yet.</p>
<form method="GET" class="flex gap-2"><input name="q" value="{{ $search }}" placeholder="Search this shop" class="border rounded p-2"><button class="border rounded px-3">Search</button></form>
<form method="POST" action="{{ route('frontend.exchange.store',$order) }}" class="space-y-3">@csrf
<label class="block">Original item<select name="order_item_id" required class="border rounded p-2 w-full">@foreach($items as $item)@if(isset($credits[$item->id]))<option value="{{ $item->id }}">{{ $item->product_name }} × {{ $item->quantity }}</option>@endif @endforeach</select></label>
<label class="block">Replacement<select name="replacement" required class="border rounded p-2 w-full"><option value="">Select replacement</option>@foreach($products as $product)@forelse($product->variants as $variant)<option value="{{ $product->id }}:{{ $variant->id }}">{{ $product->name }} — {{ $variant->sku }}</option>@empty<option value="{{ $product->id }}:0">{{ $product->name }}</option>@endforelse @endforeach</select></label>
<label class="block">Reason<textarea name="reason" required maxlength="500" class="border rounded p-2 w-full">{{ old('reason') }}</textarea></label>
<button class="bg-blue-600 text-white rounded px-4 py-2">Request exchange</button></form>{{ $products->links() }}
@endif</div>@endsection
