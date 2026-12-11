<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $siteName = trim((string) ($websiteSettings->website_name ?? '')) ?: config('app.name');
        $pageTitle = trim($__env->yieldContent('title'));
        $publicSeo = request()->routeIs('frontend.home', 'frontend.products.index', 'frontend.products.show', 'frontend.shops.show', 'frontend.pages.show', 'frontend.faqs');
        $filteredListing = request()->routeIs('frontend.products.index') && collect(request()->only(['q','category','brand','min','max','sort']))->contains(fn($value) => $value !== null && $value !== '');
        $canonical = null;
        if ($publicSeo && !$filteredListing) {
            $canonical = url()->current();
            if (request()->routeIs('frontend.home', 'frontend.products.index', 'frontend.shops.show') && filter_var(request()->query('page'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>2]]) !== false) {
                $canonical .= '?page='.(int) request()->query('page');
            }
        }
        $documentTitle = request()->routeIs('frontend.home')
            ? (trim((string) ($websiteSettings->seo_meta_title ?? '')) ?: $siteName)
            : ($pageTitle && $pageTitle !== $siteName ? $pageTitle.' | '.$siteName : $siteName);
    @endphp
    <title>{{ $documentTitle }}</title>
    <meta name="robots" content="{{ $publicSeo && !$filteredListing ? 'index,follow' : 'noindex,follow' }}">
    @if($canonical)<link rel="canonical" href="{{ $canonical }}">@endif
    @hasSection('seo')
        @yield('seo')
    @else
        <meta name="description" content="{{ trim((string) ($websiteSettings->seo_meta_description ?? '')) ?: ($websiteSettings->website_description ?? '') }}">
        <meta name="keywords" content="{{ $websiteSettings->seo_meta_keywords ?? $websiteSettings->website_keywords ?? '' }}">
        <meta name="author" content="{{ $websiteSettings->seo_author ?? '' }}">
    @endif
    @if($canonical)
        @php
            $socialTitle = trim($__env->yieldContent('social_title')) ?: $documentTitle;
            $socialDescription = trim($__env->yieldContent('social_description')) ?: (trim((string) ($websiteSettings->seo_meta_description ?? '')) ?: ($websiteSettings->website_description ?? ''));
            $socialImage = trim($__env->yieldContent('social_image'));
            if (!$socialImage && !empty($websiteSettings->logo_light)) {
                $socialImage = asset('storage/'.$websiteSettings->logo_light);
            }
        @endphp
        <meta property="og:type" content="{{ trim($__env->yieldContent('social_type')) ?: 'website' }}">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:title" content="{{ $socialTitle }}">
        <meta property="og:description" content="{{ $socialDescription }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta name="twitter:card" content="{{ $socialImage ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $socialTitle }}">
        <meta name="twitter:description" content="{{ $socialDescription }}">
        @if($socialImage)
            <meta property="og:image" content="{{ $socialImage }}">
            <meta property="og:image:alt" content="{{ trim($__env->yieldContent('social_image_alt')) ?: $socialTitle }}">
            <meta name="twitter:image" content="{{ $socialImage }}">
            <meta name="twitter:image:alt" content="{{ trim($__env->yieldContent('social_image_alt')) ?: $socialTitle }}">
        @endif
    @endif
    @if($canonical)
        @include('frontend.partials.structured-data')
    @endif
    @if(!empty($websiteSettings->logo_favicon))<link rel="icon" href="{{ asset('storage/'.$websiteSettings->logo_favicon) }}">@endif
    <script src="https://cdn.tailwindcss.com"></script>
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('frontend/storefront-ui.css') }}?v=5">
</head>
<body class="storefront bg-gray-50 text-gray-900 min-h-screen flex flex-col">
@if(config('release.hosted_demo'))
    <div role="note" class="bg-amber-100 text-amber-900 text-center px-4 py-2 text-sm font-medium">
        Portfolio demonstration only — use fictional details. No real purchases, deliveries or bank payouts.
    </div>
@endif
<a class="store-skip" href="#store-main">Skip to content</a>

