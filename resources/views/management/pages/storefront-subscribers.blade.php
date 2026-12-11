@extends('management.layouts.app')
@section('title','Newsletter subscribers')
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-storefront-subscribers">
@include('management.partials.page-heading',['heading'=>'Newsletter subscribers','description'=>'Review confirmed, pending and unsubscribed email addresses.'])
<a class="btn btn-primary mb-3" href="{{ route('admin.storefront-outreach.index') }}">Newsletter campaigns &amp; delivery rules</a>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card"><div class="card-body"><form class="row g-2 mb-3" method="GET" action="{{ route('admin.storefront-subscribers.index') }}"><div class="col-md-5"><input class="form-control" name="search" value="{{ $search }}" placeholder="Search email" aria-label="Search email"></div><div class="col-md-4"><select name="status" class="form-select" aria-label="Subscription status"><option value="">All statuses</option>@foreach(['confirmed','pending','unsubscribed'] as $s)<option value="{{ $s }}" @selected($s===$status)>{{ ucfirst($s) }}</option>@endforeach</select></div><div class="col-md-3"><button class="btn btn-primary">Filter</button></div></form>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Email</th><th>Status</th><th>Joined</th><th>Confirmed</th><th>Action</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->email }}</td><td>{{ $row->unsubscribed_at?'Unsubscribed':($row->confirmed_at?'Confirmed':'Pending') }}</td><td>{{ $row->created_at }}</td><td>{{ $row->confirmed_at ?? '—' }}</td><td>@unless($row->unsubscribed_at)<form data-panel-ajax-mutation method="POST" action="{{ route('admin.storefront-subscribers.unsubscribe',$row->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Unsubscribe</button></form>@endunless</td></tr>@empty<tr><td colspan="5">No matching subscriptions.</td></tr>@endforelse
</tbody></table></div>{{ $rows->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
