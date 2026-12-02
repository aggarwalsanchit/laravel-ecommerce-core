<?php
namespace Database\Seeders;

use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class MarketplaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local','testing')) throw new \RuntimeException('Demo data is restricted to local/testing.');
        $country=DB::table('countries')->where('iso2','IN')->first();
        $state=$country ? DB::table('states')->where('country_id',$country->id)->where('name','Punjab')->first() : null;
        if (!$country || !$state) throw new \RuntimeException('Seed countries and states first.');
        $role=Role::findByName('store_owner','vendor');
        if (!$role->hasPermissionTo('view_orders','vendor')) throw new \RuntimeException('Seed vendor permissions and roles first.');
        $password=Hash::make('DemoCheckout!2026');
        DB::transaction(function() use ($country,$state,$role,$password) {
            // Never overwrite existing accounts, inventory or order history.
            $insert=function(string $table,array $key,array $data): int {
                $existing=DB::table($table)->where($key)->first();
                if ($existing) return (int)$existing->id;
                return DB::table($table)->insertGetId($key+$data+['created_at'=>now(),'updated_at'=>now()]);
            };
            $brand=$insert('brands',['slug'=>'demo-checkout-brand'],['name'=>'Demo Essentials','code'=>'DEMO-CHECKOUT','status'=>true]);
            $category=$insert('categories',['slug'=>'demo-checkout-catalog'],['name'=>'Demo Catalog','status'=>true,'approval_status'=>'approved']);
            $color=$insert('colors',['code'=>'#315A82'],['name'=>'Demo Navy','slug'=>'demo-checkout-navy','status'=>true,'approval_status'=>'approved']);
            $size=$insert('sizes',['code'=>'DEMO-M'],['name'=>'Demo Medium','slug'=>'demo-checkout-medium','status'=>true,'approval_status'=>'approved']);
            for ($i=1;$i<=3;$i++) {
                $user=$insert('users',['email'=>"demo.customer$i@example.test"],['name'=>"Demo Customer $i",'password'=>$password,'is_active'=>true,'email_verified_at'=>now()]);
                $insert('user_addresses',['user_id'=>$user,'label'=>'Demo Home'],['first_name'=>'Demo','last_name'=>"Customer $i",'phone_code'=>'91','phone'=>'9000000000','address_line_1'=>'Demo address, not for delivery','city'=>'Jalandhar','country_id'=>$country->id,'state_id'=>$state->id,'postal_code'=>'144001','is_default'=>true]);
            }
            for ($i=1;$i<=3;$i++) {
                $type=$i===3?'own_store':'third_party';
                if ($type==='own_store' && DB::table('shops')->where('vendor_type','own_store')->where('shop_slug','!=','demo-checkout-shop-3')->exists()) continue;
                $shop=$insert('shops',['shop_slug'=>"demo-checkout-shop-$i"],['shop_name'=>"Demo Shop $i",'shop_email'=>"demo.shop$i@example.test",'vendor_type'=>$type,'business_type'=>'sole_proprietorship','account_status'=>'verified','profile_completed'=>'100','verified_at'=>now(),'accepts_cod'=>true,'commission_rate'=>$type==='own_store'?0:10,'shipping_fee_paise'=>5000,'free_shipping_threshold_paise'=>100000,'shop_city'=>'Jalandhar','shop_country'=>$country->id,'shop_state'=>$state->id]);
                $email="demo.vendor$i@example.test";
                $owner=Vendor::where('email',$email)->first();
                if (!$owner) {
                    if (Vendor::where('shop_id',$shop)->where('is_owner',true)->exists()) throw new \RuntimeException('Demo shop already has another owner.');
                    $owner=Vendor::create(['shop_id'=>$shop,'name'=>"Demo Vendor $i",'email'=>$email,'password'=>$password,'is_active'=>true,'is_owner'=>true,'vendor_role'=>'store_owner','email_verified_at'=>now()]);
                    $owner->assignRole($role);
                }
                if ((int)$owner->shop_id!==$shop || !$owner->is_owner) throw new \RuntimeException('Demo vendor identity collision.');
                foreach (['Notebook'=>199,'Bottle'=>399,'Backpack'=>899,'T-shirt'=>599,'Desk Lamp'=>799,'Travel Pouch'=>299] as $name=>$price) {
                    $slug='demo-checkout-'.$i.'-'.\Illuminate\Support\Str::slug($name);
                    $product=$insert('products',['slug'=>$slug],['name'=>"$name — Shop $i",'sku'=>strtoupper($slug),'shop_id'=>$shop,'vendor_id'=>$owner->id,'brand_id'=>$brand,'primary_category_id'=>$category,'price'=>$price,'compare_price'=>$price+100,'stock_quantity'=>40,'track_stock'=>true,'stock_status'=>'instock','status'=>true,'approval_status'=>'approved','published_at'=>now(),'is_featured'=>true,'short_description'=>'Sample product for local checkout testing.']);
                    if (!DB::table('products')->where('id',$product)->where('shop_id',$shop)->exists()) throw new \RuntimeException('Demo product identity collision.');
                    $image='products/demo-checkout/'.\Illuminate\Support\Str::slug($name).'.webp';
                    $disk=\Illuminate\Support\Facades\Storage::disk('public');
                    if (!$disk->exists($image) && !$disk->put($image,file_get_contents(__DIR__.'/assets/'.\Illuminate\Support\Str::slug($name).'.webp'))) throw new \RuntimeException('Cannot write demo image.');
                    if (!DB::table('product_images')->where('product_id',$product)->exists()) $insert('product_images',['product_id'=>$product,'image'=>$image],['alt_text'=>"Demo $name placeholder",'is_main'=>true]);
                    DB::table('product_categories')->insertOrIgnore(['product_id'=>$product,'category_id'=>$category,'created_at'=>now(),'updated_at'=>now()]);
                    if ($name==='T-shirt') $insert('product_variants',['sku'=>strtoupper($slug).'-M'],['product_id'=>$product,'color_id'=>$color,'size_id'=>$size,'price'=>$price,'stock_quantity'=>40,'stock_status'=>'instock']);
                }
            }
            $insert('discounts',['code'=>'DEMO-CHECKOUT10'],['name'=>'Demo checkout 10%','discount_type'=>'percentage','discount_value'=>10,'target_type'=>'products','target_ids'=>json_encode(DB::table('products')->where('slug','like','demo-checkout-%')->pluck('id')->all()),'status'=>true,'is_automatic'=>false]);
        });
        $this->command?->info('Demo catalog created. Use demo.customer1@example.test or demo.vendor1@example.test with DemoCheckout!2026.');
        if (!app(\App\Services\PaymentPreferences::class)->allows('cod')) $this->command?->warn('COD is disabled globally. Enable it in admin payment settings for local testing.');
    }
}
