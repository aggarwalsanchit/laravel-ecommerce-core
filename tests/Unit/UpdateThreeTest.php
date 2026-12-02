<?php
namespace Tests\Unit;
use App\Services\{GstDraftCalculation,CheckoutAddresses};
use PHPUnit\Framework\TestCase;
final class UpdateThreeTest extends TestCase {
 public function test_tax_draft_reconciles_paise():void {
  foreach(['cgst_sgst','cgst_utgst','igst'] as $type){$r=GstDraftCalculation::split(100003,1800,$type);self::assertSame($r['tax'],$r['cgst']+$r['sgst']+$r['utgst']+$r['igst']);self::assertSame($r['base']+$r['tax'],$r['total']);}
 }
 public function test_invalid_tax_draft_rejected():void {$this->expectException(\InvalidArgumentException::class);GstDraftCalculation::split(-1,1800,'igst');}
 public function test_distinct_billing_address_preserved():void {$a=CheckoutAddresses::hydrate(['country'=>['name'=>'India'],'state'=>['name'=>'Punjab'],'billing'=>['country'=>['name'=>'India'],'state'=>['name'=>'Delhi']]]);self::assertSame('Punjab',$a->state->name);self::assertSame('Delhi',$a->billing->state->name);}
}
