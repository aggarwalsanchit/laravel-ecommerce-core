@extends('management.layouts.app')
@section('title', ($websiteSettings->website_name ?? 'Boron') . ' - ' . ($global ? 'Global Notification Settings' : 'Notification Preferences'))
@section('content')
<div class="page-content"><div class="page-container" data-panel-ajax-region="update3-notification-preferences">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2"><div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">{{ $global ? 'Global Notification Settings' : 'Notification Preferences' }}</h4></div><div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route(request()->routeIs('vendor.*') ? 'vendor.dashboard' : 'admin.dashboard') }}">{{ $websiteSettings->website_name ?? 'Boron' }}</a></li><li class="breadcrumb-item active">{{ $global ? 'Global Notification Settings' : 'Notification Preferences' }}</li></ol></div></div>
@include('management.partials.notification-tabs', ['notificationPrefix' => $prefix])
<div class="card"><div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center"><h3 class="card-title mb-0">Email Preferences</h3></div><div class="card-body">
<p class="text-muted">Manage email delivery by event. Database notifications remain enabled. Global and server settings override personal preferences.</p>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form data-panel-ajax-mutation method="POST" action="{{ route($global?'admin.notifications.global.update':$prefix.'.notifications.preferences.update') }}">@csrf
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th class="ps-3">Notification event</th><th class="text-end">Email delivery</th></tr></thead><tbody>@foreach($events as $key=>$label)<tr><td class="ps-3"><label class="fw-semibold mb-0" for="notification-{{ $key }}">{{ $label }}</label></td><td><div class="form-check form-switch d-flex justify-content-end mb-0"><input type="hidden" name="events[{{ $key }}]" value="0"><input class="form-check-input" role="switch" id="notification-{{ $key }}" type="checkbox" name="events[{{ $key }}]" value="1" @checked(old('events.'.$key,$values[$key]??true))></div></td></tr>@endforeach</tbody></table></div>
@if($global)<div class="mt-3 mb-3 col-md-6"><label class="form-label" for="notification-password">Confirm admin password</label><input class="form-control" id="notification-password" type="password" name="password" required autocomplete="current-password"></div>@endif
<div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i> Save preferences</button></div></form></div></div>
</div></div>
@endsection
