{{-- resources/views/admin/pages/products/create.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Add New Product')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Add New Product</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">Products</a></li>
                        <li class="breadcrumb-item active">Add Product</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form id="productForm" enctype="multipart/form-data">
                                @csrf

                                {{-- Tabs --}}
                                <ul class="nav nav-tabs" id="productTabs" role="tablist">
                                    <li class="nav-item"><button class="nav-link active" id="basic-tab" data-bs-toggle="tab"
                                            data-bs-target="#basic" type="button"><i class="ti ti-info-circle"></i> Basic
                                            Info</button></li>
                                    <li class="nav-item"><button class="nav-link" id="categories-tab" data-bs-toggle="tab"
                                            data-bs-target="#categories" type="button"><i class="ti ti-folder"></i>
                                            Categories</button></li>
                                    <li class="nav-item"><button class="nav-link" id="pricing-tab" data-bs-toggle="tab"
                                            data-bs-target="#pricing" type="button"><i class="ti ti-currency-dollar"></i>
                                            Pricing & Stock</button></li>
                                    <li class="nav-item"><button class="nav-link" id="media-tab" data-bs-toggle="tab"
                                            data-bs-target="#media" type="button"><i class="ti ti-photo"></i>
                                            Media</button></li>
                                    <li class="nav-item"><button class="nav-link" id="variants-tab" data-bs-toggle="tab"
                                            data-bs-target="#variants" type="button"><i class="ti ti-color-swatch"></i>
                                            Variants</button></li>
                                    <li class="nav-item"><button class="nav-link" id="attributes-tab" data-bs-toggle="tab"
                                            data-bs-target="#attributes" type="button"><i class="ti ti-list"></i>
                                            Attributes</button></li>
                                    <li class="nav-item"><button class="nav-link" id="tiers-tab" data-bs-toggle="tab"
                                            data-bs-target="#tiers" type="button"><i class="ti ti-chart-line"></i> Tier
                                            Pricing</button></li>
                                    <li class="nav-item"><button class="nav-link" id="seo-tab" data-bs-toggle="tab"
                                            data-bs-target="#seo" type="button"><i class="ti ti-tags"></i> SEO &
                                            Social</button></li>
                                </ul>

                                <div class="tab-content mt-3">
                                    {{-- Basic Info Tab --}}
                                    <div class="tab-pane fade show active" id="basic" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="name" class="form-label">Product Name <span
                                                            class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="name" name="name"
                                                        placeholder="e.g., Apple MacBook Pro 2024" autofocus>
                                                    <div class="invalid-feedback" id="name-error"></div>
                                                    <small class="text-muted">URL slug: <span id="slug-preview"
                                                            class="text-primary"></span></small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="sku" class="form-label">SKU</label>
                                                    <input type="text" class="form-control" id="sku"
                                                        name="sku" placeholder="Unique identifier">
                                                    <div class="invalid-feedback" id="sku-error"></div>
                                                    <small class="text-muted">Leave empty to auto-generate</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="barcode" class="form-label">Barcode</label>
                                                    <input type="text" class="form-control" id="barcode"
                                                        name="barcode" placeholder="Product barcode">
                                                    <div class="invalid-feedback" id="barcode-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="vendor_id" class="form-label">Vendor </label>
                                                    <select class="form-select select2-single" id="vendor_id"
                                                        name="vendor_id">
                                                        <option value="">-- Select Vendor --</option>
                                                        @foreach ($vendors as $vendor)
                                                            <option value="{{ $vendor->id }}"
                                                                {{ old('vendor_id') == $vendor->id ? 'selected' : '' }}>
                                                                {{ $vendor->company_name }} - {{ $vendor->name }}
                                                                ({{ $vendor->email }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <small class="text-muted">Select the vendor/supplier for this
                                                        product</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="sort_order" class="form-label">Sort Order</label>
                                                    <input type="number" class="form-control" id="sort_order"
                                                        name="sort_order" value="0">
                                                    <div class="invalid-feedback" id="sort_order-error"></div>
                                                    <small class="text-muted">Lower numbers appear first</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Product Flags</label>
                                                    <div class="d-flex gap-3">
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="is_featured" name="is_featured" value="1">
                                                            <label class="form-check-label" for="is_featured"><i
                                                                    class="ti ti-star"></i> Featured</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="is_bestseller" name="is_bestseller" value="1">
                                                            <label class="form-check-label" for="is_bestseller"><i
                                                                    class="ti ti-trending-up"></i> Bestseller</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="is_new" name="is_new" value="1" checked>
                                                            <label class="form-check-label" for="is_new"><i
                                                                    class="ti ti-sparkles"></i> New</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input"
                                                                id="status" name="status" value="1" checked>
                                                            <label class="form-check-label" for="status"><i
                                                                    class="ti ti-circle-check"></i> Active</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label class="form-label">Tags</label>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <label class="text-muted small">Select Existing Tags</label>
                                                            <select class="form-control choices-multi" id="tags_select"
                                                                name="tags_select[]" multiple>
                                                                @foreach ($tags as $tag)
                                                                    <option value="{{ $tag->id }}">{{ $tag->name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            <div class="invalid-feedback" id="tags-error"></div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="text-muted small">Or Add New Tags (comma
                                                                separated)</label>
                                                            <input type="text" class="form-control" id="tags_input"
                                                                name="tags_input"
                                                                placeholder="e.g., summer, sale, new-arrival">
                                                            <small class="text-muted">Separate multiple tags with
                                                                commas</small>
                                                        </div>
                                                    </div>
                                                    <div class="invalid-feedback" id="tags-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    @include('management.partials.product-size-guide')
@include('management.partials.product-preparation')
                                                    <label for="short_description" class="form-label">Short
                                                        Description</label>
                                                    <textarea class="form-control" id="short_description" name="short_description" rows="2"
                                                        placeholder="Brief description (appears in listings)"></textarea>
                                                    <div class="invalid-feedback" id="short_description-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="description" class="form-label">Full Description</label>
                                                    <textarea class="form-control" id="description" name="description" rows="5"
                                                        placeholder="Detailed product description"></textarea>
                                                    <div class="invalid-feedback" id="description-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="highlights" class="form-label">Highlights (Bullet
                                                        Points)</label>
                                                    <div id="highlights-container">
                                                        <div class="input-group mb-2 highlight-row">
                                                            <input type="text" class="form-control"
                                                                name="highlights[]"
                                                                placeholder="e.g., 16GB RAM, 512GB SSD">
                                                            <button type="button"
                                                                class="btn btn-danger remove-highlight"><i
                                                                    class="ti ti-trash"></i></button>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-secondary"
                                                        id="add-highlight"><i class="ti ti-plus"></i> Add
                                                        Highlight</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Categories Tab --}}
                                    <div class="tab-pane fade" id="categories" role="tabpanel">
                                        <div class="alert alert-info mb-3">
                                            <i class="ti ti-info-circle"></i>
                                            <strong>Primary Category:</strong> Only one (used for URL and breadcrumbs)<br>
                                            <strong>Additional Categories:</strong> Multiple (for better discoverability)
                                        </div>

                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="card mb-3">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0"><i class="ti ti-star text-warning"></i> Primary
                                                            Category <span class="text-danger">*</span></h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <select class="form-control select2-single"
                                                            id="primary_category_id" name="primary_category_id"
                                                            style="width: 100%;">
                                                            <option value="">-- Select Primary Category --</option>
                                                            @foreach ($parentCategories as $cat)
                                                                <option value="{{ $cat->id }}">{{ $cat->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <div class="invalid-feedback" id="primary_category_id-error">
                                                        </div>
                                                        <small class="text-muted">This is the main category for SEO and URL
                                                            structure</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-12">
                                                <div class="card">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0"><i class="ti ti-folder-plus"></i> Additional
                                                            Categories (Multi-Level)</h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <div id="category-levels-container">
                                                            <div class="alert alert-secondary mb-0">Select a primary
                                                                category first to add additional categories</div>
                                                        </div>
                                                        <input type="hidden" name="additional_categories"
                                                            id="selected-additional-categories" value="">
                                                        <div class="invalid-feedback" id="additional_categories-error">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Pricing & Stock Tab --}}
                                    <div class="tab-pane fade" id="pricing" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="price" class="form-label">Regular Price <span
                                                            class="text-danger">*</span></label>
                                                    <div class="input-group"><span class="input-group-text">$</span><input
                                                            type="number" step="0.01" class="form-control"
                                                            id="price" name="price" placeholder="0.00"></div>
                                                    <div class="invalid-feedback" id="price-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="compare_price" class="form-label">Compare at Price</label>
                                                    <div class="input-group"><span class="input-group-text">$</span><input
                                                            type="number" step="0.01" class="form-control"
                                                            id="compare_price" name="compare_price" placeholder="0.00">
                                                    </div>
                                                    <div class="invalid-feedback" id="compare_price-error"></div>
                                                    <small class="text-muted">Old price for sale display</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="cost" class="form-label">Cost (Your cost)</label>
                                                    <div class="input-group"><span class="input-group-text">$</span><input
                                                            type="number" step="0.01" class="form-control"
                                                            id="cost" name="cost" placeholder="0.00"></div>
                                                    <div class="invalid-feedback" id="cost-error"></div>
                                                    <small class="text-muted">Your purchase cost</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="wholesale_price" class="form-label">Wholesale
                                                        Price</label>
                                                    <div class="input-group"><span class="input-group-text">$</span><input
                                                            type="number" step="0.01" class="form-control"
                                                            id="wholesale_price" name="wholesale_price"
                                                            placeholder="0.00"></div>
                                                    <div class="invalid-feedback" id="wholesale_price-error"></div>
                                                    <div class="form-check mt-1"><input type="checkbox"
                                                            class="form-check-input" id="is_wholesale"
                                                            name="is_wholesale" value="1"><label
                                                            class="form-check-label" for="is_wholesale">Enable wholesale
                                                            pricing</label></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="min_price" class="form-label">Minimum Price (for
                                                        range)</label>
                                                    <div class="input-group"><span class="input-group-text">$</span><input
                                                            type="number" step="0.01" class="form-control"
                                                            id="min_price" name="min_price" placeholder="0.00"></div>
                                                    <div class="invalid-feedback" id="min_price-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="max_price" class="form-label">Maximum Price (for
                                                        range)</label>
                                                    <div class="input-group"><span class="input-group-text">$</span><input
                                                            type="number" step="0.01" class="form-control"
                                                            id="max_price" name="max_price" placeholder="0.00"></div>
                                                    <div class="invalid-feedback" id="max_price-error"></div>
                                                    <div class="form-check mt-1"><input type="checkbox"
                                                            class="form-check-input" id="is_range" name="is_range"
                                                            value="1"><label class="form-check-label"
                                                            for="is_range">This product has a price range</label></div>
                                                </div>
                                            </div>
                                        </div>

                                        <hr>
                                        <h6>Stock & Inventory</h6>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="mb-3"><label for="stock_quantity" class="form-label">Stock
                                                        Quantity</label><input type="number" class="form-control"
                                                        id="stock_quantity" name="stock_quantity" value="0">
                                                    <div class="invalid-feedback" id="stock_quantity-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3"><label for="low_stock_threshold"
                                                        class="form-label">Low Stock Threshold</label><input
                                                        type="number" class="form-control" id="low_stock_threshold"
                                                        name="low_stock_threshold" value="5">
                                                    <div class="invalid-feedback" id="low_stock_threshold-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3"><label for="stock_status" class="form-label">Stock
                                                        Status</label><select class="form-select" id="stock_status"
                                                        name="stock_status">
                                                        <option value="instock">In Stock</option>
                                                        <option value="outofstock">Out of Stock</option>
                                                        <option value="backorder">Backorder</option>
                                                    </select>
                                                    <div class="invalid-feedback" id="stock_status-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mt-4">
                                                    <div class="form-check"><input type="checkbox"
                                                            class="form-check-input" id="track_stock" name="track_stock"
                                                            value="1" checked><label class="form-check-label"
                                                            for="track_stock">Track stock</label></div>
                                                    <div class="form-check"><input type="checkbox"
                                                            class="form-check-input" id="allow_backorder"
                                                            name="allow_backorder" value="1"><label
                                                            class="form-check-label" for="allow_backorder">Allow
                                                            backorders</label></div>
                                                </div>
                                            </div>
                                        </div>

                                        <hr>
                                        <h6>Shipping Details</h6>
                                        <div class="row">
                                            <div class="col-md-2">
                                                <div class="mb-3"><label for="weight" class="form-label">Weight
                                                        (kg)</label><input type="number" step="0.01"
                                                        class="form-control" id="weight" name="weight"></div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="mb-3"><label for="length" class="form-label">Length
                                                        (cm)</label><input type="number" step="0.01"
                                                        class="form-control" id="length" name="length"></div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="mb-3"><label for="width" class="form-label">Width
                                                        (cm)</label><input type="number" step="0.01"
                                                        class="form-control" id="width" name="width"></div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="mb-3"><label for="height" class="form-label">Height
                                                        (cm)</label><input type="number" step="0.01"
                                                        class="form-control" id="height" name="height"></div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-check mt-4"><input type="checkbox"
                                                        class="form-check-input" id="free_shipping" name="free_shipping"
                                                        value="1"><label class="form-check-label"
                                                        for="free_shipping">Free Shipping</label></div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Media Tab --}}
                                    <div class="tab-pane fade" id="media" role="tabpanel">
                                        <div class="alert alert-info mb-3"><i class="ti ti-info-circle"></i> Images are
                                            automatically compressed. First image will be the main product image.</div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="card">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0">Product Images</h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="mb-3"><input type="file" class="form-control"
                                                                id="images_input" name="images[]" accept="image/*"
                                                                multiple>
                                                            <div class="invalid-feedback" id="images-error"></div><small
                                                                class="text-muted">Select multiple images (Ctrl+Click or
                                                                Shift+Click)</small>
                                                        </div>
                                                        <div id="images-preview-container" class="row g-3 mt-2"></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-12 mt-3">
                                                <div class="card">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0">Product Videos</h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <div id="videos-container">
                                                            <div class="video-row row mb-2">
                                                                <div class="col-md-5"><input type="url"
                                                                        class="form-control" name="videos[0][url]"
                                                                        placeholder="Video URL"></div>
                                                                <div class="col-md-5"><input type="text"
                                                                        class="form-control" name="videos[0][title]"
                                                                        placeholder="Title"></div>
                                                                <div class="col-md-2"><button type="button"
                                                                        class="btn btn-danger remove-video" disabled><i
                                                                            class="ti ti-trash"></i></button></div>
                                                            </div>
                                                        </div>
                                                        <button type="button" class="btn btn-sm btn-secondary"
                                                            id="add-video"><i class="ti ti-plus"></i> Add Video</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Variants Tab --}}
                                    <div class="tab-pane fade" id="variants" role="tabpanel">
                                        <div class="alert alert-info mb-3"><i class="ti ti-info-circle"></i> Create
                                            product variants based on color and size combinations.</div>
                                        <div id="variants-container">
                                            <table class="table table-bordered" id="variants-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Color</th>
                                                        <th>Size</th>
                                                        <th>SKU</th>
                                                        <th>Price</th>
                                                        <th>Compare Price</th>
                                                        <th>Wholesale Price</th>
                                                        <th>Stock</th>
                                                        <th>Image</th>
                                                        <th>Alt Text</th>
                                                        <th style="width:50px"></th>
                                                    </tr>
                                                </thead>
                                                <tbody id="variants-tbody"></tbody>
                                                <tfoot>
                                                    <tr>
                                                        <td colspan="10"><button type="button"
                                                                class="btn btn-sm btn-primary" id="add-variant"><i
                                                                    class="ti ti-plus"></i> Add Variant</button></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>

                                    {{-- Attributes Tab --}}
                                    <div class="tab-pane fade" id="attributes" role="tabpanel">
                                        {{-- Brand Section --}}
                                        <div class="card mb-3">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0"><i class="ti ti-tag"></i> Brand Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="brand_id" class="form-label">Brand</label>
                                                            <select class="form-select select2-single" id="brand_id"
                                                                name="brand_id">
                                                                <option value="">-- Select Brand --</option>
                                                            </select>
                                                            <div class="invalid-feedback" id="brand_id-error"></div>
                                                            <small class="text-muted">Brands will appear based on selected
                                                                primary category</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Dynamic Attributes Section --}}
                                        <div class="card">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0"><i class="ti ti-list"></i> Product Attributes</h6>
                                            </div>
                                            <div class="card-body">
                                                <div id="attributes-container">
                                                    <div class="alert alert-secondary">Select categories first to see
                                                        relevant attributes.</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Tier Pricing Tab --}}
                                    <div class="tab-pane fade" id="tiers" role="tabpanel">
                                        <div class="alert alert-info"><i class="ti ti-info-circle"></i> Quantity-based
                                            discounts. Leave blank if not needed.</div>
                                        <div id="tiers-container">
                                            <table class="table table-bordered" id="tiers-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Min Quantity</th>
                                                        <th>Max Quantity</th>
                                                        <th>Price</th>
                                                        <th style="width:50px"></th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tiers-tbody"></tbody>
                                                <tfoot>
                                                    <tr>
                                                        <td colspan="4"><button type="button"
                                                                class="btn btn-sm btn-primary" id="add-tier"><i
                                                                    class="ti ti-plus"></i> Add Tier</button></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>

                                    {{-- SEO & Social Tab --}}
                                    <div class="tab-pane fade" id="seo" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="mb-3"><label for="meta_title" class="form-label">Meta
                                                        Title</label><input type="text" class="form-control"
                                                        id="meta_title" name="meta_title"
                                                        placeholder="SEO title (50-60 characters)">
                                                    <div class="invalid-feedback" id="meta_title-error"></div><small
                                                        class="text-muted" id="metaTitleCount">0/70 characters</small>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3"><label for="meta_description" class="form-label">Meta
                                                        Description</label>
                                                    <textarea class="form-control" id="meta_description" name="meta_description" rows="2"
                                                        placeholder="SEO description (150-160 characters)"></textarea>
                                                    <div class="invalid-feedback" id="meta_description-error"></div><small
                                                        class="text-muted" id="metaDescCount">0/160 characters</small>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3"><label for="meta_keywords" class="form-label">Meta
                                                        Keywords</label><input type="text" class="form-control"
                                                        id="meta_keywords" name="meta_keywords"
                                                        placeholder="keyword1, keyword2">
                                                    <div class="invalid-feedback" id="meta_keywords-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3"><label for="focus_keyword" class="form-label">Focus
                                                        Keyword</label><input type="text" class="form-control"
                                                        id="focus_keyword" name="focus_keyword"
                                                        placeholder="Main keyword for SEO">
                                                    <div class="invalid-feedback" id="focus_keyword-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3"><label for="canonical_url"
                                                        class="form-label">Canonical URL</label><input type="text"
                                                        class="form-control" id="canonical_url" name="canonical_url"
                                                        placeholder="https://example.com/canonical">
                                                    <div class="invalid-feedback" id="canonical_url-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <hr>
                                                <h6>Open Graph (Social Sharing)</h6>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3"><label for="og_title" class="form-label">OG
                                                        Title</label><input type="text" class="form-control"
                                                        id="og_title" name="og_title" placeholder="Social title">
                                                    <div class="invalid-feedback" id="og_title-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3"><label for="og_image" class="form-label">OG
                                                        Image</label><input type="file" class="form-control"
                                                        id="og_image" name="og_image" accept="image/*">
                                                    <div id="ogImagePreview" class="mt-2"></div>
                                                    <div class="invalid-feedback" id="og_image-error"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="mb-3"><label for="og_description" class="form-label">OG
                                                        Description</label>
                                                    <textarea class="form-control" id="og_description" name="og_description" rows="2"
                                                        placeholder="Social description"></textarea>
                                                    <div class="invalid-feedback" id="og_description-error"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card border mt-3">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0">SEO Preview (Google)</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="text-primary fw-bold fs-5" id="seo-preview-title">Product Name
                                                </div>
                                                <div class="text-muted small" id="seo-preview-url">
                                                    {{ url(config('storefront.enabled') ? '/storefront/products' : '/products') }}/product-slug</div>
                                                <div class="text-muted small mt-2" id="seo-preview-desc">Product
                                                    description will appear here...</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <a href="{{ route('admin.products.index') }}" class="btn btn-danger"><i
                                            class="ti ti-x"></i> Cancel</a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn"><i
                                            class="ti ti-plus"></i> Create Product</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@php
