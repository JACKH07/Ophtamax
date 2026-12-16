#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DUMP="$ROOT/optimaxdb-bkp.sql"
DB="${DB_DATABASE:-opticmax_db}"
HOST="${DB_HOST:-127.0.0.1}"
USER="${DB_USERNAME:-root}"

if [[ ! -f "$DUMP" ]]; then
  echo "Dump introuvable: $DUMP" >&2
  exit 1
fi

mysql -h "$HOST" -u "$USER" -e "CREATE DATABASE IF NOT EXISTS \`${DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -h "$HOST" -u "$USER" "$DB" < "$DUMP"
mysql -h "$HOST" -u "$USER" "$DB" -e "DELETE FROM platform_settings WHERE cle='legacy_dump_sync';" 2>/dev/null || true
echo "Import OK dans ${DB}. Relancez l'API puis connectez-vous pour déclencher la synchro."
echo "Compte dump: nkahydara (mot de passe OpticMax d origine)  ·  Super Admin: superadmin / superadmin, ou SUPERADMIN_PASSWORD si défini dans le .env"
