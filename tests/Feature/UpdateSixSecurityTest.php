<?php
namespace Tests\Feature;
use App\Http\Middleware\SecurityHeaders;
use App\Models\{Brand,Product,ProductTierPrice,ProductVariant};
use App\Services\{CheckoutPricingService,CheckoutReservations};
use Illuminate\Http\Request;
use Tests\TestCase;
final class UpdateSixSecurityTest extends TestCase {
 public function test_reset_links_and_anonymous_dynamic_pages_are_private():void {
  foreach(['/reset-password/token','/marketplace/reset-password/token','/checkout/payment/token','/email-verification/1/hash'] as $path){
   $response=SecurityHeaders::apply(Request::create($path),response('fixture'));
   self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
   self::assertSame('no-referrer',$response->headers->get('Referrer-Policy'));
  }
  self::assertTrue(SecurityHeaders::apply(Request::create('/products'),response('fixture'))->headers->hasCacheControlDirective('no-store'));
 }
 public function test_aggregate_brand_accessors_do_not_load_relations():void {
  $brand=new Brand();$brand->setRawAttributes(['total_views'=>12,'total_orders'=>2,'total_revenue'=>null]);
  self::assertSame(12,$brand->total_views);self::assertSame(2,$brand->total_orders);self::assertSame(0,$brand->total_revenue);
  self::assertFalse($brand->relationLoaded('dailyAnalytics'));
 }
 public function test_display_prices_match_existing_variant_tier_rules():void {
  $product=new Product(['price'=>'100.00']);$variant=new ProductVariant(['price'=>'80.00']);$variant->id=2;
  $a=new ProductTierPrice(['variant_id'=>2,'min_quantity'=>1,'price'=>'70.00']);$a->id=2;
  $b=new ProductTierPrice(['variant_id'=>2,'min_quantity'=>1,'price'=>'65.00']);$b->id=1;
  $c=new ProductTierPrice(['variant_id'=>null,'min_quantity'=>1,'price'=>'50.00']);$c->id=3;
  $product->setRelation('tierPrices',collect([$a,$b,$c]));$pricing=new CheckoutPricingService();
  self::assertSame(6500,$pricing->displayUnitPaise($product,$variant,1));self::assertSame(5000,$pricing->displayUnitPaise($product,null,1));
 }
 public function test_reserved_product_cannot_be_edited():void {
  config(['database.default'=>'u6_memory','database.connections.u6_memory'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true]]);
  \Illuminate\Support\Facades\DB::purge('u6_memory');
  \Illuminate\Support\Facades\Schema::create('checkout_stock_reservations',function(\Illuminate\Database\Schema\Blueprint $t){$t->id();$t->unsignedBigInteger('product_id');});
  \Illuminate\Support\Facades\DB::table('checkout_stock_reservations')->insert(['product_id'=>10]);
  \Illuminate\Support\Facades\DB::transaction(function(){CheckoutReservations::assertProductEditable(11);});
  $this->expectException(\Illuminate\Validation\ValidationException::class);
  \Illuminate\Support\Facades\DB::transaction(function(){CheckoutReservations::assertProductEditable(10);});
 }
}
