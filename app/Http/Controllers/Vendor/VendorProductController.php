<?php
// app/Http/Controllers/Vendor/VendorProductController.php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ProductDailyAnalytic;
use App\Models\ProductAttributeValue;
use App\Models\ProductTierPrice;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Color;
use App\Models\Size;
use App\Models\Attribute;
use App\Models\Tag;
use App\Models\Vendor;
use App\Services\ImageCompressionService;
use App\Traits\LogsVendorActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class VendorProductController extends Controller implements HasMiddleware
{
    use LogsVendorActivity;

    protected $imageCompressor;
    private array $newImagePaths = [];

    public function __construct(ImageCompressionService $imageCompressor)
    {
        $this->imageCompressor = $imageCompressor;
    }

    public static function middleware(): array
    {
        return [
            'auth:vendor',
            'vendor.verified',

            new Middleware(
                'permission:view_products,vendor',
                only: ['index', 'show', 'analytics']
            ),

            new Middleware(
                'permission:create_products,vendor',
                only: ['create', 'store']
            ),

            new Middleware(
                'permission:edit_products,vendor',
                only: ['edit', 'update', 'toggleStatus']
            ),

            new Middleware(
                'permission:delete_products,vendor',
                only: ['destroy']
            ),
        ];
    }

    /**
     * Display a listing of vendor's products.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:150', 'status' => 'nullable|string|max:30',
            'approval_status' => 'nullable|string|max:30', 'stock' => 'nullable|string|max:30',
            'stock_status' => 'nullable|string|max:30', 'sort_by' => 'nullable|string|max:30',
            'sort_order' => 'nullable|string|max:10', 'category_id' => 'nullable|integer',
            'brand_id' => 'nullable|integer', 'vendor_id' => 'nullable|integer',
            'featured' => 'nullable|string|max:10', 'page' => 'nullable|integer|min:1',
        ]);
        $vendor = auth('vendor')->user();

        abort_unless(
            $vendor && $vendor->shop?->isVerified(),
            403
        );

        $shopId = $vendor->shop_id;

        $query = Product::where('shop_id', $shopId)
            ->with(['brand', 'mainImage', 'primaryCategory']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status === 'active');
        }

        // Filter by approval status
        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->approval_status);
        }

        // Filter by category (primary category)
        if ($request->filled('category_id')) {
            $query->where('primary_category_id', $request->category_id);
        }

        // Filter by brand
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        // Filter by stock status
        $stock = $request->input('stock_status', $request->input('stock'));
        if ($stock === 'low') {
            $query->where('track_stock', true)->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
        } elseif (in_array($stock, ['out', 'outofstock'], true)) {
            $query->where('stock_status', 'outofstock');
        } elseif (in_array($stock, ['instock', 'backorder'], true)) {
            $query->where('stock_status', $stock);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $sortBy = in_array($sortBy, ['id', 'created_at', 'updated_at', 'name', 'price', 'stock_quantity'], true) ? $sortBy : 'created_at';
        $sortOrder = in_array($sortOrder, ['asc', 'desc'], true) ? $sortOrder : 'desc';
        $query->orderBy($sortBy, $sortOrder)->orderBy('id');

        $products = $query->paginate(15);

        // Aggregate the current page in one query instead of three per product.
        $totals = Product::whereIn('id', $products->getCollection()->modelKeys())
            ->withSum('dailyAnalytics as total_views', 'views')
            ->withSum('dailyAnalytics as total_orders', 'orders')
            ->withSum('dailyAnalytics as total_revenue', 'revenue')->get()->keyBy('id');
        foreach ($products as $product) {
            $product->total_views = $totals[$product->id]->total_views ?? 0;
            $product->total_orders = $totals[$product->id]->total_orders ?? 0;
            $product->total_revenue = $totals[$product->id]->total_revenue ?? 0;
        }

        // Statistics
        $statistics = [
            'total' => Product::where('shop_id', $shopId)->count(),
            'active' => Product::where('shop_id', $shopId)->where('status', true)->count(),
            'inactive' => Product::where('shop_id', $shopId)->where('status', false)->count(),
            'pending_approval' => Product::where('shop_id', $shopId)->where('approval_status', 'pending')->count(),
            'approved' => Product::where('shop_id', $shopId)->where('approval_status', 'approved')->count(),
            'rejected' => Product::where('shop_id', $shopId)->where('approval_status', 'rejected')->count(),
            'low_stock' => Product::where('shop_id', $shopId)
                ->where('track_stock', true)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->where('stock_quantity', '>', 0)
                ->count(),
            'out_of_stock' => Product::where('shop_id', $shopId)
                ->where('stock_status', 'outofstock')
                ->count(),
        ];

        $categories = Category::active()->orderBy('name')->get();
        $brands = Brand::active()->orderBy('name')->get();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('marketplace.pages.products.partials.products-table', compact('products'))->render(),
                'pagination' => $products->withQueryString()->links('pagination::bootstrap-5')->render(),
                'statistics' => $statistics,
            ]);
        }
        return view('marketplace.pages.products.index', compact('products', 'statistics', 'categories', 'brands'));
    }

    /**
     * Show form for creating a new product.
     */
    public function create(Request $request)
    {
        $vendorId = auth('vendor')->id();

        $categories = Category::active()->orderBy('name')->get();
        $parentCategories = Category::whereNull('parent_id')
            ->where('status', true)
            ->where('approval_status', 'approved')
            ->orderBy('order')
            ->get();
        $brands = Brand::active()->orderBy('name')->get();
        $colors = Color::active()->orderBy('name')->get();
        $sizes = Size::active()->orderBy('name')->get();
        $attributes = Attribute::active()->with('values')->orderBy('order')->get();
        $tags = Tag::orderBy('name')->get();

        return view('marketplace.pages.products.create', compact(
            'categories',
            'parentCategories',
            'brands',
            'colors',
            'sizes',
            'attributes',
            'tags',
        ));
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request)
    {
        $vendor = auth('vendor')->user();

        abort_unless(
            $vendor && $vendor->shop?->isVerified(),
            403
        );

        $this->normalizeAdditionalCategories($request);

        $validated = $request->validate([
            'show_size_guide'=>'sometimes|boolean',
            'preparation_days'=>'sometimes|required|integer|min:0|max:90',
            'size_guide_text'=>'nullable|string|max:4000',
            'name' => 'required|string|max:255|unique:products,name',
            'barcode' => 'nullable|string|max:100',
            'short_description' => 'nullable|string',
            'description' => 'nullable|string',
            'highlights' => 'nullable|array',
            'brand_id' => 'nullable|integer|exists:brands,id,status,1',
            'sku' => 'nullable|string|max:100|unique:products,sku',
            'price' => 'required|numeric|min:0',
            'compare_price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'is_wholesale' => 'boolean',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'is_range' => 'boolean',
            'stock_quantity' => 'nullable|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'track_stock' => 'boolean',
            'allow_backorder' => 'boolean',
            'stock_status' => 'required|in:instock,outofstock,backorder',
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'free_shipping' => 'boolean',
            'status' => 'boolean',
            'is_featured' => 'boolean',
            'is_bestseller' => 'boolean',
            'is_new' => 'boolean',
            'sort_order' => 'nullable|integer',
            'published_at' => 'nullable|date',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'focus_keyword' => 'nullable|string|max:255',
            'canonical_url' => 'nullable|url',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string',
            'og_image' => 'nullable|image|max:'.\App\Services\MediaSettings::limit(2048).'',
            'primary_category_id' => 'required|integer|exists:categories,id,status,1,approval_status,approved',
            'additional_categories' => 'nullable|array',
            'additional_categories.*' => 'integer|distinct|exists:categories,id,status,1,approval_status,approved',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:tags,id',
            'new_tags' => 'nullable|array',
            'new_tags.*' => 'nullable|string',
            'images' => 'nullable|array|max:30',
            'images.*' => 'image|max:'.\App\Services\MediaSettings::limit(5120).'',
            'images_alt' => 'nullable|array',
            'images_alt.*' => 'nullable|string|max:255',
            'images_is_main' => 'nullable|array',
            'images_is_main.*' => 'nullable|boolean',
            'videos' => 'nullable|array',
            'videos.*.url' => 'nullable|url',
            'videos.*.title' => 'nullable|string',
            'variants' => 'nullable|array|max:200',
            'variants.*' => 'array:color_id,size_id,sku,price,compare_price,wholesale_price,stock_quantity,image,image_alt,remove_image',
            'variants.*.color_id' => 'nullable|integer|exists:colors,id,status,1,approval_status,approved',
            'variants.*.size_id' => 'nullable|integer|exists:sizes,id,status,1,approval_status,approved',
            'variants.*.sku' => 'nullable|string|max:100',
            'variants.*.price' => 'nullable|numeric|min:0|max:9999999999.99',
            'variants.*.compare_price' => 'nullable|numeric|min:0|max:9999999999.99',
            'variants.*.wholesale_price' => 'nullable|numeric|min:0|max:9999999999.99',
            'variants.*.stock_quantity' => 'nullable|integer|min:0',
            'variants.*.image' => 'nullable|image|max:'.\App\Services\MediaSettings::limit(2048).'',
            'variants.*.image_alt' => 'nullable|string|max:255',
            'attributes' => 'nullable|array',
            'tier_prices' => 'nullable|array|max:100',
            'tier_prices.*' => 'array:min_quantity,max_quantity,price',
            'tier_prices.*.min_quantity' => 'required|integer|min:1|max:2147483647',
            'tier_prices.*.max_quantity' => 'nullable|integer|min:1|max:2147483647',
            'tier_prices.*.price' => 'required|numeric|min:0|max:9999999999.99',
            'discounts' => 'nullable|array',
        ]);

        $this->validateCatalogAttributes($validated);

        DB::beginTransaction();

        try {
            $this->validateVariantPlan($validated);
            // Prepare product data
            $data = \Illuminate\Support\Arr::only($validated, (new Product)->getFillable());
            unset($data['og_image'], $data['primary_category_id'], $data['is_featured'], $data['is_bestseller'], $data['is_new']);

            $vendorId = $vendor->id;

            $data['vendor_id'] = $vendorId;
            $data['shop_id'] = $vendor->shop_id;

            $data['slug'] = \App\Services\ProductSeoSlug::unique($request->name);
            $data['highlights'] = $validated['highlights'] ?? null;

            // Set boolean flags
            $data['is_wholesale'] = $request->has('is_wholesale');
            $data['is_range'] = $request->has('is_range');
            $data['track_stock'] = $request->has('track_stock');
            $data['allow_backorder'] = $request->has('allow_backorder');
            $data['free_shipping'] = $request->has('free_shipping');
            $data['status'] = $request->has('status');


            $policyShop = \App\Models\Vendor\Shop::whereKey(auth('vendor')->user()->shop_id)->lockForUpdate()->firstOrFail();
            abort_unless($policyShop->isVerified(), 403);
            $data['approval_status'] = $policyShop->products_require_approval ? 'pending' : 'approved';
            $data['approval_note'] = null;
            $data['approved_by'] = null;
            $data['approved_at'] = $data['approval_status'] === 'approved' ? now() : null;
            $data['is_featured'] = false;
            $data['is_bestseller'] = false;
            $data['is_new'] = true;
            $product = Product::create($data);

            // Handle Primary Category
            if ($request->has('primary_category_id') && $request->primary_category_id) {
                $product->primary_category_id = $request->primary_category_id;
                $product->save();
            }

            // Handle Additional Categories (from JSON string)
            if ($request->has('additional_categories')) {
                $additionalCategories = $request->additional_categories;

                // If it's a JSON string, decode it
                if (is_string($additionalCategories)) {
                    $additionalCategories = json_decode($additionalCategories, true);
                }

                // If it's already an array, use it directly
                if (is_array($additionalCategories) && !empty($additionalCategories)) {
                    // Filter out the primary category if it's in additional categories
                    $primaryId = $request->primary_category_id;
                    if ($primaryId) {
                        $additionalCategories = array_filter($additionalCategories, function ($catId) use ($primaryId) {
                            return $catId != $primaryId;
                        });
                    }

                    if (!empty($additionalCategories)) {
                        $product->categories()->attach($additionalCategories);
                    }
                }
            }

            // Handle Tags - Combine selected tags and new tags
            $allTagIds = [];

            // Get existing tag IDs from select2
            if ($request->has('tags') && is_array($request->tags)) {
                $allTagIds = array_merge($allTagIds, $request->tags);
            }

            // Handle new tags from comma input
            if ($request->has('new_tags') && is_array($request->new_tags)) {
                foreach ($request->new_tags as $newTagName) {
                    if (!empty($newTagName)) {
                        $existingTag = Tag::where('name', $newTagName)->first();
                        if ($existingTag) {
                            $allTagIds[] = $existingTag->id;
                        } else {
                            $newTag = Tag::create([
                                'name' => $newTagName,
                                'slug' => Str::slug($newTagName),
                            ]);
                            $allTagIds[] = $newTag->id;
                        }
                    }
                }
            }

            if (!empty($allTagIds)) {
                $product->tags()->sync($allTagIds);
            }

            // Handle OG image
            if ($request->hasFile('og_image')) {
                $compressed = $this->compressProductImage($request->file('og_image'), 'products/og', 1200, 85);
                if ($compressed['success']) {
                    $product->update(['og_image' => $compressed['filename']]);
                }
            }

            // Handle product images
            if ($request->hasFile('images')) {
                $imageFiles = array_values($request->file('images'));
                $altTexts = $request->images_alt ?? [];
                $isMains = $request->images_is_main ?? [];

                foreach ($imageFiles as $index => $imageFile) {
                    $compressed = $this->compressProductImage($imageFile, 'products', 800, 85);
                    if ($compressed['success']) {

                        ProductImage::create([
                            'product_id' => $product->id,
                            'image' => $compressed['filename'],
                            'alt_text' => $altTexts[$index] ?? null,
                            'sort_order' => $index,
                            'is_main' => isset($isMains[$index]) && $isMains[$index] == '1',
                        ]);
                    }
                }
            }

            // Handle videos
            if ($request->has('videos') && is_array($request->videos)) {
                foreach ($request->videos as $video) {
                    if (!empty($video['url'])) {
                        $product->videos()->create($video);
                    }
                }
            }

            // Handle variants (colors, sizes)
            if ($request->has('variants') && is_array($request->variants)) {
                foreach ($validated['variants'] as $variantData) {
                    // Only server-generated image paths may be persisted.
                    if (isset($variantData['image']) && !($variantData['image'] instanceof \Illuminate\Http\UploadedFile)) {
                        unset($variantData['image']);
                    }
                    // Handle variant image if present
                    if (isset($variantData['image']) && $variantData['image'] instanceof \Illuminate\Http\UploadedFile) {
                        $compressed = $this->compressProductImage($variantData['image'], 'variants', 300, 85);
                        if ($compressed['success']) {
                            $variantData['image'] = $compressed['filename'];
                        }
                    }
                    $variantData['product_id'] = $product->id;
                    $variantData['sku'] = filled($variantData['sku'] ?? null) ? $variantData['sku'] : ('VAR-' . Str::uuid());
                    $variantData['stock_quantity'] = $variantData['stock_quantity'] ?? 0;
                    $variantData['stock_status'] = $variantData['stock_quantity'] > 0 ? 'instock' : 'outofstock';
                    ProductVariant::create($variantData);
                }
            }

            // Handle custom attribute values - FIXED
            if ($request->has('attributes')) {
                $attributes = $request->input('attributes');

                if (is_array($attributes) && !empty($attributes)) {
                    foreach ($attributes as $attrId => $value) {
                        // Skip empty values
                        if ($value === null || $value === '') {
                            continue;
                        }

                        $attributeValueId = null;
                        $savedValue = $value;

                        // Check if this attribute has predefined values in attribute_values table
                        $attribute = Attribute::find($attrId);
                        if (!is_array($value) && $attribute && $attribute->values()->exists()) {
                            // Find the attribute_value_id that matches the selected value
                            $attributeValue = $attribute->values()
                                ->where('status', true)
                                ->where(function ($query) use ($value) {
                                    $query->where('value', $value)->orWhere('label', $value);
                                })
                                ->first();

                            if ($attributeValue) {
                                $attributeValueId = $attributeValue->id;
                                $savedValue = $attributeValue->value;
                            }
                        }

                        // Handle array values (for multiselect)
                        if (is_array($value)) {
                            // For multiselect, we need to save multiple rows or JSON
                            // Option 1: Save as JSON
                            $savedValue = json_encode($value);
                        }

                        ProductAttributeValue::create([
                            'product_id' => $product->id,
                            'attribute_id' => $attrId,
                            'attribute_value_id' => $attributeValueId,
                            'value' => $savedValue,
                        ]);
                    }
                }
            }

            // Handle tier pricing
            if ($request->has('tier_prices') && is_array($request->tier_prices)) {
                foreach ($validated['tier_prices'] as $tier) {
                    if (!empty($tier['min_quantity']) && isset($tier['price'])) {
                        $tier['product_id'] = $product->id;
                        unset($tier['variant_id']);
                        ProductTierPrice::create($tier);
                    }
                }
            }

            $this->normalizeMainImage($product);
            if ($product->approval_status === 'pending') {
                app(\App\Services\BusinessAlerts::class)->productReview($product);
            }
            DB::commit();
            $this->newImagePaths = [];

            $this->logActivity(
                'create',
                'product',
                $product->id,
                $product->name,
                null,
                $product->toArray(),
                "Created new product: {$product->name}"
            );

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $product->approval_status === 'pending' ? 'Product submitted for admin review.' : 'Product created and approved automatically.',
                    'product' => $product
                ]);
            }

            return redirect()->route('vendor.products.index')->with('success', $product->approval_status === 'pending' ? 'Product submitted for admin review.' : 'Product created and approved automatically.');
        } catch (\Throwable $e) {
            DB::rollBack();
            foreach ($this->newImagePaths as $path) {
                $this->removeStoredImage($path);
            }
            $this->newImagePaths = [];
            report($e);
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                throw $e;
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create product.'
                ], 500);
            }

            return back()->with('error', 'Failed to create product.')->withInput();
        }
    }

    /**
     * Display the specified product.
     */
    public function show($id)
    {
        $vendor = auth('vendor')->user();

        $product = Product::where('shop_id', $vendor->shop_id)
            ->with(['brand', 'primaryCategory', 'categories', 'tags', 'images', 'variants.color', 'variants.size', 'tierPrices'])
            ->findOrFail($id);

        $this->authorizeShopProduct($product);

        // Get analytics
        $totalViews = $product->dailyAnalytics()->sum('views');
        $totalOrders = $product->dailyAnalytics()->sum('orders');
        $totalRevenue = $product->dailyAnalytics()->sum('revenue');

        return view('marketplace.pages.products.show', compact('product', 'totalViews', 'totalOrders', 'totalRevenue'));
    }

    /**
     * Show form for editing product.
     */
    public function edit(Product $product)
    {

        $this->authorizeShopProduct($product);

        // Load relationships
        $product->load(['categories', 'tags', 'images', 'videos', 'variants', 'attributeValues.attribute', 'tierPrices']);

        // Get parent categories (categories with no parent)
        $parentCategories = Category::active()->whereNull('parent_id')->orderBy('name')->get();

        // Get all categories for other uses
        $categories = Category::active()->orderBy('name')->get();

        // Get brands
        $brands = Brand::active()->orderBy('name')->get();

        // Get colors and sizes for variants
        $colors = Color::active()->orderBy('name')->get();
        $sizes = Size::active()->orderBy('name')->get();

        // Get all attributes (for reference)
        $attributes = Attribute::active()->with('values')->orderBy('order')->get();

        // Get tags
        $tags = Tag::orderBy('name')->get();

        // Get selected tag IDs
        $selectedTags = $product->tags->pluck('id')->toArray();

        // Get all product category IDs
        $allProductCategoryIds = [];
        foreach ($product->categories as $category) {
            $allProductCategoryIds[] = $category->id;
        }

        $primaryCategoryId = $product->primary_category_id;

        // Remove primary category from additional categories
        $selectedAdditionalCategories = array_values(array_diff($allProductCategoryIds, [$primaryCategoryId]));

        // Get existing attribute values for the product
        $existingAttributeValues = [];
        foreach ($product->attributeValues as $attrValue) {
            $existingAttributeValues[$attrValue->attribute_id] = [
                'value' => $attrValue->value,
                'attribute' => $attrValue->attribute
            ];
        }

        // Get additional categories with their names for display
        $additionalCategoriesList = Category::whereIn('id', $selectedAdditionalCategories)->get();

        return view('marketplace.pages.products.edit', compact(
            'product',
            'parentCategories',
            'categories',
            'brands',
            'colors',
            'sizes',
            'attributes',
            'tags',
            'selectedTags',
            'selectedAdditionalCategories',
            'existingAttributeValues',
            'additionalCategoriesList'
        ));
    }

    /**
     * Update the specified product.
     */
    public function update(Request $request, Product $product)
    {
        $this->authorizeShopProduct($product);

        $this->normalizeAdditionalCategories($request);

        $validated = $request->validate([
            'show_size_guide'=>'sometimes|boolean',
            'preparation_days'=>'sometimes|required|integer|min:0|max:90',
            'size_guide_text'=>'nullable|string|max:4000',
            'name' => 'required|string|max:255|unique:products,name,' . $product->id,
            'barcode' => 'nullable|string|max:100',
            'short_description' => 'nullable|string',
            'description' => 'nullable|string',
            'highlights' => 'nullable|array',
            'brand_id' => 'nullable|integer|exists:brands,id,status,1',
            'sku' => 'nullable|string|max:100|unique:products,sku,' . $product->id,
            'price' => 'required|numeric|min:0',
            'compare_price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'is_wholesale' => 'boolean',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'is_range' => 'boolean',
            'stock_quantity' => 'nullable|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'track_stock' => 'boolean',
            'allow_backorder' => 'boolean',
            'stock_status' => 'required|in:instock,outofstock,backorder',
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'free_shipping' => 'boolean',
            'status' => 'boolean',
            'is_featured' => 'boolean',
            'is_bestseller' => 'boolean',
            'is_new' => 'boolean',
            'sort_order' => 'nullable|integer',
            'published_at' => 'nullable|date',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'focus_keyword' => 'nullable|string|max:255',
            'canonical_url' => 'nullable|url',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string',
            'og_image' => 'nullable|image|max:'.\App\Services\MediaSettings::limit(2048).'',
            'primary_category_id' => 'nullable|integer|exists:categories,id,status,1,approval_status,approved',
            'additional_categories' => 'nullable|array',
            'additional_categories.*' => 'integer|distinct|exists:categories,id,status,1,approval_status,approved',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:tags,id',
            'new_tags' => 'nullable|array',
            'new_tags.*' => 'nullable|string|max:255',
            'images' => 'nullable|array|max:30',
            'images.*' => 'image|max:'.\App\Services\MediaSettings::limit(5120).'',
            'images_alt' => 'nullable|array',
            'images_alt.*' => 'nullable|string|max:255',
            'existing_images_alt' => 'nullable|array',
            'remove_images' => 'nullable|array',
            'remove_images.*' => ['integer', 'distinct', \Illuminate\Validation\Rule::exists('product_images', 'id')->where('product_id', $product->id)],
            'main_image_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('product_images', 'id')->where('product_id', $product->id)],
            'existing_images_alt.*' => 'nullable|string|max:255',
            'new_images_is_main' => 'nullable|array',
            'new_images_is_main.*' => 'nullable|boolean',
            'videos' => 'nullable|array',
            'videos.*.url' => 'nullable|url',
            'videos.*.title' => 'nullable|string',
            'existing_videos' => 'nullable|array',
            'remove_videos' => 'nullable|array',
            'new_variants' => 'nullable|array|max:200',
            'new_variants.*' => 'array:color_id,size_id,sku,price,compare_price,wholesale_price,stock_quantity,image,image_alt,remove_image',
            'new_variants.*.color_id' => 'nullable|integer|exists:colors,id,status,1,approval_status,approved',
            'new_variants.*.size_id' => 'nullable|integer|exists:sizes,id,status,1,approval_status,approved',
            'new_variants.*.price' => 'nullable|numeric|min:0|max:9999999999.99',
            'new_variants.*.compare_price' => 'nullable|numeric|min:0|max:9999999999.99',
            'new_variants.*.wholesale_price' => 'nullable|numeric|min:0|max:9999999999.99',
            'new_variants.*.stock_quantity' => 'nullable|integer|min:0',
            'new_variants.*.sku' => 'nullable|string|max:100',
            'new_variants.*.image' => 'nullable|image|max:'.\App\Services\MediaSettings::limit(2048).'',
            'new_variants.*.image_alt' => 'nullable|string|max:255',
            'new_variants.*.remove_image' => 'nullable|boolean',
            'existing_variants' => 'nullable|array|max:200',
            'existing_variants.*' => 'array:color_id,size_id,sku,price,compare_price,wholesale_price,stock_quantity,image,image_alt,remove_image,current_image',
            'existing_variants.*.color_id' => 'nullable|integer|exists:colors,id,status,1,approval_status,approved',
            'existing_variants.*.size_id' => 'nullable|integer|exists:sizes,id,status,1,approval_status,approved',
            'existing_variants.*.price' => 'nullable|numeric|min:0|max:9999999999.99',
            'existing_variants.*.compare_price' => 'nullable|numeric|min:0|max:9999999999.99',
            'existing_variants.*.wholesale_price' => 'nullable|numeric|min:0|max:9999999999.99',
            'existing_variants.*.stock_quantity' => 'nullable|integer|min:0',
            'existing_variants.*.sku' => 'nullable|string|max:100',
            'existing_variants.*.image' => 'nullable|image|max:'.\App\Services\MediaSettings::limit(2048).'',
            'existing_variants.*.image_alt' => 'nullable|string|max:255',
            'existing_variants.*.remove_image' => 'nullable|boolean',
            'existing_variants.*.current_image' => 'nullable|string|max:255',
            'remove_variants' => 'nullable|array|max:200',
            'remove_variants.*' => 'required|integer|distinct|min:1',
            'new_tiers' => 'nullable|array|max:100',
            'new_tiers.*' => 'array:min_quantity,max_quantity,price',
            'new_tiers.*.min_quantity' => 'required|integer|min:1|max:2147483647',
            'new_tiers.*.max_quantity' => 'nullable|integer|min:1|max:2147483647',
            'new_tiers.*.price' => 'required|numeric|min:0|max:9999999999.99',
            'existing_tiers' => 'nullable|array|max:100',
            'existing_tiers.*' => 'array:min_quantity,max_quantity,price',
            'existing_tiers.*.min_quantity' => 'required|integer|min:1|max:2147483647',
            'existing_tiers.*.max_quantity' => 'nullable|integer|min:1|max:2147483647',
            'existing_tiers.*.price' => 'required|numeric|min:0|max:9999999999.99',
            'remove_tiers' => 'nullable|array|max:200',
            'remove_tiers.*' => 'required|integer|distinct|min:1',
            'attributes' => 'nullable|array',
            'discounts' => 'nullable|array',
        ]);

        $this->validateCatalogAttributes($validated);

        DB::beginTransaction();

        try {
            $product = Product::whereKey($product->id)->where('shop_id', auth('vendor')->user()->shop_id)->lockForUpdate()->firstOrFail();
            \App\Services\CheckoutReservations::assertProductEditable((int)$product->id);
            $this->validateVariantPlan($validated, $product);
            $oldData = $product->toArray();

            // Prepare product data
            $data = \Illuminate\Support\Arr::only($validated, (new Product)->getFillable());
            unset($data['og_image'], $data['primary_category_id'], $data['is_featured'], $data['is_bestseller'], $data['is_new']);

            $data['slug'] = $product->name === $request->name ? $product->slug : \App\Services\ProductSeoSlug::unique($request->name, $product->id);
            $data['highlights'] = $validated['highlights'] ?? null;

            // Set boolean flags
            $data['is_wholesale'] = $request->has('is_wholesale');
            $data['is_range'] = $request->has('is_range');
            $data['track_stock'] = $request->has('track_stock');
            $data['allow_backorder'] = $request->has('allow_backorder');
            $data['free_shipping'] = $request->has('free_shipping');
            $data['status'] = $request->has('status');


            // Set primary_category_id in products table (NOT in pivot)
            if ($request->has('primary_category_id')) {
                $data['primary_category_id'] = $request->primary_category_id;
            }

            $policyShop = \App\Models\Vendor\Shop::whereKey(auth('vendor')->user()->shop_id)->lockForUpdate()->firstOrFail();
            abort_unless($policyShop->isVerified(), 403);
            $data['approval_status'] = $policyShop->products_require_approval ? 'pending' : 'approved';
            $data['approval_note'] = null;
            $data['approved_by'] = null;
            $data['approved_at'] = $data['approval_status'] === 'approved' ? now() : null;
            $data['rejection_reason'] = null;
            $product->update($data);

            // Handle Additional Categories (for product_categories pivot table)
            $allCategoryIds = [];

            // Add additional categories (excluding primary)
            if ($request->has('additional_categories') && is_array($request->additional_categories)) {
                $allCategoryIds = array_merge($allCategoryIds, $request->additional_categories);
            }

            // Remove duplicates
            $allCategoryIds = array_unique($allCategoryIds);

            // Sync to pivot table (only additional categories, NOT including primary)
            $product->categories()->sync($allCategoryIds);

            // Handle Tags - Combine selected tags and new tags
            $allTagIds = [];

            // Get existing tag IDs from select2
            if ($request->has('tags') && is_array($request->tags)) {
                $allTagIds = array_merge($allTagIds, $request->tags);
            }

            // Handle new tags from comma input
            if ($request->has('new_tags') && is_array($request->new_tags)) {
                foreach ($request->new_tags as $newTagName) {
                    if (!empty($newTagName)) {
                        $existingTag = Tag::where('name', $newTagName)->first();
                        if ($existingTag) {
                            $allTagIds[] = $existingTag->id;
                        } else {
                            $newTag = Tag::create([
                                'name' => $newTagName,
                                'slug' => Str::slug($newTagName),
                            ]);
                            $allTagIds[] = $newTag->id;
                        }
                    }
                }
            }

            if (!empty($allTagIds)) {
                $product->tags()->sync($allTagIds);
            }

            // Handle OG image
            if ($request->hasFile('og_image')) {
                if ($product->og_image) {
                    $this->deleteImageIfExists('products/og/' . $product->og_image);
                }
                $compressed = $this->compressProductImage($request->file('og_image'), 'products/og', 1200, 85);
                if ($compressed['success']) {
                    $product->update(['og_image' => $compressed['filename']]);
                }
            }

            // Update existing images alt text
            if ($request->has('existing_images_alt') && is_array($request->existing_images_alt)) {
                foreach ($request->existing_images_alt as $imageId => $altText) {
                    $image = ProductImage::where('product_id', $product->id)->find($imageId);
                    if ($image && $image->product_id == $product->id) {
                        $image->update(['alt_text' => $altText]);
                    }
                }
            }

            // Handle main image selection
            if ($request->filled('main_image_id')) {
                // Reset all images to not main
                ProductImage::where('product_id', $product->id)->update(['is_main' => false]);
                // Set the selected image as main
                $mainImage = ProductImage::where('product_id', $product->id)->find($request->main_image_id);
                if ($mainImage && $mainImage->product_id == $product->id) {
                    $mainImage->update(['is_main' => true]);
                }
            }

            // Remove deleted images
            if ($request->has('remove_images') && is_array($request->remove_images)) {
                foreach ($request->remove_images as $imageId) {
                    $image = ProductImage::where('product_id', $product->id)->find($imageId);
                    if ($image && $image->product_id == $product->id) {
                        $this->deleteImageIfExists('products/' . $image->image);
                        $image->delete();
                    }
                }
            }

            // Add new images
            if ($request->hasFile('images')) {
                $imageFiles = array_values($request->file('images'));
                $altTexts = $request->images_alt ?? [];
                $isMains = $request->new_images_is_main ?? [];
                $currentMaxOrder = $product->images()->max('sort_order') ?? 0;

                foreach ($imageFiles as $index => $imageFile) {
                    $compressed = $this->compressProductImage($imageFile, 'products', 800, 85);
                    if ($compressed['success']) {
                        $image = ProductImage::create([
                            'product_id' => $product->id,
                            'image' => $compressed['filename'],
                            'alt_text' => $altTexts[$index] ?? null,
                            'sort_order' => $currentMaxOrder + $index + 1,
                            'is_main' => isset($isMains[$index]) && $isMains[$index] == '1',
                        ]);

                        // If this image is set as main, reset others
                        if (isset($isMains[$index]) && $isMains[$index] == '1') {
                            ProductImage::where('product_id', $product->id)->where('id', '!=', $image->id)->update(['is_main' => false]);
                        }
                    }
                }
            }

            // Handle videos
            // Remove deleted videos
            if ($request->has('remove_videos') && is_array($request->remove_videos)) {
                $product->videos()->whereIn('id', $request->remove_videos)->delete();
            }

            // Update existing videos
            if ($request->has('existing_videos') && is_array($request->existing_videos)) {
                foreach ($request->existing_videos as $videoId => $videoData) {
                    $video = $product->videos()->find($videoId);
                    if ($video) {
                        $video->update([
                            'url' => $videoData['url'] ?? $video->url,
                            'title' => $videoData['title'] ?? $video->title,
                        ]);
                    }
                }
            }

            // Add new videos
            if ($request->has('new_videos') && is_array($request->new_videos)) {
                foreach ($request->new_videos as $videoData) {
                    if (!empty($videoData['url'])) {
                        $product->videos()->create($videoData);
                    }
                }
            }

            // Handle variants
            // Remove deleted variants
            if ($request->has('remove_variants') && is_array($request->remove_variants)) {
                foreach ($request->remove_variants as $variantId) {
                    $variant = ProductVariant::where('product_id', $product->id)->find($variantId);
                    if ($variant && $variant->product_id == $product->id) {
                        if ($variant->image) {
                            $this->deleteImageIfExists('variants/' . $variant->image);
                        }
                        $variant->delete();
                    }
                }
            }

            // Update existing variants
            if ($request->has('existing_variants') && is_array($request->existing_variants)) {
                foreach ($validated['existing_variants'] as $variantId => $variantData) {
                    $variant = ProductVariant::where('product_id', $product->id)->find($variantId);
                    if ($variant && $variant->product_id == $product->id) {
                        $variantData['image'] = $variantData['image'] ?? $variant->image;
                        // Handle variant image removal
                        if (isset($variantData['remove_image']) && $variantData['remove_image'] == '1') {
                            if ($variant->image) {
                                $this->deleteImageIfExists('variants/' . $variant->image);
                                $variantData['image'] = null;
                            }
                        }

                        // Handle new variant image
                        if (isset($variantData['image']) && $variantData['image'] instanceof \Illuminate\Http\UploadedFile) {
                            if ($variant->image) {
                                $this->deleteImageIfExists('variants/' . $variant->image);
                            }
                            $compressed = $this->compressProductImage($variantData['image'], 'variants', 300, 85);
                            if ($compressed['success']) {
                                $variantData['image'] = $compressed['filename'];
                            }
                        } else {
                            $variantData['image'] = $variant->image;
                        }

                        $variant->update([
                            'color_id' => $variantData['color_id'] ?? $variant->color_id,
                            'size_id' => $variantData['size_id'] ?? $variant->size_id,
                            'sku' => $variantData['sku'] ?? $variant->sku,
                            'price' => $variantData['price'] ?? $variant->price,
                            'compare_price' => $variantData['compare_price'] ?? $variant->compare_price,
                            'wholesale_price' => $variantData['wholesale_price'] ?? $variant->wholesale_price,
                            'stock_quantity' => $variantData['stock_quantity'] ?? $variant->stock_quantity,
                            'stock_status' => ($variantData['stock_quantity'] ?? $variant->stock_quantity) > 0 ? 'instock' : 'outofstock',
                            'image' => $variantData['image'],
                            'image_alt' => $variantData['image_alt'] ?? $variant->image_alt,
                        ]);
                    }
                }
            }

            // Add new variants
            if ($request->has('new_variants') && is_array($request->new_variants)) {
                foreach ($validated['new_variants'] as $variantData) {
                    // Only server-generated image paths may be persisted.
                    if (isset($variantData['image']) && !($variantData['image'] instanceof \Illuminate\Http\UploadedFile)) {
                        unset($variantData['image']);
                    }
                    // Handle variant image if present
                    if (isset($variantData['image']) && $variantData['image'] instanceof \Illuminate\Http\UploadedFile) {
                        $compressed = $this->compressProductImage($variantData['image'], 'variants', 300, 85);
                        if ($compressed['success']) {
                            $variantData['image'] = $compressed['filename'];
                        }
                    }
                    $variantData['product_id'] = $product->id;
                    $variantData['sku'] = filled($variantData['sku'] ?? null) ? $variantData['sku'] : ('VAR-' . Str::uuid());
                    $variantData['stock_quantity'] = $variantData['stock_quantity'] ?? 0;
                    $variantData['stock_status'] = $variantData['stock_quantity'] > 0 ? 'instock' : 'outofstock';
                    ProductVariant::create($variantData);
                }
            }

            // ========== FILTER ATTRIBUTES FROM PAYLOAD ==========
            // Get all selected category IDs (primary + additional)
            $allSelectedCategoryIds = [];

            // Add primary category
            if ($request->has('primary_category_id') && $request->primary_category_id) {
                $allSelectedCategoryIds[] = $request->primary_category_id;
            }

            // Add additional categories
            if ($request->has('additional_categories') && is_array($request->additional_categories)) {
                $allSelectedCategoryIds = array_merge($allSelectedCategoryIds, $request->additional_categories);
            }
            $allSelectedCategoryIds = array_unique($allSelectedCategoryIds);

            // 2. Get valid attribute-category pairs from attribute_category table
            $validAttributeCategoryPairs = \DB::table('attribute_category')
                ->whereIn('category_id', $allSelectedCategoryIds)
                ->get(['attribute_id', 'category_id'])
                ->toArray();

            // Create an array of valid attribute IDs for quick lookup
            $validAttributeIds = array_unique(array_column($validAttributeCategoryPairs, 'attribute_id'));

            // 3. Delete all existing attribute values for this product first
            $product->attributeValues()->delete();

            // 4. Process payload attributes - only insert if they exist in attribute_category table
            if ($request->has('attributes')) {
                $attributes = $request->input('attributes');

                if (is_array($attributes) && !empty($attributes)) {
                    foreach ($attributes as $attrId => $value) {
                        // Skip empty values
                        if ($value === null || $value === '') {
                            continue;
                        }

                        // Check if this attribute_id is valid for any of the selected categories
                        if (!in_array($attrId, $validAttributeIds)) {
                            continue; // Skip - this attribute doesn't belong to selected categories
                        }

                        $attributeValueId = null;
                        $savedValue = $value;

                        // Check if this attribute has predefined values in attribute_values table
                        $attribute = Attribute::find($attrId);
                        if (!is_array($value) && $attribute && $attribute->values()->exists()) {
                            // Find the attribute_value_id that matches the selected value
                            $attributeValue = $attribute->values()
                                ->where('status', true)
                                ->where(function ($query) use ($value) {
                                    $query->where('value', $value)->orWhere('label', $value);
                                })
                                ->first();

                            if ($attributeValue) {
                                $attributeValueId = $attributeValue->id;
                                $savedValue = $attributeValue->value;
                            }
                        }

                        // Handle array values (for multiselect)
                        if (is_array($value)) {
                            $savedValue = json_encode($value);
                        }

                        ProductAttributeValue::create([
                            'product_id' => $product->id,
                            'attribute_id' => $attrId,
                            'attribute_value_id' => $attributeValueId,
                            'value' => $savedValue,
                        ]);
                    }
                }
            }

            // Handle tier prices
            // Remove deleted tiers
            if ($request->has('remove_tiers') && is_array($request->remove_tiers)) {
                ProductTierPrice::whereIn('id', $request->remove_tiers)->where('product_id', $product->id)->delete();
            }

            // Update existing tiers
            if ($request->has('existing_tiers') && is_array($request->existing_tiers)) {
                foreach ($validated['existing_tiers'] as $tierId => $tierData) {
                    $tier = ProductTierPrice::where('product_id', $product->id)->find($tierId);
                    if ($tier && $tier->product_id == $product->id) {
                        $tier->update([
                            'min_quantity' => $tierData['min_quantity'] ?? $tier->min_quantity,
                            'max_quantity' => $tierData['max_quantity'] ?? null,
                            'price' => $tierData['price'] ?? $tier->price,
                        ]);
                    }
                }
            }

            // Add new tiers
            if ($request->has('new_tiers') && is_array($request->new_tiers)) {
                foreach ($validated['new_tiers'] as $tierData) {
                    if (!empty($tierData['min_quantity']) && isset($tierData['price'])) {
                        $tierData['product_id'] = $product->id;
                        unset($tierData['variant_id']);
                        ProductTierPrice::create($tierData);
                    }
                }
            }

            $this->normalizeMainImage($product);
            if ($product->approval_status === 'pending') {
                app(\App\Services\BusinessAlerts::class)->productReview($product);
            }
            DB::commit();
            $this->newImagePaths = [];

            $this->logActivity(
                'update',
                'product',
                $product->id,
                $product->name,
                $oldData,
                $product->toArray(),
                "Updated product: {$product->name}"
            );

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $product->approval_status === 'pending' ? 'Product submitted for admin review.' : 'Product updated and approved automatically.',
                    'product' => $product
                ]);
            }

            return redirect()->route('vendor.products.index')->with('success', $product->approval_status === 'pending' ? 'Product submitted for admin review.' : 'Product updated and approved automatically.');
        } catch (\Throwable $e) {
            DB::rollBack();
            foreach ($this->newImagePaths as $path) {
                $this->removeStoredImage($path);
            }
            $this->newImagePaths = [];
            report($e);
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                throw $e;
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update product.'
                ], 500);
            }

            return back()->with('error', 'Failed to update product.')->withInput();
        }
    }

    /**
     * Remove the specified product.
     */
    public function destroy($id)
    {
        $vendor = auth('vendor')->user();

        $product = Product::where('shop_id', $vendor->shop_id)
            ->findOrFail($id);

        $this->authorizeShopProduct($product);

        // Product uses SoftDeletes: retain media for restoration.

        $productName = $product->name;
        DB::transaction(function () use ($product) {
            $locked = Product::whereKey($product->id)->where('shop_id', auth('vendor')->user()->shop_id)->lockForUpdate()->firstOrFail();
            \App\Services\CheckoutReservations::assertProductEditable((int)$locked->id);
            $locked->delete();
        }, 3);

        $this->logActivity(
            'delete',
            'product',
            $product->id,
            $productName,
            null,
            null,
            "Deleted product: {$productName}"
        );

        return response()->json(['success' => true, 'message' => 'Product deleted successfully.']);
    }

    /**
     * Toggle product status.
     */
    public function toggleStatus($id)
    {
        $vendor = auth('vendor')->user();

        $product = Product::where('shop_id', $vendor->shop_id)
            ->findOrFail($id);

        $this->authorizeShopProduct($product);
        $oldStatus = DB::transaction(function () use ($product) {
            $locked = Product::whereKey($product->id)->where('shop_id', auth('vendor')->user()->shop_id)->lockForUpdate()->firstOrFail();
            \App\Services\CheckoutReservations::assertProductEditable((int)$locked->id);
            $old = $locked->status;
            $locked->update(['status' => !$old]);
            $product->status = $locked->status;
            return $old;
        }, 3);

        $this->logActivity(
            'toggle_status',
            'product',
            $product->id,
            $product->name,
            ['status' => $oldStatus],
            ['status' => $product->status],
            "Toggled product status for '{$product->name}'"
        );

        return response()->json([
            'success' => true,
            'message' => 'Product status updated.',
            'status' => $product->status
        ]);
    }

    public function bulkAction(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'product_ids' => 'required|array|min:1|max:100',
            'product_ids.*' => 'required|integer|distinct|min:1',
        ]);
        $vendor = $request->user('vendor');
        abort_unless($vendor && $vendor->shop_id && $vendor->shop?->isVerified()
            && $vendor->can('view_products') && $vendor->can($data['action'] === 'delete' ? 'delete_products' : 'edit_products'), 403);
        $count = DB::transaction(function () use ($vendor, $data) {
            $products = Product::where('shop_id', $vendor->shop_id)->whereIn('id', $data['product_ids'])->orderBy('id')->lockForUpdate()->get();
            abort_unless($products->count() === count($data['product_ids']), 422, 'One or more products are unavailable.');
            foreach ($products as $product) {
                $this->authorizeShopProduct($product);
                \App\Services\CheckoutReservations::assertProductEditable((int) $product->id);
                $old = ['status' => $product->status];
                $changes = $data['action'] === 'delete' ? null : ['status' => $data['action'] === 'activate'];
                if ($changes === null) $product->delete(); else $product->update($changes);
                $this->logActivity($data['action'], 'product', $product->id, $product->name, $old, $changes, 'Bulk product action: '.$data['action']);
            }
            return $products->count();
        }, 3);
        return response()->json(['success' => true, 'message' => "{$count} products processed successfully.", 'count' => $count]);
    }

    private function normalizeAdditionalCategories(Request $request): void
    {
        $value = $request->input('additional_categories');
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $request->merge(['additional_categories' => $decoded]);
            }
        }
    }

    private function validateVariantPlan(array $data, ?Product $product = null): void
    {
        $fail = static function (string $field, string $message): void {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => $message]);
        };
        $variants = $product ? $product->variants()->get()->keyBy('id') : collect();
        $removed = array_map('intval', $data['remove_variants'] ?? []);
        foreach ($removed as $id) {
            if (!$variants->has($id)) $fail('remove_variants', 'Invalid variant ID.');
        }
        $rows = [];
        foreach ($data['existing_variants'] ?? [] as $id => $row) {
            if (!$variants->has($id) || in_array((int) $id, $removed, true)) $fail('existing_variants', 'Invalid or removed variant ID.');
        }
        foreach ($variants as $id => $variant) {
            if (in_array((int) $id, $removed, true)) continue;
            $row = array_filter($data['existing_variants'][$id] ?? [], static fn($v) => $v !== null);
            $rows[] = [array_replace($variant->toArray(), $row), $id];
        }
        foreach ($data['variants'] ?? $data['new_variants'] ?? [] as $row) $rows[] = [$row, null];
        $pairs = $skus = [];
        foreach ($rows as [$row, $id]) {
            $color = (int) ($row['color_id'] ?? 0);
            $size = (int) ($row['size_id'] ?? 0);
            if (!$color && !$size) $fail('variants', 'Select a color or size for every variant.');
            $pair = "$color:$size";
            if (isset($pairs[$pair])) $fail('variants', 'Duplicate color and size combination.');
            $pairs[$pair] = true;
            if (!empty($row['sku'])) {
                $sku = strtolower($row['sku']);
                if (isset($skus[$sku])) $fail('variants', 'Duplicate variant SKU.');
                $skus[$sku] = true;
                $query = ProductVariant::where('sku', $row['sku']);
                if ($id !== null) $query->where('id', '!=', $id);
                if ($query->exists()) $fail('variants', 'Variant SKU already exists.');
            }
        }
        $tiers = $product ? $product->tierPrices()->whereNull('variant_id')->get()->keyBy('id') : collect();
        $removed = array_map('intval', $data['remove_tiers'] ?? []);
        foreach ($removed as $id) if (!$tiers->has($id)) $fail('remove_tiers', 'Invalid product tier ID.');
        foreach ($data['existing_tiers'] ?? [] as $id => $row) {
            if (!$tiers->has($id) || in_array((int) $id, $removed, true)) $fail('existing_tiers', 'Invalid or removed tier ID.');
        }
        $ranges = [];
        foreach ($tiers as $id => $tier) {
            if (!in_array((int) $id, $removed, true)) $ranges[] = array_replace($tier->toArray(), $data['existing_tiers'][$id] ?? []);
        }
        foreach ($data['tier_prices'] ?? $data['new_tiers'] ?? [] as $row) $ranges[] = $row;
        usort($ranges, static fn($a, $b) => $a['min_quantity'] <=> $b['min_quantity']);
        $previous = 0;
        foreach ($ranges as $row) {
            $min = (int) $row['min_quantity'];
            $max = isset($row['max_quantity']) ? (int) $row['max_quantity'] : PHP_INT_MAX;
            if ($min < 1 || $max < $min || $min <= $previous) $fail('tier_prices', 'Tier quantity ranges must be valid and must not overlap.');
            $previous = $max;
        }
    }

    private function validateCatalogAttributes(array $data): void
    {
        $categories = array_filter(array_merge(
            [$data['primary_category_id'] ?? null],
            $data['additional_categories'] ?? []
        ));
        foreach ($data['attributes'] ?? [] as $id => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $attribute = ctype_digit((string) $id)
                ? Attribute::active()->whereHas('categories', function ($query) use ($categories) {
                    $query->whereIn('categories.id', $categories);
                })->find($id) : null;
            $values = is_array($value) ? $value : [$value];
            $valid = $attribute !== null;
            foreach ($values as $entry) {
                if (!is_scalar($entry)) {
                    $valid = false;
                    break;
                }
                if ($attribute && $attribute->values()->exists() && !$attribute->values()
                    ->where('status', true)->where(function ($query) use ($entry) {
                        $query->where('value', $entry)->orWhere('label', $entry);
                    })->exists()) {
                    $valid = false;
                    break;
                }
            }
            if (!$valid) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'attributes.' . $id => 'Select a valid attribute and value for the selected categories.',
                ]);
            }
        }
    }

    private function authorizeShopProduct(Product $product): void
    {
        $vendor = auth('vendor')->user();

        abort_unless(
            $vendor
                && $vendor->shop_id
                && $vendor->shop?->isVerified()
                && (int) $product->shop_id === (int) $vendor->shop_id,
            403
        );
    }


    /**
     * Generate SKU for product
     */
    private function generateSku($name)
    {
        $vendorId = auth('vendor')->id();
        $prefix = 'V' . $vendorId . '-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $name), 0, 3));
        $random = strtoupper(Str::random(6));
        $sku = $prefix . '-' . $random;

        while (Product::where('sku', $sku)->exists()) {
            $random = strtoupper(Str::random(6));
            $sku = $prefix . '-' . $random;
        }

        return $sku;
    }

    /**
     * Handle product images
     */
    private function handleImages($images, $product, $altTexts = [], $isMainFlags = [])
    {
        $imageFiles = array_values($images);

        foreach ($imageFiles as $index => $imageFile) {
            $compressed = $this->compressProductImage($imageFile, 'products', 800, 85);
            if ($compressed['success']) {
                $isMain = isset($isMainFlags[$index]) && $isMainFlags[$index] == '1';
                $altText = $altTexts[$index] ?? $product->name;

                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $compressed['filename'],
                    'alt_text' => $altText,
                    'is_main' => $isMain,
                    'sort_order' => $index
                ]);
            }
        }
    }

    /**
     * Handle product variants
     */
    private function handleVariants($variants, $product)
    {
        foreach ($variants as $variantData) {
            if (!empty($variantData['color_id']) || !empty($variantData['size_id'])) {
                $product->variants()->create([
                    'color_id' => $variantData['color_id'] ?? null,
                    'size_id' => $variantData['size_id'] ?? null,
                    'sku' => $variantData['sku'] ?? null,
                    'price' => $variantData['price'] ?? $product->price,
                    'compare_price' => $variantData['compare_price'] ?? null,
                    'wholesale_price' => $variantData['wholesale_price'] ?? null,
                    'stock_quantity' => $variantData['stock_quantity'] ?? 0,
                    'image_alt' => $variantData['image_alt'] ?? null,
                ]);
            }
        }
    }

    /**
     * Handle product attributes
     */
    private function handleAttributes($attributes, $product)
    {
        foreach ($attributes as $attributeId => $value) {
            if (!empty($value)) {
                $product->attributeValues()->create([
                    'attribute_id' => $attributeId,
                    'value' => is_array($value) ? json_encode($value) : $value
                ]);
            }
        }
    }

    /**
     * Handle tier prices
     */
    private function handleTierPrices($tierPrices, $product)
    {
        foreach ($tierPrices as $tierData) {
            if (!empty($tierData['min_quantity']) && isset($tierData['price'])) {
                $product->tierPrices()->create([
                    'min_quantity' => $tierData['min_quantity'],
                    'max_quantity' => $tierData['max_quantity'] ?? null,
                    'price' => $tierData['price']
                ]);
            }
        }
    }

    /**
     * Delete image if exists
     */
    private function compressProductImage($file, $folder, $width, $quality): array
    {
        $result = $this->imageCompressor->compress($file, $folder, $width, $quality);
        if (empty($result['success'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'images' => 'An image could not be processed. Please try another image.',
            ]);
        }
        $this->newImagePaths[] = $result['path'];
        return $result;
    }

    private function normalizeMainImage(Product $product): void
    {
        $main = $product->images()->where('is_main', true)->first()
            ?? $product->images()->first();
        if ($main) {
            $product->images()->where('id', '!=', $main->id)->update(['is_main' => false]);
            $main->update(['is_main' => true]);
        }
    }

    private function deleteImageIfExists($path): void
    {
        DB::afterCommit(fn() => $this->removeStoredImage($path));
    }

    private function removeStoredImage($path): void
    {
        if (
            !is_string($path) || !preg_match('~^(products/(og/)?|variants/)[A-Za-z0-9_.-]+$~D', $path)
            || in_array(basename($path), ['.', '..'], true)
        ) {
            return;
        }
        try {
            if (Storage::disk('public')->exists($path) && !Storage::disk('public')->delete($path)) {
                report(new \RuntimeException('Product image cleanup failed: ' . $path));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Product analytics dashboard for vendor
     */
    public function exportLowStock()
    {
        $vendor = auth('vendor')->user();
        abort_unless($vendor && $vendor->shop?->isVerified() && $vendor->can('view_products') && $vendor->can('export_products'), 403);
        $shopId = $vendor->shop_id;
        return response()->streamDownload(function () use ($shopId) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Name', 'SKU', 'Current Stock', 'Low Stock Threshold', 'Status'], ',', '"', '');
            $safe = static fn ($value) => preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', (string)$value) ? "'".(string)$value : (string)$value;
            foreach (Product::where('shop_id', $shopId)->where('track_stock', true)->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->lazyById(200) as $product) {
                fputcsv($file, [$product->id, $safe($product->name), $safe($product->sku ?? 'N/A'), $product->stock_quantity, $product->low_stock_threshold, $product->status ? 'Active' : 'Inactive'], ',', '"', '');
            }
            fclose($file);
        }, 'low-stock-products-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function analytics(Request $request)
    {
        $vendor = auth('vendor')->user();

        abort_unless(
            $vendor && $vendor->shop?->isVerified(),
            403
        );

        $shopId = $vendor->shop_id;

        // Date range
        $startDate = $request->get('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        // Get products with analytics
        $products = Product::where('shop_id', $shopId)
            ->with(['images' => function ($q) {
                $q->where('is_main', true);
            }])
            ->get();

        // Calculate totals from daily analytics
        $totalViews = 0;
        $totalOrders = 0;
        $totalRevenue = 0;

        foreach ($products as $product) {
            $product->total_views = $product->dailyAnalytics()->whereBetween('date', [$startDate, $endDate])->sum('views');
            $product->total_orders = $product->dailyAnalytics()->whereBetween('date', [$startDate, $endDate])->sum('orders');
            $product->total_revenue = $product->dailyAnalytics()->whereBetween('date', [$startDate, $endDate])->sum('revenue');

            $totalViews += $product->total_views;
            $totalOrders += $product->total_orders;
            $totalRevenue += $product->total_revenue;
        }

        // Top products by revenue
        $topRevenueProducts = $products->sortByDesc('total_revenue')->take(10);

        // Top products by views
        $topViewsProducts = $products->sortByDesc('total_views')->take(10);

        // Top products by orders
        $topOrdersProducts = $products->sortByDesc('total_orders')->take(10);

        // Low stock products
        $lowStockProducts = Product::where('shop_id', $shopId)
            ->where('track_stock', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->where('stock_quantity', '>', 0)
            ->get();

        // Statistics
        $totalProducts = $products->count();
        $activeProducts = Product::where('shop_id', $shopId)->where('status', true)->count();
        $pendingApproval = Product::where('shop_id', $shopId)->where('approval_status', 'pending')->count();
        $lowStockCount = $lowStockProducts->count();
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // Averages
        $avgViewsPerProduct = $totalProducts > 0 ? round($totalViews / $totalProducts, 0) : 0;
        $avgRevenuePerProduct = $totalProducts > 0 ? $totalRevenue / $totalProducts : 0;
        $avgOrdersPerProduct = $totalProducts > 0 ? round($totalOrders / $totalProducts, 0) : 0;
        $conversionRate = $totalViews > 0 ? ($totalOrders / $totalViews) * 100 : 0;

        // Chart data (last 30 days)
        $dailyData = ProductDailyAnalytic::whereIn('product_id', $products->pluck('id'))
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date', 'asc')
            ->get()
            ->groupBy('date');

        $chartLabels = [];
        $chartViewsData = [];
        $chartOrdersData = [];
        $chartRevenueData = [];

        $period = now()->parse($startDate)->diffInDays(now()->parse($endDate));
        for ($i = 0; $i <= $period; $i++) {
            $date = now()->parse($startDate)->addDays($i)->format('Y-m-d');
            $chartLabels[] = now()->parse($startDate)->addDays($i)->format('M d');

            $dayData = $dailyData->get($date, collect());
            $chartViewsData[] = $dayData->sum('views');
            $chartOrdersData[] = $dayData->sum('orders');
            $chartRevenueData[] = $dayData->sum('revenue');
        }

        $coPurchasePairs = app(\App\Services\ProductCoPurchase::class)->report($shopId, $startDate, $endDate);

        return view('marketplace.pages.products.analytics', compact(
            'coPurchasePairs',
            'topRevenueProducts',
            'topViewsProducts',
            'topOrdersProducts',
            'lowStockProducts',
            'totalProducts',
            'activeProducts',
            'totalViews',
            'totalOrders',
            'totalRevenue',
            'pendingApproval',
            'lowStockCount',
            'avgOrderValue',
            'avgViewsPerProduct',
            'avgRevenuePerProduct',
            'avgOrdersPerProduct',
            'conversionRate',
            'chartLabels',
            'chartViewsData',
            'chartOrdersData',
            'chartRevenueData',
            'startDate',
            'endDate'
        ));
    }
}
