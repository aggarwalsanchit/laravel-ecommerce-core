@extends('management.layouts.app')
@section('title','Exchanges')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Exchange Eligibility', 'description' => 'Manage product exchange rules.'])
<div class="card"><div class="card-body">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
<form method="GET" class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="{{ $search }}" placeholder="Product name"></div><div class="col-auto"><button class="btn btn-primary">Search</button></div></form><div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Product</th><th>Shop</th><th>Eligible</th><th>Action</th></tr></thead><tbody>@forelse($products as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->shop_id }}</td><td>{{ $p->exchange_eligible ? 'Yes' : 'No' }}</td><td>@if($canWrite)<form method="POST" action="{{ route($panel.'.exchanges.products.save',$p->id) }}">@csrf<input type="hidden" name="exchange_eligible" value="{{ $p->exchange_eligible ? 0 : 1 }}"><button class="btn btn-sm btn-primary">{{ $p->exchange_eligible ? 'Disable' : 'Enable' }}</button></form>@endif</td></tr>@empty<tr><td colspan="4">No products.</td></tr>@endforelse</tbody></table></div>{{ $products->links('pagination::bootstrap-5') }}
</div></div></div></div>
@endsection
