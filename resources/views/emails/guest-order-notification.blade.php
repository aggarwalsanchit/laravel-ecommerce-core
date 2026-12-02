<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $title }}</title></head><body>
<h1>{{ $title }}</h1><p style="white-space:pre-line;line-height:1.6">{{ $messageText }}</p>
@if(!empty($tracking))
<p>Order number: {{ $orderNumber }}</p>
<p><a href="{{ $tracking }}" style="display:inline-block;background:#39765b;color:white;padding:12px 20px;text-decoration:none;border-radius:5px">Track My Order</a></p>
<p>This private link expires in 24 hours. Request a fresh link using your order number and verified email.</p>
@endif
<p>Visit the marketplace using your original checkout browser or your saved guest recovery code to view your order.</p>
<p><a href="{{ rtrim(config('app.url'), '/') }}/guest-orders">Guest orders</a></p>
<p>If you did not place an order, you may ignore this message.</p>
</body></html>
