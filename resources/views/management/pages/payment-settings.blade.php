@extends('management.layouts.app')
@section('title', 'Payment Settings')
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-payment-settings">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
<div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">{{ 'Payment Settings' }}</h4><p class="text-muted mb-0">Manage platform payment methods and gateway connectivity.</p></div>
<div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route(request()->routeIs('vendor.*') ? 'vendor.dashboard' : 'admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">{{ 'Payment Settings' }}</li></ol></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<div class="card"><div class="card-header"><h4 class="card-title mb-0">Payment Configuration</h4></div><div class="card-body">
<p>Gateway credentials: <span class="badge {{ $configured ? 'bg-success' : 'bg-secondary' }}">{{ $configured ? 'Configured and enabled' : 'Unavailable' }}</span> <span class="badge bg-info">{{ $mode }}</span></p><p class="text-muted">Credentials are managed in .env. Disabling online checkout does not disable existing payment retries, verification or refunds.</p><form data-panel-ajax-mutation method="POST" action="{{ route('admin.payment-settings.update') }}">@csrf
@foreach(['cod_enabled'=>'Cash on delivery','online_enabled'=>'New Razorpay checkouts'] as $field=>$label)
<div class="mb-3 col-md-6"><label class="form-label">{{ $label }}</label><select class="form-select" name="{{ $field }}"><option value="1" @selected($preferences->$field)>Enabled</option><option value="0" @selected(!$preferences->$field)>Disabled</option></select></div>
@endforeach
<div class="mb-3 col-md-6"><label class="form-label">Confirm admin password</label><input class="form-control" type="password" name="password" required autocomplete="current-password"></div><button class="btn btn-primary">Save settings</button></form>
<form data-panel-ajax-mutation method="POST" action="{{ route('admin.payment-settings.test') }}" class="mt-3">@csrf<button class="btn btn-secondary" @disabled(!$configured)>Test gateway connection</button></form>

</div></div>
<div class="card"><div class="card-header"><h4 class="card-title mb-0">Settings History</h4></div><div class="card-body">
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Admin ID</th><th>COD</th><th>Online</th><th>Changed at</th></tr></thead><tbody>@forelse($history as $entry)<tr><td>{{ $entry->admin_id }}</td><td>{{ $entry->cod_enabled ? 'On':'Off' }}</td><td>{{ $entry->online_enabled ? 'On':'Off' }}</td><td>{{ $entry->created_at }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4 table-empty">No settings history found.</td></tr>@endforelse</tbody></table></div><div class="mt-3">{{ $history->links('pagination::bootstrap-5') }}</div>
</div></div>

</div></div>
@endsection
