<?php
namespace Tests\Unit;
use App\Services\PhaseOneGatewayPolicy;
use PHPUnit\Framework\TestCase;

class PhaseOneGatewayPolicyTest extends TestCase
{
    public function test_live_keys_are_never_permitted(): void
    {
        foreach (['local','testing','staging','production'] as $env) {
            $this->assertFalse(PhaseOneGatewayPolicy::permits($env,true,'rzp_live_example'));
        }
    }
    public function test_hosted_demo_requires_explicit_opt_in(): void
    {
        $this->assertFalse(PhaseOneGatewayPolicy::permits('production',false,'rzp_test_example'));
        $this->assertTrue(PhaseOneGatewayPolicy::permits('production',true,'rzp_test_example'));
        $this->assertFalse(PhaseOneGatewayPolicy::permits('production',true,'unknown'));
        $this->assertTrue(PhaseOneGatewayPolicy::permits('local',false,'rzp_test_example'));
    }
}
