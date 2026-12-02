@extends('frontend.layouts.app')
@section('title', $shop->seo_title ?: $shop->shop_name)
@section('seo')
<meta name="description" content="{{ $shop->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($shop->shop_description ?? ''), 160) }}">
@endsection
@section('social_title', $shop->seo_title ?: $shop->shop_name)
@section('social_description', $shop->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($shop->shop_description ?? ''),160))
@section('social_image', $shop->shop_banner ? asset('storage/'.$shop->shop_banner) : ($shop->shop_logo ? asset('storage/'.$shop->shop_logo) : ''))
@section('social_image_alt', $shop->shop_name)

@section('content')
<div class="bg-white border rounded-lg overflow-hidden mb-6">
@if($shop->shop_banner)<img class="w-full h-48 md:h-64 object-cover" src="{{ asset('storage/'.$shop->shop_banner) }}" alt="{{ $shop->shop_name }} banner">@endif
<div class="p-4 md:p-6"><div class="flex items-center gap-4">
@if($shop->shop_logo)<img class="w-20 h-20 object-contain rounded border" src="{{ asset('storage/'.$shop->shop_logo) }}" loading="lazy" decoding="async" alt="{{ $shop->shop_name }} logo">@endif
<div><h1 class="text-2xl font-bold">{{ $shop->shop_name }}</h1><p class="text-sm text-gray-600">{{ $shop->store_type_label }} · Verified shop</p></div></div>
@if($shop->shop_description)<p class="my-4 whitespace-pre-line">{{ $shop->shop_description }}</p>@endif
<div class="flex flex-wrap gap-4 text-sm">
@if($shop->shop_email)<span>{{ $shop->shop_email }}</span>@endif
@if($shop->shop_phone)<span>{{ $shop->shop_phone_code }} {{ $shop->shop_phone }}</span>@endif
@php
    $whatsapp = preg_replace('/[^0-9]/','',$shop->shop_whatsapp ?? '');
@endphp
@if(strlen($whatsapp)>=7 && strlen($whatsapp)<=15)<a class="text-blue-600" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif
@foreach(['shop_website'=>'Website','social_facebook'=>'Facebook','social_instagram'=>'Instagram','social_youtube'=>'YouTube'] as $field=>$label)
@if($shop->$field && in_array(strtolower(parse_url($shop->$field,PHP_URL_SCHEME) ?? ''),['http','https'],true))<a class="text-blue-600" href="{{ $shop->$field }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>@endif
@endforeach

</div>
@include('frontend.partials.shop-purchase-info', ['seller'=>$shop, 'exchangeProduct'=>null])
</div></div>
<h2 class="text-xl font-semibold mb-4">Products</h2><div class="grid grid-cols-2 md:grid-cols-4 gap-4">@forelse($products as $product)<div>@include('frontend.partials.product-card',['product'=>$product])</div>@empty<p>No products found.</p>@endforelse</div><div class="mt-4">{{ $products->links() }}</div>
@endsection
