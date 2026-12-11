# Vendor PAN and GSTIN checks
Install over the dual-map, autocomplete authentication and address-coordinate/PIN-code patches. Back up locally modified files before replacing them. No migrations or external API credentials required.

Run `php artisan optimize:clear`, `php artisan view:cache`, `php artisan app:audit-routes`, then Ctrl+F5.

- Owner-only, rate-limited POST checks; no tax identifier in request URLs. The existing request-audit middleware records route metadata, not request bodies.
- PAN format and holder classification; optional standard PAN-based GSTIN checksum and embedded PAN matching; duplicate checks exclude current shop and use existing unique indexes. Same PAN across multiple shops remains disallowed by existing schema. Pending changes are checked again on approval.
- Actual identity, name and government registration status are not checked by these rules. Use the government portal manually and existing document/profile review. Special non-PAN-based GST registrations are outside scope.
- No automatic approval, new government verification status, or changes to storage encryption/masking of existing PAN fields. Existing authorized review workflow remains in place.
- Check both initial Complete Profile and verified Business Profile. Test malformed PAN, valid-format PAN, duplicate PAN, empty GSTIN, mismatching GSTIN, invalid checksum, own unchanged PAN, unauthorized staff, and admin tax-change acceptance. Confirm address/map and PIN checks remain functional.
- PHP/JS lint and checksum sample checks performed; authenticated Laravel, Blade compilation and database testing must be done locally.
- routes/web.php and the two controllers are based on the supplied patches, so merge instead of overwriting if you have made newer local modifications.
