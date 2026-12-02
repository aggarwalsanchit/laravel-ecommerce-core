<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $title }}</title></head>
<body style="margin:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#20242b">
<table role="presentation" width="100%" cellspacing="0" cellpadding="20"><tr><td align="center">
<table role="presentation" width="100%" style="max-width:560px;background:#fff;border-radius:8px" cellspacing="0" cellpadding="24">
<tr><td style="background:#172033;color:white;font-size:20px;font-weight:bold">{{ config('app.name') }}</td></tr>
<tr><td><h1 style="font-size:22px;margin:0 0 16px">{{ $title }}</h1><p style="white-space:pre-line;line-height:1.6">{{ $messageText }}</p><p>Order reference: <strong>{{ $orderNumber }}</strong></p><p>Sign in to your account to review your order.</p></td></tr>
<tr><td style="font-size:12px;color:#666;border-top:1px solid #ddd">This is an automated transactional notification from {{ config('app.name') }}.</td></tr>
</table></td></tr></table></body></html>
