<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Shop')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen flex flex-col">

{{-- Header --}}
<header class="bg-white border-b">
    <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
        <a href="{{ route('frontend.home') }}" class="text-xl font-bold">MyShop</a>

        <nav class="flex items-center gap-4 text-sm">
            <a href="{{ route('frontend.products.index') }}" class="hover:text-blue-600">Products</a>

            <a href="{{ route('frontend.cart.index') }}" class="hover:text-blue-600">
                Cart
                @if(count((array) session('cart', [])) > 0)
                    <span class="ml-1 bg-blue-600 text-white text-xs px-2 py-0.5 rounded-full">
                        {{ count((array) session('cart', [])) }}
                    </span>
                @endif
            </a>

            @auth
                <a href="{{ route('frontend.orders.index') }}" class="hover:text-blue-600">My Orders</a>
                <span class="text-gray-400">{{ auth()->user()->name }}</span>
                <form action="{{ route('frontend.logout') }}" method="POST" class="inline">
                    @csrf
                    <button class="text-red-600 hover:underline">Logout</button>
                </form>
            @else
                <a href="{{ route('frontend.login') }}" class="hover:text-blue-600">Login</a>
                <a href="{{ route('frontend.register') }}"
                   class="bg-blue-600 text-white px-3 py-1.5 rounded hover:bg-blue-700">Register</a>
            @endauth
        </nav>
    </div>
</header>

{{-- Flash --}}
@if(session('success'))
    <div class="max-w-7xl mx-auto px-4 mt-4">
        <div class="bg-green-100 text-green-800 px-4 py-2 rounded">{{ session('success') }}</div>
    </div>
@endif
@if(session('error'))
    <div class="max-w-7xl mx-auto px-4 mt-4">
        <div class="bg-red-100 text-red-800 px-4 py-2 rounded">{{ session('error') }}</div>
    </div>
@endif

{{-- Content --}}
<main class="flex-1 max-w-7xl w-full mx-auto px-4 py-8">
    @yield('content')
</main>

<footer class="bg-white border-t">
    <div class="max-w-7xl mx-auto px-4 py-6 text-sm text-gray-500">
        &copy; {{ date('Y') }} MyShop. All rights reserved.
    </div>
</footer>

</body>
</html>