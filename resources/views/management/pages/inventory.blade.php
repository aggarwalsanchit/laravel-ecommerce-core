@extends('management.layouts.app')
@section('title','Inventory')
@section('content')
<div class="page-content" data-panel-ajax-region="inventory"><div class="page-container">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
<div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Inventory</h4><p class="text-muted mb-0">Manage stock quantities and stock movement history</p></div>
<div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item">Management</li><li class="breadcrumb-item active">Inventory</li></ol></div></div>
<div class="card"><div class="card-body">

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
@php $historyTab = request()->has('movements'); @endphp
<ul class="nav nav-tabs mb-3" role="tablist">
<li class="nav-item" role="presentation"><button class="nav-link {{ !$historyTab ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#inventory-main" type="button" role="tab" aria-controls="inventory-main" aria-selected="{{ !$historyTab ? 'true' : 'false' }}"><i class="ti ti-package"></i> Stock levels</button></li>
<li class="nav-item" role="presentation"><button class="nav-link {{ $historyTab ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#inventory-history" type="button" role="tab" aria-controls="inventory-history" aria-selected="{{ $historyTab ? 'true' : 'false' }}"><i class="ti ti-history"></i> Stock movements</button></li></ul>
<div class="tab-content"><div id="inventory-main" class="tab-pane fade {{ !$historyTab ? 'show active' : '' }}" role="tabpanel">
<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><input name="q" class="form-control" placeholder="Product name or SKU" value="{{ request('q') }}"></div><div class="col-md-3"><select name="status" class="form-select"><option value="">All stock</option><option value="low" @selected(request('status')==='low')>Low (5 or fewer)</option><option value="out" @selected(request('status')==='out')>Out of stock</option></select></div><div class="col"><button class="btn btn-primary">Filter</button></div></form>
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Product / SKU</th><th>Shop</th><th>Stock</th><th>Adjustment</th></tr></thead><tbody>
@if($products->isNotEmpty())
@foreach($products as $product)
@foreach($product->variants->isNotEmpty() ? $product->variants : collect([$product]) as $stock)
<tr><td>{{ $product->name }} / {{ $stock->sku }}</td><td>{{ $product->shop_id }}</td><td>{{ $product->variants->isEmpty() && !$product->track_stock ? 'Not tracked' : $stock->stock_quantity }}</td><td>
@if($canEdit && ($product->track_stock || $product->variants->isNotEmpty()))
<form data-panel-ajax-mutation method="POST" action="{{ route($admin?'admin.inventory.adjust':'vendor.inventory.adjust') }}" class="d-flex gap-2 align-items-center">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}">@if($product->variants->isNotEmpty())<input type="hidden" name="variant_id" value="{{ $stock->id }}">@endif<input class="form-control" type="number" name="delta" min="-1000000" max="1000000" required placeholder="+/- units" aria-label="Quantity change"><input class="form-control" name="reason" maxlength="255" required placeholder="Reason" aria-label="Adjustment reason"><button class="btn btn-primary">Adjust</button></form>
@endif</td></tr>
@endforeach
@endforeach
@else<tr><td colspan="4">No products found.</td></tr>@endif
</tbody></table></div><div class="d-flex justify-content-end mt-3">{{ $products->appends(request()->except('movements'))->links('pagination::bootstrap-5') }}</div>
</div><div id="inventory-history" class="tab-pane fade {{ $historyTab ? 'show active' : '' }}" role="tabpanel">
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Date</th><th>Product / Variant</th><th>Order</th><th>Change</th><th>Before</th><th>After</th><th>Reason</th><th>Actor</th></tr></thead><tbody>@if($movements->isNotEmpty())@foreach($movements as $m)<tr><td>{{ $m->created_at }}</td><td>{{ $m->product_id }} / {{ $m->variant_id ?? '-' }}</td><td>{{ $m->order_id ?? '-' }}</td><td>{{ $m->quantity_delta }}</td><td>{{ $m->stock_before }}</td><td>{{ $m->stock_after }}</td><td>{{ $m->reason ?? 'Order deduction' }}</td><td>{{ $m->actor_type }} {{ $m->actor_id }}</td></tr>@endforeach@else<tr><td colspan="8">No movements yet.</td></tr>@endif</tbody></table></div><div class="d-flex justify-content-end mt-3">{{ $movements->appends(request()->query())->links('pagination::bootstrap-5') }}</div></div></div>
</div></div></div></div>
@endsection
