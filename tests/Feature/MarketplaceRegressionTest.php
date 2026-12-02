<?php
namespace Tests\Feature;

use App\Http\Controllers\Frontend\GuestCheckoutController;
use App\Http\Controllers\Vendor\VendorProductController;
use App\Http\Middleware\{AdminMiddleware,VendorMiddleware,SecurityHeaders};
use App\Models\{Order,Product,Vendor};
use App\Models\Vendor\Shop;
use App\Services\{BasicShipping,CheckoutCouponService,InventoryMovementService,NotificationOutbox,OrderCancellation,RazorpayService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Isolated contract tests; no production migrations, network or real mail. */
final class MarketplaceRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'regression_memory', 'database.connections.regression_memory'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true], 'mail.default'=>'array','session.driver'=>'array','cache.default'=>'array','queue.default'=>'sync']);
        DB::purge('regression_memory');
        config(['razorpay.enabled'=>true,'razorpay.key'=>'test_key','razorpay.secret'=>'test_secret','razorpay.webhook_secret'=>'test_webhook','order_notifications.email_enabled'=>false]);
    }

    public function test_anonymous_panel_requests_are_denied(): void
    {
        $request=Request::create('/admin','GET',[],[],[],['HTTP_ACCEPT'=>'application/json']);
        foreach ([AdminMiddleware::class,VendorMiddleware::class] as $middleware) {
            $response=app($middleware)->handle($request,fn()=>response('unexpected'));
            self::assertSame(401,$response->getStatusCode());
        }
    }

    public function test_vendor_cannot_edit_another_shops_product(): void
    {
        $vendor=new Vendor(['shop_id'=>1,'is_active'=>true]);
        $vendor->id=10;
        $vendor->setRelation('shop',new Shop(['account_status'=>'verified']));
        $this->actingAs($vendor,'vendor');
        $product=new Product(); $product->shop_id=2;
        $this->expectException(HttpException::class);
        try { app(VendorProductController::class)->edit($product); }
        catch (HttpException $e) { self::assertSame(403,$e->getStatusCode()); throw $e; }
    }

    public function test_guest_without_secret_cannot_access_order(): void
    {
        $order=new Order(); $order->id=1;
        self::assertFalse(GuestCheckoutController::owns($order));
        $this->withSession(['guest_order_secret'=>str_repeat('a',64)]);
        $order->user_id=10;
        self::assertFalse(GuestCheckoutController::owns($order));
    }

    public function test_guest_secret_is_scoped_to_mapped_order(): void
    {
        Schema::create('guest_checkouts',function(Blueprint $t){$t->string('token')->primary();$t->string('secret_hash');});
        Schema::create('guest_checkout_orders',function(Blueprint $t){$t->string('token');$t->unsignedBigInteger('order_id');});
        $secret=str_repeat('a',64);
        DB::table('guest_checkouts')->insert(['token'=>'fixture','secret_hash'=>hash('sha256',$secret)]);
        DB::table('guest_checkout_orders')->insert(['token'=>'fixture','order_id'=>1]);
        $this->withSession(['guest_order_secret'=>$secret]);
        $order=new Order(); $order->id=1;
        self::assertTrue(GuestCheckoutController::owns($order));
        $order->id=2;
        self::assertFalse(GuestCheckoutController::owns($order));
        $order->id=1;
        $this->withSession(['guest_order_secret'=>str_repeat('b',64)]);
        self::assertFalse(GuestCheckoutController::owns($order));
    }

    public function test_private_response_headers(): void
    {
        $response=app(SecurityHeaders::class)->handle(Request::create('/guest-orders','GET'),fn()=>response('fixture'));
        self::assertSame('nosniff',$response->headers->get('X-Content-Type-Options'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_shipping_threshold(): void
    {
        $shop=new Shop(); $shop->shipping_fee_paise=5000; $shop->free_shipping_threshold_paise=100000;
        self::assertSame(5000,BasicShipping::fee($shop,99999));
        self::assertSame(0,BasicShipping::fee($shop,100000));
        $shop->free_shipping_threshold_paise=null;
        self::assertSame(5000,BasicShipping::fee($shop,200000));
    }

    public function test_inventory_deduction_requires_transaction(): void
    {
        $this->expectException(\LogicException::class);
        app(InventoryMovementService::class)->deduct(new Product(),null,1,1);
    }

    public function test_coupon_redemption_requires_transaction(): void
    {
        $this->expectException(\LogicException::class);
        app(CheckoutCouponService::class)->redeem(['discount'=>new \App\Models\Discount()],1,1);
    }

    public function test_exchange_and_shipped_orders_cannot_be_cancelled_by_normal_service(): void
    {
        $order=new Order(['source'=>'exchange','status'=>'pending','fulfillment_status'=>'unfulfilled']);
        self::assertFalse(app(OrderCancellation::class)->eligible($order,true));
        $order->source='web'; $order->status='shipped';
        self::assertFalse(app(OrderCancellation::class)->eligible($order,true));
    }

    public function test_razorpay_requires_all_credentials(): void
    {
        self::assertTrue(app(RazorpayService::class)->enabled());
        config(['razorpay.webhook_secret'=>'']);
        self::assertFalse(app(RazorpayService::class)->enabled());
    }

    public function test_webhook_rejects_bad_signature_and_signed_invalid_json(): void
    {
        $body='{invalid';
        $this->call('POST','/webhooks/razorpay',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_X_RAZORPAY_SIGNATURE'=>'invalid'],$body)->assertForbidden();
        $this->call('POST','/webhooks/razorpay',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_X_RAZORPAY_SIGNATURE'=>hash_hmac('sha256',$body,'test_webhook')],$body)->assertStatus(400);
    }

    public function test_duplicate_outbox_event_does_not_reset_delivery(): void
    {
        $migration=require database_path('migrations/2026_12_01_120000_create_notification_email_deliveries.php');
        $migration->up();
        NotificationOutbox::add('order',['fixture'=>1],'same-event');
        DB::table('notification_email_deliveries')->update(['status'=>'sent','attempts'=>2]);
        NotificationOutbox::add('order',['fixture'=>2],'same-event');
        self::assertSame(1,DB::table('notification_email_deliveries')->count());
        $row=DB::table('notification_email_deliveries')->first();
        self::assertSame('sent',$row->status);
        self::assertSame(2,(int)$row->attempts);
        self::assertSame(['fixture'=>1],json_decode($row->payload,true));
    }
}
