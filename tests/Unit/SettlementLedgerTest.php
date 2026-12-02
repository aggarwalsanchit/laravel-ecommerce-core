<?php
namespace Tests\Unit;

use App\Services\SettlementLedger;
use Tests\TestCase;

class SettlementLedgerTest extends TestCase
{
    private function row(array $changes = []): object
    {
        return (object) array_replace([
            'currency'=>'INR','vendor_type'=>'third_party','account_status'=>'verified','source'=>'storefront',
            'refund_pending'=>0,'exchange_review'=>0,'bank_review'=>0,'refunded_amount'=>'0.00',
            'status'=>'delivered','payment_status'=>'paid','paid_amount'=>'1000.00','grand_total'=>'1000.00',
            'seller_paise'=>90000,'commission_paise'=>10000,'delivered_at'=>now()->subDays(8)->toDateTimeString(),
        ], $changes);
    }
    public function test_eligibility_rules(): void
    {
        config(['settlements.eligibility_days'=>7]);
        $ledger = new SettlementLedger();
        $this->assertSame('Eligible for review', $ledger->state($this->row()));
        $this->assertSame('Pending eligibility', $ledger->state($this->row(['delivered_at'=>now()->subDays(2)->toDateTimeString()])));
        $this->assertSame('Pending eligibility', $ledger->state($this->row(['status'=>'confirmed'])));
        $this->assertSame('Awaiting payment', $ledger->state($this->row(['payment_status'=>'unpaid','paid_amount'=>0])));
        foreach ([['refunded_amount'=>'100.00'],['refund_pending'=>1],['exchange_review'=>1],['bank_review'=>1],['seller_paise'=>89999],['account_status'=>'suspended']] as $change) {
            $this->assertSame('Review', $ledger->state($this->row($change)));
        }
    }
    public function test_simulation_requires_explicit_test_configuration(): void
    {
        $ledger = new SettlementLedger();
        config(['settlements.simulation_enabled'=>false,'razorpay.key'=>'rzp_test_example']);
        $this->assertFalse($ledger->simulationEnabled());
        config(['settlements.simulation_enabled'=>true,'razorpay.key'=>'rzp_live_example']);
        $this->assertFalse($ledger->simulationEnabled());
        config(['razorpay.key'=>'rzp_test_example']);
        $this->assertTrue($ledger->simulationEnabled());
    }
}
