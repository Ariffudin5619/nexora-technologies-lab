#!/usr/bin/env bash
set -euo pipefail
repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
for utility in apache2ctl php mysql; do
    command -v "$utility" >/dev/null || { echo "Missing $utility. See docs/INSTALLATION-UBUNTU.md."; exit 1; }
done
php -r 'exit(extension_loaded("pdo_mysql") && extension_loaded("fileinfo") ? 0 : 1);' || { echo 'PHP requires pdo_mysql and fileinfo.'; exit 1; }
test -r "$repo/.env" || { echo "Create $repo/.env first."; exit 1; }
apache2ctl configtest
cd "$repo"
php scripts/smoke-test.php
echo "Application checks completed. Review Apache site enablement in docs/INSTALLATION-UBUNTU.md."
