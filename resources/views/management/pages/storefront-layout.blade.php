@extends('management.layouts.app')
@section('title','Storefront Builder — Homepage')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading',['heading'=>'Storefront Builder — Homepage','description'=>'Mix and match original template designs, reorder sections and preview your draft before publishing.'])
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(!$available)
<div class="card"><div class="card-body"><h5>Optional storefront module is not installed</h5><p class="mb-0">Install the private storefront files and run the migrations. The existing frontend remains available.</p></div></div>
@else
<div class="alert alert-info">The classic homepage is unchanged. Use the existing Homepage Banners and Homepage Items screens to manage content. Design, order and visibility are saved separately here. Preview images show the source template, not your live products. Unsupported sample features are omitted from the live storefront.</div>
<form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-layout.save') }}" id="storefront-builder">@csrf
@if(count($designs['pages']))
<div class="card"><div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div><h5 class="mb-1">Original homepage design library</h5><small class="text-muted">Open any original reference or load a customizable starter layout. Loading a starter does not save it.</small></div><button class="btn btn-outline-primary" type="button" id="toggle-storefront-gallery" aria-expanded="false" aria-controls="storefront-gallery">Browse all {{ count($designs['pages']) }} designs</button></div>
<div class="card-body" id="storefront-gallery" hidden><div class="row g-3">
@foreach($designs['pages'] as $key=>$page)
<div class="col-12 col-sm-6 col-xl-3"><div class="border rounded h-100 overflow-hidden"><div class="bg-light text-center" style="height:210px;overflow:hidden;">@if($page['image'])<img src="{{ $page['image'] }}" loading="lazy" alt="{{ $page['label'] }} original design preview" class="img-fluid" style="width:100%;height:100%;object-fit:contain;object-position:top">@else<div class="p-4 text-muted">Image unavailable</div>@endif</div><div class="p-3"><h6>{{ $page['label'] }}</h6><p class="small text-muted">{{ $page['original_thumbnail'] ? 'Original supplied thumbnail' : 'Rendered original reference' }}</p><div class="d-flex flex-wrap gap-2">@if($page['reference'])<a href="{{ $page['reference'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Original preview</a>@endif<button type="button" data-storefront-preset="{{ $key }}" class="btn btn-sm btn-primary">Use starter</button></div></div></div></div>
@endforeach
</div></div></div>
@endif
<div class="card"><div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><h5 class="mb-0">Header and footer</h5><a class="btn btn-outline-primary" href="{{ route('frontend.storefront.home') }}" target="_blank" rel="noopener">Open saved storefront</a></div><div class="card-body row g-3">
@foreach(['header'=>'headers','footer'=>'footers'] as $field=>$kind)
<div class="col-md-6"><label class="form-label" for="storefront-{{ $field }}">{{ ucfirst($field) }} design</label><select class="form-select" name="{{ $field }}" id="storefront-{{ $field }}" required>@foreach($catalog[$kind] as $id=>$label)<option value="{{ $id }}" @selected($configuration[$field]===$id)>{{ $label }}</option>@endforeach</select><div id="storefront-{{ $field }}-image" class="mt-2"></div><button type="button" data-storefront-picker="{{ $kind }}" class="btn btn-sm btn-outline-primary mt-2">Choose visually</button></div>
@endforeach
</div></div>
<div class="card"><div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><h5 class="mb-0">Homepage sections</h5><button type="button" id="add-storefront-section" class="btn btn-outline-primary"><i class="ti ti-plus"></i> Add section</button></div><div class="card-body">
<p class="text-muted">Drag a section using its handle, or use the up/down buttons. The top row appears first. Choose a design independently for every section. Empty data sections are hidden on the website. The Instagram gallery uses featured catalog photos (then recent products) and the Instagram profile URL in Website Settings; it is not a live social feed.</p>
<div id="storefront-rows"></div>
<noscript><div class="alert alert-warning">Enable JavaScript to edit the layout.</div></noscript>
<div class="d-flex flex-wrap gap-2 mt-3"><button type="submit" id="save-storefront-layout" class="btn btn-primary" disabled>Save homepage layout</button><button type="submit" id="preview-storefront-layout" class="btn btn-outline-primary" formaction="{{ route('admin.storefront-layout.preview') }}" formtarget="storefront-draft-preview" disabled>Preview draft</button><button type="submit" id="preview-storefront-tab" class="btn btn-outline-secondary" formaction="{{ route('admin.storefront-layout.preview') }}" formtarget="_blank" disabled>Preview in new tab</button></div>
</div></div></form>
<div class="card" id="storefront-preview-card" hidden><div class="card-header d-flex flex-wrap justify-content-between gap-2"><div><h5 class="mb-1">Draft storefront preview</h5><small class="text-muted">Unsaved layout with live catalog data. Refresh the preview after editing.</small></div><div class="btn-group" role="group" aria-label="Preview screen size"><button type="button" class="btn btn-outline-secondary" data-preview-width="100%">Desktop</button><button type="button" class="btn btn-outline-secondary" data-preview-width="768px">Tablet</button><button type="button" class="btn btn-outline-secondary" data-preview-width="390px">Mobile</button></div></div><div class="card-body bg-light text-center"><iframe name="storefront-draft-preview" id="storefront-draft-preview" title="Unsaved storefront preview" sandbox="allow-scripts" style="width:100%;max-width:100%;height:780px;border:1px solid #d1d5db;background:#fff"></iframe></div></div>
<dialog id="storefront-design-picker" class="border rounded p-0" style="width:min(1100px,95vw);max-height:90vh;overflow:auto"><div class="p-3 border-bottom d-flex justify-content-between align-items-center"><h5 class="mb-0" id="storefront-picker-title">Choose design</h5><button type="button" class="btn btn-outline-secondary btn-sm" id="storefront-picker-close">Close</button></div><div class="p-3 row g-3" id="storefront-picker-options"></div></dialog>
<script type="application/json" id="storefront-catalog">{!! json_encode($catalog['sections'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script type="application/json" id="storefront-all-catalog">{!! json_encode($catalog, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script type="application/json" id="storefront-designs">{!! json_encode($designs, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script type="application/json" id="storefront-config">{!! json_encode($configuration['sections'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script type="application/json" id="storefront-titles">{!! json_encode(\App\Services\StorefrontLayouts::SECTION_TITLES, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script type="application/json" id="storefront-collection-choices">{!! json_encode($collectionChoices, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script type="application/json" id="storefront-collection-sources">{!! json_encode(\App\Services\StorefrontLayouts::TAB_SOURCES, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script src="{{ asset('adminpanel/assets/js/storefront-builder.js') }}?v=category-levels1" defer></script>
@endif
</div></div>
@endsection
