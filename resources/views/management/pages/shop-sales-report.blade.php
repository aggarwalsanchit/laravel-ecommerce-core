@extends('management.layouts.app')
@section('title','Shop Sales Report')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Shop Sales Report', 'description' => 'Review shop order history.'])
<div class="card"><div class="card-body"><form method="GET"><label>From <input class="form-control" type="date" name="from_date" value="{{ request('from_date') }}"></label><label>To <input class="form-control" type="date" name="to_date" value="{{ request('to_date') }}"></label><button class="btn btn-primary">Filter</button></form><div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Order</th><th>Status</th><th>Payment</th><th>Order total</th><th>Refunded</th></tr></thead><tbody>@forelse($orders as $order)<tr><td>{{ $order->order_number }}</td><td>{{ $order->status }}</td><td>{{ $order->payment_status }}</td><td>{{ $order->grand_total }}</td><td>{{ $order->refunded_amount }}</td></tr>@empty<tr><td colspan="5">No orders.</td></tr>@endforelse</tbody></table></div>{{ $orders->links('pagination::bootstrap-5') }}</div>
</div></div></div>@endsection
