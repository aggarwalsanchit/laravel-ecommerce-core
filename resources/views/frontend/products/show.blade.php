@extends('frontend.layouts.app')

@section('title', $product->meta_title ?: $product->name)
@section('seo')
<meta name="description" content="{{ $product->meta_description ?: Str::limit(strip_tags($product->description ?? $product->name),160) }}">
@endsection

@section('social_type', 'product')
@section('social_title', $product->og_title ?: ($product->meta_title ?: $product->name))
@section('social_description', $product->og_description ?: ($product->meta_description ?: Str::limit(strip_tags($product->description ?? $product->name),160)))
@section('social_image', $product->og_image ? url(Storage::url('products/og/'.basename($product->og_image))) : ($product->storefront_image ? url(Storage::url($product->storefront_image)) : ''))
@section('social_image_alt', $product->name)

@section('content')
<div class="grid md:grid-cols-2 gap-8 bg-white rounded-lg border p-6">
    <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden">
        @if($product->storefront_image)
        <img src="{{ Storage::url($product->storefront_image) }}" alt="{{ $product->mainImage?->alt_text ?: $product->name }}"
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
                <a href="{{ route('frontend.shops.show',$product->shop->shop_slug) }}">{{ $product->shop->shop_name }}</a>
            </span>

        </div>

        @include('frontend.partials.shop-purchase-info', ['seller'=>$product->shop, 'exchangeProduct'=>$product])
        @endif

        <p class="text-3xl font-bold text-blue-600 mt-3">
            @if($unitPrice !== null)₹{{ number_format($unitPrice, 2) }}@else Select a variant @endif
        </p>

        <p class="text-sm text-gray-500">Unit price for quantity 1. Eligible quantity pricing and discounts are recalculated in the cart.</p>

        @if($product->description)
        <p class="text-gray-600 mt-4 leading-relaxed">{{ $product->description }}</p>
        @endif

        @if($product->attributeValues->isNotEmpty())
        <section class="mt-4 border rounded p-3" aria-label="Product specifications">
            <h2 class="font-semibold mb-2">Product specifications</h2>
            @foreach($product->attributeValues as $spec)
            @if($spec->attribute)
            <details class="border-t py-2" data-engagement-attribute="{{ route('frontend.interaction',$product->id) }}" data-attribute-row="{{ $spec->id }}">
                <summary class="cursor-pointer">{{ $spec->attribute->name }}</summary>
                <p class="mt-1 text-gray-600">{{ $spec->attributeValue?->value ?? $spec->value }}</p>
            </details>
            @endif
            @endforeach
        </section>
        @endif

        @if($product->variants->isNotEmpty())
        <form method="POST" action="{{ route('frontend.cart.add', $product) }}" class="mt-4 space-y-2">@csrf
            <label>Select variant<select name="variant_id" data-engagement-variant="{{ route('frontend.interaction',$product->id) }}" required class="border p-2 w-full">@foreach($product->variants as $variant)
            <option value="{{ $variant->id }}" @disabled($variant->stock_quantity <= 0 || $variant->stock_status !== 'instock')>{{ $variant->color?->name }} {{ $variant->size?->name }} — ₹{{ number_format($variantPrices[$variant->id], 2) }} — {{ $variant->stock_quantity > 0 ? 'In stock' : 'Out of stock' }}</option>
            @endforeach</select></label>
            <input name="qty" type="number" min="1" max="1000" value="1" required><button class="bg-blue-600 text-white px-4 py-2">Add to cart</button>
        </form>
        @elseif($product->track_stock && $product->stock_quantity <= 0)
            <p class="mt-4 text-red-600">Out of stock</p>
            @else
            <form action="{{ route('frontend.cart.add', $product) }}" method="POST" class="mt-6 flex gap-3">
                @csrf
                <input type="number" name="qty" value="1" min="1" max="1000"
                    class="border rounded px-3 py-2 w-20">
                <button class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                    Add to Cart
                </button>
            </form>
            @endif

<form method="POST" action="{{ route('frontend.compare.add', $product->id) }}" class="mt-2">@csrf
<button class="border rounded px-3 py-2 text-sm hover:bg-gray-100">Add to comparison</button>
</form>
            <a href="{{ route('frontend.products.index') }}"
                class="inline-block mt-4 text-sm text-gray-500 hover:underline">← Back to products</a>
    </div>
