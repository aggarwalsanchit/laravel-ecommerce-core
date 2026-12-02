@extends('management.layouts.app')
@section('title','Customers')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-center gap-2 mb-3"><div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Customers</h4><p class="text-muted mb-0">{{ $panel==='admin'?'Manage registered customers':'Registered customers who ordered from your shop' }}</p></div>
<a class="btn btn-outline-primary" href="{{ route($panel.'.customers.guests') }}"><i class="ti ti-users"></i> Guest Customers</a>
@if($panel==='admin')
<a class="btn btn-outline-primary" href="{{ route('admin.customers.reviews') }}"><i class="ti ti-star"></i> Reviews</a>
@endif
</div>
@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif
<div class="card"><div class="card-body"><form method="GET" class="d-flex flex-wrap gap-2 align-items-center"><div class="input-group" style="max-width:360px"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search customers" maxlength="150"><button class="btn btn-primary" aria-label="Search"><i class="ti ti-search"></i></button></div>
@if($panel==='admin')
<select class="form-select w-auto" name="status" onchange="this.form.submit()"><option value="">All statuses</option><option value="active" @selected(request('status')==='active')>Active</option><option value="inactive" @selected(request('status')==='inactive')>Inactive</option></select>
@endif
<a class="btn btn-light" href="{{ route($panel.'.customers.index') }}">Reset</a></form></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="bg-dark-subtle"><tr><th>Sr. No.</th><th>Customer</th><th>Email</th>
@if($panel==='admin')
<th>Phone</th><th>Status</th><th>Joined</th>
@endif
<th>Orders</th><th>Actions</th></tr></thead><tbody>
@forelse($users as $user)
<tr><td>{{ $users->firstItem()+$loop->index }}</td><td><div class="d-flex align-items-center gap-2"><span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px">{{ mb_strtoupper(mb_substr($user->name,0,1)) }}</span><strong>{{ $user->name }}</strong></div></td><td>{{ $user->email }}</td>
@if($panel==='admin')
<td>{{ $user->phone_code }} {{ $user->phone }}</td><td><span class="badge bg-{{ $user->is_active?'success':'danger' }}">{{ $user->is_active?'Active':'Inactive' }}</span></td><td>{{ $user->created_at?->format('d M Y') }}</td>
@endif
<td>{{ $user->orders_count }}</td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-soft-primary" href="{{ route($panel.'.customers.show',$user) }}"><i class="ti ti-eye"></i> View</a>
@if($panel==='admin')
<form method="POST" action="{{ route('admin.customers.status',$user) }}" onsubmit="return confirm('Change customer account status?')">
@csrf
@method('PATCH')
<input type="hidden" name="is_active" value="{{ $user->is_active?0:1 }}"><button class="btn btn-sm btn-outline-{{ $user->is_active?'danger':'success' }}">{{ $user->is_active?'Deactivate':'Activate' }}</button></form>
@endif
</div></td></tr>
@empty
<tr><td colspan="8" class="text-center text-muted py-4 table-empty">No customers found.</td></tr>
@endforelse
</tbody></table></div><div class="card-body">{{ $users->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
