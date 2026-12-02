@extends('frontend.layouts.app')
@section('content')
@include('frontend.account.navigation')

<h1 class="text-2xl font-bold">Wishlist</h1><div class="grid grid-cols-2 md:grid-cols-4 gap-4">@forelse($products as $product)<div>@include('frontend.partials.product-card',['product'=>$product]) <form class="space-y-3 bg-white border rounded p-4 my-3" method="POST" action="{{ route('frontend.wishlist.remove',$product->id) }}">@csrf  @method('DELETE') <button class="bg-blue-600 text-white rounded px-4 py-2">Remove</button></form> </div>@empty<p>No products found.</p>@endforelse</div>{{ $products->links() }}
@endsection
