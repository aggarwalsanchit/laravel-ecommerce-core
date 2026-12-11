<?php
namespace Tests\Feature;
use App\Models\{Product,ProductTierPrice,ProductVariant};
use App\Services\StorefrontQuantityPrices;
use Tests\TestCase;
class StorefrontWholesaleQuantityTest extends TestCase {
 public function test_ranges_use_existing_checkout_prices_and_available_quantity():void {$p=new Product(['price'=>400]);$p->setRelation('tierPrices',collect([new ProductTierPrice(['min_quantity'=>1,'max_quantity'=>100,'price'=>400]),new ProductTierPrice(['min_quantity'=>101,'max_quantity'=>200,'price'=>100])]));$rows=app(StorefrontQuantityPrices::class)->rows($p,null,150);$this->assertEquals([['min'=>1,'max'=>100,'price'=>400],['min'=>101,'max'=>150,'price'=>100]],$rows);$this->assertSame([],app(StorefrontQuantityPrices::class)->rows($p,null,100));}
 public function test_product_tiers_do_not_advertise_unapplied_variant_prices():void {$p=new Product(['price'=>400]);$v=new ProductVariant(['price'=>500]);$v->id=12;$p->setRelation('tierPrices',collect([new ProductTierPrice(['min_quantity'=>10,'price'=>100])]));$this->assertSame([],app(StorefrontQuantityPrices::class)->rows($p,$v,100));}
}
