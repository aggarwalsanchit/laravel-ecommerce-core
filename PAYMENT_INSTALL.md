# Razorpay checkout update
Apply marketplace_master_update.zip first, then this patch to the project root. Back up database and source.

Run composer install, php artisan optimize:clear, php artisan migrate, php artisan permission:cache-reset, php artisan view:cache, php artisan app:audit-routes.

Add to .env (do not commit secrets):
RAZORPAY_ENABLED=false
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=

Use Razorpay test keys and a separate webhook secret. Configure HTTPS webhook /webhooks/razorpay with payment.captured event and automatic capture in Razorpay. Set RAZORPAY_ENABLED=true only after configuring test credentials, then php artisan optimize:clear. Do not switch credentials while pending orders exist.

Checkout creates one order per shop and deducts inventory immediately. Pay each order from its detail page. Failed or abandoned payments remain pending; retry uses the same gateway order. Do not release stock or cancel manually while a gateway order can still be paid. No automatic expiry/refunds or subscription payments in this patch. Gateway create timeouts can leave unused remote orders; investigate in Razorpay dashboard. Payment confirmation requires captured amount, currency, gateway order ID and verified signature. Duplicate captured notifications are safe for the same payment. COD collection is manually confirmed by super admin after delivery. Billing snapshots are not settlement entries.

Test successful capture, abandoned payment retry, duplicate webhook, bad signature, wrong amount, other customer's order, COD delivery and collection, unpaid online fulfillment denial, and multi-shop checkout. Runtime testing unavailable here. Do not enable live mode until reservation expiry, refunds, reconciliation and end-to-end testing are complete. Existing order analytics count order creation, not paid purchases.
