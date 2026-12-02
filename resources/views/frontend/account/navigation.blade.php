<nav class="store-account-nav flex flex-wrap gap-4 border-b pb-3 mb-6 print:hidden" aria-label="Customer account">
@foreach(['account'=>'Profile','addresses'=>'Addresses','orders.index'=>'Orders','wishlist'=>'Wishlist','notifications.index'=>'Notifications','notifications.preferences'=>'Preferences'] as $name=>$label)
    @if(Route::has('frontend.'.$name))
        <a href="{{ route('frontend.'.$name) }}" @if(request()->routeIs('frontend.'.$name) || ($name==='orders.index' && request()->routeIs('frontend.orders.*'))) aria-current="page" @endif class="{{ request()->routeIs('frontend.'.$name) || ($name==='orders.index' && request()->routeIs('frontend.orders.*')) ? 'font-semibold text-blue-600' : 'text-gray-600 hover:underline' }}">{{ $label }}</a>
    @endif
@endforeach
</nav>
