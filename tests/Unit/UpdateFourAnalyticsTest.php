<?php
namespace Tests\Unit;
use App\Services\EngagementDimensions;
use PHPUnit\Framework\TestCase;
final class UpdateFourAnalyticsTest extends TestCase {
 public function test_only_changed_dimensions_count():void {
  self::assertSame(['variant_select','color_select'],EngagementDimensions::selections(1,3,2,3));
  self::assertSame(['variant_select','size_select'],EngagementDimensions::selections(2,3,2,4));
  self::assertSame(['variant_select','color_select','size_select'],EngagementDimensions::selections(1,3,2,4));
  self::assertSame(['variant_select'],EngagementDimensions::selections(1,3,null,null));
 }
 public function test_quantity_delta_is_not_an_add_to_cart_action():void {
  self::assertSame(['cart_qty_increase',3],EngagementDimensions::cartDelta(2,5));
  self::assertSame(['cart_qty_decrease',2],EngagementDimensions::cartDelta(5,3));
  self::assertNull(EngagementDimensions::cartDelta(3,3));
 }
 public function test_duplicate_labels_and_renames():void {
  $labels=EngagementDimensions::labels(['category'=>['1: Shoes','1: Shoes','2: Clothing'],'invalid'=>['ignore'],'size'=>null],null);
  self::assertSame(['All activity'],$labels['all']);self::assertSame(['1: Shoes','2: Clothing'],$labels['category']);self::assertArrayNotHasKey('invalid',$labels);
  self::assertSame(EngagementDimensions::key('brand','10: Old'),EngagementDimensions::key('brand','10: New'));
  self::assertNotSame(EngagementDimensions::key('attribute','10: Material = Cotton'),EngagementDimensions::key('attribute','10: Material = Wool'));
 }
}
