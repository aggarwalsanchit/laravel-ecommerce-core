#!/usr/bin/env bash
# Verify an existing backup without extracting or importing it. No live DB writes.
set -euo pipefail
[[ $# -eq 1 && -d "$1" ]] || { echo 'Usage: bash deployment/restore-check.sh /private/backup/TIMESTAMP' >&2; exit 2; }
cd "$1"
sha256sum -c SHA256SUMS
gzip -t database.sql.gz
tar -tzf storage-app.tar.gz >/dev/null
printf '%s\n' 'Archive checks passed; restore to a separate empty database and private staging storage to test actual recovery.'
