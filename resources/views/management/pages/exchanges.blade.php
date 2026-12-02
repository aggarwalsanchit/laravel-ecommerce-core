@extends('management.layouts.app')
@section('title','Exchanges')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Exchange Requests', 'description' => 'Review requests and track linked replacement orders.'])
<div class="card"><div class="card-body">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach

<form method="GET" class="row g-2 mb-3"><div class="col-md-4"><select name="status" class="form-select"><option value="">All statuses</option>@foreach(['requested','approved','rejected','received','inspected','completed'] as $s)<option value="{{ $s }}" @selected($status===$s)>{{ ucfirst($s) }}</option>@endforeach</select></div><div class="col-auto"><button class="btn btn-primary">Filter</button></div></form>
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>ID</th><th>Order</th><th>Shop</th><th>Replacement</th><th>Difference</th><th>Status</th><th>Action</th></tr></thead><tbody>@forelse($rows as $e)<tr><td>{{ $e->id }}</td><td>{{ $e->order_id }}</td><td>{{ $e->shop_id }}</td><td>{{ $e->replacement_name }} × {{ $e->quantity }}</td><td>₹{{ number_format($e->difference_paise/100,2) }}</td><td>{{ ucfirst($e->status) }}</td><td><a class="btn btn-sm btn-primary" href="{{ route($panel.'.exchanges.show',$e->id) }}">View</a></td></tr>@empty<tr><td colspan="7">No requests.</td></tr>@endforelse</tbody></table></div>{{ $rows->links('pagination::bootstrap-5') }}
</div></div></div></div>
@endsection
