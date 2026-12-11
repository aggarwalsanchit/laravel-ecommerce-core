{{-- resources/views/admin/pages/sizes/edit.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Edit Size - ' . $size->name)

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Edit Size: {{ $size->name }}</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.sizes.index') }}">Sizes</a></li>
                        <li class="breadcrumb-item active">Edit Size</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header border-bottom border-dashed">
                            <h4 class="card-title">Size Information</h4>
                            <p class="text-muted mb-0">Update size information with measurements and conversion charts</p>
                        </div>
                        <div class="card-body">
                            <form id="sizeForm" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')

                                {{-- Tabs --}}
                                <ul class="nav nav-tabs" id="sizeTabs" role="tablist">
                                    <li class="nav-item">
                                        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic" type="button">
                                            <i class="ti ti-info-circle"></i> Basic Info
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link" id="measurements-tab" data-bs-toggle="tab" data-bs-target="#measurements" type="button">
                                            <i class="ti ti-ruler"></i> Measurements
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link" id="conversion-tab" data-bs-toggle="tab" data-bs-target="#conversion" type="button">
                                            <i class="ti ti-exchange"></i> Size Conversion
                                        </button>
                                    </li>
                                    <li class="nav-item">
                                        <button class="nav-link" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo" type="button">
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
                                                    <label for="name" class="form-label">Size Name <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-light">
                                                            <i class="ti ti-ruler"></i>
                                                        </span>
                                                        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $size->name) }}">
                                                    </div>
                                                    <div class="invalid-feedback" id="name-error"></div>
                                                    <small class="text-muted">
                                                        <i class="ti ti-link"></i> URL slug: <span id="slug-preview" class="text-primary">{{ $size->slug }}</span>
                                                    </small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="code" class="form-label">Size Code <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-light">
                                                            <i class="ti ti-hash"></i>
                                                        </span>
                                                        <input type="text" class="form-control" id="code" name="code" value="{{ old('code', $size->code) }}">
                                                    </div>
                                                    <div class="invalid-feedback" id="code-error"></div>
                                                    <small class="text-muted">Unique identifier for this size (e.g., S, M, L, XL)</small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="gender" name="gender">
                                                        <option value="">Select Gender</option>
                                                        <option value="Men" {{ $size->gender == 'Men' ? 'selected' : '' }}>Men</option>
                                                        <option value="Women" {{ $size->gender == 'Women' ? 'selected' : '' }}>Women</option>
                                                        <option value="Unisex" {{ $size->gender == 'Unisex' ? 'selected' : '' }}>Unisex</option>
                                                        <option value="Kids" {{ $size->gender == 'Kids' ? 'selected' : '' }}>Kids</option>
                                                    </select>
                                                    <div class="invalid-feedback" id="gender-error"></div>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="order" class="form-label">Display Order</label>
                                                    <input type="number" class="form-control" id="order" name="order" value="{{ old('order', $size->order) }}">
                                                    <div class="invalid-feedback" id="order-error"></div>
                                                    <small class="text-muted">Lower numbers appear first</small>
                                                </div>
                                            </div>

                                            {{-- Categories Multi-Select with Choices.js --}}
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label class="form-label text-muted">Associated Categories <span class="text-danger">*</span></label>
                                                    <p class="text-muted small">Select which categories this size applies to (you can select multiple)</p>
                                                    <select class="form-control" id="choices-categories" name="category_ids[]" multiple>
                                                        @foreach($categories as $category)
                                                            <option value="{{ $category->id }}" {{ in_array($category->id, $selectedCategories) ? 'selected' : '' }}>
                                                                {{ str_repeat('— ', $category->depth ?? 0) }}{{ $category->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <div class="invalid-feedback" id="category_ids-error"></div>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label class="form-label">Display Settings</label>
                                                    <div class="d-flex flex-wrap gap-3">
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input" id="status" name="status" value="1" {{ $size->status ? 'checked' : '' }}>
                                                            <label class="form-check-label" for="status">
                                                                <i class="ti ti-circle-check"></i> Active
                                                            </label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" value="1" {{ $size->is_featured ? 'checked' : '' }}>
                                                            <label class="form-check-label" for="is_featured">
                                                                <i class="ti ti-star"></i> Featured
                                                            </label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input" id="is_popular" name="is_popular" value="1" {{ $size->is_popular ? 'checked' : '' }}>
                                                            <label class="form-check-label" for="is_popular">
                                                                <i class="ti ti-flame"></i> Popular
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="description" class="form-label">Description</label>
                                                    <textarea class="form-control" id="description" name="description" rows="3"
                                                        placeholder="Size description and fit notes">{{ old('description', $size->description) }}</textarea>
                                                    <div class="invalid-feedback" id="description-error"></div>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="card border">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0">Size Chart Image</h6>
                                                        <small class="text-muted">Optional image for size chart</small>
                                                    </div>
                                                    <div class="card-body text-center">
                                                        <div id="imagePreview" class="mb-3">
                                                            @if($size->image)
                                                                <img src="{{ asset('storage/sizes/' . $size->image) }}" class="img-fluid rounded" style="max-height: 150px;">
                                                                <div class="small text-muted mt-1">Current image</div>
                                                            @else
                                                                <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 150px;">
                                                                    <i class="ti ti-cloud-upload fs-1 text-muted"></i>
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                                        <div class="invalid-feedback" id="image-error"></div>
                                                        <div class="mt-2">
                                                            <label class="form-label small">Alt Text</label>
                                                            <input type="text" class="form-control form-control-sm" id="image_alt" name="image_alt" value="{{ old('image_alt', $size->image_alt) }}">
                                                            <small class="text-muted">Helps with accessibility</small>
                                                        </div>
                                                        @if($size->image)
                                                            <div class="mt-2">
                                                                <div class="form-check">
                                                                    <input type="checkbox" class="form-check-input" id="remove_image" name="remove_image" value="1">
                                                                    <label class="form-check-label text-danger" for="remove_image">
                                                                        <i class="ti ti-trash"></i> Remove current image
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Measurements Tab --}}
                                    <div class="tab-pane fade" id="measurements" role="tabpanel">
                                        <div class="alert alert-info mb-3">
                                            <i class="ti ti-info-circle"></i> Measurements in inches ("). Leave empty if not applicable.
                                        </div>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="chest" class="form-label">Chest/Bust</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="chest" name="chest" value="{{ old('chest', $size->chest) }}" placeholder="e.g., 38">
                                                        <span class="input-group-text">inches</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="chest-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="waist" class="form-label">Waist</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="waist" name="waist" value="{{ old('waist', $size->waist) }}" placeholder="e.g., 32">
                                                        <span class="input-group-text">inches</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="waist-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="hip" class="form-label">Hip</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="hip" name="hip" value="{{ old('hip', $size->hip) }}" placeholder="e.g., 40">
                                                        <span class="input-group-text">inches</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="hip-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="inseam" class="form-label">Inseam</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="inseam" name="inseam" value="{{ old('inseam', $size->inseam) }}" placeholder="e.g., 32">
                                                        <span class="input-group-text">inches</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="inseam-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="shoulder" class="form-label">Shoulder</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="shoulder" name="shoulder" value="{{ old('shoulder', $size->shoulder) }}" placeholder="e.g., 18">
                                                        <span class="input-group-text">inches</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="shoulder-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="sleeve" class="form-label">Sleeve Length</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="sleeve" name="sleeve" value="{{ old('sleeve', $size->sleeve) }}" placeholder="e.g., 25">
                                                        <span class="input-group-text">inches</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="sleeve-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="neck" class="form-label">Neck</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="neck" name="neck" value="{{ old('neck', $size->neck) }}" placeholder="e.g., 15">
                                                        <span class="input-group-text">inches</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="neck-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="height" class="form-label">Height Recommendation</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="height" name="height" value="{{ old('height', $size->height) }}" placeholder="e.g., 5.9">
                                                        <span class="input-group-text">feet</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="height-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="weight" class="form-label">Weight Recommendation</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" class="form-control" id="weight" name="weight" value="{{ old('weight', $size->weight) }}" placeholder="e.g., 160">
                                                        <span class="input-group-text">lbs</span>
                                                    </div>
                                                    <div class="invalid-feedback" id="weight-error"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Size Conversion Tab --}}
                                    <div class="tab-pane fade" id="conversion" role="tabpanel">
                                        <div class="alert alert-info mb-3">
                                            <i class="ti ti-info-circle"></i> International size conversions. Leave empty if not applicable.
                                        </div>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="us_size" class="form-label">US Size</label>
                                                    <input type="text" class="form-control" id="us_size" name="us_size" value="{{ old('us_size', $size->us_size) }}" placeholder="e.g., S, 8, 38">
                                                    <div class="invalid-feedback" id="us_size-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="uk_size" class="form-label">UK Size</label>
                                                    <input type="text" class="form-control" id="uk_size" name="uk_size" value="{{ old('uk_size', $size->uk_size) }}" placeholder="e.g., S, 10, 40">
                                                    <div class="invalid-feedback" id="uk_size-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="eu_size" class="form-label">EU Size</label>
                                                    <input type="text" class="form-control" id="eu_size" name="eu_size" value="{{ old('eu_size', $size->eu_size) }}" placeholder="e.g., 36, 42, 48">
                                                    <div class="invalid-feedback" id="eu_size-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="au_size" class="form-label">AU Size</label>
                                                    <input type="text" class="form-control" id="au_size" name="au_size" value="{{ old('au_size', $size->au_size) }}" placeholder="e.g., 6, 8, 10">
                                                    <div class="invalid-feedback" id="au_size-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="jp_size" class="form-label">JP Size</label>
                                                    <input type="text" class="form-control" id="jp_size" name="jp_size" value="{{ old('jp_size', $size->jp_size) }}" placeholder="e.g., S, M, L">
                                                    <div class="invalid-feedback" id="jp_size-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="cn_size" class="form-label">CN Size</label>
                                                    <input type="text" class="form-control" id="cn_size" name="cn_size" value="{{ old('cn_size', $size->cn_size) }}" placeholder="e.g., 160, 165, 170">
                                                    <div class="invalid-feedback" id="cn_size-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="int_size" class="form-label">International Size</label>
                                                    <input type="text" class="form-control" id="int_size" name="int_size" value="{{ old('int_size', $size->int_size) }}" placeholder="e.g., XS, S, M, L, XL">
                                                    <div class="invalid-feedback" id="int_size-error"></div>
                                                    <small class="text-muted">Standard international size (XXS, XS, S, M, L, XL, XXL, etc.)</small>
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
                                                    <input type="text" class="form-control" id="focus_keyword" name="focus_keyword" value="{{ old('focus_keyword', $size->focus_keyword) }}" placeholder="Primary keyword for this size">
                                                    <div class="invalid-feedback" id="focus_keyword-error"></div>
                                                    <small class="text-muted">Main keyword you want to rank for</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="meta_title" class="form-label">Meta Title</label>
                                                    <input type="text" class="form-control" id="meta_title" name="meta_title" value="{{ old('meta_title', $size->meta_title) }}" placeholder="SEO title (50-60 characters)">
                                                    <div class="invalid-feedback" id="meta_title-error"></div>
                                                    <small class="text-muted" id="metaTitleCount">{{ strlen($size->meta_title ?? '') }}/70 characters</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="meta_description" class="form-label">Meta Description</label>
                                                    <textarea class="form-control" id="meta_description" name="meta_description" rows="2"
                                                        placeholder="SEO description (150-160 characters)">{{ old('meta_description', $size->meta_description) }}</textarea>
                                                    <div class="invalid-feedback" id="meta_description-error"></div>
                                                    <small class="text-muted" id="metaDescCount">{{ strlen($size->meta_description ?? '') }}/160 characters</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                                    <input type="text" class="form-control" id="meta_keywords" name="meta_keywords" value="{{ old('meta_keywords', $size->meta_keywords) }}" placeholder="keyword1, keyword2, keyword3">
                                                    <div class="invalid-feedback" id="meta_keywords-error"></div>
                                                    <small class="text-muted">Comma separated keywords</small>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="canonical_url" class="form-label">Canonical URL</label>
                                                    <input type="url" class="form-control" id="canonical_url" name="canonical_url" value="{{ old('canonical_url', $size->canonical_url) }}" placeholder="https://example.com/canonical-url">
                                                    <div class="invalid-feedback" id="canonical_url-error"></div>
                                                    <small class="text-muted">Leave empty to use auto-generated URL</small>
                                                </div>
                                            </div>

                                            {{-- Open Graph / Social Media --}}
                                            <div class="col-md-12">
                                                <hr>
                                                <h6 class="mb-3"><i class="ti ti-share"></i> Social Media (Open Graph)</h6>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="og_title" class="form-label">OG Title</label>
                                                    <input type="text" class="form-control" id="og_title" name="og_title" value="{{ old('og_title', $size->og_title) }}" placeholder="Title for social sharing">
                                                    <div class="invalid-feedback" id="og_title-error"></div>
                                                    <small class="text-muted">Leave empty to use meta title</small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="og_image" class="form-label">OG Image</label>
                                                    <input type="file" class="form-control" id="og_image" name="og_image" accept="image/*">
                                                    <div class="invalid-feedback" id="og_image-error"></div>
                                                    <small class="text-muted">Image for social sharing (1200x630px)</small>
                                                    @if($size->og_image)
                                                        <div class="mt-2">
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input" id="remove_og_image" name="remove_og_image" value="1">
                                                                <label class="form-check-label text-danger" for="remove_og_image">
                                                                    <i class="ti ti-trash"></i> Remove current OG image
                                                                </label>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div id="ogImagePreview" class="mt-2">
                                                    @if($size->og_image)
                                                        <img src="{{ asset('storage/' . $size->og_image) }}" class="img-fluid rounded border" style="max-height: 100px;">
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="og_description" class="form-label">OG Description</label>
                                                    <textarea class="form-control" id="og_description" name="og_description" rows="2"
                                                        placeholder="Description for social sharing">{{ old('og_description', $size->og_description) }}</textarea>
                                                    <div class="invalid-feedback" id="og_description-error"></div>
                                                    <small class="text-muted">Leave empty to use meta description</small>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- SEO Preview Card --}}
                                        <div class="card border mt-3">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0"><i class="ti ti-eye"></i> SEO Preview (Google Search Result)</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="text-primary fw-bold fs-5" id="seo-preview-title">{{ $size->meta_title ?? $size->name }}</div>
                                                <div class="text-muted small" id="seo-preview-url">{{ url('/size') }}/{{ $size->slug }}</div>
                                                <div class="text-muted small mt-2" id="seo-preview-desc">{{ Str::limit($size->meta_description ?? $size->description ?? 'Size description will appear here...', 160) }}</div>
                                            </div>
                                        </div>

                                        {{-- Social Preview Card --}}
                                        <div class="card border mt-3">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0"><i class="ti ti-brand-facebook"></i> Social Media Preview</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="d-flex gap-3">
                                                    <div id="socialImagePreview" class="bg-light rounded"
                                                        style="width: 120px; height: 63px; display: flex; align-items: center; justify-content: center;">
                                                        @if($size->og_image)
                                                            <img src="{{ asset('storage/' . $size->og_image) }}" style="width: 120px; height: 63px; object-fit: cover;">
                                                        @else
                                                            <i class="ti ti-photo text-muted"></i>
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold" id="social-preview-title">{{ $size->og_title ?? $size->meta_title ?? $size->name }}</div>
                                                        <div class="text-muted small" id="social-preview-desc">{{ Str::limit($size->og_description ?? $size->meta_description ?? $size->description ?? 'Size description...', 200) }}</div>
                                                        <div class="text-muted small" id="social-preview-url">{{ url('/size') }}/{{ $size->slug }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <a href="{{ route('admin.sizes.index') }}" class="btn btn-danger">
                                        <i class="ti ti-x me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-edit me-1"></i> Update Size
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
<!-- Choices.js CSS and JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" />
<script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>

<span hidden id="phase1-113f34d8aa06" data-v0="{{ $size->name }}" data-v1="{{ $size->description }}" data-v2="{{ $size->slug }}" data-v3="{{ url('/') }}" data-v4="{{ $size->name }}" data-v5="{{ $size->description }}" data-v6="{{ $size->slug }}" data-v7="{{ url('/') }}" data-v8="{{ route("admin.sizes.update", $size->id) }}" data-v9="{{ csrf_token() }}" data-v10="{{ route("admin.sizes.index") }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/admin-pages-sizes-edit-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-sizes-edit-88bf3f2fb8.css') }}?v=88bf3f2fb8">
@endpush