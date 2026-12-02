@php
    $shippingFee = (int) $seller->shipping_fee_paise;
    $freeThreshold = $seller->free_shipping_threshold_paise;
@endphp
<div class="mt-4 border rounded-lg p-3 text-sm text-gray-700 space-y-1">
    <p class="font-semibold">{{ $seller->store_type_label }} · Verified shop</p>
    <p>Shop shipping: {{ $shippingFee === 0 ? 'Free' : '₹'.number_format($shippingFee / 100, 2) }}</p>
    @if($shippingFee > 0 && $freeThreshold !== null)
        <p>Free shipping on this shop's merchandise subtotal of ₹{{ number_format($freeThreshold / 100, 2) }} or more, before discounts.</p>
    @endif
    @if($seller->accepts_cod)
        <p>Shop accepts cash on delivery, subject to platform and checkout availability.</p>
    @endif
    @if($seller->exchanges_enabled && ($exchangeProduct === null || $exchangeProduct->exchange_eligible))
        <p>Exchange requests within {{ (int) $seller->exchange_days }} days of delivery for eligible products and orders. Approval and inspection required.</p>
    @else
        <p>Standard exchange requests are not enabled for {{ $exchangeProduct === null ? 'this shop' : 'this product' }}.</p>
    @endif
    <p class="text-gray-500">Final charges and payment availability are confirmed at checkout.</p>
</div>
