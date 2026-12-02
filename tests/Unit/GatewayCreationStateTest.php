<?php
namespace Tests\Unit;

use App\Models\OrderPayment;
use PHPUnit\Framework\TestCase;

final class GatewayCreationStateTest extends TestCase
{
    public function test_missing_marker_does_not_imply_uncertainty(): void
    {
        self::assertFalse((new OrderPayment())->gatewayCreationUncertain());
        self::assertFalse((new OrderPayment(['gateway_response'=>['other'=>'value']]))->gatewayCreationUncertain());
    }

    public function test_uncertain_creation_is_identifiable(): void
    {
        self::assertTrue((new OrderPayment(['gateway_response'=>['order_creation_uncertain'=>true]]))->gatewayCreationUncertain());
    }
}
