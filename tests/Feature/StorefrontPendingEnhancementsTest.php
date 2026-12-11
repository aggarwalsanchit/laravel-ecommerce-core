<?php
namespace Tests\Feature;
use App\Models\{Product,ProductVariant};
use App\Services\{StorefrontStockAlerts,StorefrontMenu};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
use Tests\TestCase;
final class StorefrontPendingEnhancementsTest extends TestCase {
 protected function setUp():void {
  parent::setUp();
  config(['database.default'=>'pending_memory','database.connections.pending_memory'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true]]);
  DB::purge('pending_memory');
 }
 public function test_specific_variant_is_not_available_until_its_own_stock_is_free():void {
  Schema::create('checkout_stock_reservations',function(Blueprint $t){$t->unsignedBigInteger('product_id');$t->unsignedBigInteger('variant_key');$t->integer('quantity');});
  $p=new Product();$p->id=1;$p->name='Fixture';
  $small=new ProductVariant(['stock_status'=>'instock','stock_quantity'=>2]);$small->id=11;
  $large=new ProductVariant(['stock_status'=>'instock','stock_quantity'=>1]);$large->id=12;
  $p->setRelation('variants',collect([$small,$large]));
  DB::table('checkout_stock_reservations')->insert(['product_id'=>1,'variant_key'=>12,'quantity'=>1]);
  $service=app(StorefrontStockAlerts::class);
  self::assertTrue($service->available($p));self::assertTrue($service->available($p,11));self::assertFalse($service->available($p,12));self::assertFalse($service->available($p,99));
  DB::table('checkout_stock_reservations')->insert(['product_id'=>1,'variant_key'=>11,'quantity'=>2]);
  self::assertFalse($service->available($p,0)); // All variants are reserved.
  DB::table('checkout_stock_reservations')->where('variant_key',12)->delete();
  self::assertTrue($service->available($p,0)); // Any available variant satisfies a product-level alert.
  self::assertTrue($service->available($p,12));
 }
 public function test_banner_url_validation_rejects_unsafe_schemes():void {
  self::assertTrue(StorefrontMenu::validFooterUrl('/storage/banner.webp'));
  self::assertTrue(StorefrontMenu::validFooterUrl('https://example.com/banner.webp'));
  self::assertFalse(StorefrontMenu::validFooterUrl('javascript:alert(1)'));
  self::assertFalse(StorefrontMenu::validFooterUrl('//example.com/banner.webp'));
 }
 public function test_banner_defaults_preserve_current_design():void {
  $banner=(new StorefrontMenu())->shopBanner();self::assertTrue($banner['enabled']);self::assertSame('Fall winter collection',$banner['heading']);
 }
}
