@extends('management.layouts.app')
@section('title','Storefront Page Content')
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-storefront-page-copy">
@include('management.partials.page-heading',['heading'=>'Storefront Page Content','description'=>'Edit text only. The original Ochaka HTML, classes, images and layout stay fixed.'])
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card"><div class="card-body">
<ul class="nav nav-pills flex-wrap gap-2">
@foreach($pages as $key=>$label)
<li class="nav-item"><a class="nav-link {{ $page===$key?'active':'' }}" href="{{ route('admin.storefront-copy.index',$key) }}">{{ $label }}</a></li>
@endforeach
</ul>
</div></div>
@if(!$installed)
<div class="alert alert-info">Install the private storefront page-copy files first.</div>
@elseif(!$available)
<div class="alert alert-warning">Run php artisan migrate to enable editing. The original page text is already available.</div>
@else
<div class="alert alert-info">The initial content is the original template's sample text, including example testimonials, claims, addresses and FAQs. Replace it with accurate business information before going live. Classic frontend CMS content is managed separately.</div>
<form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-copy.save',$page) }}">
@csrf
@method('PUT')
@foreach($groups as $group=>$fields)
<div class="card"><div class="card-header"><h5 class="mb-0">{{ $group }}</h5></div><div class="card-body">
@foreach($fields as $key=>$field)
<div class="mb-3"><label class="form-label" for="copy-{{ $key }}">{{ $field['label'] }} <small class="text-muted">({{ $key }})</small></label>
@if(strlen($field['value'])>100 || $field['kind']==='map')
<textarea class="form-control" rows="4" name="copy[{{ $key }}]" id="copy-{{ $key }}" maxlength="3000" required>{{ old('copy.'.$key,$values[$key]) }}</textarea>
@else
<input class="form-control" type="{{ $field['kind']==='url'?'url':'text' }}" name="copy[{{ $key }}]" id="copy-{{ $key }}" value="{{ old('copy.'.$key,$values[$key]) }}" maxlength="3000" required>
@endif
@error('copy.'.$key)<div class="text-danger small">{{ $message }}</div>@enderror
</div>
@endforeach
</div></div>
@endforeach
<div class="card"><div class="card-body d-flex flex-wrap gap-2"><button type="submit" class="btn btn-primary">Save {{ $pages[$page] }}</button><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="{{ route('frontend.storefront.'.($page==='faq'?'faqs':$page)) }}">Open page</a></div></div>
</form>
<div class="card"><div class="card-header"><h5 class="mb-0">Restore original text</h5></div><div class="card-body"><form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-copy.reset',$page) }}">
@csrf
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirm_reset" value="1" id="confirm-reset" required><label class="form-check-label" for="confirm-reset">Discard my saved edits for this page only.</label></div>
<button class="btn btn-outline-danger" type="submit">Restore original Ochaka text</button></form></div></div>
@endif
</div></div>
@endsection
