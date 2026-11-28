<a href="{{ route('frontend.products.show', ['product' => $product->slug]) }}"
    class="block bg-white rounded-lg border hover:shadow-md transition">
    <div class="aspect-square bg-gray-100 rounded-t-lg overflow-hidden">
        @if($product->storefront_image)
        <img src="{{ Storage::url($product->storefront_image) }}" alt="{{ $product->name }}"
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

        <h3 class="font-medium text-sm truncate">
            {{ $product->name }}
        </h3>

        <p class="text-blue-600 font-semibold mt-1">
            ₹{{ number_format($product->price, 2) }}
        </p>

        @if ($product->shop)
        <p class="text-xs text-gray-500 mt-1">
            Sold by: {{ $product->shop->shop_name }}
        </p>
        @endif

    </div>
</a>