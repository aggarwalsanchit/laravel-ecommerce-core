<?php
return ['batch_limit' => max(1,min(50,(int)env('NOTIFICATION_EMAIL_BATCH_LIMIT',15))), 'interval_ms' => max(1000,min(5000,(int)env('NOTIFICATION_EMAIL_INTERVAL_MS',1500))), 'email_enabled' => env('ORDER_NOTIFICATION_EMAIL_ENABLED', false), 'guest_email_enabled' => env('GUEST_ORDER_EMAIL_ENABLED', false), 'attach_pdf' => env('ORDER_EMAIL_ATTACH_PDF', true)];