{{-- Header --}}
<header class="store-header">
    <div class="max-w-7xl mx-auto px-4 py-3 store-header-inner">
        <a href="{{ route('frontend.home') }}" class="store-brand text-xl font-bold">@if(!empty($websiteSettings->logo_light))<img class="h-10 w-auto" src="{{ asset('storage/'.$websiteSettings->logo_light) }}" alt="{{ (trim((string) ($websiteSettings->logo_light_alt_tag ?? '')) ?: $siteName) }}">@else{{ $siteName }}@endif</a>

        <button type="button" class="store-nav-toggle" id="store-nav-toggle" aria-controls="store-navigation" aria-expanded="true">Menu</button>
        <nav id="store-navigation" class="store-nav text-sm" aria-label="Store navigation">
            <a href="{{ route('frontend.guest.orders') }}">Track Order</a>
            <a href="{{ route('frontend.products.index') }}" class="hover:text-blue-600">Products</a>

            <a href="{{ route('frontend.compare.index') }}" class="hover:text-blue-600">Compare ({{ count((array) session('comparison', [])) }})</a>
            <a href="{{ route('frontend.cart.index') }}" class="hover:text-blue-600">
                Cart
                @if(count((array) session('cart', [])) > 0)
                    <span class="ml-1 bg-blue-600 text-white text-xs px-2 py-0.5 rounded-full">
                        {{ count((array) session('cart', [])) }}
                    </span>
                @endif
            </a>

            @auth('web')
                @include('shared.notification-bell', ['notificationPrefix' => 'frontend', 'panelBell' => false])
                <a href="{{ route('frontend.account') }}">My Account</a><a href="{{ route('frontend.wishlist') }}">Wishlist</a><a href="{{ route('frontend.orders.index') }}" class="hover:text-blue-600">My Orders</a>
                <span class="text-gray-400">{{ auth('web')->user()->name }}</span>
                <form action="{{ route('frontend.logout') }}" method="POST" class="inline">
                    @csrf
                    <button class="text-red-600 hover:underline">Logout</button>
                </form>
            @else
                <a href="{{ route('frontend.login') }}" class="hover:text-blue-600">Login</a>
                <a href="{{ route('frontend.register') }}"
                   class="store-register">Register</a>
            @endauth
        </nav>
    </div>
</header>

{{-- Shared flash messages --}}
@foreach(['success','error','warning','info'] as $flashKind)
    @if(is_string(session($flashKind)) && session($flashKind) !== '')
        <div class="store-flash"><div class="store-alert {{ $flashKind === 'info' ? 'success' : $flashKind }}" role="{{ $flashKind === 'error' ? 'alert' : 'status' }}">{{ session($flashKind) }}</div></div>
    @endif
@endforeach

{{-- Content --}}
<main id="store-main" tabindex="-1" class="flex-1 max-w-7xl w-full mx-auto px-4 py-8">
    @if($errors->any())<div class="store-alert error mb-4" role="alert"><p class="font-semibold">Please review the following:</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>

<footer class="bg-white border-t">
<nav aria-label="Website pages" class="max-w-7xl mx-auto px-4 pt-4 flex flex-wrap gap-3 text-sm">@foreach(\App\Models\CmsPage::where('is_published',true)->orderBy('title')->get(['title','slug']) as $footerPage)<a class="underline" href="{{ route('frontend.pages.show',$footerPage->slug) }}">{{ $footerPage->title }}</a>@endforeach @if(\Illuminate\Support\Facades\DB::table('cms_faqs')->join('cms_faq_categories','cms_faqs.category_id','=','cms_faq_categories.id')->where('cms_faqs.is_published',true)->where('cms_faq_categories.is_published',true)->exists())<a class="underline" href="{{ route('frontend.faqs') }}">FAQs</a>@endif</nav>
    <div class="max-w-7xl mx-auto px-4 py-6 text-sm text-gray-500">
        {{ $websiteSettings->footer_copyright_text ?? ('© '.date('Y').' '.($websiteSettings->website_name ?? config('app.name')).'. All rights reserved.') }}
        <p class="font-semibold">{{ $siteName }}</p>
        <p class="whitespace-pre-wrap break-words">{{ $websiteSettings->footer_description ?? '' }}</p>
        <p>{{ $websiteSettings->contact_email ?? '' }} {{ $websiteSettings->contact_phone ?? '' }}</p>
        <p>{{ $websiteSettings->contact_address ?? '' }} {{ $websiteSettings->contact_city ?? '' }} {{ $websiteSettings->contact_state ?? '' }} {{ $websiteSettings->contact_postal_code ?? '' }} {{ $websiteSettings->contact_country ?? '' }}</p>
        @if(in_array(parse_url($websiteSettings->contact_map_url ?? '', PHP_URL_SCHEME), ['http','https'], true))<a class="underline" href="{{ $websiteSettings->contact_map_url }}">Map</a>@endif
        @if($websiteSettings->footer_show_social_icons ?? false)
            @foreach(['facebook','twitter','instagram','linkedin','youtube','pinterest','tiktok'] as $network)
                @php
                    $socialUrl = $websiteSettings?->{'social_'.$network};
                @endphp
                @if(in_array(parse_url($socialUrl ?? '', PHP_URL_SCHEME), ['http','https'], true))<a class="mr-3 underline" href="{{ $socialUrl }}" rel="noopener noreferrer">{{ ucfirst($network) }}</a>@endif
            @endforeach
        @endif
    </div>
</footer>

<script src="{{ asset('js/storefront-engagement.js') }}" defer></script>
<script src="{{ asset('js/storefront-ui.js') }}?v=5" defer></script>
</body>
</html>