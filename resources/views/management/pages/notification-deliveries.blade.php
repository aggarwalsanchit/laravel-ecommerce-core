@extends('management.layouts.app')
@section('title', 'Email Delivery History')
@section('content')
<div class="page-content">
    <div class="page-container">
        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">{{ 'Email Delivery History' }}</h4>
                <p class="text-muted mb-0">Monitor notification email delivery attempts</p>
            </div>
            <div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">{{ 'Email Delivery History' }}</li></ol></div>
        </div>
        @include('management.partials.notification-tabs', ['notificationPrefix' => 'admin'])
<div class="row"><div class="col-12"><div class="card">
<div class="card-header"><h3 class="card-title mb-0">Email Delivery History</h3></div>
<div class="card-body">
<p class="text-muted">Sent means the mail transport returned successfully, not guaranteed inbox delivery. Skipped means delivery was not eligible. Historical processed records may include skips. Temporary SMTP rejections retry up to three times. Failed sends may have been accepted by the mail provider; check before retrying. Sending records older than one hour require investigation; never reset a live delivery.</p>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0">
<thead class="bg-dark-subtle"><tr><th class="ps-3">ID</th><th>Kind</th><th>Status</th><th>Attempts</th><th>Available</th><th>Updated</th><th class="text-center">Actions</th></tr></thead>
<tbody>
@forelse($rows as $row)
<tr><td class="ps-3">{{ $row->id }}</td><td>{{ $row->kind }}</td><td>
<span class="badge {{ match($row->status) {'sent'=>'bg-success','failed'=>'bg-danger','pending'=>'bg-warning','sending'=>'bg-info',default=>'bg-secondary'} }}">{{ ucfirst($row->status) }}</span>
</td><td>{{ $row->attempts }}</td><td>{{ $row->available_at }}</td><td>{{ $row->updated_at }}</td><td class="text-center">
@if($row->status === 'failed')
<form class="d-flex gap-2 align-items-center" method="POST" action="{{ route('admin.notifications.deliveries.retry',$row->id) }}">@csrf
<input class="form-control form-control-sm" type="password" name="password" required autocomplete="current-password" placeholder="Confirm password" aria-label="Confirm password">
<label class="form-check-label"><input type="checkbox" class="form-check-input" name="confirmed" value="1" required> Checked provider</label><button type="submit" class="btn btn-soft-primary btn-icon btn-sm rounded-circle" title="Retry delivery" aria-label="Retry delivery"><i class="ti ti-refresh"></i></button></form>
@elseif($row->status === 'sending' && \Illuminate\Support\Carbon::parse($row->updated_at)->lte(now()->subHour()))
<form class="d-flex gap-2 align-items-center" method="POST" action="{{ route('admin.notifications.deliveries.resolve',$row->id) }}">@csrf
<input class="form-control form-control-sm" type="password" name="password" required autocomplete="current-password" placeholder="Confirm password" aria-label="Confirm password">
<select class="form-select form-select-sm" name="outcome" required aria-label="Verified outcome"><option value="">Select outcome</option><option value="sent">Provider accepted</option><option value="failed">Confirmed not sent</option></select>
<label class="form-check-label"><input type="checkbox" class="form-check-input" name="confirmed" value="1" required> Worker stopped; provider checked</label><button class="btn btn-soft-primary btn-sm" type="submit">Resolve</button></form>
@else <span class="text-muted">—</span> @endif
</td></tr>
@empty<tr><td colspan="7" class="text-center py-5 table-empty"><div class="empty-state"><i class="ti ti-mail-off fs-24 text-muted"></i><h5 class="mt-3">No Email Deliveries Found</h5><p class="text-muted">Email delivery attempts will appear here.</p></div></td></tr>
@endforelse
</tbody></table></div><div class="mt-3">{{ $rows->appends(request()->query())->links('pagination::bootstrap-5') }}</div>
</div></div></div></div>
    </div>
</div>
@endsection
