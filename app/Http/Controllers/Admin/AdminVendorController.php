<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Validation\ValidationException;
use App\Models\Vendor\Shop;
use App\Models\Vendor;
use App\Models\Country;
use App\Models\State;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminVendorController extends Controller
{
    public function index(Request $request)
    {
        // Get all shops with their owner (vendor)
        $query = Shop::with(['owner', 'categories']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('shop_name', 'like', "%{$search}%")
                    ->orWhere('shop_email', 'like', "%{$search}%")
                    ->orWhere('shop_phone', 'like', "%{$search}%")
                    ->orWhereHas('owner', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by verification status
        if ($request->filled('verification')) {
            $query->where('account_status', $request->verification);
        }

        // Filter by ready_for_approve
        if ($request->filled('ready_for_approve')) {
            if ($request->ready_for_approve === 'yes') {
                $query->where('ready_for_approve', true);
            } elseif ($request->ready_for_approve === 'no') {
                $query->where('ready_for_approve', false);
            }
        }

        $shops = $query->latest()->paginate(20);

        // Statistics
        $stats = [
            'total' => Shop::count(),
            'suspended' => Shop::where('account_status', 'suspended')->count(),
            'pending' => Shop::where('account_status', 'pending')->count(),
            'verified' => Shop::where('account_status', 'verified')->count(),
            'rejected' => Shop::where('account_status', 'rejected')->count(),
        ];

        // Get unique vendor types for filter
        $vendorTypes = Shop::distinct()->pluck('vendor_type');

        if ($request->ajax()) {
            $table = view('admin.pages.vendors.partials.vendors-table', compact('shops'))->render();
            $pagination = $shops->links('pagination::bootstrap-5')->render();

            return response()->json([
                'table' => $table,
                'pagination' => $pagination
            ]);
        }

        return view('admin.pages.vendors.index', compact('shops', 'stats', 'vendorTypes'));
    }

    public function show($id)
    {
        // Get shop with all related data
        $shop = Shop::with([
            'owner',
            'taxInfo',
            'bankInfo',
            'documents',
            'categories'
        ])->findOrFail($id);

        // Get all staff members for this shop
        $staffMembers = Vendor::where('shop_id', $shop->id)
            ->where('id', '!=', $shop->owner->id ?? 0)
            ->whereNotIn('vendor_role', ['vendor', 'store_owner'])
            ->get();

        $countries = Country::all();
        $states = State::where('country_id', $shop->country_id ?? 0)->get();
        $allCategories = Category::where('status', true)->orderBy('name')->get();

        return view('admin.pages.vendors.show', compact('shop', 'countries', 'states', 'allCategories', 'staffMembers'));
    }

    public function staff(Request $request, $id)
    {
        $shop = Shop::findOrFail($id);

        $query = Vendor::where('shop_id', $shop->id);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($request->filled('role')) {
            $query->where('vendor_role', $request->role);
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $staffMembers = $query->paginate(20);

        // Statistics
        $stats = [
            'total' => Vendor::where('shop_id', $shop->id)->count(),
            'active' => Vendor::where('shop_id', $shop->id)->where('is_active', true)->count(),
            'inactive' => Vendor::where('shop_id', $shop->id)->where('is_active', false)->count(),
            'roles' => Vendor::where('shop_id', $shop->id)->distinct('vendor_role')->count('vendor_role'),
        ];

        if ($request->ajax()) {
            $table = view('admin.pages.vendors.partials.staff-table', compact('staffMembers', 'shop'))->render();
            $pagination = $staffMembers->links('pagination::bootstrap-5')->render();

            return response()->json([
                'table' => $table,
                'pagination' => $pagination
            ]);
        }

        return view('admin.pages.vendors.staff', compact('shop', 'staffMembers', 'stats'));
    }

    public function staffBulkAction(Request $request, $shopId)
    {
        $admin = auth('admin')->user();

        abort_unless(
            $admin && $admin->can('edit_vendors'),
            403
        );

        $shop = Shop::findOrFail($shopId);

        if (is_string($request->staff_ids)) {

            $request->merge([
                'staff_ids' => json_decode(
                    $request->staff_ids,
                    true
                ),
            ]);
        }

        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'staff_ids' => 'required|array|min:1|max:100',
            'staff_ids.*' => 'required|integer|distinct|min:1',
        ]);

        $action = $validated['action'];

        if ($action === 'delete') {
            abort_unless(
                $admin->can('delete_vendors'),
                403
            );
        }

        $avatars = [];

        $count = DB::transaction(function () use (
            $shop,
            $validated,
            $action,
            &$avatars
        ) {

            $staffMembers = Vendor::where('shop_id', $shop->id)
                ->where('is_owner', false)
                ->whereIn('id', $validated['staff_ids'])
                ->lockForUpdate()
                ->get();

            if (
                $staffMembers->count() !==
                count($validated['staff_ids'])
            ) {

                throw ValidationException::withMessages([
                    'staff_ids' =>
                    'One or more staff accounts cannot be managed.',
                ]);
            }

            foreach ($staffMembers as $staff) {

                if ($action === 'delete') {

                    if ($staff->avatar) {
                        $avatars[] = $staff->avatar;
                    }

                    $staff->delete();
                } else {

                    $staff->update([
                        'is_active' => $action === 'activate',
                    ]);
                }
            }

            return $staffMembers->count();
        });

        foreach ($avatars as $avatar) {
            Storage::disk('public')->delete($avatar);
        }

        return response()->json([
            'success' => true,
            'message' => "{$count} staff account(s) processed successfully.",
        ]);
    }

    public function activateStaff($id)
    {
        $staff = Vendor::where('is_owner', false)
            ->findOrFail($id);

        $staff->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Staff activated successfully!'
        ]);
    }

    public function deactivateStaff($id)
    {
        $staff = Vendor::where('is_owner', false)
            ->findOrFail($id);

        $staff->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Staff deactivated successfully!'
        ]);
    }

    public function deleteStaff($id)
    {
        $staff = Vendor::where('is_owner', false)
            ->findOrFail($id);

        if ($staff->avatar && Storage::disk('public')->exists($staff->avatar)) {
            Storage::disk('public')->delete($staff->avatar);
        }

        $staff->delete();

        return response()->json([
            'success' => true,
            'message' => 'Staff deleted successfully!'
        ]);
    }

    public function approve(Request $request, $id)
    {
        $admin = auth('admin')->user();

        abort_unless(
            $admin && $admin->can('approve_vendors'),
            403
        );

        $validated = $request->validate([
            'verification_notes' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($id, $admin, $validated) {

            $shop = Shop::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($shop->account_status !== 'pending') {

                throw ValidationException::withMessages([
                    'shop' => 'Only pending shops can be approved.',
                ]);
            }

            $completion = \App\Http\Controllers\Vendor\VendorApprovedController::calculateCompletion($shop);

            if (!$shop->ready_for_approve || !$completion['is_ready']) {
                throw ValidationException::withMessages([
                    'shop' => 'Complete all mandatory business profile fields before approval.',
                ]);
            }

            $owner = $shop->owner()
                ->lockForUpdate()
                ->first();

            if (!$owner || !$owner->is_active) {

                throw ValidationException::withMessages([
                    'owner' => 'An active shop owner is required.',
                ]);
            }

            $owner->update([
                'vendor_role' => 'store_owner',
                'is_owner' => true,
            ]);

            $owner->syncRoles(['store_owner']);

            $owner->syncPermissions([]);

            $shop->update([
                'account_status' => 'verified',
                'profile_completed' => $completion['percentage'],
                'verified_at' => now(),
                'verified_by' => $admin->id,
                'verification_notes' => $validated['verification_notes'],
                'ready_for_approve' => false,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Shop approved successfully!',
        ]);
    }

    public function reject(Request $request, $id)
    {
        $admin = auth('admin')->user();

        abort_unless(
            $admin && $admin->can('approve_vendors'),
            403
        );

        $validated = $request->validate([
            'verification_notes' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($id, $admin, $validated) {

            $shop = Shop::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($shop->account_status !== 'pending') {

                throw ValidationException::withMessages([
                    'shop' => 'Only pending applications can be rejected.',
                ]);
            }

            $owner = $shop->owner()
                ->lockForUpdate()
                ->firstOrFail();

            $owner->update([
                'vendor_role' => 'vendor',
                'is_owner' => true,
            ]);

            $owner->syncRoles(['vendor']);

            $owner->syncPermissions([]);

            $shop->update([
                'account_status' => 'rejected',
                'verified_at' => null,
                'verified_by' => $admin->id,
                'verification_notes' => $validated['verification_notes'],
                'ready_for_approve' => false,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Shop application rejected successfully.',
        ]);
    }

    public function changeType(Request $request, $id)
    {
        $admin = auth('admin')->user();

        abort_unless(
            $admin && $admin->hasRole('super_admin'),
            403
        );

        $validated = $request->validate([
            'vendor_type' => [
                'required',
                'in:own_store,third_party'
            ],
            'commission_rate' => [
                'required_if:vendor_type,third_party',
                'nullable',
                'integer',
                'min:0',
                'max:100'
            ],
        ]);

        try {
            DB::transaction(function () use ($validated, $id) {
                $shop = Shop::query()
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($validated['vendor_type'] === 'own_store') {

                    if (!$shop->isVerified() || !$shop->owner) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'vendor_type' => 'Only a verified shop with an owner can become the Own Store.'
                        ]);
                    }

                    $alreadyExists = Shop::ownStore()
                        ->where('id', '!=', $shop->id)
                        ->exists();

                    if ($alreadyExists) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'vendor_type' => 'A platform-owned store already exists.'
                        ]);
                    }

                    $shop->update([
                        'vendor_type' => 'own_store',
                        'commission_rate' => 0,
                    ]);
                } else {

                    $shop->update([
                        'vendor_type' => 'third_party',
                        'commission_rate' => $validated['commission_rate'],
                    ]);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Store type updated successfully.'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {

            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {

            if (
                str_contains(
                    $e->getMessage(),
                    'shops_single_own_store_unique'
                )
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'A platform-owned store already exists.'
                ], 422);
            }

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Unable to update store type.'
            ], 500);
        }
    }

    public function suspend(Request $request, $id)
    {
        $admin = auth('admin')->user();

        abort_unless(
            $admin && $admin->can('suspend_vendors'),
            403
        );

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($id, $validated) {

            $shop = Shop::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($shop->account_status !== 'verified') {

                throw ValidationException::withMessages([
                    'shop' => 'Only verified shops can be suspended.',
                ]);
            }

            $shop->update([
                'account_status' => 'suspended',
                'suspension_reason' => $validated['reason'],
                'suspended_at' => now(),
                'ready_for_approve' => false,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Shop suspended successfully.',
        ]);
    }

    public function reactivate(Request $request, $id)
    {
        $admin = auth('admin')->user();

        abort_unless(
            $admin && $admin->can('suspend_vendors'),
            403
        );

        DB::transaction(function () use ($id) {

            $shop = Shop::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if (
                $shop->account_status !== 'suspended' ||
                !$shop->verified_at
            ) {

                throw ValidationException::withMessages([
                    'shop' => 'This shop cannot be reactivated.',
                ]);
            }

            $owner = $shop->owner()
                ->lockForUpdate()
                ->firstOrFail();

            if (!$owner->is_active) {

                throw ValidationException::withMessages([
                    'owner' => 'The shop owner is inactive.',
                ]);
            }

            $owner->update([
                'vendor_role' => 'store_owner',
            ]);

            $owner->syncRoles(['store_owner']);

            $shop->update([
                'account_status' => 'verified',
                'suspension_reason' => null,
                'suspended_at' => null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Shop reactivated successfully.',
        ]);
    }

    public function destroy($id)
    {
        $shop = Shop::findOrFail($id);

        DB::beginTransaction();

        try {
            // Delete shop logo and banner if exist
            if ($shop->shop_logo && Storage::disk('public')->exists($shop->shop_logo)) {
                Storage::disk('public')->delete($shop->shop_logo);
            }
            if ($shop->shop_banner && Storage::disk('public')->exists($shop->shop_banner)) {
                Storage::disk('public')->delete($shop->shop_banner);
            }

            $shop->delete();

            DB::commit();

            return redirect()->route('admin.vendors.index')
                ->with('success', 'Shop deleted successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}
