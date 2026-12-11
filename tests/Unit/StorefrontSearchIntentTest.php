<?php
namespace Tests\Unit;
use App\Services\StorefrontSearchIntent;
use PHPUnit\Framework\TestCase;
final class StorefrontSearchIntentTest extends TestCase
{
    private const COLORS=[['id'=>1,'name'=>'Blue'],['id'=>2,'name'=>'Navy Blue'],['id'=>3,'name'=>'Red'],['id'=>4,'name'=>'Black']];
    private const SIZES=[['id'=>1,'name'=>'Medium','code'=>'M'],['id'=>2,'name'=>'XL','code'=>'XL'],['id'=>3,'name'=>'42','code'=>'42']];
    public function test_natural_language_color_size_and_budget():void
    {
        $i=StorefrontSearchIntent::parse('I’m looking for a blue jacket in size M under ₹2,000',self::COLORS,self::SIZES);
        self::assertSame(['jacket'],$i['tokens']);self::assertSame([1,2],$i['colorIds']);self::assertSame([1],$i['sizeIds']);self::assertEquals(1999.99,$i['max']);
    }
    public function test_size_before_product_and_numeric_size():void
    {
        self::assertSame([1],StorefrontSearchIntent::parse('M size jacket',self::COLORS,self::SIZES)['sizeIds']);
        self::assertSame([3],StorefrontSearchIntent::parse('jacket size 42',self::COLORS,self::SIZES)['sizeIds']);
        self::assertSame([],StorefrontSearchIntent::parse('jacket 42',self::COLORS,self::SIZES)['sizeIds']);
    }
    public function test_price_range_and_gender():void
    {
        $i=StorefrontSearchIntent::parse('show women’s suits between Rs. 1,000 and ₹3,000',self::COLORS,self::SIZES);
        self::assertSame(['women','suits'],$i['tokens']);self::assertEquals(1000,$i['min']);self::assertEquals(3000,$i['max']);
        self::assertTrue(StorefrontSearchIntent::parse('jackets between 3000 and 1000')['invalid']);
    }
    public function test_unknown_standard_size_remains_a_constraint():void
    { $i=StorefrontSearchIntent::parse('XXL jacket',self::COLORS,self::SIZES);self::assertSame(['xxl'],$i['sizeTerms']);self::assertSame([],$i['sizeIds']); }
    public function test_stock_and_short_budget():void
    { $i=StorefrontSearchIntent::parse('blue jackets in stock under 2k',self::COLORS,self::SIZES);self::assertSame('in',$i['stock']);self::assertEquals(1999.99,$i['max']);self::assertSame(['jackets'],$i['tokens']); }
}
