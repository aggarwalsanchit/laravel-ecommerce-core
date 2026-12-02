<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo seeding is restricted to local/testing environments. Use individual production seeders.');
        }

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $this->command->info(
            '========================================'
        );

        $this->command->info(
            'Starting database seeding...'
        );

        $this->command->info(
            '========================================'
        );

        // =============================================
        // 1. CREATE ADMIN AND VENDOR PERMISSIONS
        // =============================================

        $this->call(PermissionTableSeeder::class);

        $this->command->line('------------------------');

        // =============================================
        // 2. CREATE ADMIN ROLES
        // =============================================

        $this->call(RoleTableSeeder::class);

        $this->command->line('------------------------');

        // =============================================
        // 3. CREATE VENDOR ROLES
        // =============================================

        $this->call(VendorRoleSeeder::class);

        $this->command->line('------------------------');

        // =============================================
        // 4. CREATE ADMIN ACCOUNTS
        // =============================================

        $this->call(AdminSeeder::class);

        $this->command->line('------------------------');

        // =============================================
        // 5. IMPORT COUNTRIES AND STATES
        // =============================================

        $this->call(CountryStateCitySeeder::class);

        $this->command->line('------------------------');

        // =============================================
        // 5. BUSINESS TYPE
        // =============================================

        $this->call(BusinessTypeSeeder::class);

        $this->command->line('------------------------');

        // =============================================
        // 5. BUSINESS CATEGORY
        // =============================================

        $this->call(CategorySeeder::class);
        $this->call(BrandSeeder::class);
        $this->call(SizeSeeder::class);
        $this->call(ColorSeeder::class);
        $this->call(CmsPageSeeder::class);

        $this->command->line('------------------------');

        // =============================================
        // RESET PERMISSION CACHE
        // =============================================

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $this->command->info(
            '========================================'
        );

        $this->command->info(
            'All seeding completed successfully!'
        );

        $this->command->info(
            '========================================'
        );
    }
}
