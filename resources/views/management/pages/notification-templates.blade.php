@extends('management.layouts.app')
@section('title', 'Email Templates')
@section('content')
<div class="page-content">
    <div class="page-container" data-panel-ajax-region="update3-notification-templates">
        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">{{ 'Email Templates' }}</h4>
                <p class="text-muted mb-0">Manage notification email subjects and messages</p>
            </div>
            <div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">{{ 'Email Templates' }}</li></ol></div>
        </div>
        @include('management.partials.notification-tabs', ['notificationPrefix' => 'admin'])
<p class="text-muted">Plain text only. Variables: @verbatim {title}, {message}, {order}, {app} @endverbatim. Order reference is empty for business alerts. Security codes and action links are added automatically and cannot be removed. Restore default removes only the customization. Specific event templates override the general category.</p>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="GET" class="card card-body mb-3" action="{{ route('admin.notifications.templates') }}"><label class="form-label" for="template-event">Choose an email event</label><div class="d-flex gap-2"><select id="template-event" class="form-select" name="event">@foreach($events as $eventKey=>$eventLabel)<option value="{{ $eventKey }}" @selected($selected===$eventKey)>{{ $eventLabel }}</option>@endforeach</select><button class="btn btn-primary" type="submit">Edit template</button></div></form>
<div class="row">
@foreach([$selected=>$events[$selected]] as $key=>$label)
@php
    $template = $templates->get($key);
@endphp
<div class="col-12 col-xl-6"><div class="card">
<div class="card-header d-flex justify-content-between align-items-center"><h3 class="card-title mb-0">{{ $label }}</h3><span class="badge {{ $template ? 'bg-info' : 'bg-secondary' }}">{{ $template ? 'Customized' : 'Default' }}</span></div>
<div class="card-body"><form data-panel-ajax-mutation method="POST" action="{{ route('admin.notifications.templates.update') }}">@csrf
<input type="hidden" name="event" value="{{ $key }}">
<div class="mb-3"><label class="form-label" for="subject-{{ $key }}">Subject</label><input id="subject-{{ $key }}" class="form-control" name="subject" maxlength="180" value="{{ old('event') === $key ? old('subject') : ($template->subject ?? '{title}') }}"></div>
<div class="mb-3"><label class="form-label" for="body-{{ $key }}">Message</label><textarea id="body-{{ $key }}" class="form-control" name="body" maxlength="4000" rows="4">{{ old('event') === $key ? old('body') : ($template->body ?? '{message}') }}</textarea></div>
<div class="mb-3"><label class="form-label" for="password-{{ $key }}">Confirm your password</label><input id="password-{{ $key }}" class="form-control" type="password" name="password" autocomplete="current-password" required></div>
<div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" name="action" value="save"><i class="ti ti-device-floppy me-1"></i>Save</button><button class="btn btn-outline-secondary" name="action" value="restore">Restore default</button><button class="btn btn-info" formaction="{{ route('admin.notifications.templates.preview') }}" name="action" value="preview">Preview</button><button class="btn btn-outline-primary" formaction="{{ route('admin.notifications.templates.preview') }}" name="action" value="test">Send test to my email</button></div>
</form></div></div></div>
@endforeach
</div>
    </div>
</div>
@endsection
