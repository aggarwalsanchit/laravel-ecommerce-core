@extends('management.layouts.app')
@section('title','Customers')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
    <div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Customers</h4></div>
    <ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item">{{ $panel === 'admin' ? 'Admin' : 'Vendor' }}</li><li class="breadcrumb-item active">Customers</li></ol>
</div>
@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif
<div class="card" data-panel-ajax-region="customers">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">Customer Management</h3>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route($panel.'.customers.guests') }}"><i class="ti ti-users me-1"></i> Guest Customers</a>
            @if($panel==='admin')
                <a class="btn btn-outline-primary" href="{{ route('admin.customers.reviews') }}"><i class="ti ti-star me-1"></i> Reviews</a>
            @endif
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route($panel.'.customers.index') }}" class="row gy-2 mb-3">
            @if($panel==='admin')<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="col-md-6"><div class="d-flex gap-2 align-items-center">
                <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search customers" maxlength="150" aria-label="Search customers">
                <button type="submit" class="btn btn-primary" aria-label="Search"><i class="ti ti-search"></i></button>
            </div></div>
            <div class="col-md-6"><div class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                @if($panel==='admin')
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">{{ in_array(request('status'), ['active','inactive'], true) ? ucfirst(request('status')) : 'Filter by Status' }}</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @foreach([''=>'All statuses','active'=>'Active','inactive'=>'Inactive'] as $value=>$label)
                                <li><a class="dropdown-item {{ request('status','') === $value ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status'=>$value,'page'=>1]) }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if(request()->filled('q') || request()->filled('status'))<a class="btn btn-light" href="{{ route($panel.'.customers.index') }}">Reset</a>@endif
            </div></div>
        </form>
<div class="table-responsive"><table class="table table-hover align-middle text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Sr. No.</th><th>Customer</th><th>Email</th>
@if($panel==='admin')
<th>Phone</th><th>Status</th><th>Joined</th>
@endif
<th>Orders</th><th>Actions</th></tr></thead><tbody>
@forelse($users as $user)
<tr><td>{{ $users->firstItem()+$loop->index }}</td><td><div class="d-flex align-items-center gap-2"><span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;flex-shrink:0">{{ mb_strtoupper(mb_substr($user->name,0,1)) }}</span><strong>{{ $user->name }}</strong></div></td><td>{{ $user->email }}</td>
@if($panel==='admin')
<td>{{ $user->phone_code }} {{ $user->phone }}</td><td><span class="badge bg-{{ $user->is_active?'success':'danger' }}">{{ $user->is_active?'Active':'Inactive' }}</span></td><td>{{ $user->created_at?->format('d M Y') }}</td>
@endif
<td>{{ $user->orders_count }}</td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-soft-primary btn-icon" title="View customer" aria-label="View customer" href="{{ route($panel.'.customers.show',$user) }}"><i class="ti ti-eye" aria-hidden="true"></i></a>
@if($panel==='admin')
<form method="POST" action="{{ route('admin.customers.status',$user) }}" data-panel-ajax-mutation data-panel-confirm="Change customer account status?">
@csrf
@method('PATCH')
<input type="hidden" name="is_active" value="{{ $user->is_active?0:1 }}"><button class="btn btn-sm btn-icon btn-soft-{{ $user->is_active?'warning':'success' }}" title="{{ $user->is_active?'Deactivate customer':'Activate customer' }}" aria-label="{{ $user->is_active?'Deactivate customer':'Activate customer' }}"><i class="ti {{ $user->is_active?'ti-user-x':'ti-user-check' }}" aria-hidden="true"></i></button></form>
@endif
</div></td></tr>
@empty
<tr><td colspan="{{ $panel === 'admin' ? 8 : 5 }}" class="text-center text-muted py-4 table-empty">No customers found.</td></tr>
@endforelse
</tbody></table></div><div class="mt-3 d-flex justify-content-end">{{ $users->appends(request()->query())->links('pagination::bootstrap-5') }}</div></div></div></div></div>
@endsection
