# AJAX Update 2 (incremental)
Apply after Update 1 and AJAX refresh fix.

- Product listing scripts externalized for admin/vendor. Successful toggle/delete refreshes product table and statistics through existing JSON list endpoint.
- Admin product acceptance/rejection, admin/vendor stock adjustments, order status and shipping tracking use shared AJAX and server-confirmed JSON. Existing non-JS redirects retained.
- Vendor review script externalized; existing approve/reject/type/suspend/reactivate AJAX behavior retained (currently reloads after success). Document review forms retain normal submissions.
- Inventory filters and pagination use shared AJAX; preserve stock tab after adjustment.
- Product create/edit AJAX retained unchanged; bulk product actions, vendor review in-place refresh, document review AJAX and extraction of complex product editors remain pending.
- No payment, cancellation, refund, authorization or database schema changes.
- Full Laravel/browser integration testing not performed.
