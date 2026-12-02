<?php
// app/Http/Controllers/Vendor/VendorUserController.php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Vendor;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Services\ImageCompressionService;
use App\Traits\LogsVendorActivity;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class VendorUserController extends Controller implements HasMiddleware
{
    use LogsVendorActivity;

    protected $imageCompressor;

    public function __construct(ImageCompressionService $imageCompressor)
    {
        $this->imageCompressor = $imageCompressor;
    }

    /**
     * Define middleware for this controller.
     */
    public static function middleware(): array
    {
        return [
            'auth:vendor',
            'vendor.verified',

            new Middleware(
                'permission:view_staff,vendor',
                only: ['index', 'show']
            ),

            new Middleware(
                'permission:create_staff,vendor',
                only: ['create', 'store']
            ),

            new Middleware(
                'permission:edit_staff,vendor',
                only: [
                    'edit',
                    'update',
                    'activate',
                    'deactivate',
                    'toggleStatus',
                ]
            ),

            new Middleware(
                'permission:delete_staff,vendor',
                only: ['destroy']
            ),
        ];
    }

    /**
     * Display a listing of staff members.
     */
    public function index(Request $request)
    {
        $vendor = Auth::guard('vendor')->user();

        $query = Vendor::where('shop_id', $vendor->shop_id);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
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

        $staffs = $query->paginate(10);
        $roles = $this->assignableRoles();

        // Statistics
        $stats = [
            'total' => Vendor::where('shop_id', $vendor->shop_id)->count(),
            'active' => Vendor::where('shop_id', $vendor->shop_id)->where('is_active', true)->count(),
            'inactive' => Vendor::where('shop_id', $vendor->shop_id)->where('is_active', false)->count(),
            'roles' => Role::where('guard_name', 'vendor')->count(),
        ];

        // Filtered stats
        $filteredStats = [
            'filtered_total' => $query->count(),
            'filtered_active' => (clone $query)->where('is_active', true)->count(),
            'filtered_inactive' => (clone $query)->where('is_active', false)->count(),
        ];

        // Log activity
        $this->logActivity('view', 'staff', null, null, null, null, null, 'Viewed staff list');

        if ($request->ajax()) {
            $table = view('marketplace.pages.staff.partials.staff-table', compact('staffs'))->render();
            $pagination = $staffs->links('pagination::bootstrap-5')->render();

            return response()->json([
                'table' => $table,
                'pagination' => $pagination,
                'stats' => $stats,
                'filteredStats' => $filteredStats
            ]);
        }

        return view('marketplace.pages.staff.index', compact('staffs', 'stats', 'roles', 'filteredStats'));
    }

    /**
     * Show form for creating new staff.
     */
    public function create()
    {
        $this->authorizeStaffManagement();

        $roles = $this->assignableRoles();

        $permissions = Permission::where(
            'guard_name',
            'vendor'
        )->get();

        $countries = Country::orderBy('name')->get();

        return view(
            'marketplace.pages.staff.create',
            compact('roles', 'permissions', 'countries')
        );
    }

    /**
     * Store newly created staff.
     */
    public function store(Request $request)
    {
        $vendor = $this->authorizeStaffManagement();

        $validated = $request->validate([

            'name' => 'required|string|max:255',

            'email' => 'required|email|max:255|unique:vendors,email',

            'password' => 'required|string|min:8|confirmed',

            'phone_code' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:100',

            'country_id' => 'nullable|exists:countries,id',

            'state_id' => [
                'nullable',
                Rule::exists('states', 'id')
                    ->where('country_id', $request->country_id),
            ],

            'postal_code' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date|before:today',
            'is_active' => 'sometimes|boolean',

            'role' => [
                'required',
                'string',
                Rule::in(config('marketplace.staff_roles', [])),
                Rule::exists('roles', 'name')
                    ->where('guard_name', 'vendor'),
            ],

            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048|dimensions:max_width=4000,max_height=4000',
        ]);

        $data = collect($validated)
            ->except(['password', 'role', 'avatar'])
            ->all();

        $data['password'] = Hash::make(
            $validated['password']
        );

        $data['shop_id'] = $vendor->shop_id;
        $data['is_owner'] = false;
        $data['vendor_role'] = $validated['role'];
        $data['is_active'] = $validated['is_active'] ?? true;

        $avatarPath = null;

        if ($request->hasFile('avatar')) {

            $compressed = $this->imageCompressor->compress(
                $request->file('avatar'),
                'vendor/avatars',
                200,
                85
            );

            $avatarPath = $compressed['success']
                ? 'vendor/avatars/' . $compressed['filename']
                : $request->file('avatar')->store(
                    'vendor/avatars',
                    'public'
                );

            $data['avatar'] = $avatarPath;
        }

        try {

            $staff = DB::transaction(function () use (
                $data,
                $validated
            ) {

                $staff = Vendor::create($data);

                $staff->syncRoles([
                    $validated['role']
                ]);

                return $staff;
            });

        } catch (\Throwable $e) {

            if ($avatarPath) {
                Storage::disk('public')->delete($avatarPath);
            }

            throw $e;
        }

        $this->logActivity(
            'create',
            'staff',
            $staff->id,
            $staff->name,
            null,
            $staff->toArray(),
            "Created staff member: {$staff->name}"
        );

        return response()->json([
            'success' => true,
            'message' => 'Staff member created successfully!',
        ]);
    }

    /**
     * Display staff details.
     */
    public function show($id)
    {
        $vendor = Auth::guard('vendor')->user();

        $staff = Vendor::where('shop_id', $vendor->shop_id)
        ->whereKey($id)
        ->with([
            'roles',
            'permissions',
            'shop',
            'state',
            'country'
        ])
        ->firstOrFail();

        // Log activity
        $this->logActivity(
            'view',
            'staff',
            $staff->id,
            $staff->name,
            null,
            null,
            "Viewed staff details: {$staff->name}"
        );

        $canViewActivity = ($vendor->is_owner || (int) $vendor->id === (int) $staff->id) && $vendor->can('view_logs');
        $recentActivity = $canViewActivity ? \Illuminate\Support\Facades\DB::table('request_audit_events')->where('panel', 'vendor')->where('actor_id', $staff->id)->where('shop_id', $vendor->shop_id)->orderByDesc('id')->limit(20)->get() : collect();
        return view('marketplace.pages.staff.show', compact('staff', 'recentActivity', 'canViewActivity'));
    }

    /**
     * Show form for editing staff.
     */
    public function edit($id)
    {
        $staff = $this->findManageableStaff($id);

        $countries = Country::all();
        $states = State::where('country_id', $staff->country_id)->get();
        $roles = $this->assignableRoles();
        $staffRole = $staff->roles->first()->name ?? '';

        // Log activity
        $this->logActivity(
            'edit',
            'staff',
            $staff->id,
            $staff->name,
            null,
            null,
            "Opened edit form for staff: {$staff->name}"
        );

        return view('marketplace.pages.staff.edit', compact('staff', 'roles', 'staffRole', 'countries', 'states'));
    }

    /**
     * Update staff.
     */
    public function update(Request $request, $id)
    {
        $staff = $this->findManageableStaff($id);

        $oldValues = $staff->toArray();

        $validated = $request->validate([

            'name' => 'required|string|max:255',

            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('vendors', 'email')
                    ->ignore($staff->id),
            ],

            'password' => 'nullable|string|min:8|confirmed',

            'phone_code' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:100',

            'country_id' => 'nullable|exists:countries,id',

            'state_id' => [
                'nullable',
                Rule::exists('states', 'id')
                    ->where(
                        'country_id',
                        $request->input(
                            'country_id',
                            $staff->country_id
                        )
                    ),
            ],

            'postal_code' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date|before:today',
            'is_active' => 'sometimes|boolean',

            'role' => [
                'required',
                'string',
                Rule::in(config('marketplace.staff_roles', [])),
                Rule::exists('roles', 'name')
                    ->where('guard_name', 'vendor'),
            ],

            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048|dimensions:max_width=4000,max_height=4000',

            'remove_avatar' => 'nullable|boolean',
        ]);

        $data = collect($validated)
            ->except([
                'password',
                'role',
                'avatar',
                'remove_avatar'
            ])
            ->all();

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make(
                $validated['password']
            );
        }

        $data['vendor_role'] = $validated['role'];

        $data['is_active'] = $validated['is_active']
            ?? $staff->is_active;

        $oldAvatar = $staff->avatar;
        $newAvatar = null;

        if ($request->boolean('remove_avatar')) {
            $data['avatar'] = null;
        }

        if ($request->hasFile('avatar')) {

            $compressed = $this->imageCompressor->compress(
                $request->file('avatar'),
                'vendor/avatars',
                200,
                85
            );

            $newAvatar = $compressed['success']
                ? 'vendor/avatars/' . $compressed['filename']
                : $request->file('avatar')->store(
                    'vendor/avatars',
                    'public'
                );

            $data['avatar'] = $newAvatar;
        }

        try {

            DB::transaction(function () use (
                $staff,
                $data,
                $validated
            ) {

                $staff->update($data);

                $staff->syncRoles([
                    $validated['role']
                ]);

                // Staff permissions must come from roles.
                $staff->syncPermissions([]);
            });

        } catch (\Throwable $e) {

            if ($newAvatar && $newAvatar !== $oldAvatar) {
                Storage::disk('public')->delete($newAvatar);
            }

            throw $e;
        }

        if (
            array_key_exists('avatar', $data) &&
            $oldAvatar &&
            $oldAvatar !== $data['avatar']
        ) {
            Storage::disk('public')->delete($oldAvatar);
        }

        $this->logActivity(
            'update',
            'staff',
            $staff->id,
            $staff->name,
            $oldValues,
            $staff->fresh()->toArray(),
            "Updated staff member: {$staff->name}"
        );

        return response()->json([
            'success' => true,
            'message' => 'Staff member updated successfully!',
        ]);
    }

    /**
     * Activate staff.
     */
    public function activate($id)
    {
        $staff = $this->findManageableStaff($id);

        $oldStatus = $staff->is_active;
        $staff->update(['is_active' => true]);

        $this->logActivity(
            'activate',
            'staff',
            $staff->id,
            $staff->name,
            ['is_active' => $oldStatus],
            ['is_active' => true],
            "Activated staff member: {$staff->name}"
        );

        return response()->json([
            'success' => true,
            'message' => 'Staff member activated successfully!'
        ]);
    }

    /**
     * Deactivate staff.
     */
    public function deactivate($id)
    {
        $staff = $this->findManageableStaff($id);

        $oldStatus = $staff->is_active;
        $staff->update(['is_active' => false]);

        $this->logActivity(
            'deactivate',
            'staff',
            $staff->id,
            $staff->name,
            ['is_active' => $oldStatus],
            ['is_active' => false],
            "Deactivated staff member: {$staff->name}"
        );

        return response()->json([
            'success' => true,
            'message' => 'Staff member deactivated successfully!'
        ]);
    }

    /**
     * Delete staff.
     */
    public function destroy($id)
    {
        $staff = $this->findManageableStaff($id);

        $staffName = $staff->name;
        $staffId = $staff->id;

        // Delete avatar if exists
        if ($staff->avatar && Storage::disk('public')->exists($staff->avatar)) {
            Storage::disk('public')->delete($staff->avatar);
        }

        $staff->delete();

        // Log activity
        $this->logActivity(
            'delete',
            'staff',
            $staffId,
            $staffName,
            null,
            null,
            "Deleted staff member: {$staffName}"
        );

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Staff member deleted successfully!'
            ]);
        }

        return redirect()->route('vendor.staff.index')
            ->with('success', 'Staff member deleted successfully.');
    }

    /**
     * Bulk action on staff.
     */
    public function bulkAction(Request $request)
    {
        $vendor = $this->authorizeStaffManagement();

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

        $requiredPermission = $action === 'delete'
            ? 'delete_staff'
            : 'edit_staff';

        abort_unless(
            $vendor->can($requiredPermission),
            403,
            'You do not have permission for this action.'
        );

        $avatars = [];
        $affectedStaff = [];

        DB::transaction(function () use (
            $vendor,
            $validated,
            $action,
            &$avatars,
            &$affectedStaff
        ) {

            $staffs = Vendor::where(
                'shop_id',
                $vendor->shop_id
            )
                ->where('is_owner', false)
                ->where('id', '!=', $vendor->id)
                ->whereIn('id', $validated['staff_ids'])
                ->lockForUpdate()
                ->get();

            if (
                $staffs->count() !==
                count($validated['staff_ids'])
            ) {
                throw ValidationException::withMessages([
                    'staff_ids' =>
                        'One or more selected staff accounts cannot be managed.',
                ]);
            }

            foreach ($staffs as $staff) {

                $affectedStaff[] = $staff->name;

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
        });

        foreach ($avatars as $avatar) {
            Storage::disk('public')->delete($avatar);
        }

        $this->logActivity(
            $action,
            'staff_bulk',
            null,
            null,
            null,
            null,
            'Bulk ' . $action . ': ' .
                implode(', ', $affectedStaff)
        );

        return response()->json([
            'success' => true,
            'message' => count($affectedStaff) .
                ' staff account(s) processed successfully.',
        ]);
    }

    private function authorizeStaffManagement(): Vendor
    {
        $vendor = Auth::guard('vendor')->user();

        abort_unless(
            $vendor &&
            $vendor->is_owner &&
            $vendor->hasRole('store_owner', 'vendor') &&
            $vendor->is_active &&
            $vendor->shop?->account_status === 'verified',
            403,
            'Only an approved store owner can manage staff.'
        );

        return $vendor;
    }

    private function assignableRoles()
    {
        return Role::where('guard_name', 'vendor')
            ->whereIn(
                'name',
                config('marketplace.staff_roles', [])
            )
            ->orderBy('name')
            ->get();
    }

    private function findManageableStaff($id): Vendor
    {
        $vendor = $this->authorizeStaffManagement();

        return Vendor::where('shop_id', $vendor->shop_id)
            ->where('is_owner', false)
            ->where('id', '!=', $vendor->id)
            ->whereKey($id)
            ->firstOrFail();
    }

    public function toggleStatus($id)
    {
        $staff = $this->findManageableStaff($id);

        $oldStatus = $staff->is_active;

        $staff->update([
            'is_active' => !$oldStatus,
        ]);

        $this->logActivity(
            'update',
            'staff',
            $staff->id,
            $staff->name,
            ['is_active' => $oldStatus],
            ['is_active' => $staff->is_active],
            "Changed staff status: {$staff->name}"
        );

        return response()->json([
            'success' => true,
            'is_active' => $staff->is_active,
            'message' => $staff->is_active
                ? 'Staff member activated successfully.'
                : 'Staff member deactivated successfully.',
        ]);
    }
}
