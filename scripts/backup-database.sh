#!/usr/bin/env bash
set -euo pipefail
if [[ $# != 2 || $2 != *.sql.gz || -e $2 ]]; then
    echo 'Usage: bash scripts/backup-database.sh /path/to/mysql-backup.cnf new-file.sql.gz' >&2
    exit 2
fi
umask 077
tmp=$(mktemp "$2.XXXXXX")
trap 'rm -f -- "$tmp"' EXIT
mysqldump "--defaults-file=$1" --single-transaction --no-tablespaces --set-gtid-purged=OFF nexora_db | gzip > "$tmp"
mv -n -- "$tmp" "$2"
echo "Backup written to $2"
