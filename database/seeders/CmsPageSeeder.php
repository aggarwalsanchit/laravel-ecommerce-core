<?php
namespace Database\Seeders;

use App\Models\CmsPage;
use Illuminate\Database\Seeder;

class CmsPageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            ['about-us', 'About Us', 'Explore products from participating shops in our marketplace. Product information, availability and seller details are displayed on product pages.', 'Learn about our marketplace.', true],
            ['contact-us', 'Contact Us', 'For help with an order, please include your order reference when contacting support. Never send passwords, payment PINs or card security codes.', 'Contact our marketplace support team.', true],
            ['privacy-policy', 'Privacy Policy', "DRAFT — administrator review required before publication.\nDescribe the operator, information collected, purposes, sharing with sellers and payment providers, retention, cookies, customer rights and privacy contact. Confirm actual practices and applicable law before publishing.", 'Marketplace privacy policy.', false],
            ['terms-and-conditions', 'Terms and Conditions', "DRAFT — administrator review required before publication.\nIdentify the marketplace operator and seller responsibilities. Explain ordering, pricing, payments, delivery, cancellation, exchanges, refunds, disputes and applicable consumer rights. Confirm actual practices and applicable law before publishing.", 'Marketplace terms and conditions.', false],
            ["shipping-policy", "Shipping and Delivery Policy", "DRAFT — administrator review required before publication.\nShipping charges are calculated separately for each shop. Applicable free-shipping thresholds and charges are shown at checkout. Delivery tracking is available when the seller supplies tracking details. Confirm delivery areas, estimated delivery times and support arrangements before publishing.", "Shipping and Delivery Policy.", false],
            ["cancellation-policy", "Order Cancellation Policy", "DRAFT — administrator review required before publication.\nCancellation eligibility depends on order status and payment status. Customers may request cancellation before packing, subject to payment checks. Contact support for paid orders or unresolved payments. Confirm refund handling, timelines and applicable consumer rights before publishing.", "Order Cancellation Policy.", false],
            ["exchange-policy", "Product Exchange Policy", "DRAFT — administrator review required before publication.\nExchange availability depends on the shop and product settings. Eligible paid and delivered order items may be exchanged within the applicable shop window, subject to inspection. Replacement products must belong to the same shop and have equal or higher value than the eligible purchase credit. Any difference is payable using available payment methods. Confirm operational readiness and consumer rights before publishing.", "Product Exchange Policy.", false],
            ["return-refund-policy", "Return and Refund Policy", "DRAFT — administrator review required before publication.\nGeneral customer return and refund workflows are planned for Phase 2. Existing payment refund and cancellation support must be reviewed separately. Define applicable statutory rights, defective goods remedies, refund methods, timelines and support procedures before publication. Do not use this draft to deny legally required remedies.", "Return and Refund Policy.", false],
            ["seller-policy", "Seller and Vendor Policy", "DRAFT — administrator review required before publication.\nSellers must provide accurate business and product information, complete verification, maintain inventory, fulfill orders and comply with applicable law. Define prohibited products, customer support, dispute resolution, account suspension and seller obligations before publishing.", "Seller and Vendor Policy.", false],
            ["commission-policy", "Commission and Subscription Policy", "DRAFT — administrator review required before publication.\nMarketplace billing may use per-sale commission or subscription plans according to the approved shop billing configuration. Platform-owned shops are exempt from marketplace commission. Confirm rates, billing cycles, taxes, renewal, cancellation, refunds and settlement arrangements before publishing. Do not promise automated payouts until verified.", "Commission and Subscription Policy.", false],
        ];
        foreach ($pages as [$slug, $title, $body, $description, $published]) {
            CmsPage::firstOrCreate(['slug' => $slug], [
                'title' => $title, 'body' => $body,
                'meta_description' => $description, 'is_published' => $published,
            ]);
        }
    }
}