</div>
@auth('web')<form class="space-y-3 bg-white border rounded p-4 my-3" method="POST" action="{{ route('frontend.wishlist.add',$product->id) }}">@csrf <button class="bg-blue-600 text-white rounded px-4 py-2">Save to wishlist</button></form>@endauth
<section class="border rounded p-4 my-3" id="product-sharing"><h2>Share product</h2><p>Instagram and Snapchat: use your device share menu or copy the link.</p>@foreach(['facebook'=>'Facebook','whatsapp'=>'WhatsApp','threads'=>'Threads','x'=>'X','telegram'=>'Telegram','pinterest'=>'Pinterest','native'=>'More apps','copy'=>'Copy link'] as $key=>$label)<button type="button" class="border p-2" data-platform="{{ $key }}">{{ $label }}</button>@endforeach <span role="status" id="share-status"></span></section>
<script>
(()=>{const url=@json(route('frontend.products.show',$product->slug)), endpoint=@json(route('frontend.share-event',$product->id)), name=@json($product->name);const e=encodeURIComponent;const links={facebook:'https://www.facebook.com/sharer/sharer.php?u='+e(url),whatsapp:'https://wa.me/?text='+e(name+' '+url),threads:'https://www.threads.net/intent/post?text='+e(name+' '+url),x:'https://twitter.com/intent/tweet?url='+e(url)+'&text='+e(name),telegram:'https://t.me/share/url?url='+e(url)+'&text='+e(name),pinterest:'https://pinterest.com/pin/create/button/?url='+e(url)+'&description='+e(name)};document.querySelectorAll('#product-sharing button').forEach(b=>b.addEventListener('click',async()=>{const platform=b.dataset.platform;const variant=document.querySelector('select[name=variant_id]')?.value;fetch(endpoint,{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({platform,variant_id:variant||null})}).catch(()=>{});try{if(links[platform])window.open(links[platform],'_blank','noopener,noreferrer');else if(platform==='native'&&navigator.share)await navigator.share({title:name,url});else {await navigator.clipboard.writeText(url);document.getElementById('share-status').textContent='Link copied';}}catch(err){document.getElementById('share-status').textContent='Share unavailable; copy the address from your browser.';}}));})();
</script><section class="mt-6"><h2 class="text-xl font-bold">Customer reviews</h2>
@if($ratingTotal)<p class="font-semibold">{{ number_format($ratingAverage,1) }}/5 · {{ $ratingTotal }} approved reviews</p>
@for($star=5;$star>=1;$star--)<div class="flex items-center gap-3 my-1"><span>{{ $star }} stars</span><progress max="{{ $ratingTotal }}" value="{{ $ratingCounts->get($star,0) }}"></progress><span>{{ $ratingCounts->get($star,0) }}</span></div>
@endfor
@endif
@forelse($reviews as $review)<article class="border p-3 my-2"><strong>{{ $review->user?->name ?? 'Customer' }} — {{ $review->rating }}/5</strong><p>{{ $review->comment }}</p>
@if($review->admin_reply)<p>Store response: {{ $review->admin_reply }}</p>
@endif
</article>
@empty
<p>No approved reviews yet.</p>
@endforelse
{{ $reviews->links() }}
@auth('web') 
@if($ownReview)<p>Your review: {{ $ownReview->is_approved ? 'Published' : 'Awaiting moderation or hidden' }}</p>
@endif
 
@if($canReview)<form class="space-y-3 bg-white border rounded p-4 my-3" method="POST" action="{{ route('frontend.reviews.store',$product->id) }}">
@csrf
 <p>Only customers with a delivered purchase can review.</p><label>Rating <select class="border p-2" name="rating" required>
@for($star=5;$star>=1;$star--)<option value="{{ $star }}" @selected((int)old('rating',$ownReview?->rating ?? 5)===$star)>{{ $star }}/5</option>
@endfor
</select></label><label class="block">Review<textarea class="border w-full" name="comment" required maxlength="2000">{{ old('comment',$ownReview?->comment) }}</textarea></label><button class="bg-blue-600 text-white rounded px-4 py-2">{{ $ownReview ? 'Update review' : 'Submit review' }}</button></form>
@else
<p>A paid, delivered, non-refunded purchase is required to review.</p>
@endif
 
@endauth
</section><section class="border rounded p-4 my-4" id="product-questions"><h2 class="text-xl font-bold">Product questions and answers</h2>
@forelse($questions as $question)<article class="border-b py-3"><strong>{{ $question->question }}</strong>
@if($question->answer)<p class="mt-2">Store response: {{ $question->answer->answer }}</p>
@else
<p class="text-gray-500">Awaiting answer</p>
@endif
</article>
@empty
<p>No approved questions yet.</p>
@endforelse
{{ $questions->links() }}
@auth('web')<form method="POST" action="{{ route('frontend.questions.store',$product->id) }}" class="space-y-2 mt-4">
@csrf
<label for="product-question">Ask a question</label><textarea id="product-question" name="question" class="border rounded w-full p-2" minlength="5" maxlength="1000" required></textarea><p class="text-sm text-gray-500">Do not include personal or contact information. Questions are moderated.</p><button class="bg-blue-600 text-white px-4 py-2 rounded">Submit question</button></form>
@else
<p><a class="underline" href="{{ route('frontend.login') }}">Sign in to ask a question</a></p>
@endauth
</section>
@endsection