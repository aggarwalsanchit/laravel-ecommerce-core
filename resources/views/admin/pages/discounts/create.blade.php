{{-- resources/views/admin/discounts/create.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Create Discount')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Create New Discount</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.discounts.index') }}">Discounts</a></li>
                        <li class="breadcrumb-item active">Create Discount</li>
                    </ol>
                </div>
            </div>

            <form id="discountForm">
                @csrf

                <div class="row">
                    <div class="col-lg-8">
                        <!-- Basic Information -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5>Basic Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Discount Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Coupon Code <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="code" required
                                                placeholder="SUMMER2024">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="2"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Discount Type -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5>Discount Type</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Discount Type</label>
                                            <select class="form-select" name="discount_type" id="discountType">
                                                <option value="percentage">Percentage (%)</option>
                                                <option value="fixed_amount">Fixed Amount ($)</option>
                                                <option value="buy_x_get_y">Buy X Get Y Free</option>
                                                <option value="free_shipping">Free Shipping</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6" id="discountValueDiv">
                                        <div class="mb-3">
                                            <label class="form-label" id="discountValueLabel">Discount Value</label>
                                            <input type="number" class="form-control" name="discount_value" step="0.01">
                                        </div>
                                    </div>
                                </div>

                                <div id="buyXGetYDiv" style="display: none;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Buy Quantity (X)</label>
                                                <input type="number" class="form-control" name="buy_quantity"
                                                    min="1">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Get Quantity (Y Free)</label>
                                                <input type="number" class="form-control" name="get_quantity"
                                                    min="1">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="freeShippingDiv" style="display: none;">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="freeShippingOnly"
                                            name="free_shipping_only" value="1">
                                        <label class="form-check-label" for="freeShippingOnly">Free Shipping Only</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Target Selection -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5>Target Selection</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Target Type</label>
                                    <select class="form-select" name="target_type" id="targetType">
                                        <option value="all_products">All Products</option>
                                        <option value="products">Specific Products</option>
                                        <option value="categories">Categories</option>
                                        <option value="subcategories">Subcategories</option>
                                        <option value="brands">Brands</option>
<option value="colors">Colors</option>
                                        <option value="sizes">Sizes</option>
                                        <option value="custom_attributes">Custom Attributes</option>
                                        <option value="user_groups">User Groups</option>
                                        <option value="min_purchase">Minimum Purchase Amount</option>
                                        <option value="first_purchase">First Purchase Only</option>
                                        <option value="holiday_special">Holiday Special</option>
                                        <option value="clearance">Clearance Items</option>
                                    </select>
                                </div>

                                <div id="productsTarget" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Select Products</label>
                                        <select class="form-control" name="target_ids[]" multiple id="productsSelect">
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}">{{ $product->name }}
                                                    ({{ $product->sku }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div id="brandsTarget" style="display:none"><label class="form-label">Select Brands</label><select class="form-control" name="target_ids[]" multiple id="brandsSelect">@foreach(\App\Models\Brand::where('status',true)->orderBy('name')->get() as $brand)<option value="{{ $brand->id }}" >{{ $brand->name }}</option>@endforeach</select></div>
<div id="categoriesTarget" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Select Categories</label>
                                        <select class="form-control" name="target_ids[]" multiple id="categoriesSelect">
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div id="subcategoriesTarget" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Select Subcategories</label>
                                        <select class="form-control" name="target_ids[]" multiple
                                            id="subcategoriesSelect">
                                            @foreach ($subcategories as $subcategory)
                                                <option value="{{ $subcategory->id }}">{{ $subcategory->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div id="colorsTarget" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Select Colors</label>
                                        <select class="form-control" name="target_ids[]" multiple id="colorsSelect">
                                            @foreach ($colors as $color)
                                                <option value="{{ $color->id }}">{{ $color->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div id="sizesTarget" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Select Sizes</label>
                                        <select class="form-control" name="target_ids[]" multiple id="sizesSelect">
                                            @foreach ($sizes as $size)
                                                <option value="{{ $size->id }}">{{ $size->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div id="customAttributesTarget" style="display: none;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Select Attribute</label>
                                                <select class="form-select" name="attribute_id" id="attributeSelect">
                                                    <option value="">Choose attribute</option>
                                                    @foreach ($customAttributes as $attribute)
                                                        <option value="{{ $attribute->id }}">{{ $attribute->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Select Values</label>
                                                <select class="form-control" name="attribute_value_ids[]" multiple
                                                    id="attributeValuesSelect" disabled>
                                                    <option>First select an attribute</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="userGroupsTarget" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Select User Groups</label>
                                        <select class="form-control" name="user_groups[]" multiple id="userGroupsSelect">
                                            <option value="new">New Customers</option>
                                            <option value="regular">Regular Customers</option>
                                            <option value="vip">VIP Customers</option>
                                            <option value="premium">Premium Members</option>
                                        </select>
                                    </div>
                                </div>

                                <div id="holidaySpecialTarget" style="display: none;">
                                    <div class="alert alert-info">Active only during selected date range</div>
                                </div>

                                <div id="clearanceTarget" style="display: none;">
                                    <div class="alert alert-warning">Applies to all clearance items</div>
                                </div>
                            </div>
                        </div>

                        <!-- Conditions -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5>Conditions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Min Purchase Amount</label>
                                            <input type="number" class="form-control" name="min_purchase_amount"
                                                step="0.01">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Max Usage Per User</label>
                                            <input type="number" class="form-control" name="max_usage_per_user">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Total Usage Limit</label>
                                            <input type="number" class="form-control" name="total_usage_limit">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- Schedule -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5>Schedule</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Start Date</label>
                                    <input type="datetime-local" class="form-control" name="start_date">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">End Date</label>
                                    <input type="datetime-local" class="form-control" name="end_date">
                                </div>
                            </div>
                        </div>

                        <!-- Status -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5>Status</h5>
                            </div>
                            <div class="card-body">
                                <div class="form-check form-switch mb-3">
                                    <input type="checkbox" class="form-check-input" id="status" name="status"
                                        value="1" checked>
                                    <label class="form-check-label" for="status">Active</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input type="checkbox" class="form-check-input" id="isFeatured" name="is_featured"
                                        value="1">
                                    <label class="form-check-label" for="isFeatured">Featured</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input type="checkbox" class="form-check-input" id="stackable" name="stackable"
                                        value="1">
                                    <label class="form-check-label" for="stackable">Stackable</label>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-footer text-end">
                                <a href="{{ route('admin.discounts.index') }}" class="btn btn-danger">Cancel</a>
                                <button type="submit" class="btn btn-primary" id="submitBtn">Create Discount</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" rel="stylesheet">

    <script src="{{ asset('adminpanel/assets/js/pages/update4-admin-pages-discounts-create-2.js') }}?v=8827e3da06"
        data-u4-0="{{ json_encode((route('admin.discounts.store')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode((route('admin.discounts.index')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush
