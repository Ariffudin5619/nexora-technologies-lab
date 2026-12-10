#!/usr/bin/env bash
set -euo pipefail
if [[ $# != 3 || $3 != RESTORE-nexora_db || ! -f $2 ]]; then
    echo 'Usage: bash scripts/restore-database.sh /path/to/mysql-admin.cnf backup.sql.gz RESTORE-nexora_db' >&2
    exit 2
fi
gzip -t -- "$2"
mysql "--defaults-file=$1" --database=nexora_db -N -e 'SELECT DATABASE()' | grep -Fx nexora_db >/dev/null
echo 'Restore only a trusted backup produced by backup-database.sh.'
printf 'Type RESTORE-nexora_db to replace the data in nexora_db: '
read -r confirmation
[[ $confirmation == RESTORE-nexora_db ]] || exit 2
gzip -dc -- "$2" | mysql "--defaults-file=$1" --database=nexora_db
