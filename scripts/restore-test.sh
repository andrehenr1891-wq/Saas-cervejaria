#!/usr/bin/env bash
set -euo pipefail
BACKUP_FILE=${1:-$(ls -t backups/backup_*.sql.gz 2>/dev/null | head -n1 || true)}
if [ -z "${BACKUP_FILE}" ] || [ ! -f "${BACKUP_FILE}" ]; then
  echo "Nenhum arquivo de backup encontrado." >&2
  exit 1
fi
TEST_DB="restore_test_$(date +%s)"
mysql -h "${DB_HOST:-db}" -u root -p"${MYSQL_ROOT_PASSWORD}" -e "CREATE DATABASE \`${TEST_DB}\`;"
trap 'mysql -h "${DB_HOST:-db}" -u root -p"${MYSQL_ROOT_PASSWORD}" -e "DROP DATABASE IF EXISTS \`${TEST_DB}\`;"' EXIT
gunzip -c "${BACKUP_FILE}" | mysql -h "${DB_HOST:-db}" -u root -p"${MYSQL_ROOT_PASSWORD}" "${TEST_DB}"
COUNT=$(mysql -N -s -h "${DB_HOST:-db}" -u root -p"${MYSQL_ROOT_PASSWORD}" -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${TEST_DB}';")
echo "Restauração validada em ${TEST_DB}: ${COUNT} tabelas."
