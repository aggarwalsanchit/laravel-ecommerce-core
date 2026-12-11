@extends('management.layouts.app')
@section('title','Shop Settings')
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-shop-settings">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
<div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Shop Settings</h4></div>
<ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Shop Settings</li></ol></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(auth('vendor')->user()->is_owner)
<div class="card"><div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2"><div><h5 class="mb-1">Business Profile &amp; Documents</h5><p class="text-muted mb-0">View all five profile sections, update business details and manage verification documents.</p></div><a class="btn btn-primary" href="{{ route('vendor.settings.business-profile') }}"><i class="ti ti-user-check me-1"></i> Manage Business Profile</a></div></div>
@endif
<div class="card"><div class="card-body">
<div class="d-flex justify-content-between align-items-center mb-3"><span class="badge bg-success">Verified</span><a class="btn btn-soft-primary btn-sm" href="{{ route('frontend.shops.show',$shop->shop_slug) }}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i> View shop</a></div>
@php
$groups = ['General'=>['shop_name'=>'Shop name','shop_description'=>'Description','accepts_cod'=>'Accept cash on delivery'], 'Branding'=>['shop_logo'=>'Logo','shop_banner'=>'Banner'], 'Contact'=>['shop_email'=>'Public email','shop_phone_code'=>'Phone code','shop_phone'=>'Public phone','shop_whatsapp'=>'WhatsApp number (with country code)','shop_website'=>'Website'], 'Social'=>['social_facebook'=>'Facebook URL','social_instagram'=>'Instagram URL','social_youtube'=>'YouTube URL'], 'SEO'=>['seo_title'=>'Meta title','seo_description'=>'Meta description']];
$icons = ['info-circle','photo','phone','share','search'];
$active = 'General';
foreach($groups as $group=>$fields) { if($errors->hasAny(array_keys($fields))) { $active=$group; break; } }
@endphp
<form data-panel-ajax-mutation method="POST" enctype="multipart/form-data" action="{{ route('vendor.settings.update') }}" novalidate>@csrf @method('PUT')
<ul class="nav nav-tabs" role="tablist">@foreach($groups as $group=>$fields)<li class="nav-item" role="presentation"><button type="button" class="nav-link {{ $active === $group ? 'active' : '' }}" id="shop-tab-{{ $loop->index }}" data-bs-toggle="tab" data-bs-target="#shop-pane-{{ $loop->index }}" role="tab" aria-controls="shop-pane-{{ $loop->index }}" aria-selected="{{ $active === $group ? 'true' : 'false' }}"><i class="ti ti-{{ $icons[$loop->index] }}"></i> {{ $group }}</button></li>@endforeach</ul>
<div class="tab-content mt-3">@foreach($groups as $group=>$fields)<div class="tab-pane fade {{ $active === $group ? 'show active' : '' }}" id="shop-pane-{{ $loop->index }}" role="tabpanel" aria-labelledby="shop-tab-{{ $loop->index }}"><div class="row">
@foreach($fields as $field=>$label)<div class="{{ in_array($field,['shop_description','seo_description','shop_banner']) ? 'col-12' : 'col-md-6' }} mb-3">
@if($field === 'accepts_cod')<input type="hidden" name="accepts_cod" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}" value="1" @checked(old($field,$shop->$field))><label class="form-check-label" for="{{ $field }}">{{ $label }}</label></div>
@else<label class="form-label" for="{{ $field }}">{{ $label }}</label>
@if(in_array($field,['shop_logo','shop_banner']))
@if($shop->$field)<div class="mb-2"><img class="img-thumbnail" width="{{ $field === 'shop_logo' ? 120 : 320 }}" src="{{ asset('storage/'.$shop->$field) }}" alt="{{ $shop->shop_name }} {{ $label }}"></div>@endif
<input class="form-control @error($field) is-invalid @enderror" type="file" name="{{ $field }}" id="{{ $field }}" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPEG, PNG or WebP. {{ $field === 'shop_logo' ? 'Max 2 MB' : 'Max 4 MB' }}. Leave blank to keep current image.</small>
@elseif(in_array($field,['shop_description','seo_description']))<textarea class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" id="{{ $field }}" rows="4" maxlength="{{ $field === 'seo_description' ? 320 : 5000 }}">{{ old($field,$shop->$field) }}</textarea>
@else<input class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" id="{{ $field }}" type="{{ $field === 'shop_email' ? 'email' : ($field === 'shop_website' || str_starts_with($field,'social_') ? 'url' : 'text') }}" value="{{ old($field,$shop->$field) }}" @if($field === 'shop_name') required @endif>
@endif @endif
@error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>@endforeach
@if($group === 'Contact')<div class="col-12"><small class="text-muted">Contact details entered here are visible on your public shop page. Verified business address and identity records remain managed separately.</small></div>@endif
</div></div>@endforeach</div><hr><button class="btn btn-primary" type="submit"><i class="ti ti-device-floppy me-1"></i> Save Shop Settings</button></form></div></div><div class="card"><div class="card-body"><h5>Shipping settings</h5><form data-panel-ajax-mutation method="POST" action="{{ route('vendor.shipping.save') }}">@include('management.partials.basic-shipping-fields')</form></div></div>
@include('management.partials.vendor-delivery-settings')
</div></div>
@endsection
