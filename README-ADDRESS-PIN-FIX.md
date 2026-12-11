# Vendor address coordinates and PIN fallback
Apply after vendor-ola-autocomplete-auth-fix.zip. No migration. Keep current map credentials. Clear caches (`php artisan optimize:clear`, `php artisan view:cache`) and hard refresh.

Selecting a suggestion writes latitude/longitude after successful place details, before awaiting the state list or loading the map. The existing shop form submits these named fields and persists them using its existing controller. Map click/drag can refine them. Manually changing address components clears the coordinates as before.

PIN lookup: optional local CSV first, existing postal API next, then the public IndiaPost/pin CSV snapshot. Snapshot may be outdated; a missing snapshot record is not considered proof of invalidity. Positive results cached for 24 hours. No paid map requests are used for PIN validation. For offline support, download the current CSV from https://data.gov.in/resource/all-india-pincode-directory-till-last-month and put it at storage/app/private/india-pincodes.csv. CSV requires pincode, officename, districtname, statename (or equivalent supported headers). The dataset is not bundled; the build environment could not download it. Keep it up to date. If all sources fail, retain honest manual-review warning. No automatic claim of verified physical shop presence.

PHP and JS syntax and isolated CSV parsing checked. Live Laravel, map APIs, browser and fallback HTTP not tested here. Apply only over the preceding auth fix; the updated complete.blade.php is based on that version.
