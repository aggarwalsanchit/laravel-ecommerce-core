<?php
namespace App\Services;

use App\Models\Vendor\Shop;
use InvalidArgumentException;

class CommissionService
{
    public function calculate(
        Shop $shop,
        int $amountInPaise
    ): array {

        if ($amountInPaise < 0) {
            throw new InvalidArgumentException(
                'Order amount cannot be negative.'
            );
        }

        $terms = app(ShopBillingService::class)->terms($shop);
        $rate = $terms['commission_rate'];

        if ($rate < 0 || $rate > 100) {
            throw new InvalidArgumentException(
                'Invalid commission rate.'
            );
        }

        $commission = intdiv(
            ($amountInPaise * $rate) + 50,
            100
        );

        return [
            'billing_model' => $terms['billing_model'],
            'subscription_id' => $terms['subscription_id'],
            'shop_id' => $shop->id,
            'vendor_type' => $shop->vendor_type,
            'commission_rate' => $rate,
            'order_amount' => $amountInPaise,
            'commission_amount' => $commission,
            'seller_earning' => $amountInPaise - $commission,
            'requires_payout' => $shop->isThirdParty(),
        ];
    }
}
