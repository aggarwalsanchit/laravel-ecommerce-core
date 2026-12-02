# Phase 2 — proposed implementation sequence

Do not remove existing advanced code. Inspect actual current source before each patch; preserve Boron admin/vendor UI, existing storefront and tenant boundaries. Deliver full replacement files and cumulative pending/deployment docs. This sequence is a proposal, not implemented features.

| Module | Scope and acceptance gate |
|---|---|
| 2.1 | Resolve Phase 1 runtime failures; isolated MySQL, security and payment tests. |
| 2.2 | Payment attempt ledger, lost gateway references, late capture/manual resolution, idempotent reconciliation; no unsafe auto-cancellation. |
| 2.3 | Recurring subscription missed-charge recovery, terminal mandate replacement and abandoned authorization; test signed events and duplicate charges. |
| 2.4 | Subscription full/partial refunds, entitlement and mandate cancellation; verify remote outcomes and audit history. |
| 2.5 | Vendor-specific gateway routing, immutable account snapshots, credential rotation, verification, webhooks and refunds; distinguish platform collection and direct collection. |
| 2.6 | Seller earnings and immutable integer-paise wallet ledger, commission receivables, COD vs online, owned-store exemption, refund adjustments and reconciliation. |
| 2.7 | Settlements and payouts, eligibility after delivery/return window, approval, idempotency and actual provider confirmation; no fabricated payout success. |
| 2.8 | Advanced shipping zones/PIN serviceability, weight/dimensions, shipping methods, courier integrations, tracking and RTO. |
| 2.9 | Returns/refunds and advanced exchange recovery, inspection, partial quantities and financial/stock reconciliation. |
| 2.10 | Notification business/in-app deduplication, retention, interrupted delivery review, queue recovery, optional realtime and template improvements. |
| 2.11 | Advanced website/shop settings, media orphan cleanup, SEO scalability, analytics and subscription priority merchandising. |
| 2.12 | Final performance, security, integration and deployment regression gates. |

Financial modules depend on verified payment identity, tenant ownership, database transactions and idempotent event processing. Wallets precede payouts. No live money or destructive migrations until tests pass. Existing detailed PAYMENT_PENDING_TASKS.md, NOTIFICATION_PENDING_TASKS.md, SHIPPING_PENDING_TASKS.md and WEBSITE_SETTINGS_PENDING_TASKS.md remain authoritative for open items; no item is closed merely by this roadmap.
