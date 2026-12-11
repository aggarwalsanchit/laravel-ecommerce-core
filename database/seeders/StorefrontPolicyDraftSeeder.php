<?php
namespace Database\Seeders;

use App\Models\CmsPage;
use Illuminate\Database\Seeder;

class StorefrontPolicyDraftSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            ['terms-and-conditions', 'Terms and Conditions', 'DRAFT — administrator review required before publication.
Identify the marketplace operator and seller responsibilities. Explain ordering, pricing, payments, delivery, cancellation, exchanges, refunds, disputes and applicable consumer rights. Confirm actual practices and applicable law before publishing.', 'DRAFT — administrator review required before publication.

## Marketplace and sellers
The marketplace provides a storefront for products offered by participating shops. The product page identifies the seller. Product information, prices and stock may change before an order is confirmed.

## Accounts and orders
Provide accurate contact and delivery information. Keep account credentials secure. Review your selected products, variants, quantities, charges and delivery address before submitting an order. Guest checkout may be available.

## Payments and offers
Available payment methods and applicable charges are displayed at checkout. Offers are subject to eligibility, dates and usage limits. Payment and order confirmation depend on successful processing under the applicable payment method.

## Delivery and after-sales support
Delivery arrangements, cancellation, exchanges and refunds are subject to the applicable shop and order policies and mandatory consumer rights. Contact support with your order reference if you experience a problem.

## Operator and disputes
[Insert legal operator name, address, contact details, effective date and applicable dispute procedure before publication.] Nothing in these terms is intended to restrict mandatory consumer rights.'],
            ['privacy-policy', 'Privacy Policy', 'DRAFT — administrator review required before publication.
Describe the operator, information collected, purposes, sharing with sellers and payment providers, retention, cookies, customer rights and privacy contact. Confirm actual practices and applicable law before publishing.', 'DRAFT — administrator review required before publication.

## Information we collect
The storefront may collect account and contact information, delivery and billing addresses, order records, cart and product interaction events, reviews, and stock-alert subscriptions when you use the relevant features.

## How information is used
Information supports account access, order processing, delivery, customer support, security, review moderation and product analytics. Stock-alert subscribers receive messages about requested products.

## Sharing and payments
Relevant order information may be shared with the fulfilling seller and service providers needed to process payments, deliver orders or send email. Payment methods may redirect to a payment provider. Never send card security codes or passwords to support.

## Cookies and preferences
The storefront uses session and cart mechanisms to support navigation and shopping. [Confirm actual cookie categories, analytics providers and preference controls.]

## Retention and your choices
[Specify retention periods, rights request procedures, privacy contact, operator identity, effective date and applicable jurisdiction before publication.]'],
            ['shipping-policy', 'Shipping and Delivery Policy', 'DRAFT — administrator review required before publication.
Shipping charges are calculated separately for each shop. Applicable free-shipping thresholds and charges are shown at checkout. Delivery tracking is available when the seller supplies tracking details. Confirm delivery areas, estimated delivery times and support arrangements before publishing.', 'DRAFT — administrator review required before publication.

## Delivery charges
Shipping charges and applicable free-shipping thresholds are shown at checkout when available. Orders from different shops may have separate delivery arrangements.

## Delivery and tracking
Provide a complete delivery address. Tracking information is available when the seller supplies it. Contact support with your order reference for delivery issues.

## Delivery coverage
[Confirm service areas, delivery estimates, dispatch schedules, duties and taxes before publication.]'],
            ['cancellation-policy', 'Order Cancellation Policy', 'DRAFT — administrator review required before publication.
Cancellation eligibility depends on order status and payment status. Customers may request cancellation before packing, subject to payment checks. Contact support for paid orders or unresolved payments. Confirm refund handling, timelines and applicable consumer rights before publishing.', 'DRAFT — administrator review required before publication.

## Requesting cancellation
Cancellation eligibility depends on order and payment status. Contact support for paid orders or unresolved payments. Provide the order reference and reason for the request.

## Payment handling
[Confirm cancellation windows, approved refund methods and processing timelines before publication.] Mandatory consumer rights remain applicable.'],
            ['exchange-policy', 'Product Exchange Policy', 'DRAFT — administrator review required before publication.
Exchange availability depends on the shop and product settings. Eligible paid and delivered order items may be exchanged within the applicable shop window, subject to inspection. Replacement products must belong to the same shop and have equal or higher value than the eligible purchase credit. Any difference is payable using available payment methods. Confirm operational readiness and consumer rights before publishing.', 'DRAFT — administrator review required before publication.

## Eligibility
Exchange availability depends on shop and product settings. Eligible paid and delivered items may be exchanged within the applicable shop window, subject to inspection.

## Replacement products
Replacement products must belong to the same shop and have equal or higher value than the eligible purchase credit. Any difference is payable through available payment methods.

## Requesting an exchange
[Confirm the request process, eligible conditions, shipping responsibilities and applicable consumer rights before publication.]'],
            ['return-refund-policy', 'Return and Refund Policy', 'DRAFT — administrator review required before publication.
General customer return and refund workflows are planned for Phase 2. Existing payment refund and cancellation support must be reviewed separately. Define applicable statutory rights, defective goods remedies, refund methods, timelines and support procedures before publication. Do not use this draft to deny legally required remedies.', 'DRAFT — administrator review required before publication.

## Requesting assistance
Contact support with the order reference and details of the issue. Keep relevant product and delivery information available.

## Eligibility and refunds
[Confirm return windows, product conditions, defective goods remedies, refund methods, shipping costs and processing timelines before publication. General return and refund workflows are not yet verified as operational.]

## Consumer rights
Nothing in this policy is intended to deny remedies required by applicable law.'],
            ['seller-policy', 'Seller and Vendor Policy', 'DRAFT — administrator review required before publication.
Sellers must provide accurate business and product information, complete verification, maintain inventory, fulfill orders and comply with applicable law. Define prohibited products, customer support, dispute resolution, account suspension and seller obligations before publishing.', 'DRAFT — administrator review required before publication.

## Seller responsibilities
Sellers must provide accurate business and product information, complete required verification, maintain inventory and fulfill accepted orders.

## Customer support
Sellers are responsible for assisting with their products and orders according to applicable marketplace procedures and consumer rights.

## Marketplace rules
[Confirm prohibited items, dispute handling, suspension procedures, seller obligations and legal operator details before publication.]'],
            ['commission-policy', 'Commission and Subscription Policy', 'DRAFT — administrator review required before publication.
Marketplace billing may use per-sale commission or subscription plans according to the approved shop billing configuration. Platform-owned shops are exempt from marketplace commission. Confirm rates, billing cycles, taxes, renewal, cancellation, refunds and settlement arrangements before publishing. Do not promise automated payouts until verified.', 'DRAFT — administrator review required before publication.

## Billing model
Marketplace billing may use per-sale commission or subscription plans according to the approved shop billing configuration. Platform-owned shops are exempt from marketplace commission.

## Charges and settlements
[Confirm rates, taxes, billing cycles, renewal, cancellation, refund and settlement arrangements before publication. Automated payouts must not be promised until verified.]'],
        ];
        foreach ($pages as [$slug, $title, $previous, $body]) {
            $page = CmsPage::firstOrCreate(['slug' => $slug], [
                'title' => $title, 'body' => $body,
                'meta_description' => $title, 'is_published' => false,
            ]);
            if (!$page->is_published && $page->body === $previous) {
                $page->update(['body' => $body]);
            }
        }
    }
}
