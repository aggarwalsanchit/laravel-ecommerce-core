@extends('management.layouts.app')
@section('title', 'Customers')
@section('content')
<div class="page-content"><div class="page-container">
    <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
        <div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Customers</h4><p class="text-muted mb-0">Manage registered customer accounts</p></div>
        <a class="btn btn-outline-primary" href="{{ route('admin.customers.reviews') }}"><i class="ti ti-star me-1"></i> Review moderation</a>
    </div>
    <div class="card"><div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-8 col-md-5"><label class="form-label" for="customer-search">Search customers</label><input id="customer-search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Name or email"></div>
            <div class="col-auto"><button class="btn btn-primary"><i class="ti ti-search me-1"></i> Search</button></div>
            <div class="col-auto"><a class="btn btn-light" href="{{ route('admin.customers.index') }}">Reset</a></div>
        </form>
    </div><div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th class="ps-3">Name</th><th>Email</th><th>Orders</th><th>Status</th><th class="text-end pe-3">Action</th></tr></thead><tbody>
    @forelse($users as $user)
        <tr><td class="ps-3">{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->orders_count }}</td><td><span class="badge bg-{{ $user->is_active ? 'success' : 'secondary' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td><td class="text-end pe-3"><form method="POST" action="{{ route('admin.customers.status',$user) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}"><button class="btn btn-sm btn-outline-primary">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button></form></td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted py-4 table-empty">No customers found.</td></tr>@endforelse
    </tbody></table></div><div class="card-body">{{ $users->links('pagination::bootstrap-5') }}</div></div>
</div></div>
@endsection
