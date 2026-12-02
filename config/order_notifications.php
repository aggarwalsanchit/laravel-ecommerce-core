<?php
return ['email_enabled' => env('ORDER_NOTIFICATION_EMAIL_ENABLED', false), 'guest_email_enabled' => env('GUEST_ORDER_EMAIL_ENABLED', false), 'attach_pdf' => env('ORDER_EMAIL_ATTACH_PDF', true)];
