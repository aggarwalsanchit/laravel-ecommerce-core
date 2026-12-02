@extends('management.layouts.app')
@section('title','Subscription payment')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Subscription Payment', 'description' => 'Review plan and payment details.'])
<div class="card"><div class="card-body">
<h4>{{ $sub->plan_name }} — {{ $sub->cycle }}</h4><p>₹{{ number_format($sub->amount_paise/100,2) }}</p>
<form id="subscription-verify" method="POST" action="{{ route('vendor.billing.verify',$sub->id) }}">@csrf
@foreach(['razorpay_order_id','razorpay_payment_id','razorpay_signature'] as $field)<input type="hidden" name="{{ $field }}">@endforeach
</form><button type="button" class="btn btn-primary" id="subscription-pay">Pay with Razorpay</button>
<a href="{{ route('vendor.billing.index') }}">Back to billing</a>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('subscription-pay').addEventListener('click',()=>new Razorpay({key:@json(config('razorpay.key')),order_id:@json($sub->gateway_order_id),amount:@json((int)$sub->amount_paise),currency:'INR',handler:function(result){const form=document.getElementById('subscription-verify');for(const field of ['razorpay_order_id','razorpay_payment_id','razorpay_signature'])form.elements[field].value=result[field];form.submit();}}).open());
</script></div></div></div></div>
@endsection
