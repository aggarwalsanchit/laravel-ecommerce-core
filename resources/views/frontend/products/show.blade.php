@extends('frontend.layouts.app')

@section('title', $product->name)

@section('content')
<div class="grid md:grid-cols-2 gap-8 bg-white rounded-lg border p-6">
    <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden">
        @if($product->storefront_image)
        <img src="{{ Storage::url($product->storefront_image) }}" alt="{{ $product->name }}"
            class="w-full h-full object-cover">
        @else
        <div class="w-full h-full flex items-center justify-center text-gray-400">No image</div>
        @endif
    </div>

    <div>
        @if ($product->isOwnStoreProduct())

        <span class="inline-flex items-center rounded-full
                bg-green-100 px-3 py-1 mb-3
                text-sm font-medium text-green-700">

            Official Store

        </span>

        @endif

        <h1 class="text-2xl font-bold">
            {{ $product->name }}
        </h1>

        @if ($product->shop)

        <div class="flex items-center gap-2 mt-2">

            <span class="text-sm text-gray-500">
                Sold by:
            </span>

            <span class="text-sm font-semibold text-gray-700">
                {{ $product->shop->shop_name }}
            </span>

        </div>

        @endif

        <p class="text-3xl font-bold text-blue-600 mt-3">
            ₹{{ number_format($product->price, 2) }}
        </p>

        @if($product->description)
        <p class="text-gray-600 mt-4 leading-relaxed">{{ $product->description }}</p>
        @endif

        @if($product->variants->isNotEmpty())
        <div class="mt-4 space-y-2">
            @foreach($product->variants as $variant)
            <p>{{ $variant->color?->name }} {{ $variant->size?->name }} — ₹{{ number_format($variant->price ?? $product->price, 2) }} — {{ $variant->stock_quantity > 0 ? 'In stock' : 'Out of stock' }}</p>
            @endforeach
            <p class="text-gray-500">Variant purchasing is not available yet.</p>
        </div>
        @elseif($product->track_stock && $product->stock_quantity <= 0)
            <p class="mt-4 text-red-600">Out of stock</p>
            @else
            <form action="{{ route('frontend.cart.add', $product) }}" method="POST" class="mt-6 flex gap-3">
                @csrf
                <input type="number" name="qty" value="1" min="1"
                    class="border rounded px-3 py-2 w-20">
                <button class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                    Add to Cart
                </button>
            </form>
            @endif

            <a href="{{ route('frontend.products.index') }}"
                class="inline-block mt-4 text-sm text-gray-500 hover:underline">← Back to products</a>
    </div>
</div>
@endsection