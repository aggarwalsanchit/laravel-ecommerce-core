<?php
namespace Tests\Unit;
use App\Services\{BillingReports,NotificationTemplates,NotificationPreferences,RecurringSubscriptionService};
use PHPUnit\Framework\TestCase;
class BillingUpdateTwoTest extends TestCase {
 public function test_csv_formula_cells_are_neutralized():void {
  foreach(['=1+1','+1','-1','@SUM(A1)','  =1+1',"\ttext"] as $value)self::assertSame("'".$value,BillingReports::cell($value));
  self::assertSame('10000',BillingReports::cell(10000));self::assertSame('Shop A',BillingReports::cell('Shop A'));
 }
 public function test_subscription_notifications_are_customizable_and_scoped():void {
  foreach(['Subscription payment confirmed','Subscription payment unsuccessful','Subscription renewal paid','Subscription cancellation requested','Subscription renewal needs attention','Subscription mandate ended','Subscription mandate active','Subscription mandate updated','Subscription period expired'] as $title){
   self::assertSame($title,NotificationTemplates::events()[NotificationTemplates::key($title)]);self::assertSame('subscription',NotificationPreferences::event($title));
  }
 }
 public function test_uncertain_mandate_is_not_terminal():void {
  self::assertSame(['cancelled','completed','expired'],RecurringSubscriptionService::TERMINAL);
  foreach(['creating','cancel_submitting','cancel_requested','active','pending','halted'] as $status)self::assertNotContains($status,RecurringSubscriptionService::TERMINAL);
 }
}
