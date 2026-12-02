<div class="flex flex-col min-w-0"><a href="{{ route('frontend.products.show', ['product' => $product->slug]) }}"
    data-engagement-url="{{ route('frontend.interaction',$product->id) }}" data-engagement-event="product_click" class="store-product-card flex-1 block bg-white rounded-lg border hover:shadow-md transition">
    <div class="aspect-square bg-gray-100 rounded-t-lg overflow-hidden">
        @if($product->storefront_image)
        <img loading="lazy" decoding="async" src="{{ Storage::url($product->storefront_image) }}" alt="{{ trim((string) (($product->mainImage ?? $product->images->first())?->alt_text)) ?: $product->name }}"
            class="w-full h-full object-cover">
        @else
        <div class="w-full h-full flex items-center justify-center text-gray-400 text-sm">No image</div>
        @endif
    </div>
    <div class="p-3">

        @if ($product->isOwnStoreProduct())
        <span class="inline-flex items-center rounded-full
                bg-green-100 px-2 py-1 mb-2
                text-xs font-medium text-green-700">

            Official Store

        </span>
        @endif

        <h3 class="font-medium text-sm break-words">
            {{ $product->name }}
        </h3>

        <p class="text-blue-600 font-semibold mt-1">
            Base price ₹{{ number_format($product->price, 2) }}
        </p>

        @if(($product->card_reviews ?? 0) > 0)
        <p class="text-xs text-gray-600 mt-1">★ {{ number_format($product->card_rating, 1) }} / 5 ({{ $product->card_reviews }} reviews)</p>
        @endif
        @if ($product->shop)
        <p class="text-xs text-gray-500 mt-1">
            Sold by: {{ $product->shop->shop_name }}
        </p>
        @endif

    </div>
</a>
<form method="POST" action="{{ route('frontend.compare.add', $product->id) }}" class="mt-2">@csrf
<button class="border rounded px-3 py-2 text-sm hover:bg-gray-100">Add to comparison</button>
</form>
</div>