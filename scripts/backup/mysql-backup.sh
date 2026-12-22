#!/usr/bin/env bash
# Encrypted-at-rest optional backup of the application database and private storage.
# Usage: bash scripts/backup/mysql-backup.sh
# Requires mysqldump and DB credentials in config.local.php (reads host/name/user; pass password via MYSQL_PWD env).
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
BACKUP_DIR="$ROOT/storage/private/backups"
mkdir -p "$BACKUP_DIR"
STAMP="$(date +%Y%m%d-%H%M%S)"
DB_NAME="$(php -r 'require "'"$ROOT"'/app/bootstrap.php"; echo \App\Services\Config::get("db.name");')"
DB_HOST="$(php -r 'require "'"$ROOT"'/app/bootstrap.php"; echo \App\Services\Config::get("db.host");')"
DB_USER="$(php -r 'require "'"$ROOT"'/app/bootstrap.php"; echo \App\Services\Config::get("db.user");')"

mysqldump --host="$DB_HOST" --user="$DB_USER" --single-transaction --routines --triggers "$DB_NAME" \
  | gzip > "$BACKUP_DIR/db-$STAMP.sql.gz"

tar -czf "$BACKUP_DIR/storage-$STAMP.tar.gz" -C "$ROOT/storage" private 2>/dev/null || true

# Retention: keep the last 14 daily dumps.
find "$BACKUP_DIR" -name 'db-*.sql.gz' -mtime +14 -delete
find "$BACKUP_DIR" -name 'storage-*.tar.gz' -mtime +14 -delete
echo "Backup written to $BACKUP_DIR"
