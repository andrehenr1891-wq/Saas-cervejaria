#!/usr/bin/env bash
set -euo pipefail
mkdir -p backups
FILE="backups/backup_$(date +%Y%m%d_%H%M%S).sql.gz"
mysqldump -h "${DB_HOST:-db}" -u "${DB_USERNAME:-saas_user}" -p"${DB_PASSWORD}" \
  --single-transaction --routines --triggers "${DB_DATABASE:-cervejaria_saas}" | gzip > "${FILE}"
echo "Backup gerado em: ${FILE}"
