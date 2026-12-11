{{-- resources/views/marketplace/pages/brands/request.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Request New Brand')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Request New Brand</h4>
                    <p class="text-muted mb-0">Submit a request to add a new product brand</p>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('vendor.brands.index') }}">Brands</a></li>
                        <li class="breadcrumb-item active">Request Brand</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card">
                        <div class="card-header border-bottom border-dashed">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-brand-airbnb"></i> Brand Request Form
                            </h5>
                            <p class="text-muted mb-0">Fill in the details below to request a new brand</p>
                        </div>
                        <div class="card-body">
                            {{-- Info Alert --}}
                            <div class="alert alert-info mb-4">
                                <div class="d-flex">
                                    <i class="ti ti-info-circle me-2 fs-5"></i>
                                    <div>
                                        <strong>How it works:</strong>
                                        <ul class="mb-0 mt-1">
                                            <li>Your request will be reviewed by our admin team</li>
                                            <li>You will be notified once your request is approved or rejected</li>
                                            <li>Approved brands will be available for all vendors</li>
                                            <li>You can track your request status in "My Requests" section</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <form id="brandRequestForm" method="POST" action="{{ route('vendor.brands.request.store') }}">
                                @csrf

                                <div class="row">
                                    {{-- Brand Name --}}
                                    <div class="col-md-12">
                                        <div class="mb-3">
                                            <label for="name" class="form-label">Brand Name <span
                                                    class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light">
                                                    <i class="ti ti-brand-airbnb"></i>
                                                </span>
                                                <input type="text" class="form-control" id="name" name="name"
                                                    value="{{ old('name') }}" placeholder="e.g., Apple, Samsung, Nike"
                                                    autofocus>
                                            </div>
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <small class="text-muted">Enter the name of the brand you need</small>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Brand Code --}}
                                    <div class="col-md-12">
                                        <div class="mb-3">
                                            <label for="code" class="form-label">Brand Code <span
                                                    class="text-muted">(Optional)</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light">
                                                    <i class="ti ti-barcode"></i>
                                                </span>
                                                <input type="text" class="form-control" id="code" name="code"
                                                    value="{{ old('code') }}" placeholder="e.g., APPLE, SAMSUNG, NIKE">
                                            </div>
                                            @error('code')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <small class="text-muted">Unique identifier (auto-generated if empty)</small>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Categories --}}
                                    <div class="col-md-12">
                                        <div class="mb-3">
                                            <label for="categories" class="form-label">Categories <span
                                                    class="text-muted">(Optional)</span></label>
                                            <select class="form-control" id="choices-multiple-remove-button" data-choices
                                                data-choices-removeItem name="categories[]" multiple>
                                                @foreach ($categories as $category)
                                                    <option value="{{ $category->id }}"
                                                        {{ in_array($category->id, old('categories', [])) ? 'selected' : '' }}>
                                                        {{ str_repeat('— ', $category->depth ?? 0) }}{{ $category->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('categories')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <small class="text-muted">Select categories where this brand belongs
                                                    (optional)</small>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Description --}}
                                    <div class="col-md-12">
                                        <div class="mb-3">
                                            <label for="description" class="form-label">Description</label>
                                            <textarea class="form-control" id="description" name="description" rows="3"
                                                placeholder="Describe what products this brand offers">{{ old('description') }}</textarea>
                                            @error('description')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <small class="text-muted">Optional. Provide a brief description of the
                                                    brand</small>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Reason for Request --}}
                                    <div class="col-md-12">
                                        <div class="mb-3">
                                            <label for="reason" class="form-label">Reason for Request <span
                                                    class="text-danger">*</span></label>
                                            <textarea class="form-control" id="reason" name="reason" rows="3"
                                                placeholder="Why do you need this brand? How will it help your business?">{{ old('reason') }}</textarea>
                                            @error('reason')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @else
                                                <small class="text-muted">Please provide a detailed reason to help us evaluate
                                                    your request</small>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Preview Section --}}
                                    <div class="col-md-12">
                                        <div class="card border mt-2">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0"><i class="ti ti-eye"></i> Preview</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="d-flex align-items-center gap-3">
                                                    <i class="ti ti-brand-airbnb text-primary fs-1"></i>
                                                    <div>
                                                        <div class="fw-semibold fs-5" id="previewName">Brand Name</div>
                                                        <div class="text-muted small" id="previewCode">Code: BRAND</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <a href="{{ route('vendor.brands.index') }}" class="btn btn-danger">
                                        <i class="ti ti-x me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-send me-1"></i> Submit Request
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Tips Card --}}
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="ti ti-bulb"></i> Tips for a Successful Request</h6>
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li>Check if the brand already exists before requesting</li>
                                <li>Provide accurate brand name and code</li>
                                <li>Explain why you need this brand for your products</li>
                                <li>Mention potential demand from other vendors</li>
                                <li>Select appropriate categories for the brand</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <span hidden id="phase1-a54d08da10c4" data-v0="{{ csrf_token() }}" data-v1="{{ route('vendor.brands.requests.index') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-pages-brands-request-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-pages-brands-request-8f1c69dac9.css') }}?v=8f1c69dac9">
@endpush
