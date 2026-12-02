@extends('frontend.layouts.app')
@section('title','Checkout')
@push('styles')<link rel="stylesheet" href="{{ asset('frontend/checkout.css') }}?v=1">@endpush
@section('content')
@php
    $codAvailable = app(\App\Services\PaymentPreferences::class)->allows('cod') && collect($lines)->every(fn($line) => $line['product']->shop?->accepts_cod);
    $onlineAvailable = app(\App\Services\PaymentPreferences::class)->allowsOnlineForLines($lines);
@endphp
<div class="checkout-shell"><div class="mb-5"><h1 class="checkout-heading">Checkout</h1><p class="checkout-muted">Review your delivery information and select a secure payment method.</p></div>
@if(!auth('web')->user()?->email_verified_at)<div class="checkout-message warning mb-3">Verify your email in <a class="checkout-link" href="{{ route('frontend.account') }}">your profile</a> to receive order updates and PDF receipts.</div>@endif
<div class="checkout-grid"><div>
<div class="checkout-card"><h2>Apply a coupon</h2><form method="GET" action="{{ route('frontend.checkout.index') }}"><label>Coupon code<input name="coupon_code" maxlength="100" value="{{ $code }}"></label><button class="checkout-btn secondary mt-3" type="submit">Preview discount</button></form>
@if($previewError)<div class="checkout-message error" role="alert">{{ $previewError }}</div>@endif
</div>
<form method="POST" action="{{ route('frontend.checkout.store') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="coupon_code" value="{{ old('coupon_code',$code) }}">
<div class="checkout-card"><h2>Delivery address</h2><label for="address_id">Choose an address</label><select id="address_id" name="address_id" required><option value="">Select delivery address</option>
@foreach($addresses as $address)<option value="{{ $address->id }}" @selected((string)old('address_id',$addresses->firstWhere('is_default',true)?->id ?? $addresses->first()?->id)===(string)$address->id)>{{ $address->first_name }} {{ $address->last_name }} — {{ $address->address_line_1 }}, {{ $address->city }}, {{ $address->postal_code }}</option>@endforeach
</select>
@if($addresses->isEmpty())<div class="checkout-message warning">Add a delivery address before continuing.</div>@endif
<a class="checkout-link block mt-3" href="{{ route('frontend.addresses') }}">Manage delivery addresses</a></div>
<div class="checkout-card"><h2>Billing address</h2><label for="billing_address_id">Choose billing address</label><select id="billing_address_id" name="billing_address_id"><option value="">Same as delivery address</option>@foreach($addresses as $address)<option value="{{ $address->id }}" @selected((string)old('billing_address_id')===(string)$address->id)>{{ $address->first_name }} {{ $address->last_name }} — {{ $address->address_line_1 }}, {{ $address->city }}, {{ $address->postal_code }}</option>@endforeach</select><p class="checkout-muted mt-2">This address will be recorded separately on your order receipt.</p></div>
<div class="checkout-card"><h2>Payment</h2>@include('frontend.checkout.methods')
<button id="checkout-submit" type="submit" class="checkout-btn full" @disabled((!$codAvailable && !$onlineAvailable) || $addresses->isEmpty())>Place order</button></div>
</form></div>@include('frontend.checkout.summary')</div></div>
@endsection
