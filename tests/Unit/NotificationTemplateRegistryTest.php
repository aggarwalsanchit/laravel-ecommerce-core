<?php
namespace Tests\Unit;
use App\Services\{NotificationTemplates,GuestOrderEmails};
use PHPUnit\Framework\TestCase;
class NotificationTemplateRegistryTest extends TestCase {
 public function test_registry_contains_security_and_order_events_with_valid_keys():void {
  $events=NotificationTemplates::events();
  foreach(array_keys(NotificationTemplates::SECURITY) as $key)$this->assertArrayHasKey($key,$events);
  foreach(array_keys(GuestOrderEmails::EVENTS) as $key)$this->assertArrayHasKey('order_'.$key,$events);
  foreach(array_keys($events) as $key)$this->assertLessThanOrEqual(40,strlen($key));
 }
 public function test_order_event_mapping():void {
  $this->assertSame('order_placed',NotificationTemplates::orderEvent('Order placed','Any message'));
  $this->assertSame('order_confirmed',NotificationTemplates::orderEvent('Order status updated','Order status: confirmed'));
  $this->assertSame('order_paid',NotificationTemplates::orderEvent('Payment status updated','Payment status: paid'));
  $this->assertNull(NotificationTemplates::orderEvent('Other','Message'));
 }
}
