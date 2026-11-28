<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use RuntimeException;

class VendorRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $guard = 'vendor';

        // =============================================
        // COMMON STAFF PERMISSIONS
        // =============================================

        $commonPermissions = [
            'view_dashboard',
            'view_profile',
            'update_profile',
            'change_password',
        ];

        // =============================================
        // GET ALL VENDOR PERMISSIONS
        // =============================================

        $availablePermissions = Permission::where(
            'guard_name',
            $guard
        )->get()->keyBy('name');

        // =============================================
        // ROLE DEFINITIONS
        // =============================================

        $roles = [

            // 1. Pending / Unverified Vendor
            'vendor' => [
                'view_dashboard',
                'complete_profile',
            ],

            // 2. Approved Store Owner
            'store_owner' => $availablePermissions
                ->keys()
                ->reject(fn ($name) => in_array(
                    $name,
                    array_merge(
                        ['complete_profile'],
                        config('marketplace.restricted_permissions', [])
                    ),
                    true
                ))
                ->values()
                ->all(),

            // 3. Store Manager
            'store_manager' => array_merge(
                $commonPermissions,
                [
                    // Products
                    'view_products',
                    'create_products',
                    'edit_products',
                    'delete_products',
                    'export_products',

                    // Orders
                    'view_orders',
                    'update_order_status',
                    'cancel_orders',
                    'export_orders',

                    // Reports
                    'view_reports',
                    'view_analytics',
                    'export_reports',

                    // Store Settings
                    'manage_store_settings',
                    'manage_shipping_settings',

                    // Discounts
                    'view_discounts',
                    'create_discounts',
                    'edit_discounts',
                    'delete_discounts',

                    // Reviews
                    'view_reviews',
                    'reply_reviews',

                    // Finance (Read Only)
                    'view_withdrawals',
                ]
            ),

            // 4. Product Manager
            'product_manager' => array_merge(
                $commonPermissions,
                [
                    'view_products',
                    'create_products',
                    'edit_products',
                    'delete_products',
                    'export_products',
                    'import_products',

                    'view_discounts',
                    'create_discounts',
                    'edit_discounts',
                    'delete_discounts',

                    'view_reviews',
                    'reply_reviews',
                ]
            ),

            // 5. Order Manager
            'order_manager' => array_merge(
                $commonPermissions,
                [
                    'view_orders',
                    'update_order_status',
                    'cancel_orders',
                    'export_orders',

                    'view_reviews',
                    'reply_reviews',
                ]
            ),

            // 6. Inventory Manager
            'inventory_manager' => array_merge(
                $commonPermissions,
                [
                    'view_products',
                    'create_products',
                    'edit_products',
                    'import_products',

                    'view_orders',
                ]
            ),

            // 7. Fulfillment Executive
            'fulfillment_executive' => array_merge(
                $commonPermissions,
                [
                    'view_orders',
                    'update_order_status',
                ]
            ),

            // 8. Support Staff
            'support_staff' => array_merge(
                $commonPermissions,
                [
                    'view_orders',
                    'view_reviews',
                    'reply_reviews',
                ]
            ),

            // 9. Accountant
            'accountant' => array_merge(
                $commonPermissions,
                [
                    'view_reports',
                    'view_analytics',
                    'export_reports',

                    'view_withdrawals',
                ]
            ),
        ];

        // =============================================
        // VALIDATE PERMISSIONS BEFORE SEEDING
        // =============================================

        foreach ($roles as $roleName => $permissions) {

            $missingPermissions = array_diff(
                $permissions,
                $availablePermissions->keys()->all()
            );

            if (!empty($missingPermissions)) {

                throw new RuntimeException(
                    "Missing permissions for role '{$roleName}': "
                    . implode(', ', $missingPermissions)
                );
            }
        }

        // =============================================
        // CREATE ROLES AND SYNC PERMISSIONS
        // =============================================

        DB::transaction(function () use ($roles, $guard) {

            foreach ($roles as $roleName => $permissions) {

                $role = Role::firstOrCreate([
                    'name' => $roleName,
                    'guard_name' => $guard,
                ]);

                $permissions = array_values(
                    array_unique($permissions)
                );

                // Fetch permissions directly from the database
                $permissionModels = Permission::where(
                    'guard_name',
                    $guard
                )->whereIn('name', $permissions)->get();

                // Prevent accidental removal of permissions
                if ($permissionModels->count() !== count($permissions)) {

                    throw new RuntimeException(
                        "Permission count mismatch for role: {$roleName}"
                    );
                }

                // Assign permissions to the role
                $role->syncPermissions($permissionModels);

                // Verify permissions were saved
                $assignedCount = $role->permissions()->count();

                if ($assignedCount !== count($permissions)) {

                    throw new RuntimeException(
                        "Failed to assign permissions to role: {$roleName}"
                    );
                }

                $this->command->info(
                    "Role: {$roleName} | Permissions assigned: {$assignedCount}"
                );
            }
        });

        // =============================================
        // RESET PERMISSION CACHE
        // =============================================

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        // =============================================
        // SEEDER SUMMARY
        // =============================================

        $rows = [];

        foreach ($roles as $roleName => $permissions) {

            $role = Role::findByName($roleName, $guard);

            $expectedCount = count(array_unique($permissions));

            $actualCount = $role->permissions()->count();

            $rows[] = [
                $roleName,
                $guard,
                $expectedCount,
                $actualCount,
                $expectedCount === $actualCount
                    ? 'OK'
                    : 'FAILED',
            ];
        }

        $this->command->info(
            '========================================'
        );

        $this->command->info(
            'Vendor roles seeded successfully!'
        );

        $this->command->table(
        [
            'Role',
            'Guard',
            'Expected',
            'Assigned',
            'Status',
        ],
        $rows
    );

        $this->command->info(
            'Total vendor roles: ' . count($roles)
        );

        $this->command->info(
            '========================================'
        );
    }
}
