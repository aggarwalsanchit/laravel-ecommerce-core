<?php
namespace Tests\Unit;
use App\Services\OrderWorkflow;
use PHPUnit\Framework\TestCase;
final class OrderWorkflowPolicyTest extends TestCase {
 public function test_only_fully_paid_online_orders_can_advance(): void {
  self::assertTrue(OrderWorkflow::onlineFulfillmentAllowed('paid'));
  foreach (['pending','unpaid','failed','partially_refunded','refunded'] as $status) self::assertFalse(OrderWorkflow::onlineFulfillmentAllowed($status));
 }
 public function test_forward_transitions_are_explicit(): void {
  self::assertSame('confirmed', OrderWorkflow::NEXT['pending']);
  self::assertSame('delivered', OrderWorkflow::NEXT['out_for_delivery']);
  self::assertArrayNotHasKey('delivered', OrderWorkflow::NEXT);
 }
}