$catalogVendor=auth('vendor')->check() && request()->routeIs('vendor.*');$catalogPanel=$catalogVendor?'vendor':'admin';$catalogActor=auth($catalogPanel)->user();
$catalogRoutes=[];
foreach(['category'=>'categories','size'=>'sizes','color'=>'colors','brand'=>'brands','attribute'=>'attributes'] as $kind=>$plural){if($catalogVendor || $catalogActor?->can('create_'.$plural))$catalogRoutes[$kind]=$catalogVendor?route('vendor.'.$plural.'.request.store'):route('admin.'.$plural.'.store');}
if($catalogVendor||$catalogActor?->can('create_attributes'))$catalogRoutes['attribute_value']=$catalogVendor?route('vendor.attributes.value-request.store'):route('admin.attributes.values.store',['attribute'=>999999999]);
@endphp
<div hidden data-product-editor-config="{{ json_encode(['inlineVendor' => $catalogVendor, 'inlineRoutes' => $catalogRoutes, 'inlineCategories' => $categories->map(fn($c)=>['id'=>$c->id,'name'=>$c->name,'parent_id'=>$c->parent_id])->values(), 'colors' => $colors, 'sizes' => $sizes, 'inlineLookup' => route($catalogPanel.'.product-inline.lookup'), 'brands' => url('admin/brands/by-category'), 'categories' => url('admin/categories'), 'attributeUrl' => route('admin.attributes.by-categories'), 'baseUrl' => url('/'), 'productUrl' => url(config('storefront.enabled') ? '/storefront/products' : '/products'), 'csrf' => csrf_token(), 'saveUrl' => route('admin.products.store'), 'indexUrl' => route('admin.products.index')]) }}"></div>
@endsection

@push('scripts')
    <script src="{{ asset('adminpanel/assets/vendor/jquery/jquery.min.js') }}"></script>

    <script src="{{ asset('adminpanel/assets/vendor/select2/js/select2.min.js') }}"></script>
    <script src="{{ asset('adminpanel/assets/vendor/choices.js/public/assets/scripts/choices.min.js') }}"></script>

    <script src="{{ asset('adminpanel/assets/js/pages/update2-admin-product-create.js') }}?v=1"></script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('adminpanel/assets/vendor/select2/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('adminpanel/assets/vendor/choices.js/public/assets/styles/choices.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-products-create-26c36ce52a.css') }}?v=26c36ce52a">
@endpush
