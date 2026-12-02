@extends('management.layouts.app')
@section('title','Recurring subscription')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Recurring Subscription', 'description' => 'Review mandate and subscription payment details.'])
<div class="card"><div class="card-body">
<h4>{{ $mandate->plan_name }}</h4><p>₹{{ number_format($mandate->amount_paise/100,2) }} per {{ $mandate->cycle==='monthly'?'month':'year' }}. Authorize up to {{ $mandate->cycle==='monthly'?12:5 }} payments. Benefits activate only after verified charge webhook.</p>
<button id="authorize" type="button" class="btn btn-primary">Authorize recurring payment</button><a href="{{ route('vendor.billing.index') }}">Back to billing</a>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script><script>document.getElementById('authorize').addEventListener('click',()=>new Razorpay({key:@json(config('razorpay.key')),subscription_id:@json($mandate->gateway_id),handler:()=>{window.location.href=@json(route('vendor.billing.index'));}}).open());</script>
</div></div></div></div>
@endsection
