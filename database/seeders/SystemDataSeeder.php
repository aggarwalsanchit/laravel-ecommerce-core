<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Run with traffic stopped on a migrated database; preserves existing role assignments. */
class SystemDataSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        try {
            DB::transaction(function () {
                $this->call(PermissionTableSeeder::class);
                foreach (['admin' => RoleTableSeeder::class, 'vendor' => VendorRoleSeeder::class] as $guard => $seeder) {
                    if (!Role::query()->where('guard_name', $guard)->exists()) {
                        $this->call($seeder);
                    } else {
                        $this->command?->warn("Existing {$guard} roles preserved; review permission assignments separately.");
                    }
                }
            });

            $countries = DB::table('countries')->exists();
            $states = DB::table('states')->exists();
            $cities = DB::table('cities')->exists();
            if (!$countries && !$states && !$cities) {
                $this->call(CountryStateCitySeeder::class);
            } elseif (!$countries || !$states) {
                throw new \RuntimeException('Partial location data detected. Review existing location tables; no location records were overwritten.');
            } else {
                $this->command?->info('Existing locations preserved.');
            }
            $this->call([
                BusinessTypeSeeder::class,
                ColorSeeder::class,
                DeliveryRuleSeeder::class,
                WebsiteSettingSeeder::class,
                CmsPageSeeder::class,
            ]);
        } finally {
            $registrar->forgetCachedPermissions();
        }
    }
}
