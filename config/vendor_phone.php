<?php
return [
    // Phase 1: explicitly opt in only after Phase 2 acceptance.
    'enabled' => env('PHASE2_VENDOR_PHONE_OTP', false) && env('VENDOR_PHONE_OTP_ENABLED', false),
    'required' => env('PHASE2_VENDOR_PHONE_OTP', false) && env('VENDOR_PHONE_OTP_REQUIRED', false),
    'daily_limit' => min(10, max(0, (int) env('VENDOR_PHONE_OTP_DAILY_LIMIT', 10))),
    'api_key' => env('FIREBASE_PHONE_API_KEY'),
    'auth_domain' => env('FIREBASE_PHONE_AUTH_DOMAIN'),
    'project_id' => env('FIREBASE_PHONE_PROJECT_ID'),
    'app_id' => env('FIREBASE_PHONE_APP_ID'),
];
