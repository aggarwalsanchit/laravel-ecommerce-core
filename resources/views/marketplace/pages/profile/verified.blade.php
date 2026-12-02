@extends('management.layouts.app')
@section('title', 'Business Profile & Documents')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2"><div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Business Profile &amp; Documents</h4><p class="text-muted mb-0">Complete optional information after verification.</p></div><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item"><a href="{{ route('vendor.settings.edit') }}">Shop Settings</a></li><li class="breadcrumb-item active">Business Profile</li></ol></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><div class="card-body"><span class="badge bg-success">Verified shop</span><h5 class="mt-3">Profile completion: {{ $completion['percentage'] }}%</h5><div class="progress mb-3"><div class="progress-bar" style="width: {{ $completion['percentage'] }}%"></div></div><p class="mb-0 text-muted">Verified identity, existing bank/tax information and accepted documents are locked. Contact the administrator for corrections. Update public description, banner, website and WhatsApp in <a href="{{ route('vendor.settings.edit') }}">Shop Settings</a>.</p></div></div>
@foreach($optionalRules as $tab => $rules)
@php $record = $tab === 'tax' ? $shop->taxInfo : $shop->bankInfo; @endphp
<div class="card"><div class="card-header"><h5 class="card-title mb-0">{{ ucfirst($tab) }} — Optional Information</h5></div><div class="card-body">
<form method="POST" action="{{ route('vendor.settings.business-profile.save') }}">@csrf<input type="hidden" name="tab" value="{{ $tab }}"><div class="row">
@foreach($rules as $field => $rule)
@php $value = $record?->$field; $locked = filled($value); @endphp
<div class="col-md-6 mb-3"><label class="form-label" for="{{ $field }}">{{ ucwords(str_replace('_',' ',$field)) }} @if($locked)<i class="ti ti-lock"></i>@endif</label>
@if($field === 'gst_type')<select class="form-select" id="{{ $field }}" name="{{ $field }}" @disabled($locked)><option value="">Select GST type</option>@foreach(['regular','composition','casual','unregistered'] as $type)<option value="{{ $type }}" @selected(old($field,$value)===$type)>{{ ucfirst($type) }}</option>@endforeach</select>
@else<input class="form-control" id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'gst_registration_date' ? 'date' : ($field === 'paypal_email' ? 'email' : 'text') }}" value="{{ $locked ? ($field === 'gst_registration_date' ? $value->format('Y-m-d') : $value) : old($field) }}" @disabled($locked)>@endif
</div>@endforeach</div><button class="btn btn-primary" type="submit">Save {{ ucfirst($tab) }} Information</button></form></div></div>
@endforeach
<div class="card"><div class="card-header"><h5 class="card-title mb-0">Verification Documents</h5></div><div class="card-body"><p class="text-muted">Accepted documents cannot be changed. New and corrected documents will be pending until reviewed by an administrator.</p>
<form method="POST" enctype="multipart/form-data" action="{{ route('vendor.settings.business-profile.save') }}">@csrf<input type="hidden" name="tab" value="documents"><div class="row">
@foreach(['pan_card','gst_certificate','cancelled_cheque','bank_statement','business_registration','business_license','address_proof','identity_proof','trade_license','other'] as $type)
@php $doc = $shop->documents->firstWhere('document_type',$type); $status = $doc?->verification_status ?? 'pending'; @endphp
<div class="col-md-6 mb-3"><div class="border rounded p-3 h-100"><label class="form-label" for="doc-{{ $type }}">{{ ucwords(str_replace('_',' ',$type)) }}</label><div class="mb-2"><span class="badge bg-{{ !$doc ? 'secondary' : ($status === 'verified' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning')) }}">{{ !$doc ? 'Not uploaded' : ($status === 'verified' ? 'Accepted' : ucfirst($status)) }}</span></div>
@if($doc && $doc->document_path)<a class="btn btn-sm btn-soft-primary mb-2" href="{{ route('vendor.verification-documents.download', $doc->id) }}"><i class="ti ti-download"></i> Download document</a>@endif
@if($doc?->review_notes)<p class="small mb-2">Admin note: {{ $doc->review_notes }}</p>@endif
@if($status === 'verified')<small class="text-muted"><i class="ti ti-lock"></i> Accepted — replacement disabled</small>@else<input class="form-control" type="file" id="doc-{{ $type }}" name="documents[{{ $type }}]" accept=".pdf,.jpg,.jpeg,.png"><small class="text-muted">PDF, JPG or PNG, maximum 2 MB.</small>@endif
</div></div>@endforeach</div><button class="btn btn-primary" type="submit"><i class="ti ti-upload me-1"></i> Upload Documents</button></form></div></div>
</div></div>
@endsection
