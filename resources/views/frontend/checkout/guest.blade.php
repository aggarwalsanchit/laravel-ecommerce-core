@extends('frontend.layouts.app')
@section('title','Guest checkout')
@push('styles')<link rel="stylesheet" href="{{ asset('frontend/checkout.css') }}?v=1">@endpush
@section('content')
@php
    $codAvailable = app(\App\Services\PaymentPreferences::class)->allows('cod') && collect($lines)->every(fn($line) => $line['product']->shop?->accepts_cod);
    $onlineAvailable = app(\App\Services\PaymentPreferences::class)->allowsOnlineForLines($lines);
@endphp
<div class="checkout-shell"><div class="mb-5"><h1 class="checkout-heading">Guest checkout</h1><p class="checkout-muted">Already have an account? <a class="checkout-link" href="{{ route('frontend.login') }}">Sign in</a> to use saved addresses and coupons.</p></div>
<div class="checkout-grid"><form method="POST" action="{{ route('frontend.checkout.store') }}">@csrf<input type="hidden" name="token" value="{{ $token }}">
<div class="checkout-card"><h2>Contact and shipping address</h2><div class="checkout-fields">
@foreach(['first_name'=>'First name','last_name'=>'Last name','email'=>'Email','phone_code'=>'Phone code','phone'=>'Phone','address_line_1'=>'Address','address_line_2'=>'Address line 2','city'=>'City','state'=>'State','country'=>'Country','postal_code'=>'Postal code'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" type="{{ $field==='email'?'email':'text' }}" value="{{ old($field) }}" @required(!in_array($field,['phone_code','address_line_2']))></label>
@endforeach
</div></div>
<div class="checkout-card"><h2>Billing address</h2><input type="hidden" name="billing_same" value="0"><label><input type="checkbox" id="billing-same" name="billing_same" value="1" @checked(old('billing_same',true))> Same as shipping address</label>
<div id="billing-fields" class="checkout-fields mt-3">
@foreach(['first_name'=>'First name','last_name'=>'Last name','phone_code'=>'Phone code','phone'=>'Phone','address_line_1'=>'Address','address_line_2'=>'Address line 2','city'=>'City','state'=>'State','country'=>'Country','postal_code'=>'Postal code'] as $field=>$label)
<label>{{ $label }}<input name="billing[{{ $field }}]" value="{{ old('billing.'.$field) }}"></label>
@endforeach
</div></div>
<div class="checkout-card"><h2>Verify your email</h2><p class="checkout-muted">We'll send a six-digit verification code to the email entered above.</p><button type="submit" formaction="{{ route('frontend.guest.email-code') }}" formnovalidate class="checkout-btn secondary mt-3">Send verification code</button>
<label class="block mt-3">Verification code<input name="otp" required inputmode="numeric" maxlength="6" autocomplete="one-time-code"></label><div class="checkout-message">Keep your private recovery code after ordering so you can track your purchase. We will send tracking updates to your verified email.</div></div>
<div class="checkout-card"><h2>Payment</h2>@include('frontend.checkout.methods')<button type="submit" id="checkout-submit" class="checkout-btn full" @disabled(!$codAvailable && !$onlineAvailable)>Place order</button></div>
</form>@include('frontend.checkout.summary')</div></div>
<script>
(()=>{const same=document.getElementById('billing-same'),billing=document.getElementById('billing-fields');function sync(){billing.hidden=same.checked;billing.querySelectorAll('input').forEach(i=>{i.disabled=same.checked;i.required=!same.checked&&!['billing[phone_code]','billing[address_line_2]'].includes(i.name);});}same.addEventListener('change',sync);sync();})();
</script>
@endsection
