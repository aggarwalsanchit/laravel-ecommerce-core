@extends('frontend.layouts.app')
@section('title','Secure online payment')
@push('styles')<link rel="stylesheet" href="{{ asset('frontend/checkout.css') }}?v=1">@endpush
@section('content')
<div class="checkout-shell"><div class="checkout-card" style="max-width:620px;margin:auto">
<h1 class="checkout-heading">Secure online payment</h1>
<p class="checkout-total">Amount payable: ₹{{ number_format($attempt->amount_paise / 100, 2) }}</p>
<p class="checkout-message">Your order will be created only after Razorpay confirms captured payment.</p>
@if($attempt->status === 'pending' && $attempt->gateway_order_id)
<form id="prepaid-verify" method="POST" action="{{ route('frontend.prepaid.verify',$attempt->id) }}">
@csrf
@foreach(['razorpay_order_id','razorpay_payment_id','razorpay_signature'] as $field)
<input type="hidden" name="{{ $field }}">
@endforeach
</form>
<button type="button" id="prepaid-pay" class="checkout-btn full">Pay securely with Razorpay</button>
<p id="prepaid-message" class="checkout-message" role="status" hidden></p>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function(){const button=document.getElementById('prepaid-pay'),message=document.getElementById('prepaid-message');let opened=false;
function pay(){if(opened)return;if(typeof Razorpay==='undefined'){message.hidden=false;message.textContent='Payment service unavailable. Reload to retry.';return;}opened=true;button.disabled=true;
try{const checkout=new Razorpay({key:@json(config('razorpay.key')),order_id:@json($attempt->gateway_order_id),amount:@json((int)$attempt->amount_paise),currency:'INR',handler:function(result){const form=document.getElementById('prepaid-verify');for(const field of ['razorpay_order_id','razorpay_payment_id','razorpay_signature'])form.elements[field].value=result[field];form.submit();},modal:{ondismiss:function(){opened=false;button.disabled=false;message.hidden=false;message.textContent='Payment window closed. If debited, refresh this page before retrying.';}}});checkout.on('payment.failed',function(){message.hidden=false;message.textContent='Payment failed. Your order has not been placed.';});checkout.open();}catch(e){opened=false;button.disabled=false;message.hidden=false;message.textContent='Unable to open payment window. Use the Pay button to retry.';}}
button.addEventListener('click',pay);pay();})();
</script>
@elseif($attempt->status === 'expired')
<div class="checkout-message error">This checkout expired. Its inventory hold was released. If you were debited, contact support before making another payment.</div>
<a class="checkout-link" href="{{ route('frontend.cart.index') }}">Return to cart</a>
@else
<p>Payment status: {{ $attempt->status }}. If you have been debited, contact support with reference {{ $attempt->id }}. Do not pay again.</p>
@endif
<a class="checkout-link block mt-3" href="{{ route('frontend.prepaid.show',$attempt->id) }}">Refresh payment status</a>
</div></div>
@endsection
