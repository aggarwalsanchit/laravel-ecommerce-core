@extends('management.layouts.app')
@section('title','Storefront Menu')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading',['heading'=>'Storefront Menu','description'=>'Manage desktop and mobile navigation, dropdown styles and footer link groups.'])
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<form data-panel-ajax-mutation id="sf-menu-editor" method="POST" action="{{ route('admin.storefront-menu.save') }}">
@csrf
<input type="hidden" name="configuration" id="sf-menu-configuration">
<div class="card"><div class="card-header"><h5 class="mb-0">Header navigation</h5></div><div class="card-body">
<p class="text-muted">Add and reorder links. Choose a normal dropdown or the full-width Ochaka mega menu. Each mega menu can have up to five independent link groups.</p>
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="sf-mega-recent"><label class="form-check-label" for="sf-mega-recent">Show recent products with images in mega menus (up to four link groups)</label></div>
<div id="sf-top-editor"></div>
<button type="button" id="sf-add-menu" class="btn btn-outline-primary"><i class="ti ti-plus"></i> Add menu item</button>
</div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Shop category filters</h5></div><div class="card-body"><p class="text-muted">Choose which categories appear in the shop sidebar. This does not restrict the products available in the shop. Selected parent categories include their descendants.</p><div id="sf-shop-category-editor"></div></div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Shop sidebar banner</h5></div><div class="card-body"><p class="text-muted">Use an existing image URL or site path. Leave image and destination blank for the original defaults.</p><div id="sf-shop-banner-editor"></div></div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Footer navigation</h5></div><div class="card-body">
<div class="form-check mb-3"><input type="checkbox" id="sf-footer-custom" class="form-check-input"><label for="sf-footer-custom" class="form-check-label">Use custom footer link groups</label></div>
<p class="text-muted">Most footer designs have two navigation columns; the Art design has three. Edit existing links or add custom labels and URLs. Blank contact overrides use Website Settings.</p>
<div id="sf-footer-editor"></div><h5 class="mt-3">Bottom footer links</h5><div id="sf-bottom-editor"></div><h5 class="mt-3">Footer text and contact information</h5><div id="sf-content-editor"></div>
</div></div>
<div class="alert alert-info">Only published CMS pages and active categories are selectable. Publish Terms and Conditions and Privacy Policy in CMS Pages to activate their newsletter links. Newsletter policy links use the standard CMS policy URLs even when unpublished; publish both pages before using the form publicly. Other unpublished CMS destinations remain unavailable.</div>
<button type="submit" class="btn btn-primary" id="sf-menu-save" disabled>Save storefront menu</button>
<noscript>Enable JavaScript to edit the menu.</noscript>
</form></div></div>
<script type="application/json" id="sf-menu-initial">{!! json_encode($menu, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script type="application/json" id="sf-footer-defaults">{!! json_encode(\App\Models\WebsiteSetting::current()?->only(['contact_address','contact_phone','contact_email','contact_map_url','social_facebook','social_instagram','social_twitter','social_tiktok']) ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
<script type="application/json" id="sf-menu-choices">{!! json_encode($choices, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script type="application/json" id="sf-category-choices">{!! json_encode($categoryChoices, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script src="{{ asset('adminpanel/assets/js/storefront-menu-editor.js') }}" defer></script>
@endsection
