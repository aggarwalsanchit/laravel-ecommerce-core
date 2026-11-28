<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use RuntimeException;

class RoleTableSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $guard = 'admin';

        $allPermissions = Permission::where(
            'guard_name', $guard
        )->pluck('name')->all();

        $commonPermissions = [
            'view_dashboard',
            'view_profile',
            'edit_profile',
            'change_password',
        ];

        $catalogPermissions = [
            'view_categories',
            'create_categories',
            'edit_categories',

            'view_brands',
            'create_brands',
            'edit_brands',

            'view_colors',
            'create_colors',
            'edit_colors',

            'view_sizes',
            'create_sizes',
            'edit_sizes',

            'view_attributes',
            'create_attributes',
            'edit_attributes',
        ];

        $productPermissions = [
            'view_all_products',
            'create_all_products',
            'edit_all_products',
            'feature_products',
            'export_products',
            'import_products',
        ];

        $vendorPermissions = [
            'view_vendors',
            'edit_vendors',
            'approve_vendors',
            'suspend_vendors',
        ];

        $orderPermissions = [
            'view_all_orders',
            'update_all_orders',
            'cancel_all_orders',
        ];

        $discountPermissions = [
            'view_discounts',
            'create_discounts',
            'edit_discounts',
        ];

        $reportPermissions = [
            'view_reports',
            'export_reports',
        ];

        $supportPermissions = [
            'view_tickets',
            'reply_tickets',
            'resolve_tickets',
        ];

        $roles = [

            'super_admin' => $allPermissions,

            'Admin' => array_merge(
                $commonPermissions,
                $catalogPermissions,
                $productPermissions,
                $vendorPermissions,
                $orderPermissions,
                $discountPermissions,
                $reportPermissions,
                $supportPermissions,
                [
                    'create_vendors',
                    'delete_all_products',
                    'delete_categories',
                    'delete_brands',
                    'delete_colors',
                    'delete_sizes',
                    'delete_attributes',
                    'delete_discounts',
                    'view_commissions',
                    'view_payments',
                    'view_logs',
                ]
            ),

            'Manager' => array_merge(
                $commonPermissions,
                $vendorPermissions,
                $orderPermissions,
                $reportPermissions,
                $supportPermissions,
                [
                    'view_all_products',
                    'edit_all_products',
                    'view_categories',
                    'view_brands',
                    'view_discounts',
                ]
            ),

            'Editor' => array_merge(
                $commonPermissions,
                $catalogPermissions,
                $productPermissions,
                $discountPermissions
            ),

            'Viewer' => array_merge(
                $commonPermissions,
                [
                    'view_vendors',
                    'view_all_products',
                    'view_all_orders',
                    'view_categories',
                    'view_brands',
                    'view_colors',
                    'view_sizes',
                    'view_attributes',
                    'view_discounts',
                    'view_reports',
                ]
            ),
        ];

        if (empty($allPermissions)) {
            throw new RuntimeException(
                'Admin permissions are missing. Run PermissionTableSeeder first.'
            );
        }

        DB::transaction(function () use ($roles, $guard) {

            foreach ($roles as $roleName => $permissions) {

                $permissions = array_values(
                    array_unique($permissions)
                );

                $permissionModels = Permission::where(
                    'guard_name', $guard
                )->whereIn('name', $permissions)->get();

                if ($permissionModels->count() !== count($permissions)) {
                    throw new RuntimeException(
                        "Missing permissions for role: {$roleName}"
                    );
                }

                $role = Role::firstOrCreate([
                    'name' => $roleName,
                    'guard_name' => $guard,
                ]);

                $role->syncPermissions($permissionModels);

                $actualCount = $role->permissions()->count();

                if ($actualCount !== count($permissions)) {
                    throw new RuntimeException(
                        "Permission assignment failed for {$roleName}"
                    );
                }

                $this->command->info(
                    "{$roleName}: {$actualCount} permissions assigned."
                );
            }
        });

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $this->command->info(
            'Admin roles seeded successfully!'
        );
    }
}
