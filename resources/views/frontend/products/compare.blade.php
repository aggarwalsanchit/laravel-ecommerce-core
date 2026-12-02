@extends('frontend.layouts.app')
@section('title','Compare products')
@section('content')
<div class="bg-white border rounded-lg p-4 space-y-4">
<div class="flex flex-wrap justify-between items-center gap-3"><h1 class="text-xl font-bold">Compare products ({{ $products->count() }}/4)</h1><a class="text-blue-600" href="{{ route('frontend.products.index') }}">Browse products</a>
@if($products->isNotEmpty())<form method="POST" action="{{ route('frontend.compare.clear') }}">@csrf @method('DELETE')<button class="border rounded px-3 py-2">Clear comparison</button></form>@endif</div>
@if($products->isEmpty())<p class="text-gray-500">Add products from the catalog to compare them.</p>@else
@if($products->count()===1)<p>Add another product to see differences.</p>@endif
<div class="overflow-x-auto"><table class="w-full text-sm border-collapse"><thead><tr><th scope="col" class="p-3 text-left">Product</th>
@foreach($products as $product)<th scope="col" class="border p-3 align-top text-left" style="min-width: 190px">
<a href="{{ route('frontend.products.show',$product->slug) }}">@if($product->storefront_image)<img class="w-32 h-32 object-contain" src="{{ Storage::url($product->storefront_image) }}" alt="{{ $product->name }}">@endif {{ $product->name }}</a>
<form method="POST" action="{{ route('frontend.compare.remove',$product->id) }}">@csrf @method('DELETE')<button class="text-red-600 mt-2">Remove</button></form></th>@endforeach</tr></thead><tbody>
<tr><th scope="row" class="border p-3 text-left">Listed base price</th>@foreach($products as $product)<td class="border p-3">₹{{ number_format($product->price,2) }}</td>@endforeach</tr>
<tr><th scope="row" class="border p-3 text-left">Brand</th>@foreach($products as $product)<td class="border p-3">{{ $product->brand?->name ?? '—' }}</td>@endforeach</tr>
<tr><th scope="row" class="border p-3 text-left">Seller</th>@foreach($products as $product)<td class="border p-3">{{ $product->shop?->shop_name ?? '—' }}</td>@endforeach</tr>
<tr><th scope="row" class="border p-3 text-left">Rating</th>@foreach($products as $product)<td class="border p-3">{{ $product->approved_reviews ? number_format($product->approved_rating,1).'/5 ('.$product->approved_reviews.')' : 'No reviews' }}</td>@endforeach</tr>
@foreach($specs as $spec)
@php
$values=$products->map(function($product) use ($spec) { $v=array_unique($spec['values'][$product->id] ?? []); sort($v); return implode(', ',$v); });
$different=$values->unique()->count()>1;
@endphp
<tr class="{{ $different ? 'bg-yellow-50' : '' }}"><th scope="row" class="border p-3 text-left">{{ $spec['name'] }} @if($different)<span class="text-xs text-gray-500">(differs)</span>@endif</th>@foreach($values as $value)<td class="border p-3">{{ $value !== '' ? $value : '—' }}</td>@endforeach</tr>
@endforeach
<tr><th scope="row" class="border p-3 text-left">Availability / purchase</th>@foreach($products as $product)
@php $available=$product->variants->filter(fn($v)=>$v->stock_status==='instock' && $v->stock_quantity>0); $inStock=$product->variants->isNotEmpty() ? $available->isNotEmpty() : ($product->stock_status==='instock' && (!$product->track_stock || $product->stock_quantity>0)); @endphp
<td class="border p-3 align-top">@if($inStock)<form method="POST" action="{{ route('frontend.cart.add',$product) }}" class="space-y-2">@csrf
@if($product->variants->isNotEmpty())<label>Variant<select name="variant_id" required class="border rounded p-2 w-full">@foreach($available as $variant)<option value="{{ $variant->id }}">{{ $variant->color?->name }} {{ $variant->size?->name }} {{ $variant->sku }} — ₹{{ number_format($variant->price ?? $product->price,2) }}</option>@endforeach</select></label>@endif
<input type="hidden" name="qty" value="1"><button class="bg-blue-600 text-white rounded px-3 py-2">Add to cart</button></form>@else Out of stock @endif</td>@endforeach</tr>
</tbody></table></div><p class="text-xs text-gray-500">Listed prices exclude quantity pricing, discounts and shipping. Final price and stock are validated when adding to cart. Highlighted specification rows differ; — means unspecified.</p>
@endif</div>
@endsection
