<?php
return [
    // Phase 1 is a portfolio/staging release, not a live marketplace.
    'hosted_demo' => (bool) env('PHASE1_HOSTED_DEMO', false),
];
