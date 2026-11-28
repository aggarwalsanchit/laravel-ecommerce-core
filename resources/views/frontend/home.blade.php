@extends('frontend.layouts.app')

@section('title', 'Shop')

@section('content')
    <h1 class="text-2xl font-bold mb-6">Featured Products</h1>

    @if($products->isEmpty())
        <p class="text-gray-500">No products yet.</p>
    @else
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach($products as $product)
                @include('frontend.partials.product-card', ['product' => $product])
            @endforeach
        </div>

        <div class="mt-8">{{ $products->links() }}</div>
    @endif
@endsection