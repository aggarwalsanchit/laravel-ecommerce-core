<?php
namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Color;
use App\Models\Size;
use App\Services\StorefrontProductSchema;
use App\Services\StorefrontResponsiveImages;
use Tests\TestCase;

class StorefrontVariantMediaTest extends TestCase
{
    public function test_schema_has_individual_variant_urls(): void
    {
        $product = new Product(['name'=>'Test suit', 'sku'=>'SUIT']); $product->id=1;
        $variant = new ProductVariant(['sku'=>'SUIT-M']); $variant->id=42;
        $variant->setRelation('color',new Color(['name'=>'Red']));
        $variant->setRelation('size',new Size(['name'=>'M']));
        $product->setRelation('variants',collect([$variant]));
        $product->setRelation('mainImage',null); $product->setRelation('images',collect());
        $schema=StorefrontProductSchema::data($product,[42=>['price'=>1200,'inStock'=>false,'image'=>'https://example.test/suit.jpg']], 'https://example.test/storefront/products/suit');
        $this->assertSame('ProductGroup',$schema['@type']);
        $this->assertSame('https://example.test/storefront/products/suit?variant=42',$schema['hasVariant'][0]['offers']['url']);
        $this->assertSame('https://schema.org/OutOfStock',$schema['hasVariant'][0]['offers']['availability']);
    }
    public function test_remote_and_private_sources_are_not_optimized(): void
    {
        $this->assertNull(StorefrontResponsiveImages::source('https://unrelated.test/storage/products/x.jpg'));
        $this->assertNull(StorefrontResponsiveImages::source('/storage/verification/x.jpg'));
        $this->assertNull(StorefrontResponsiveImages::source('/storage/products/%2e%2e/x.jpg'));
        $this->assertSame('products/x.jpg', StorefrontResponsiveImages::source('/storage/products/x.jpg'));
        $this->assertSame('',StorefrontResponsiveImages::srcset('/storage/products/not-present-test.jpg'));
    }
}
