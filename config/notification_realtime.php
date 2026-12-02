<?php
return [
 'enabled' => env('NOTIFICATION_REALTIME_ENABLED', false),
 'app_id' => env('REVERB_APP_ID'),
 'key' => env('REVERB_APP_KEY'),
 'secret' => env('REVERB_APP_SECRET'),
 'host' => env('REVERB_HOST', '127.0.0.1'),
 'port' => (int) env('REVERB_PORT', 8080),
 'scheme' => env('REVERB_SCHEME', 'http'),
 'browser_host' => env('NOTIFICATION_WS_HOST', 'localhost'),
 'browser_port' => (int) env('NOTIFICATION_WS_PORT', 8080),
 'browser_tls' => env('NOTIFICATION_WS_TLS', false),
];
