@extends('management.layouts.app')
@section('title','Vendor Dashboard')
@section('content')
<div class="page-content"><div class="page-container">
    @include('management.partials.page-heading', ['heading'=>'Dashboard','description'=>'Manage your shop and review its latest activity.'])
    <div class="card"><div class="card-body">
        <div class="d-flex align-items-sm-center flex-column flex-sm-row gap-3 justify-content-between">
            <div><h4 class="card-title mb-1">{{ $vendor->shop?->shop_name ?? 'Your shop' }}</h4><span class="badge bg-primary-subtle text-primary">{{ ucfirst($vendor->shop?->account_status ?? 'Pending') }}</span></div>
            @if($vendor->can('complete_profile'))<a class="btn btn-primary" href="{{ route('vendor.complete-profile') }}"><i class="ti ti-user-edit me-1"></i> Complete profile</a>@endif
        </div>
        <div class="mt-3 d-flex justify-content-between"><span class="text-muted">Profile completion</span><strong>{{ $profileCompletion }}%</strong></div>
        <div class="progress mt-2" role="progressbar" aria-label="Profile completion" aria-valuenow="{{ $profileCompletion }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:{{ $profileCompletion }}%"></div></div>
    </div></div>
    @if($reviewDocuments->isNotEmpty())
    <div class="card mt-3"><div class="card-header"><h4 class="card-title mb-0">Document Verification</h4></div><div class="card-body">
        @if($reviewDocuments->contains(fn($doc) => $doc->verification_status === 'rejected'))
        <div class="alert alert-danger">Some documents were rejected. Review the notes and upload corrected files from Complete Profile.</div>
        @endif
        @foreach($reviewDocuments as $doc)
        <div class="border-bottom py-2"><strong>{{ $doc->document_name }}</strong>
            <span class="badge {{ $doc->verification_status === 'verified' ? 'bg-success' : ($doc->verification_status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $doc->verification_status === 'verified' ? 'Accepted' : ucfirst($doc->verification_status ?? 'pending') }}</span>
            @if($doc->review_notes)<div class="small mt-1" style="white-space:pre-wrap;overflow-wrap:anywhere">Admin note: {{ $doc->review_notes }}</div>@endif
        </div>
        @endforeach
        @if($vendor->can('complete_profile') && in_array($vendor->shop?->account_status, ['pending','rejected'], true))<a class="btn btn-outline-primary mt-3" href="{{ route('vendor.complete-profile') }}">Review documents</a>@endif
    </div></div>
    @endif
    @if($stats) @include('management.partials.live-dashboard', ['dashboardPanel'=>'vendor']) @else <div class="card card-body text-muted">Shop statistics become available to authorized staff after verification.</div> @endif
</div></div>
@endsection
