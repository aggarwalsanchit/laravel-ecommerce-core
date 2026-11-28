<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AdminRoleSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // All admin-guard permissions (used for super admin)
        $allAdminPermissions = Permission::where('guard_name', 'admin')->pluck('name')->toArray();

        // =============================================
        // 1. SUPER ADMIN — Full access to everything
        // =============================================
        $superAdmin = Role::firstOrCreate([
            'name' => 'super_admin',
            'guard_name' => 'admin',
        ]);
        $superAdmin->syncPermissions($allAdminPermissions);

        // =============================================
        // 2. ADMIN MANAGER — Users, roles, permissions, settings
        // =============================================
        $adminManager = Role::firstOrCreate([
            'name' => 'admin_manager',
            'guard_name' => 'admin',
        ]);
        $adminManager->syncPermissions([
            'view_dashboard',
            // Users
            'view_users', 'create_users', 'edit_users', 'delete_users',
            'activate_users', 'deactivate_users',
            // Roles
            'view_roles', 'create_roles', 'edit_roles', 'delete_roles', 'assign_roles',
            // Permissions
            'view_permissions', 'create_permissions', 'edit_permissions',
            'delete_permissions', 'assign_permissions',
            // Settings
            'manage_system_settings', 'manage_email_settings', 'manage_payment_gateways',
            // Logs
            'view_logs',
        ]);

        // =============================================
        // 3. VENDOR MANAGER — Vendors, commissions, payouts
        // =============================================
        $vendorManager = Role::firstOrCreate([
            'name' => 'vendor_manager',
            'guard_name' => 'admin',
        ]);
        $vendorManager->syncPermissions([
            'view_dashboard',
            'view_vendors', 'create_vendors', 'edit_vendors', 'delete_vendors',
            'approve_vendors', 'suspend_vendors',
            'view_commissions', 'manage_commissions',
            'view_payments', 'manage_payouts',
            'view_reports', 'export_reports',
            'view_logs',
        ]);

        // =============================================
        // 4. PRODUCT MANAGER — Products, categories, brands, colors, sizes, attributes
        // =============================================
        $productManager = Role::firstOrCreate([
            'name' => 'product_manager',
            'guard_name' => 'admin',
        ]);
        $productManager->syncPermissions([
            'view_dashboard',
            // Products
            'view_all_products', 'create_all_products', 'edit_all_products',
            'delete_all_products', 'feature_products',
            'export_products', 'import_products',
            // Categories
            'view_categories', 'create_categories', 'edit_categories', 'delete_categories',
            // Colors
            'view_colors', 'create_colors', 'edit_colors', 'delete_colors',
            // Sizes
            'view_sizes', 'create_sizes', 'edit_sizes', 'delete_sizes',
            // Attributes
            'view_attributes', 'create_attributes', 'edit_attributes', 'delete_attributes',
            // Discounts
            'view_discounts', 'create_discounts', 'edit_discounts', 'delete_discounts',
            // Logs
            'view_logs',
        ]);

        // =============================================
        // 5. ORDER MANAGER — All orders & payments
        // =============================================
        $orderManager = Role::firstOrCreate([
            'name' => 'order_manager',
            'guard_name' => 'admin',
        ]);
        $orderManager->syncPermissions([
            'view_dashboard',
            'view_all_orders', 'update_all_orders', 'cancel_all_orders',
            'view_payments',
            'view_reports', 'export_reports',
            'view_logs',
        ]);

        // =============================================
        // 6. SUPPORT AGENT — Tickets & read-only orders
        // =============================================
        $supportAgent = Role::firstOrCreate([
            'name' => 'support_agent',
            'guard_name' => 'admin',
        ]);
        $supportAgent->syncPermissions([
            'view_dashboard',
            'view_tickets', 'reply_tickets', 'resolve_tickets',
            'view_all_orders',
            'view_users',
            'view_logs',
        ]);

        // =============================================
        // 7. ACCOUNTANT — Financial reports only
        // =============================================
        $accountant = Role::firstOrCreate([
            'name' => 'accountant',
            'guard_name' => 'admin',
        ]);
        $accountant->syncPermissions([
            'view_dashboard',
            'view_reports', 'export_reports',
            'view_payments',
            'view_commissions',
            'view_logs',
        ]);

        // =============================================
        // 8. VIEWER — Read-only access
        // =============================================
        $viewer = Role::firstOrCreate([
            'name' => 'viewer',
            'guard_name' => 'admin',
        ]);
        $viewer->syncPermissions([
            'view_dashboard',
            'view_users',
            'view_vendors',
            'view_all_products',
            'view_all_orders',
            'view_reports',
        ]);

        // Clear cache again after role/permission updates
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info('========================================');
        $this->command->info('Admin roles created successfully!');
        $this->command->info('========================================');
        $this->command->info('Roles created:');
        $this->command->info('  - super_admin      (Full Access)');
        $this->command->info('  - admin_manager    (Manage Admins & Settings)');
        $this->command->info('  - vendor_manager   (Manage Vendors)');
        $this->command->info('  - product_manager  (Manage Products)');
        $this->command->info('  - order_manager    (Manage Orders)');
        $this->command->info('  - support_agent    (Customer Support)');
        $this->command->info('  - accountant       (Financial Reports)');
        $this->command->info('  - viewer           (Read-Only Access)');
        $this->command->info('========================================');
    }
}