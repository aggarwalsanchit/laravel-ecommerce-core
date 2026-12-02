@php
    $shippingTotal = array_sum(array_column($shipping,'fee'));
    $summarySubtotal = $subtotal ?? array_sum(array_map(fn($l)=>$l['paise']*$l['qty'],$lines));
    $summaryDiscount = $discount ?? 0;
@endphp
<aside class="checkout-aside"><div class="checkout-card"><h2>Order summary</h2>
@foreach($lines as $line)
<div class="checkout-line">
@if(!empty($line['image']))<img src="{{ asset('storage/'.ltrim($line['image'],'/')) }}" alt="{{ $line['name'] }}" loading="lazy">@else<div class="checkout-placeholder" aria-hidden="true"></div>@endif
<div class="line-name"><strong>{{ $line['name'] }}</strong><div class="checkout-muted">Qty {{ $line['qty'] }}</div></div><strong>₹{{ number_format($line['paise']*$line['qty']/100,2) }}</strong></div>
@endforeach
<div class="checkout-amount mt-3"><span>Subtotal</span><span>₹{{ number_format($summarySubtotal/100,2) }}</span></div>
@if($summaryDiscount)<div class="checkout-amount"><span>Discount</span><span>− ₹{{ number_format($summaryDiscount/100,2) }}</span></div>@endif
@foreach($shipping as $shipmentQuote)<div class="checkout-amount"><span>Shipping · {{ $shipmentQuote['name'] }}</span><span>₹{{ number_format($shipmentQuote['fee']/100,2) }}</span></div>@endforeach
<div class="checkout-amount checkout-total"><span>Estimated payable</span><span>₹{{ number_format(($summarySubtotal-$summaryDiscount+$shippingTotal)/100,2) }}</span></div>
<p class="checkout-muted mt-3">Stock, discounts and shipping are checked before an order is finalized. No tax calculation is configured.</p>
</div></aside>
