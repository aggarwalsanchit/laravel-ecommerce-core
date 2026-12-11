@extends('management.layouts.app')
@section('title','Storefront Design — '.$product->name)
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading',['heading'=>'Storefront Design — '.$product->name,'description'=>'Select a product-specific layout and optional components.'])
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="d-flex gap-2 mb-3"><a class="btn btn-outline-secondary" href="{{ route($panel.'.storefront-products.index') }}">Back to product designs</a>@if($product->status && $product->approval_status==='approved')<a class="btn btn-outline-primary" target="_blank" rel="noopener" href="{{ route('frontend.storefront.products.show',$product->slug) }}">View saved storefront</a>@endif</div>
<form method="GET" class="card"><div class="card-body d-flex gap-2 align-items-end"><div class="flex-grow-1"><label for="related-search" class="form-label">Search same-shop products for associations (before editing)</label><input class="form-control" id="related-search" name="related" value="{{ $search }}"></div><button class="btn btn-outline-primary">Find products</button></div></form>
<form method="POST" action="{{ route($panel.'.storefront-products.save',$product->id) }}">@csrf
<div class="card"><div class="card-header"><h5 class="mb-0">Product detail layout</h5></div><div class="card-body"><p class="text-muted">Original template reference previews contain sample content. Your saved product uses real catalog and inventory data.</p><div class="row g-3">@foreach(\App\Services\StorefrontProductDesigns::LAYOUTS as $key=>$label)<div class="col-sm-6 col-xl-3"><div class="border rounded h-100 p-3">@if(is_file(public_path('storefront-assets/previews/product-'.$key.'.jpg')))<a href="{{ route($panel.'.storefront-products.reference',$key) }}" target="_blank" rel="noopener"><img class="img-fluid w-100 mb-2" src="{{ asset('storefront-assets/previews/product-'.$key.'.jpg') }}" alt="{{ $label }} reference"></a>@endif<div class="form-check"><input class="form-check-input" type="radio" required name="layout" id="layout-{{ $key }}" value="{{ $key }}" @checked(old('layout',$settings['layout'])===$key)><label for="layout-{{ $key }}" class="form-check-label fw-semibold">{{ $label }}</label></div><a href="{{ route($panel.'.storefront-products.reference',$key) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary mt-2">Original preview</a></div></div>@endforeach</div><p class="text-muted mt-3 mb-0">The out-of-stock design applies automatically when every purchasable variant is unavailable. <a target="_blank" rel="noopener" href="{{ route($panel.'.storefront-products.reference','out') }}">Preview out-of-stock design</a>.</p></div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Optional components</h5></div><div class="card-body">
@foreach(['progress'=>'Available and sold progress bar','timer'=>'Countdown timer','look'=>'Buy the Look'] as $key=>$label)<div class="d-flex flex-wrap align-items-center gap-3 mb-3"><input type="hidden" name="{{ $key }}" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="opt-{{ $key }}" name="{{ $key }}" value="1" @checked(old($key,$settings[$key]))><label for="opt-{{ $key }}" class="form-check-label">{{ $label }}</label></div><a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="{{ route($panel.'.storefront-products.reference',$key) }}">Preview</a></div>@endforeach
<p class="text-muted">Sold counts use delivered, paid quantities minus recorded refunded units. Untracked stock has no numerical progress bar.</p>
<div class="mb-3">
<h5>Product card tags</h5>
<p class="text-muted">Choose any combination of available tags. Lower priority numbers appear first. Flash Sale is automatic and always first while the card countdown is active.</p>
<label class="form-label" for="tag-display">Display mode</label>
<select class="form-select mb-3" name="card_tag_display" id="tag-display">
<option value="single" @selected(old('card_tag_display',$settings['card_tag_display'])==='single')>Show one tag (highest priority)</option>
<option value="multiple" @selected(old('card_tag_display',$settings['card_tag_display'])==='multiple')>Show all selected tags</option>
</select>
@php $checkedTags = array_map('intval', old('card_tag_ids', $errors->any() && old('layout') ? [] : $selectedTagIds) ?? []); @endphp
<div class="row g-2">
@forelse($tagOptions as $tag)
<div class="col-sm-6 col-lg-4"><div class="form-check border rounded p-2 ps-4">
<input class="form-check-input" type="checkbox" name="card_tag_ids[]" id="tag-{{ $tag->id }}" value="{{ $tag->id }}" @checked(in_array((int)$tag->id,$checkedTags,true))>
<label class="form-check-label" for="tag-{{ $tag->id }}"><span class="badge" style="background-color:{{ \App\Services\StorefrontProductTags::hex($tag->background_color,'#171717') }};color:{{ \App\Services\StorefrontProductTags::hex($tag->text_color,'#FFFFFF') }}">{{ $tag->name }}</span> <small class="text-muted">{{ $tag->product_id?'Product only':($tag->shop_id?'Shop':'Shared') }} · {{ $tag->sort_order }}{{ $tag->is_active?'':' · Disabled' }}</small></label>
</div></div>
@empty
<div class="col-12 text-muted">No tags available. Create a tag below.</div>
@endforelse
</div><p class="text-muted small mt-2">Disabled tags stay assigned but will not display. You can assign up to 100 tags per product. Manage tag names, colors and priority in <a href="{{ route($panel.'.storefront-tags.index') }}">Product Tags</a>.</p>
</div>
<label class="form-label" for="card-promotion">Product card promotion (homepage and catalog)</label><select class="form-select mb-2" id="card-promotion" name="card_promotion">@foreach(['none'=>'None','timer'=>'Countdown timer','strip'=>'Moving promotional strip'] as $key=>$label)<option value="{{ $key }}" @selected(old('card_promotion',$settings['card_promotion'])===$key)>{{ $label }}</option>@endforeach</select><p class="text-muted small">The original template places both in the same image area, so select one. A real product-specific offer is required. Original responsive visibility is retained.</p><label class="form-label" for="offer-id">Product-specific offer (Buy X Get Y / timer)</label><select class="form-select" name="offer_id" id="offer-id"><option value="">None</option>@foreach($offers as $offer)<option value="{{ $offer->id }}" @selected((string)old('offer_id',$settings['offer_id'])===(string)$offer->id)>{{ $offer->name }} — {{ $offer->discount_type }} — {{ $offer->status?'Enabled':'Disabled' }}{{ $offer->end_date?' — Ends '.$offer->end_date->format('Y-m-d H:i'):'' }}</option>@endforeach</select><p class="small text-muted mt-2">Use the existing Discounts module to create offers targeted to this product. A countdown needs a real end date. Buy X Get Y applies to quantities of the same product/variant for signed-in customers only; checkout enforces all existing coupon limits. Volume discount uses existing tier prices.</p>
@foreach(['look_ids'=>'Buy the Look products'] as $key=>$label)<label class="form-label mt-3" for="{{ $key }}">{{ $label }} (up to 8)</label><select multiple size="7" class="form-select" name="{{ $key }}[]" id="{{ $key }}">@foreach($related as $item)<option value="{{ $item->id }}" @selected(in_array($item->id,array_map('intval',old($key,$settings[$key])??[]),true))>{{ $item->name }} (#{{ $item->id }})</option>@endforeach</select>@endforeach
<p class="small text-muted mt-2">Frequently Bought Together is calculated automatically from paid orders (at least two shared orders, up to three recommendations).</p><p class="small text-muted mt-2">Hold Ctrl to select multiple products. Only products from the same shop can be associated. Recommendations do not create an additional bundle discount.</p>
</div></div><button class="btn btn-primary" type="submit">Save product design</button></form>
<div class="card mt-3"><div class="card-header"><h5 class="mb-0">Create a custom tag</h5></div><div class="card-body">
<p class="text-muted">Save any product design changes above before creating a tag. After creation, select the tag and save the design.</p>
<form method="POST" action="{{ route($panel.'.storefront-tags.product',$product->id) }}">@csrf
<div class="mb-3"><label class="form-label" for="tag-scope">Availability</label><select name="tag_scope" id="tag-scope" class="form-select"><option value="product">This product only</option><option value="shop">Reusable for products in this shop</option></select></div>
@include('management.partials.storefront-tag-fields',['tag'=>null,'prefix'=>'custom'])
<button class="btn btn-primary mt-3" type="submit">Create custom tag</button>
</form></div></div>
</div></div>@endsection
