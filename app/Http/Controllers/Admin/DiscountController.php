<?php
// app/Http/Controllers/Admin/DiscountController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Category;
use App\Models\Color;
use App\Models\Size;
use App\Models\Attribute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class DiscountController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            'auth:admin',
            new Middleware('permission:view_discounts,admin', only: ['index', 'show', 'analytics', 'getProductDiscounts', 'getAttributeValues']),
            new Middleware('permission:create_discounts,admin', only: ['create', 'store']),
            new Middleware('permission:edit_discounts,admin', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('permission:delete_discounts,admin', only: ['destroy']),
        ];
    }

    public function show(Discount $discount)
    {
        return response()->json($discount);
    }

    public function analytics()
    {
        return response()->json(['total' => Discount::count(), 'enabled' => Discount::where('status', true)->count(), 'used_count' => Discount::sum('used_count')]);
    }

    public function getProductDiscounts(Product $product)
    {
        return response()->json(\App\Services\DiscountService::getApplicableDiscounts($product));
    }

    public function toggleStatus(Discount $discount)
    {
        return DB::transaction(function () use ($discount) {
            $discount = Discount::lockForUpdate()->findOrFail($discount->id);
            $discount->update(['status' => !$discount->status]);
            return response()->json(['success' => true, 'status' => $discount->status, 'message' => 'Status updated.']);
        });
    }

    public function bulkAction(Request $request)
    {
        $data = $request->validate(['action' => 'required|in:activate,deactivate,delete', 'ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|integer|distinct|exists:discounts,id']);
        abort_unless(auth('admin')->user()->can($data['action'] === 'delete' ? 'delete_discounts' : 'edit_discounts'), 403);
        DB::transaction(function () use ($data) {
            $rows = Discount::whereIn('id', $data['ids'])->lockForUpdate()->get();
            abort_unless($rows->count() === count($data['ids']), 409);
            foreach ($rows as $row) {
                if ($data['action'] === 'delete') $row->delete();
                else $row->update(['status' => $data['action'] === 'activate']);
            }
        });
        return response()->json(['success' => true, 'message' => 'Bulk action completed.']);
    }

    public function index(Request $request)
    {
        $types = ['percentage' => 'Percentage', 'fixed_amount' => 'Fixed amount', 'buy_x_get_y' => 'Buy X Get Y', 'free_shipping' => 'Free shipping'];
        $targets = ['all_products' => 'All products', 'products' => 'Products', 'categories' => 'Categories', 'subcategories' => 'Subcategories', 'brands' => 'Brands', 'colors' => 'Colors', 'sizes' => 'Sizes', 'custom_attributes' => 'Custom attributes', 'user_groups' => 'User groups', 'min_purchase' => 'Minimum purchase', 'first_purchase' => 'First purchase', 'holiday_special' => 'Holiday special', 'clearance' => 'Clearance'];
        $statuses = ['active' => 'Active', 'inactive' => 'Inactive', 'scheduled' => 'Scheduled', 'expired' => 'Expired'];
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'type' => ['nullable', Rule::in(array_keys($types))],
            'target' => ['nullable', Rule::in(array_keys($targets))],
            'status' => ['nullable', Rule::in(array_keys($statuses))],
        ]);
        $query = Discount::query();
        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%');
                if (ctype_digit($search)) $q->orWhere('id', $search);
            });
        }
        if (!empty($filters['type'])) $query->where('discount_type', $filters['type']);
        if (!empty($filters['target'])) $query->where('target_type', $filters['target']);
        $statusAt = now();
        switch ($filters['status'] ?? '') {
            case 'inactive': $query->where('status', false); break;
            case 'expired': $query->where('status', true)->where('end_date', '<', $statusAt); break;
            case 'scheduled': $query->where('status', true)->where('start_date', '>', $statusAt)->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $statusAt)); break;
            case 'active': $query->where('status', true)->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $statusAt))->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $statusAt)); break;
        }
        $discounts = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->appends($filters);
        return view('admin.pages.discounts.index', compact('discounts', 'types', 'targets', 'statuses', 'filters', 'statusAt'));
    }

    public function create()
    {
        $products = Product::where('status', true)->orderBy('name')->get();
        $categories = Category::where('status', true)->orderBy('name')->get();
        $subcategories = Category::whereNotNull('parent_id')->where('status', true)->orderBy('name')->get();
        $colors = Color::where('status', true)->orderBy('name')->get();
        $sizes = Size::where('status', true)->orderBy('name')->get();
        $customAttributes = Attribute::with('values')->where('status', true)->orderBy('name')->get();

        return view('admin.pages.discounts.create', compact('products', 'categories', 'subcategories', 'colors', 'sizes', 'customAttributes'));
    }

    public function store(Request $request)
    {
        // Clean duplicate values before validation
        $cleanedData = $this->cleanDuplicateValues($request);

        $validated = validator($cleanedData, [
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:discounts,code|max:50',
            'description' => 'nullable|string',
            'discount_type' => 'required|in:percentage,fixed_amount,buy_x_get_y,free_shipping',
            'discount_value' => 'required_if:discount_type,percentage,fixed_amount|nullable|numeric|gt:0|max:99999999.99',
            'buy_quantity' => 'required_if:discount_type,buy_x_get_y|nullable|integer|min:1',
            'get_quantity' => 'required_if:discount_type,buy_x_get_y|nullable|integer|min:1',
            'free_shipping_only' => 'boolean',
            'target_type' => 'required|in:all_products,products,categories,subcategories,brands,colors,sizes,custom_attributes,user_groups,min_purchase,first_purchase,holiday_special,clearance',
            'target_ids' => 'nullable|array',
            'target_ids.*' => 'integer|distinct',
            'attribute_id' => 'required_if:target_type,custom_attributes|nullable|exists:attributes,id',
            'attribute_value_ids' => 'required_if:target_type,custom_attributes|nullable|array',
            'attribute_value_ids.*' => 'exists:attribute_values,id',
            'min_purchase_amount' => 'nullable|numeric|min:0',
            'max_usage_per_user' => 'nullable|integer|min:1',
            'total_usage_limit' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'boolean',
            'is_featured' => 'boolean',
            'stackable' => 'boolean',
            'user_groups' => 'nullable|array',
            'user_groups.*' => 'string',
        ])->validate();
        $this->validateTargets($validated);

        DB::beginTransaction();

        try {
            // Prepare target_ids based on target_type
            $targetIds = null;

            if ($request->target_type === 'custom_attributes') {
                $targetIds = [
                    'attribute_id' => $request->attribute_id,
                    'attribute_value_ids' => array_values(array_unique(array_filter($request->attribute_value_ids ?? [])))
                ];
            } else {
                $targetIds = !empty($request->target_ids) ? array_values(array_unique(array_filter($request->target_ids))) : null;
            }

            $discount = Discount::create([
                'name' => $validated['name'],
                'code' => Str::upper($validated['code']),
                'description' => $validated['description'] ?? null,
                'discount_type' => $validated['discount_type'],
                'discount_value' => $validated['discount_value'] ?? null,
                'buy_quantity' => $validated['buy_quantity'] ?? null,
                'get_quantity' => $validated['get_quantity'] ?? null,
                'free_shipping_only' => $request->boolean('free_shipping_only'),
                'target_type' => $validated['target_type'],
                'target_ids' => $targetIds,
                'min_purchase_amount' => $validated['min_purchase_amount'] ?? null,
                'max_usage_per_user' => $validated['max_usage_per_user'] ?? null,
                'total_usage_limit' => $validated['total_usage_limit'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'status' => $request->boolean('status'),
                'is_featured' => $request->boolean('is_featured'),
                'stackable' => false,
                'user_groups' => !empty($request->user_groups) ? array_values(array_unique(array_filter($request->user_groups))) : null,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Discount created successfully.',
                'discount' => $discount
            ]);
        } catch (\Exception $e) {
            report($e);
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create discount.'
            ], 500);
        }
    }

    public function edit(Discount $discount)
    {
        $products = Product::where('status', true)->orderBy('name')->get();
        $categories = Category::where('status', true)->orderBy('name')->get();
        $subcategories = Category::whereNotNull('parent_id')->where('status', true)->orderBy('name')->get();
        $colors = Color::where('status', true)->orderBy('name')->get();
        $sizes = Size::where('status', true)->orderBy('name')->get();
        $customAttributes = Attribute::with('values')->where('status', true)->orderBy('name')->get();

        // Get selected attribute value IDs for custom attributes
        $selectedAttributeValueIds = [];
        $selectedAttributeId = null;
        if ($discount->target_type === 'custom_attributes' && is_array($discount->target_ids)) {
            $selectedAttributeId = $discount->target_ids['attribute_id'] ?? null;
            $selectedAttributeValueIds = $discount->target_ids['attribute_value_ids'] ?? [];
        }

        return view('admin.pages.discounts.edit', compact('discount', 'products', 'categories', 'subcategories', 'colors', 'sizes', 'customAttributes', 'selectedAttributeValueIds', 'selectedAttributeId'));
    }

    public function update(Request $request, Discount $discount)
    {
        // Clean duplicate values before validation
        $cleanedData = $this->cleanDuplicateValues($request);

        $validated = validator($cleanedData, [
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:discounts,code,' . $discount->id . '|max:50',
            'description' => 'nullable|string',
            'discount_type' => 'required|in:percentage,fixed_amount,buy_x_get_y,free_shipping',
            'discount_value' => 'required_if:discount_type,percentage,fixed_amount|nullable|numeric|gt:0|max:99999999.99',
            'buy_quantity' => 'required_if:discount_type,buy_x_get_y|nullable|integer|min:1',
            'get_quantity' => 'required_if:discount_type,buy_x_get_y|nullable|integer|min:1',
            'free_shipping_only' => 'boolean',
            'target_type' => 'required|in:all_products,products,categories,subcategories,brands,colors,sizes,custom_attributes,user_groups,min_purchase,first_purchase,holiday_special,clearance',
            'target_ids' => 'nullable|array',
            'target_ids.*' => 'integer|distinct',
            'attribute_id' => 'required_if:target_type,custom_attributes|nullable|exists:attributes,id',
            'attribute_value_ids' => 'required_if:target_type,custom_attributes|nullable|array',
            'attribute_value_ids.*' => 'exists:attribute_values,id',
            'min_purchase_amount' => 'nullable|numeric|min:0',
            'max_usage_per_user' => 'nullable|integer|min:1',
            'total_usage_limit' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'boolean',
            'is_featured' => 'boolean',
            'stackable' => 'boolean',
            'user_groups' => 'nullable|array',
            'user_groups.*' => 'string',
        ])->validate();
        $this->validateTargets($validated);

        DB::beginTransaction();

        try {
            // Prepare target_ids based on target_type
            $targetIds = null;

            if ($request->target_type === 'custom_attributes') {
                $targetIds = [
                    'attribute_id' => $request->attribute_id,
                    'attribute_value_ids' => array_values(array_unique(array_filter($request->attribute_value_ids ?? [])))
                ];
            } else {
                $targetIds = !empty($request->target_ids) ? array_values(array_unique(array_filter($request->target_ids))) : null;
            }

            $discount->update([
                'name' => $validated['name'],
                'code' => Str::upper($validated['code']),
                'description' => $validated['description'] ?? null,
                'discount_type' => $validated['discount_type'],
                'discount_value' => $validated['discount_value'] ?? null,
                'buy_quantity' => $validated['buy_quantity'] ?? null,
                'get_quantity' => $validated['get_quantity'] ?? null,
                'free_shipping_only' => $request->boolean('free_shipping_only'),
                'target_type' => $validated['target_type'],
                'target_ids' => $targetIds,
                'min_purchase_amount' => $validated['min_purchase_amount'] ?? null,
                'max_usage_per_user' => $validated['max_usage_per_user'] ?? null,
                'total_usage_limit' => $validated['total_usage_limit'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'status' => $request->boolean('status'),
                'is_featured' => $request->boolean('is_featured'),
                'stackable' => false,
                'user_groups' => !empty($request->user_groups) ? array_values(array_unique(array_filter($request->user_groups))) : null,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Discount updated successfully.',
                'discount' => $discount
            ]);
        } catch (\Exception $e) {
            report($e);
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update discount.'
            ], 500);
        }
    }

    public function destroy(Discount $discount)
    {
        try {
            $discount->delete();

            return response()->json([
                'success' => true,
                'message' => 'Discount deleted successfully.'
            ]);
        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete discount.'
            ], 500);
        }
    }

    public function getAttributeValues($attributeId)
    {
        $attribute = Attribute::with('values')->findOrFail($attributeId);
        return response()->json($attribute->values);
    }

    private function validateTargets(array $data): void
    {
        $fail = fn($field, $message) => throw ValidationException::withMessages([$field => $message]);
        if ($data['discount_type'] === 'buy_x_get_y' && (!in_array($data['target_type'], ['products','categories','subcategories','brands','colors','sizes','custom_attributes'], true) || ($data['buy_quantity'] ?? 0) + ($data['get_quantity'] ?? 0) > 1000 || !empty($data['free_shipping_only']))) $fail('target_type', 'Buy X Get Y requires a supported catalog target and a combined quantity of at most 1000.');
        if ($data['discount_type'] === 'percentage' && $data['discount_value'] > 100) $fail('discount_value', 'Percentage cannot exceed 100.');
        if (!empty($data['stackable'])) $fail('stackable', 'Stacking is not supported yet.');
        if (!empty($data['max_usage_per_user'])) $fail('max_usage_per_user', 'Per-user redemption tracking is not implemented yet.');
        if (in_array($data['target_type'], ['first_purchase', 'clearance'], true)) $fail('target_type', 'This target is not supported yet.');
        if ($data['target_type'] === 'user_groups' && empty($data['user_groups'])) $fail('user_groups', 'Select a user group.');
        if ($data['target_type'] === 'min_purchase' && empty($data['min_purchase_amount'])) $fail('min_purchase_amount', 'Enter a positive minimum amount.');
        if ($data['target_type'] === 'custom_attributes') {
            $ids = $data['attribute_value_ids'] ?? [];
            $attribute = Attribute::where('status', true)->find($data['attribute_id']);
            if (!$attribute || !$ids || $attribute->values()->where('status', true)->whereIn('id', $ids)->count() !== count(array_unique($ids))) $fail('attribute_value_ids', 'Select active values belonging to the selected attribute.');
        }
        $models = ['products' => Product::class, 'categories' => Category::class, 'subcategories' => Category::class, 'brands' => \App\Models\Brand::class, 'colors' => Color::class, 'sizes' => Size::class];
        if (isset($models[$data['target_type']])) {
            $ids = $data['target_ids'] ?? [];
            $query = $models[$data['target_type']]::query()->where('status', true);
            if ($data['target_type'] === 'subcategories') $query->whereNotNull('parent_id');
            if (!$ids || $query->whereIn('id', $ids)->count() !== count($ids)) $fail('target_ids', 'Select valid active targets.');
        }
    }

    private function cleanDuplicateValues(Request $request)
    {
        $data = $request->all();
        if (isset($data['code']) && is_string($data['code'])) $data['code'] = Str::upper(trim($data['code']));

        if (isset($data['target_ids']) && is_array($data['target_ids'])) {
            $data['target_ids'] = array_values(array_filter($data['target_ids'], fn($v) => $v !== null && $v !== ''));
        }

        if (isset($data['attribute_value_ids']) && is_array($data['attribute_value_ids'])) {
            $data['attribute_value_ids'] = array_values(array_filter($data['attribute_value_ids'], fn($v) => $v !== null && $v !== ''));
        }

        if (isset($data['user_groups']) && is_array($data['user_groups'])) {
            $data['user_groups'] = array_values(array_filter($data['user_groups'], fn($v) => $v !== null && $v !== ''));
        }

        $request->replace($data);
        return $data;
    }
}
