<?php
namespace App\Services;

final class PhaseOneGatewayPolicy
{
    public static function permits(string $environment, bool $hostedDemo, string $key): bool
    {
        // Never permit live credentials in this release, even on localhost.
        if (str_starts_with($key, 'rzp_live_')) return false;
        // Existing automated tests may use synthetic gateway identifiers.
        if ($environment === 'testing') return true;
        if (!str_starts_with($key, 'rzp_test_')) return false;
        return in_array($environment, ['local', 'staging'], true)
            || ($environment === 'production' && $hostedDemo);
    }
}
