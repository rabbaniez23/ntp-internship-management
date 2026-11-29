#!/usr/bin/env bash
# Backup database + berkas privat (tanpa sudo).
#   bash scripts/backup.sh                 # ke ~/backups/ntp-internship/<tanggal>
#   BACKUP_DIR=/path bash scripts/backup.sh
#   KEEP=14                                 # jumlah backup yang disimpan (default 14)
#
# Restore (lihat deploy/RUNBOOK.md):
#   gunzip -c db.sql.gz | mariadb -u <user> -p <db>
#   tar -xzf files.tar.gz -C <folder aplikasi>
set -euo pipefail
cd "$(dirname "$0")/.."

cfg() { php -r 'require "app/bootstrap.php"; echo App\Support\Config::get($argv[1]);' "$1"; }
DB_HOST="$(cfg db.host)"; DB_PORT="$(cfg db.port)"; DB_NAME="$(cfg db.name)"; DB_USER="$(cfg db.user)"
export MYSQL_PWD="$(cfg db.pass)"

STAMP="$(date +%Y%m%d-%H%M%S)"
ROOT="${BACKUP_DIR:-$HOME/backups/ntp-internship}"
DEST="$ROOT/$STAMP"
mkdir -p "$DEST"
chmod 700 "$ROOT" "$DEST"

DUMP="$(command -v mariadb-dump || command -v mysqldump)"
"$DUMP" --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" --single-transaction --routines --no-tablespaces "$DB_NAME" | gzip -9 > "$DEST/db.sql.gz"
tar -czf "$DEST/files.tar.gz" storage/private
git log --oneline -1 > "$DEST/version.txt" 2>/dev/null || true
( cd "$DEST" && sha256sum db.sql.gz files.tar.gz > SHA256SUMS )
chmod 600 "$DEST"/*

# Simpan hanya KEEP backup terbaru.
KEEP="${KEEP:-14}"
ls -1d "$ROOT"/*/ 2>/dev/null | sort | head -n -"$KEEP" | while read -r old; do rm -rf -- "$old"; done

echo "Backup selesai: $DEST ($(du -sh "$DEST" | cut -f1))"
