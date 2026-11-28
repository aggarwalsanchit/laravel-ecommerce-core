@extends('frontend.layouts.app')

@section('title', 'All Products')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">All Products</h1>
        <form method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Search..." class="border rounded px-3 py-2 text-sm">
            <button class="bg-gray-900 text-white px-4 py-2 rounded text-sm">Search</button>
        </form>
    </div>

    @if($products->isEmpty())
        <p class="text-gray-500">No products found.</p>
    @else
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach($products as $product)
                @include('frontend.partials.product-card', ['product' => $product])
            @endforeach
        </div>
        <div class="mt-8">{{ $products->withQueryString()->links() }}</div>
    @endif
@endsection