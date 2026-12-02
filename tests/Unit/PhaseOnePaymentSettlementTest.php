<?php
namespace Tests\Unit;

use App\Services\{CheckoutReservations, PaymentPreferences, RouteTestTransfers, SettlementLedger};
use App\Models\OrderPayment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class PhaseOnePaymentSettlementTest extends TestCase
{
    public function test_test_only_payment_and_route_gates(): void
    {
        config(['settlements.route_test_enabled'=>true,'razorpay.key'=>'rzp_live_example','razorpay.secret'=>'example']);
        $this->assertFalse(PaymentPreferences::multiShopTestEnabled());
        $this->assertFalse(app(RouteTestTransfers::class)->enabled());
        config(['razorpay.key'=>'rzp_test_example']);
        $this->assertTrue(PaymentPreferences::multiShopTestEnabled());
        $this->assertTrue(app(RouteTestTransfers::class)->enabled());
        config(['settlements.route_test_enabled'=>false]);
        $this->assertFalse(app(RouteTestTransfers::class)->enabled());
    }

    public function test_shared_reference_is_not_a_second_gateway_transaction(): void
    {
        $p=new OrderPayment(['transaction_id'=>null,'shared_gateway_payment_id'=>'pay_shared']);
        $this->assertSame('pay_shared',$p->display_transaction_id);
        $this->assertNull($p->transaction_id);
    }

    public function test_review_and_recorded_settlements_are_not_eligible_again(): void
    {
        config(['settlements.eligibility_days'=>7]);
        $row=['currency'=>'INR','vendor_type'=>'third_party','account_status'=>'verified','source'=>'storefront','financial_review'=>0,'refund_pending'=>0,'exchange_review'=>0,'bank_review'=>0,'refunded_amount'=>0,'status'=>'delivered','payment_status'=>'paid','paid_amount'=>'1000.00','grand_total'=>'1000.00','seller_paise'=>90000,'commission_paise'=>10000,'delivered_at'=>now()->subDays(8)->toDateTimeString(),'simulation_reference'=>null,'route_reference'=>null];
        $ledger=app(SettlementLedger::class);
        $this->assertSame('Eligible for review',$ledger->state((object)$row));
        $this->assertSame('Review',$ledger->state((object)array_replace($row,['financial_review'=>1])));
        $this->assertSame('Simulated only',$ledger->state((object)array_replace($row,['simulation_reference'=>'sim-1'])));
        $this->assertSame('Route test recorded',$ledger->state((object)array_replace($row,['route_reference'=>'route-1'])));
    }

    public function test_reservation_holds_are_scoped_and_released_atomically(): void
    {
        config(['database.default'=>'payment_reservation_test','database.connections.payment_reservation_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::purge('payment_reservation_test');
        Schema::create('checkout_stock_reservations',function(Blueprint $t){$t->id();$t->string('attempt_id');$t->unsignedBigInteger('product_id');$t->unsignedBigInteger('variant_key');$t->unsignedInteger('quantity');$t->timestamp('created_at');$t->unique(['attempt_id','product_id','variant_key']);});
        $service=app(CheckoutReservations::class);
        DB::transaction(function()use($service){
            $service->hold('a',['tracked'=>true,'id'=>1,'variant_id'=>2,'qty'=>3]);
            $service->hold('b',['tracked'=>true,'id'=>1,'variant_id'=>2,'qty'=>2]);
            $service->hold('a',['tracked'=>true,'id'=>1,'variant_id'=>3,'qty'=>4]);
            $this->assertSame(5,CheckoutReservations::held(1,2));
            $service->release('a');
            $this->assertSame(2,CheckoutReservations::held(1,2));
            $this->assertSame(0,CheckoutReservations::held(1,3));
        });
        DB::disconnect('payment_reservation_test');
    }
}
