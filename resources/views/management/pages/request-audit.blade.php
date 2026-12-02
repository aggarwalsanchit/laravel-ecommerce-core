@extends('management.layouts.app')
@section('title','Request audit')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
<div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Request Audit</h4><p class="text-muted mb-0">Review recorded request activity</p></div>
<div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item">Management</li><li class="breadcrumb-item active">Request Audit</li></ol></div></div>
<div class="card"><div class="card-body">

<form method="GET" class="row g-2 mb-3"><div class="col-auto"><select name="event_type" class="form-select"><option value="">All events</option>@foreach(['read','write_request','security_response'] as $type)<option value="{{ $type }}" @selected(request('event_type')===$type)>{{ $type }}</option>@endforeach</select></div>@if($admin)<div class="col-auto"><select name="panel" class="form-select"><option value="">All panels</option>@foreach(['admin','vendor','web'] as $panel)<option value="{{ $panel }}" @selected(request('panel')===$panel)>{{ $panel }}</option>@endforeach</select></div>@endif<div class="col-auto"><button class="btn btn-primary">Filter</button></div></form>
<p class="text-muted">HTTP outcomes are not proof of completed business transactions.</p><div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Date</th><th>Panel</th><th>Actor ID</th><th>Shop ID</th><th>Route</th><th>Method</th><th>Status</th><th>Event</th></tr></thead><tbody>@forelse($logs as $log)<tr><td>{{ $log->created_at }}</td><td>{{ $log->panel }}</td><td>{{ $log->actor_id ?? 'Guest' }}</td><td>{{ $log->shop_id ?? '—' }}</td><td>{{ $log->route_name }}</td><td>{{ $log->method }}</td><td><span class="badge bg-{{ $log->status >= 500 ? 'danger' : ($log->status >= 400 ? 'warning' : ($log->status >= 300 ? 'info' : 'success')) }}">{{ $log->status }}</span></td><td>{{ $log->event_type }}</td></tr>@empty<tr><td colspan="8">No events found.</td></tr>@endforelse</tbody></table></div><div class="d-flex justify-content-end mt-3">{{ $logs->appends(request()->query())->links('pagination::bootstrap-5') }}</div>
</div></div></div></div>
@endsection
