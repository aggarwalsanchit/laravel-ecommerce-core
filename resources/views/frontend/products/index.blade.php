@extends('frontend.layouts.app')

@section('title', 'All Products')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">All Products</h1>
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Search..." class="border rounded px-3 py-2 text-sm">
            <select name="category" class="border rounded"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach</select><select name="brand" class="border rounded"><option value="">All brands</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(request('brand') == $brand->id)>{{ $brand->name }}</option>@endforeach</select><input class="border rounded w-24" type="number" min="0" step="0.01" name="min" placeholder="Min price" value="{{ request('min') }}"><input class="border rounded w-24" type="number" min="0" step="0.01" name="max" placeholder="Max price" value="{{ request('max') }}"><select name="sort" class="border rounded">@foreach(['latest'=>'Newest','price_asc'=>'Price low to high','price_desc'=>'Price high to low'] as $key=>$label)<option value="{{ $key }}" @selected(request('sort') === $key)>{{ $label }}</option>@endforeach</select><button class="bg-gray-900 text-white px-4 py-2 rounded text-sm">Search</button>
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