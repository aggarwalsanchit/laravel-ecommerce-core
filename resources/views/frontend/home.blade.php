@extends('frontend.layouts.app')
@section('title','Shop')
@section('content')
@foreach($sections as $section)
@php $key=$section->section_key; @endphp
@php $items=$data[$key]; @endphp
@if($key==='banners')
    @forelse($items as $banner)
    <section class="rounded-lg overflow-hidden mb-6 bg-gray-100"><picture>@if($banner->mobile_image)<source media="(max-width: 767px)" srcset="{{ asset('storage/'.$banner->mobile_image) }}">@endif<img loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" class="w-full h-auto" src="{{ asset('storage/'.$banner->desktop_image) }}" alt="{{ $banner->alt_text }}"></picture><div class="p-4"><h2 class="text-2xl font-bold">{{ $banner->title }}</h2><p>{{ $banner->subtitle }}</p>@if($banner->destination && $banner->button_text)<a class="underline" href="{{ $banner->destination }}">{{ $banner->button_text }}</a>@endif</div></section>
    @empty
    <section class="bg-gray-900 text-white rounded-lg p-8 mb-6"><h1 class="text-3xl font-bold">{{ trim((string) ($websiteSettings->website_name ?? '')) ?: config('app.name') }}</h1><p class="my-3">{{ trim((string) ($websiteSettings->website_tagline ?? '')) ?: 'Shop products from verified sellers.' }}</p><a class="underline" href="{{ route('frontend.products.index') }}">Browse products</a></section>
    @endforelse
@elseif($items->isNotEmpty())
<section class="mb-8"><h2 class="text-2xl font-bold mb-4">{{ $section->heading }}</h2>
@if(in_array($key,['categories','brands','shops'],true))
<div class="flex flex-wrap gap-3">@foreach($items as $item)<a class="border rounded-lg p-3 bg-white" href="{{ $key==='shops' ? route('frontend.shops.show',$item->shop_slug) : route('frontend.products.index',[$key==='categories'?'category':'brand'=>$item->id]) }}">{{ $key==='shops'?$item->shop_name:$item->name }}</a>@endforeach</div>
@else
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">@foreach($items as $product)@include('frontend.partials.product-card',['product'=>$product])@endforeach</div>
@if($key==='latest')<div class="mt-8">{{ $items->links() }}</div>@endif
@endif
</section>
@endif
@endforeach
@endsection
