@extends('frontend.layouts.app')
@section('content')
<h1 class="text-2xl font-bold mb-4">Track your order</h1>
@if(session('success'))<p class="text-green-700 mb-3">{{ session('success') }}</p>@endif
@foreach($errors->all() as $error)<p class="text-red-600">{{ $error }}</p>@endforeach
@if($orders->isNotEmpty())
<div class="border rounded p-4 mb-4"><p>Save this private access code to recover these orders later. Anyone with this code can view these orders. Do not share it.</p><input readonly class="border rounded p-2 w-full" value="{{ $secret }}"></div>
@foreach($orders as $order)<div class="border rounded p-4 mb-2"><a class="text-blue-600" href="{{ route('frontend.guest.show',$order) }}">{{ $order->order_number }}</a> <a class="border rounded px-2 py-1" href="{{ route('frontend.guest.show',$order) }}">Track order / Pay online</a> — {{ ucfirst($order->status) }} — ₹{{ number_format($order->grand_total,2) }}</div>@endforeach
@else<p>No guest orders selected.</p>@endif
<form method="POST" action="{{ route('frontend.guest.recover') }}" class="border rounded p-4 mt-4">@csrf<label>Private order access code<input name="access_code" class="border rounded p-2 w-full" required maxlength="64" autocomplete="off"></label><button class="bg-blue-600 text-white rounded p-2 mt-2">Recover orders</button></form>
<p class="mt-4"><a href="{{ route('frontend.register') }}">Create an account for future purchases</a>. Verify your account email to link eligible orders that were verified at guest checkout.</p>
<form method="POST" action="{{ route('frontend.guest.send-tracking') }}" class="border rounded p-4 mt-4">@csrf
<h2 class="font-semibold">Lost your recovery code?</h2>
<label>Order number<input name="order_number" required maxlength="100" class="border rounded p-2 w-full"></label>
<label>Checkout email<input type="email" name="email" required class="border rounded p-2 w-full"></label>
<button class="bg-blue-600 text-white rounded p-2 mt-2">Email me a tracking link</button>
<p class="text-sm">Available for orders placed with a verified email. Older orders still require the original recovery code or support.</p>
</form>
@endsection
