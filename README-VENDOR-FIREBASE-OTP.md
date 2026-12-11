# Vendor Firebase mobile verification
Apply on top of vendor-registration-validation-hardening.zip. Back up locally edited controllers/routes and merge if changed. Run php artisan migrate, php artisan optimize:clear, php artisan view:cache, php artisan app:audit-routes.

Create a dedicated Firebase project, add a Web app, enable Authentication > Phone, configure allowed domains (localhost may require explicit authorization; see Firebase phone-auth docs), SMS region India and billing if required. Copy the web app config values to .env:

VENDOR_PHONE_OTP_ENABLED=true
VENDOR_PHONE_OTP_REQUIRED=false
VENDOR_PHONE_OTP_DAILY_LIMIT=10
FIREBASE_PHONE_API_KEY=...
FIREBASE_PHONE_AUTH_DOMAIN=...
FIREBASE_PHONE_PROJECT_ID=...
FIREBASE_PHONE_APP_ID=...

Start with REQUIRED=false. After testing, set true to block new shop approval until saved shop phone is verified and prevent verified shops changing to an unverified number. Existing verified shops are not retroactively suspended. Non-Indian numbers are unsupported by this OTP feature; leave requirement off if accepting international vendors. No OTP or provider session token is stored in the database. Challenge kept in Laravel session; use a server-side session driver supporting session locks, not cookie. Use shared cache for rate limits. OTP endpoints count send attempts globally per UTC day in database; failed sends also count. Firebase may enforce different quota/reset, and public Firebase key could be abused directly outside this application. Configure provider controls and monitor billing. No guarantee of zero charges. Use a dedicated project and do not enable fictional test numbers in production. Phone.Email automatic fallback and admin provider selection are NOT implemented; at quota exhaustion verification remains pending. Do not mark as verified manually without a separate audited process. Verify that session driver supports route blocking and that Firebase reCAPTCHA tokens work with the REST endpoint from your deployed domain. No live Firebase or full Laravel test performed here.
