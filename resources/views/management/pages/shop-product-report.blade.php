@extends('management.layouts.app')
@section('title','Shop Product Report')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Shop Product Report', 'description' => 'Review product performance.'])
<div class="card"><div class="card-body"><div class="table-responsive"><div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Product</th><th>SKU</th><th>Price</th><th>Recorded stock</th><th>Approval</th><th>Active</th></tr></thead><tbody>
@forelse($products as $product)<tr><td>{{ $product->name }}</td><td>{{ $product->sku }}</td><td>{{ $product->price }}</td><td>{{ $product->stock_quantity }}</td><td>{{ $product->approval_status }}</td><td>{{ $product->status ? 'Yes' : 'No' }}</td></tr>@empty<tr><td colspan="6">No products.</td></tr>@endforelse
</tbody></table></div></div>{{ $products->links('pagination::bootstrap-5') }}</div>
</div></div></div>@endsection
