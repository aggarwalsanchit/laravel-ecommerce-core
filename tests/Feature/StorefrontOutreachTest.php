<?php
namespace Tests\Feature;
use App\Http\Controllers\Frontend\StorefrontDeliveryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;
class StorefrontOutreachTest extends TestCase {
 protected function setUp():void {
  parent::setUp();config(['database.default'=>'outreach_memory','database.connections.outreach_memory'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true]]);DB::purge('outreach_memory');
  (require database_path('migrations/2027_01_03_000005_create_storefront_delivery_policies.php'))->up();
  $postal=$this->mock(\App\Services\IndianPostalLookup::class);
  $postal->shouldReceive('lookup')->byDefault()->andReturn(['status'=>'valid','states'=>['Punjab'],'districts'=>['Amritsar']]);
  Schema::create('storefront_delivery_rules',function(Blueprint $t){$t->string('pin',6)->unique();$t->boolean('serviceable');$t->integer('min_days');$t->integer('max_days');});
 }
 public function test_delivery_rules_do_not_invent_estimates():void {
  DB::table('storefront_delivery_rules')->insert([['pin'=>'141001','serviceable'=>true,'min_days'=>2,'max_days'=>5],['pin'=>'141002','serviceable'=>false,'min_days'=>0,'max_days'=>0]]);
  $controller=app(StorefrontDeliveryController::class);
  foreach(['141001'=>'2–5 calendar days','141002'=>'unserviceable','141003'=>'unavailable'] as $pin=>$expected){$request=Request::create('/storefront/delivery-estimate','GET',['pin'=>(string)$pin]);self::assertStringContainsString($expected,$controller->estimate($request)->getData(true)['message']);}
 }
 public function test_seeded_policies_are_idempotent_and_preserve_edits():void {
  $this->seed(\Database\Seeders\DeliveryRuleSeeder::class);
  DB::table('storefront_delivery_policies')->where('pattern','default')->update(['min_days'=>6]);
  $this->seed(\Database\Seeders\DeliveryRuleSeeder::class);
  self::assertSame(4,DB::table('storefront_delivery_policies')->count());
  $service=app(\App\Services\StorefrontDeliveryEstimate::class);
  self::assertStringContainsString('6–8 calendar days',$service->estimate('143001'));
  self::assertStringContainsString('1–2 calendar days',$service->estimate('143001',5,'143002'));
  DB::table('storefront_delivery_policies')->insert(['shop_id'=>5,'pattern'=>'143*','serviceable'=>true,'min_days'=>2,'max_days'=>3]);
  self::assertStringContainsString('2–3 calendar days',$service->estimate('143001',5));
  DB::table('storefront_delivery_policies')->insert(['shop_id'=>0,'pattern'=>'143*','serviceable'=>false,'min_days'=>0,'max_days'=>0]);
  self::assertStringContainsString('unserviceable',$service->estimate('143001',5));
 }
 public function test_unverified_postal_lookup_is_not_courier_confirmation():void {
  $this->seed(\Database\Seeders\DeliveryRuleSeeder::class);
  $postal=$this->mock(\App\Services\IndianPostalLookup::class);
  $postal->shouldReceive('lookup')->with('143001')->andReturn(['status'=>'unavailable']);
  $postal->shouldReceive('lookup')->with('999999')->andReturn(['status'=>'invalid']);
  $service=app(\App\Services\StorefrontDeliveryEstimate::class);
  self::assertStringContainsString('Postal PIN verification unavailable',$service->estimate('143001'));
  self::assertStringContainsString('not found',$service->estimate('999999'));
 }
 public function test_delivery_route_is_not_shadowed_by_storefront_fallback():void {
  if (!config('storefront.enabled')) { self::assertFalse(\Illuminate\Support\Facades\Route::has('frontend.storefront.delivery-estimate')); return; }
  $route=app('router')->getRoutes()->match(Request::create('/storefront/delivery-estimate','GET'));
  self::assertSame('frontend.storefront.delivery-estimate',$route->getName());
 }
 public function test_preparation_days_are_added_only_to_positive_estimates():void {
  $this->seed(\Database\Seeders\DeliveryRuleSeeder::class);
  $service=app(\App\Services\StorefrontDeliveryEstimate::class);
  self::assertStringContainsString('10–13 calendar days',$service->estimate('143001',0,null,5));
  DB::table('storefront_delivery_rules')->insert(['pin'=>'143001','serviceable'=>false,'min_days'=>0,'max_days'=>0]);
  self::assertStringContainsString('unserviceable',$service->estimate('143001',0,null,5));
 }
 public function test_vendor_rules_are_disabled_until_admin_enables_and_cannot_bypass_restrictions():void {
  Schema::create('shops',function(Blueprint $t){$t->id();$t->boolean('vendor_delivery_enabled')->default(false);});
  Schema::create('storefront_vendor_delivery_policies',function(Blueprint $t){$t->unsignedBigInteger('shop_id');$t->string('pattern');$t->boolean('serviceable');$t->integer('min_days');$t->integer('max_days');});
  DB::table('shops')->insert(['id'=>5,'vendor_delivery_enabled'=>false]);
  DB::table('storefront_vendor_delivery_policies')->insert(['shop_id'=>5,'pattern'=>'143*','serviceable'=>true,'min_days'=>9,'max_days'=>10]);
  $this->seed(\Database\Seeders\DeliveryRuleSeeder::class);
  $service=app(\App\Services\StorefrontDeliveryEstimate::class);
  self::assertStringContainsString('5–8 calendar days',$service->estimate('143001',5));
  DB::table('shops')->where('id',5)->update(['vendor_delivery_enabled'=>true]);
  self::assertStringContainsString('9–10 calendar days',$service->estimate('143001',5));
  DB::table('storefront_delivery_policies')->where('shop_id',0)->where('pattern','same_district')->update(['serviceable'=>false]);
  self::assertStringContainsString('unserviceable',$service->estimate('143001',5,'143002'));
 }
 public function test_checkout_delivery_policy_rejects_restricted_and_invalid_destinations():void {
  $this->seed(\Database\Seeders\DeliveryRuleSeeder::class);
  $shop=new \App\Models\Vendor\Shop();$shop->forceFill(['id'=>5,'shop_name'=>'Test shop','shop_postal_code'=>'143002']);
  $policy=app(\App\Services\CheckoutDeliveryPolicy::class);
  $address=(object)['country'=>(object)['name'=>'India'],'postal_code'=>'143001'];
  $policy->assertAllowed($address,$shop);
  DB::table('storefront_delivery_policies')->insert(['shop_id'=>0,'pattern'=>'143*','serviceable'=>false,'min_days'=>0,'max_days'=>0]);
  foreach(['143001','000000'] as $pin){$address->postal_code=$pin;try{$policy->assertAllowed($address,$shop);self::fail('Restricted or invalid PIN was accepted');}catch(\Illuminate\Validation\ValidationException $e){self::assertArrayHasKey('cart',$e->errors());}}
  $address->country->name='United States';$address->postal_code='143001';$this->expectException(\Illuminate\Validation\ValidationException::class);$policy->assertAllowed($address,$shop);
 }
 public function test_checkout_blocks_unknown_geography_when_restrictions_exist():void {
  $this->seed(\Database\Seeders\DeliveryRuleSeeder::class);
  DB::table('storefront_delivery_policies')->where('pattern','other_state')->update(['serviceable'=>false]);
  $service=app(\App\Services\StorefrontDeliveryEstimate::class);
  self::assertSame('unverified',$service->decision('143001',5,null)['status']);
 }
 public function test_checkout_blocks_postal_outage_even_with_default_estimate():void {
  $this->seed(\Database\Seeders\DeliveryRuleSeeder::class);
  $postal=$this->mock(\App\Services\IndianPostalLookup::class);
  $postal->shouldReceive('lookup')->with('143001')->andReturn(['status'=>'unavailable']);
  self::assertSame('unverified',app(\App\Services\StorefrontDeliveryEstimate::class)->decision('143001')['status']);
 }
 public function test_campaigns_disabled_by_default():void {config(['storefront_campaigns.enabled'=>false]);$this->artisan('storefront:send-campaigns')->assertSuccessful();}
}
