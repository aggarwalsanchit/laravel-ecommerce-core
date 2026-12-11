<?php

namespace Database\Seeders;

use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;

class WebsiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (WebsiteSetting::query()->exists()) {
            $this->command?->info('Existing website settings preserved.');
            return;
        }

        // No fictional contact details, logos, tracking IDs or social links.
        WebsiteSetting::create([
            'website_name' => config('app.name', 'My Ecommerce Store'),
            'currency_symbol' => '₹',
            'currency_code' => 'INR',
            'currency_position' => 0,
            'timezone' => 'Asia/Kolkata',
            'payment_methods' => ['cod'],
            'footer_show_social_icons' => false,
            'footer_show_payment_icons' => true,
            'is_maintenance_mode' => false,
        ]);
        $this->command?->info('Initial website settings created. Configure real business details in admin.');
    }
}
