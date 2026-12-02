@extends('frontend.layouts.app')
@section('content')
<h1>Pay order {{ $order->order_number }}</h1>
<p>Amount: ₹{{ $payment->amount }}</p>
<p>Payment is confirmed only after server verification. If the window closes, return to the order and retry.</p>
<form id="verify-payment" method="POST" action="{{ route('frontend.payment.verify',$order) }}">@csrf
@foreach(['razorpay_order_id','razorpay_payment_id','razorpay_signature'] as $field)<input type="hidden" name="{{ $field }}">@endforeach
</form>
<button type="button" id="pay-now">Pay securely with Razorpay</button>
<p id="payment-message" role="status" aria-live="polite"></p>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
const options = {key:@json(config('razorpay.key')),order_id:@json($payment->gateway_reference),amount:@json((int)round($payment->amount*100)),currency:'INR',handler:function(result){const form=document.getElementById('verify-payment');for(const field of ['razorpay_order_id','razorpay_payment_id','razorpay_signature'])form.elements[field].value=result[field];form.submit();}};
const button=document.getElementById('pay-now');
const message=document.getElementById('payment-message');
options.modal={ondismiss:function(){button.disabled=false;message.textContent='Payment window closed. Check your order status before retrying if money was debited.';}};
button.addEventListener('click',()=>{
 if(typeof Razorpay==='undefined'){message.textContent='Payment service unavailable. Reload and try again.';return;}
 button.disabled=true;
 try {const checkout=new Razorpay(options);checkout.on('payment.failed',()=>{message.textContent='Payment attempt unsuccessful. Check your order status if money was debited.';});checkout.open();}
 catch(e){button.disabled=false;message.textContent='Unable to open payment window. Check your order status before retrying.';}
});
</script>
@endsection
