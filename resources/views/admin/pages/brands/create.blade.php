{{-- resources/views/admin/pages/brands/create.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Add New Brand')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Add New Brand</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.brands.index') }}">Brands</a></li>
                        <li class="breadcrumb-item active">Add Brand</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header border-bottom border-dashed">
                            <h4 class="card-title">Brand Information</h4>
                            <p class="text-muted mb-0">Create a new brand with optimized images and SEO</p>
                        </div>
                        <div class="card-body">
                            <form id="brandForm" enctype="multipart/form-data">
                                @csrf

                                <ul class="nav nav-tabs" id="brandTabs" role="tablist">
                                    <li class="nav-item">
                                        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab"
                                            data-bs-target="#basic" type="button">
                                            <i class="ti ti-info-circle"></i> Basic Info
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link" id="images-tab" data-bs-toggle="tab"
                                            data-bs-target="#images" type="button">
                                            <i class="ti ti-photo"></i> Images
                                            <span class="badge bg-primary ms-1">Optimized</span>
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link" id="categories-tab" data-bs-toggle="tab"
                                            data-bs-target="#categories" type="button">
                                            <i class="ti ti-folder"></i> Categories
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo"
                                            type="button">
                                            <i class="ti ti-tags"></i> SEO & Social
                                        </button>
                                    </li>
                                </ul>

                                <div class="tab-content mt-3">
                                    {{-- Basic Information Tab --}}
                                    <div class="tab-pane fade show active" id="basic" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="name" class="form-label">Brand Name <span
                                                            class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-light">
                                                            <i class="ti ti-brand-airbnb"></i>
                                                        </span>
                                                        <input type="text" class="form-control" id="name"
                                                            name="name" placeholder="Enter brand name" autofocus>
                                                    </div>
                                                    <div class="invalid-feedback" id="name-error"></div>
                                                    <small class="text-muted">
                                                        <i class="ti ti-link"></i> URL slug: <span id="slug-preview"
                                                            class="text-primary"></span>
                                                    </small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="code" class="form-label">Brand Code</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-light">
                                                            <i class="ti ti-barcode"></i>
                                                        </span>
                                                        <input type="text" class="form-control" id="code"
                                                            name="code" placeholder="e.g., APPLE, SAMSUNG">
                                                    </div>
                                                    <div class="invalid-feedback" id="code-error"></div>
                                                    <small class="text-muted">Leave empty to auto-generate</small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="order" class="form-label">Display Order</label>
                                                    <input type="number" class="form-control" id="order" name="order"
                                                        value="0">
                                                    <div class="invalid-feedback" id="order-error"></div>
                                                    <small class="text-muted">Lower numbers appear first</small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Display Settings</label>
                                                    <div class="d-flex gap-3">
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="status" name="status" value="1" checked>
                                                            <label class="form-check-label" for="status">
                                                                <i class="ti ti-circle-check"></i> Active
                                                            </label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="is_featured" name="is_featured" value="1">
                                                            <label class="form-check-label" for="is_featured">
                                                                <i class="ti ti-star"></i> Featured
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="description" class="form-label">Description</label>
                                                    <textarea class="form-control" id="description" name="description" rows="5"
                                                        placeholder="Detailed description of the brand"></textarea>
                                                    <div class="invalid-feedback" id="description-error"></div>
                                                    <small class="text-muted" id="descCount">0/1000 characters</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Images Tab --}}
                                    <div class="tab-pane fade" id="images" role="tabpanel">
                                        <div class="alert alert-info mb-3">
                                            <div class="d-flex">
                                                <i class="ti ti-info-circle me-2 fs-5"></i>
                                                <div>
                                                    <strong>Image Optimization Info:</strong>
                                                    <ul class="mb-0 mt-1">
                                                        <li>Images are automatically compressed and resized</li>
                                                        <li>Maximum file size: Logo 2MB, Banner 5MB</li>
                                                        <li>Recommended dimensions: Logo 200x200px, Banner 1200x400px</li>
                                                        <li>Always provide alt text for better accessibility and SEO</li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="card border">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0">Brand Logo</h6>
                                                        <small class="text-muted">200x200px recommended</small>
                                                    </div>
                                                    <div class="card-body text-center">
                                                        <div id="logoPreview" class="mb-3">
                                                            <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                                style="height: 150px;">
                                                                <i class="ti ti-cloud-upload fs-1 text-muted"></i>
                                                            </div>
                                                        </div>
                                                        <input type="file" class="form-control" id="logo"
                                                            name="logo" accept="image/*">
                                                        <div class="invalid-feedback" id="logo-error"></div>
                                                        <div class="mt-2">
                                                            <label class="form-label small">Alt Text</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                id="logo_alt" name="logo_alt"
                                                                placeholder="Describe the logo">
                                                            <div class="invalid-feedback" id="logo_alt-error"></div>
                                                            <small class="text-muted">Helps with SEO</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="card border">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0">Brand Banner</h6>
                                                        <small class="text-muted">1200x400px recommended</small>
                                                    </div>
                                                    <div class="card-body text-center">
                                                        <div id="bannerPreview" class="mb-3">
                                                            <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                                style="height: 150px;">
                                                                <i class="ti ti-cloud-upload fs-1 text-muted"></i>
                                                            </div>
                                                        </div>
                                                        <input type="file" class="form-control" id="banner"
                                                            name="banner" accept="image/*">
                                                        <div class="invalid-feedback" id="banner-error"></div>
                                                        <div class="mt-2">
                                                            <label class="form-label small">Alt Text</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                id="banner_alt" name="banner_alt"
                                                                placeholder="Describe the banner">
                                                            <div class="invalid-feedback" id="banner_alt-error"></div>
                                                            <small class="text-muted">Used for hero section</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Categories Tab --}}
                                    <div class="tab-pane fade" id="categories" role="tabpanel">
                                        <div class="alert alert-info mb-3">
                                            <i class="ti ti-info-circle me-1"></i>
                                            Select the categories where this brand belongs.
                                        </div>

                                        <div class="mb-3">
                                            <label for="categories" class="form-label">Select Categories</label>
                                            <select class="form-control" id="choices-multiple-remove-button" data-choices
                                                data-choices-removeItem name="categories[]" multiple>
                                                @foreach ($categories as $category)
                                                    <option value="{{ $category->id }}">
                                                        {{ str_repeat('— ', $category->depth ?? 0) }}{{ $category->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div class="invalid-feedback" id="categories-error"></div>
                                            <small class="text-muted">Search and select multiple categories</small>
                                        </div>

                                        <div class="mt-3">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                id="selectAllCategories">
                                                <i class="ti ti-checks"></i> Select All
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                                id="deselectAllCategories">
                                                <i class="ti ti-check"></i> Deselect All
                                            </button>
                                        </div>
                                    </div>

                                    {{-- SEO Tab --}}
                                    <div class="tab-pane fade" id="seo" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="meta_title" class="form-label">Meta Title</label>
                                                    <input type="text" class="form-control" id="meta_title"
                                                        name="meta_title" placeholder="SEO title (50-60 characters)">
                                                    <div class="invalid-feedback" id="meta_title-error"></div>
                                                    <small class="text-muted" id="metaTitleCount">0/70 characters</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="meta_description" class="form-label">Meta
                                                        Description</label>
                                                    <textarea class="form-control" id="meta_description" name="meta_description" rows="2"
                                                        placeholder="SEO description (150-160 characters)"></textarea>
                                                    <div class="invalid-feedback" id="meta_description-error"></div>
                                                    <small class="text-muted" id="metaDescCount">0/160 characters</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                                    <input type="text" class="form-control" id="meta_keywords"
                                                        name="meta_keywords" placeholder="keyword1, keyword2, keyword3">
                                                    <div class="invalid-feedback" id="meta_keywords-error"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="card border mt-3">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0"><i class="ti ti-eye"></i> SEO Preview</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="text-primary fw-bold fs-5" id="seo-preview-title">Brand Name
                                                </div>
                                                <div class="text-muted small" id="seo-preview-url">
                                                    {{ url('/brand') }}/brand-slug</div>
                                                <div class="text-muted small mt-2" id="seo-preview-desc">Brand
                                                    description...</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <a href="{{ route('admin.brands.index') }}" class="btn btn-danger">
                                        <i class="ti ti-x me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-plus me-1"></i> Create Brand
                                    </button>
                                </div>
                            </form>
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
    <span hidden id="phase1-2c50073a3981" data-v0="{{ url('/') }}" data-v1="{{ route('admin.brands.store') }}" data-v2="{{ csrf_token() }}" data-v3="{{ route('admin.brands.index') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/admin-pages-brands-create-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-brands-create-dc8e5d24ef.css') }}?v=dc8e5d24ef">
@endpush
