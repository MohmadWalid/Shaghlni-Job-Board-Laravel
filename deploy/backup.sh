#!/usr/bin/env bash
# Dumps the database to ~/backups and keeps the last 14 days.
# setup-server.sh runs this every day at 03:00. You can also run it by hand.
set -euo pipefail
umask 077   # backups contain password hashes: only you can read them
cd "$(dirname "$0")"

mkdir -p "$HOME/backups"
FILE="$HOME/backups/shaghlni-$(date +%F).sql.gz"

# The password is read inside the db container, so it never shows up in "ps" on the server.
docker compose exec -T db sh -c \
  'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --routines "$MARIADB_DATABASE"' \
  | gzip > "$FILE.tmp"

# Only keep the file if the dump worked (a failed dump never replaces a good one).
mv "$FILE.tmp" "$FILE"

find "$HOME/backups" -name 'shaghlni-*.sql.gz' -mtime +14 -delete
echo "$(date '+%F %T') saved $FILE"
