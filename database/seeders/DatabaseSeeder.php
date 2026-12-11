<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Default installation: system reference data only. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SystemDataSeeder::class);
        $this->command?->info('System data initialized. No demo catalog or accounts created.');
        $this->command?->info('For a new installation, run php artisan app:create-initial-admin.');
    }
}
