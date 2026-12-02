@extends('management.layouts.app')
@section('title','Shop Coupons')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Shop Coupons', 'description' => 'Manage shop discount codes.'])
<div class="card"><div class="card-body">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
<p>Recorded redemptions: {{ $stats->uses }} | Discounts granted: ₹{{ number_format($stats->savings/100,2) }}</p>
@if(auth('vendor')->user()->can('create_discounts'))
<form method="POST" action="{{ route('vendor.shop-coupons.store') }}" class="row g-2 mb-3">@csrf
@foreach(['name'=>'Name','code'=>'Coupon code','discount_value'=>'Discount value','min_purchase_amount'=>'Minimum purchase (optional)','total_usage_limit'=>'Total uses (optional)','max_usage_per_user'=>'Uses per customer (optional)'] as $field=>$label)
<div class="col-md-4"><label>{{ $label }}<input class="form-control" name="{{ $field }}" value="{{ old($field) }}" @required(in_array($field,['name','code','discount_value']))></label></div>
@endforeach
<div class="col-md-4"><label>Type<select class="form-select" name="discount_type"><option value="percentage">Percentage</option><option value="fixed_amount">Fixed amount (₹)</option></select></label></div><div class="col-md-4"><label>Expiry (optional)<input class="form-control" type="datetime-local" name="end_date"></label></div><div><label><input type="checkbox" name="is_automatic" value="1"> Apply automatically (no code required)</label></div><div><button class="btn btn-primary">Create coupon</button></div></form>
@endif
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Code</th><th>Value</th><th>Uses</th><th>Enabled</th><th>Action</th></tr></thead><tbody>@forelse($coupons as $c)<tr><td>{{ $c->code }} @if($c->is_automatic)(Automatic)@endif</td><td>{{ $c->discount_value }} {{ $c->discount_type }}</td><td>{{ $c->used_count }}</td><td>{{ $c->status?'Yes':'No' }}</td><td>@if($c->status && auth('vendor')->user()->can('edit_discounts'))<form method="POST" action="{{ route('vendor.shop-coupons.disable',$c->id) }}">@csrf<button class="btn btn-sm btn-danger">Disable</button></form>@endif</td></tr>@empty<tr><td colspan="5">No coupons.</td></tr>@endforelse</tbody></table></div>{{ $coupons->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
