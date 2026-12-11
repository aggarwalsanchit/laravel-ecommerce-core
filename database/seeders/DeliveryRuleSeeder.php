<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DeliveryRuleSeeder extends Seeder {
    public function run(): void {
        $now = now();
        foreach (['same_district'=>[1,2], 'same_state'=>[2,4], 'other_state'=>[4,7], 'default'=>[5,8]] as $pattern=>$days) {
            DB::table('storefront_delivery_policies')->insertOrIgnore([
                'shop_id'=>0, 'pattern'=>$pattern, 'serviceable'=>true,
                'min_days'=>$days[0], 'max_days'=>$days[1], 'created_at'=>$now, 'updated_at'=>$now,
            ]);
        }
    }
}
