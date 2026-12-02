@extends('management.layouts.app')
@section('title','Database Backups')
@section('content')
<div class="page-content"><div class="page-container"><div class="page-title-head"><h4 class="fs-18 text-uppercase fw-bold mb-0">Database Backups</h4><p class="text-muted">Export all database tables and records</p></div>
<div class="card"><div class="card-body"><h5>Full SQL export</h5><p>The export is saved privately on the server and downloaded to your computer. It contains sensitive customer and account data. Keep an encrypted copy away from the hosting server.</p><p>Uploaded files and the application key must be backed up separately.</p>
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
@if(!config('database_backup.enabled'))<div class="alert alert-warning">Backup is disabled. Configure the native database client in the server environment first.</div>@endif
<form data-panel-loader="off" method="POST" action="{{ route('admin.database-backups.store') }}">@csrf<div class="mb-3"><label class="form-label" for="current_password">Confirm administrator password</label><input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required></div><button class="btn btn-primary" @disabled(!config('database_backup.enabled'))><i class="ti ti-download"></i> Export database and download</button></form></div></div></div></div>
@endsection
