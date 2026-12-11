#!/usr/bin/env bash
# Run against the HTTPS demo after deployment. No credentials, orders or payments are created.
set -euo pipefail
[[ $# -eq 1 && "$1" =~ ^https://[A-Za-z0-9.-]+(:[0-9]+)?/?$ ]] || { echo 'Usage: bash deployment/smoke-check.sh https://marketplace.example.com' >&2; exit 2; }
base=${1%/}
status() { curl --silent --show-error --output /dev/null --write-out '%{http_code}' --connect-timeout 10 --max-time 30 "$base$1"; }
for path in / /up; do
    code=$(status "$path")
    [[ "$code" == 200 ]] || { echo "FAIL $path HTTP $code"; exit 1; }
    echo "PASS $path HTTP $code"
done
for path in /.env /.git/config /composer.json /storage/app/private/ /storage/logs/laravel.log; do
    code=$(status "$path")
    [[ "$code" == 403 || "$code" == 404 ]] || { echo "FAIL $path HTTP $code (expected denial)"; exit 1; }
    echo "PASS $path denied ($code)"
done
echo 'Public endpoint checks passed. Login, tenant isolation, mail, PDF and checkout still require manual verification.'
