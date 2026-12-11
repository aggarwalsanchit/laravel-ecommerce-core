{{-- resources/views/admin/pages/categories/create.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Add New Category')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Add New Category</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.categories.index') }}">Categories</a></li>
                        <li class="breadcrumb-item active">Add Category</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header border-bottom border-dashed">
                            <h4 class="card-title">Category Information</h4>
                            <p class="text-muted mb-0">Create a new category for your products with optimized images and SEO
                            </p>
                        </div>
                        <div class="card-body">
                            <form id="categoryForm" enctype="multipart/form-data">
                                @csrf

                                {{-- Basic Information Tabs --}}
                                <ul class="nav nav-tabs" id="categoryTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab"
                                            data-bs-target="#basic" type="button" role="tab">
                                            <i class="ti ti-info-circle"></i> Basic Info
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="images-tab" data-bs-toggle="tab"
                                            data-bs-target="#images" type="button" role="tab">
                                            <i class="ti ti-photo"></i> Images
                                            <span class="badge bg-primary ms-1">Optimized</span>
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo"
                                            type="button" role="tab">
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
                                                    <label for="name" class="form-label">Category Name <span
                                                            class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-light">
                                                            <i class="ti ti-folder"></i>
                                                        </span>
                                                        <input type="text" class="form-control" id="name"
                                                            name="name" placeholder="Enter category name" autofocus>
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
                                                    <label for="parent_id" class="form-label">Parent Category</label>
                                                    <select class="form-select" id="parent_id" name="parent_id">
                                                        <option value="">-- No Parent (Top Level) --</option>
                                                        @foreach ($categories as $cat)
                                                            <option value="{{ $cat->id }}">
                                                                {{ str_repeat('— ', $cat->depth ?? 0) }}{{ $cat->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <div class="invalid-feedback" id="parent_id-error"></div>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="order" class="form-label">Display Order</label>
                                                    <input type="number" class="form-control" id="order" name="order"
                                                        value="0">
                                                    <div class="invalid-feedback" id="order-error"></div>
                                                    <small class="text-muted">Lower numbers appear first in menus</small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="icon" class="form-label">Icon Class</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-light">
                                                            <i class="ti ti-icons"></i>
                                                        </span>
                                                        <input type="text" class="form-control" id="icon"
                                                            name="icon" placeholder="ti ti-folder">
                                                    </div>
                                                    <div class="invalid-feedback" id="icon-error"></div>
                                                    <small class="text-muted">Enter icon class (e.g., ti ti-folder, ti
                                                        ti-devices)</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label class="form-label">Display Settings</label>
                                                    <div class="d-flex flex-wrap gap-3">
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="status" name="status" value="1" checked>
                                                            <label class="form-check-label" for="status">
                                                                <i class="ti ti-circle-check"></i> Active
                                                            </label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="show_in_menu" name="show_in_menu" value="1"
                                                                checked>
                                                            <label class="form-check-label" for="show_in_menu">
                                                                <i class="ti ti-eye"></i> Show in Menu
                                                            </label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="is_featured" name="is_featured" value="1">
                                                            <label class="form-check-label" for="is_featured">
                                                                <i class="ti ti-star"></i> Featured
                                                            </label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="is_popular" name="is_popular" value="1">
                                                            <label class="form-check-label" for="is_popular">
                                                                <i class="ti ti-flame"></i> Popular
                                                            </label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="is_trending" name="is_trending" value="1">
                                                            <label class="form-check-label" for="is_trending">
                                                                <i class="ti ti-trending-up"></i> Trending
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="short_description" class="form-label">Short
                                                        Description</label>
                                                    <textarea class="form-control" id="short_description" name="short_description" rows="2"
                                                        placeholder="Brief description for category cards and meta description"></textarea>
                                                    <div class="invalid-feedback" id="short_description-error"></div>
                                                    <small class="text-muted" id="shortDescCount">0/500 characters</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="description" class="form-label">Full Description</label>
                                                    <textarea class="form-control" id="description" name="description" rows="5"
                                                        placeholder="Detailed description of the category for SEO and category page"></textarea>
                                                    <div class="invalid-feedback" id="description-error"></div>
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
                                                        <li>Images are automatically compressed and resized for optimal
                                                            performance</li>
                                                        <li>Maximum file size: Main 5MB, Thumbnail 2MB, Banner 10MB</li>
                                                        <li>Recommended dimensions: Main 800x800px, Thumbnail 150x150px,
                                                            Banner 1920x400px</li>
                                                        <li>Compression saves bandwidth and improves loading speed by up to
                                                            80%</li>
                                                        <li>Always provide alt text for better accessibility and SEO</li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            {{-- Main Image --}}
                                            <div class="col-md-4">
                                                <div class="card border">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0">Main Image</h6>
                                                        <small class="text-muted">800x800px recommended</small>
                                                    </div>
                                                    <div class="card-body text-center">
                                                        <div id="imagePreview" class="mb-3">
                                                            <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                                style="height: 150px;">
                                                                <i class="ti ti-cloud-upload fs-1 text-muted"></i>
                                                            </div>
                                                        </div>
                                                        <input type="file" class="form-control" id="image"
                                                            name="image" accept="image/*">
                                                        <div class="invalid-feedback" id="image-error"></div>
                                                        <div class="mt-2">
                                                            <label class="form-label small">Alt Text</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                id="image_alt" name="image_alt"
                                                                placeholder="Describe the image for accessibility">
                                                            <div class="invalid-feedback" id="image_alt-error"></div>
                                                            <small class="text-muted">Helps with SEO and screen
                                                                readers</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Thumbnail Image --}}
                                            <div class="col-md-4">
                                                <div class="card border">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0">Thumbnail Image</h6>
                                                        <small class="text-muted">150x150px recommended</small>
                                                    </div>
                                                    <div class="card-body text-center">
                                                        <div id="thumbnailPreview" class="mb-3">
                                                            <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                                style="height: 150px;">
                                                                <i class="ti ti-cloud-upload fs-1 text-muted"></i>
                                                            </div>
                                                        </div>
                                                        <input type="file" class="form-control" id="thumbnail_image"
                                                            name="thumbnail_image" accept="image/*">
                                                        <div class="invalid-feedback" id="thumbnail_image-error"></div>
                                                        <div class="mt-2">
                                                            <label class="form-label small">Alt Text</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                id="thumbnail_alt" name="thumbnail_alt"
                                                                placeholder="Describe the thumbnail">
                                                            <div class="invalid-feedback" id="thumbnail_alt-error"></div>
                                                            <small class="text-muted">Used for listings and cards</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Banner Image --}}
                                            <div class="col-md-4">
                                                <div class="card border">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0">Banner Image</h6>
                                                        <small class="text-muted">1920x400px recommended</small>
                                                    </div>
                                                    <div class="card-body text-center">
                                                        <div id="bannerPreview" class="mb-3">
                                                            <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                                style="height: 150px;">
                                                                <i class="ti ti-cloud-upload fs-1 text-muted"></i>
                                                            </div>
                                                        </div>
                                                        <input type="file" class="form-control" id="banner_image"
                                                            name="banner_image" accept="image/*">
                                                        <div class="invalid-feedback" id="banner_image-error"></div>
                                                        <div class="mt-2">
                                                            <label class="form-label small">Alt Text</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                id="banner_alt" name="banner_alt"
                                                                placeholder="Describe the banner">
                                                            <div class="invalid-feedback" id="banner_alt-error"></div>
                                                            <small class="text-muted">Used for category hero
                                                                section</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- SEO & Social Tab --}}
                                    <div class="tab-pane fade" id="seo" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="focus_keyword" class="form-label">Focus Keyword</label>
                                                    <input type="text" class="form-control" id="focus_keyword"
                                                        name="focus_keyword"
                                                        placeholder="Primary keyword for this category">
                                                    <div class="invalid-feedback" id="focus_keyword-error"></div>
                                                    <small class="text-muted">Main keyword you want to rank for in search
                                                        engines</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="meta_title" class="form-label">Meta Title</label>
                                                    <input type="text" class="form-control" id="meta_title"
                                                        name="meta_title"
                                                        placeholder="SEO title (50-60 characters recommended)">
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
                                                    <small class="text-muted">Comma separated keywords (optional, less
                                                        important now)</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="canonical_url" class="form-label">Canonical URL</label>
                                                    <input type="url" class="form-control" id="canonical_url"
                                                        name="canonical_url"
                                                        placeholder="https://example.com/canonical-url">
                                                    <div class="invalid-feedback" id="canonical_url-error"></div>
                                                    <small class="text-muted">Leave empty to use auto-generated URL</small>
                                                </div>
                                            </div>

                                            {{-- Open Graph / Social Media --}}
                                            <div class="col-md-12">
                                                <hr>
                                                <h6 class="mb-3"><i class="ti ti-share"></i> Social Media (Open Graph)
                                                </h6>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="og_title" class="form-label">OG Title</label>
                                                    <input type="text" class="form-control" id="og_title"
                                                        name="og_title" placeholder="Title for social sharing">
                                                    <div class="invalid-feedback" id="og_title-error"></div>
                                                    <small class="text-muted">Leave empty to use meta title</small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="og_image" class="form-label">OG Image</label>
                                                    <input type="file" class="form-control" id="og_image"
                                                        name="og_image" accept="image/*">
                                                    <div class="invalid-feedback" id="og_image-error"></div>
                                                    <small class="text-muted">Image for social sharing (1200x630px
                                                        recommended)</small>
                                                </div>
                                                <div id="ogImagePreview" class="mt-2"></div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="og_description" class="form-label">OG Description</label>
                                                    <textarea class="form-control" id="og_description" name="og_description" rows="2"
                                                        placeholder="Description for social sharing"></textarea>
                                                    <div class="invalid-feedback" id="og_description-error"></div>
                                                    <small class="text-muted">Leave empty to use meta description</small>
                                                </div>
                                            </div>

                                            {{-- Schema Markup --}}
                                            <div class="col-md-12">
                                                <hr>
                                                <h6 class="mb-3"><i class="ti ti-code"></i> Schema Markup (JSON-LD)</h6>
                                                <div class="mb-3">
                                                    <label for="schema_markup" class="form-label">Custom Schema
                                                        Markup</label>
                                                    <textarea class="form-control" id="schema_markup" name="schema_markup" rows="5"
                                                        placeholder="Enter JSON-LD schema markup"></textarea>
                                                    <div class="invalid-feedback" id="schema_markup-error"></div>
                                                    <small class="text-muted">
                                                        <i class="ti ti-info-circle"></i>
                                                        JSON-LD format. Leave empty for auto-generated schema.
                                                    </small>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- SEO Preview Card --}}
                                        <div class="card border mt-3">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0"><i class="ti ti-eye"></i> SEO Preview (Google Search
                                                    Result)</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="text-primary fw-bold fs-5" id="seo-preview-title">Category
                                                    Name</div>
                                                <div class="text-muted small" id="seo-preview-url">
                                                    {{ url('/category') }}/category-slug</div>
                                                <div class="text-muted small mt-2" id="seo-preview-desc">Category
                                                    description will appear here...</div>
                                            </div>
                                        </div>

                                        {{-- Social Preview Card --}}
                                        <div class="card border mt-3">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0"><i class="ti ti-brand-facebook"></i> Social Media
                                                    Preview</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="d-flex gap-3">
                                                    <div id="socialImagePreview" class="bg-light rounded"
                                                        style="width: 120px; height: 63px; display: flex; align-items: center; justify-content: center;">
                                                        <i class="ti ti-photo text-muted"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold" id="social-preview-title">Category Name
                                                        </div>
                                                        <div class="text-muted small" id="social-preview-desc">Category
                                                            description...</div>
                                                        <div class="text-muted small" id="social-preview-url">
                                                            {{ url('/category') }}/category-slug</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <a href="{{ route('admin.categories.index') }}" class="btn btn-danger">
                                        <i class="ti ti-x me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-plus me-1"></i> Create Category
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
    <span hidden id="phase1-22042a8ba4db" data-v0="{{ url('/') }}" data-v1="{{ url('/') }}" data-v2="{{ route('admin.categories.store') }}" data-v3="{{ csrf_token() }}" data-v4="{{ route('admin.categories.index') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/admin-pages-categories-create-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-categories-create-68a259af7d.css') }}?v=68a259af7d">
@endpush
