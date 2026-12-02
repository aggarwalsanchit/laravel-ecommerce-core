<?php
return [
    'eligibility_days' => max(0, min(30, (int) env('SETTLEMENT_ELIGIBILITY_DAYS', 7))),
    // Route test mode calls provider test APIs only; simulation never calls a transfer API.
    'route_test_enabled' => (bool) env('ROUTE_TEST_ENABLED', false),
    'simulation_enabled' => (bool) env('SETTLEMENT_SIMULATION_ENABLED', false),
];
