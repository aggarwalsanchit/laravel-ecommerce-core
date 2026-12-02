@extends('management.layouts.app')
@section('title', 'Payment Methods')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
<div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">{{ 'Payment Methods' }}</h4><p class="text-muted mb-0">Choose accepted payment methods for your shop.</p></div>
<div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route(request()->routeIs('vendor.*') ? 'vendor.dashboard' : 'admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">{{ 'Payment Methods' }}</li></ol></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@if(!$admin)
<div class="card"><div class="card-header"><h4 class="card-title mb-0">Accepted customer payment methods</h4></div><div class="card-body">
<form method="POST" action="{{ route('vendor.gateway.preferences') }}">@csrf
@foreach(['accepts_cod'=>'Cash on delivery','accepts_razorpay'=>'Platform Razorpay (online payment)'] as $field=>$label)
<div class="form-check form-switch mb-3"><input type="hidden" name="{{ $field }}" value="0"><input type="checkbox" class="form-check-input" id="{{ $field }}" name="{{ $field }}" value="1" @checked($shop->$field)><label class="form-check-label" for="{{ $field }}">{{ $label }}</label></div>
@endforeach
<p class="text-muted">Platform payment settings also apply. Online checkout currently supports one shop at a time. Customer payments are collected by the marketplace. Seller earnings are settled separately.</p>
<div class="mb-3 col-md-6"><label class="form-label">Confirm password</label><input type="password" name="password" class="form-control" required autocomplete="current-password"></div><button class="btn btn-primary">Save payment methods</button></form></div></div>
@endif
<div class="card"><div class="card-body"><h5>Centralized payments</h5><p class="text-muted mb-0">You do not need your own gateway credentials. Maintain your approved bank details in your business profile. Settlement amounts and eligibility are available in Earnings &amp; Settlements for authorized staff.</p></div></div>
</div></div>
@endsection
