@extends('management.layouts.app')
@section('title','Shipping Settings')
@section('content')<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-basic-shipping">
@include('management.partials.page-heading', ['heading' => 'Shipping Settings', 'description' => 'Configure shipping charges and free shipping.'])
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif @foreach($errors->all() as $error)<p class="text-danger">{{ $error }}</p>@endforeach
@foreach($shops as $shop)<div class="card"><div class="card-body"><h5>{{ $shop->shop_name }}</h5><form data-panel-ajax-mutation method="POST" action="{{ route('admin.shipping.save',$shop) }}">@include('management.partials.basic-shipping-fields')</form></div></div>@endforeach {{ $shops->links('pagination::bootstrap-5') }}</div></div>@endsection