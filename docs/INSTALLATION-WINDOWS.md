# Windows installation

## Docker Desktop

Run `powershell -ExecutionPolicy Bypass -File scripts/setup-windows.ps1` from the project root. The initial setup needs access to the PHP/Apache and MySQL images. To manage an existing instance, run `docker compose up -d --wait` or `docker compose stop`. Run `docker compose logs web db` to inspect service logs. The app listens on 127.0.0.1:8080 and the database stays on the Compose backend network.

## Manual PHP and MySQL

Use PHP 8.1 or later with PDO MySQL and Fileinfo enabled in php.ini. Use a dedicated local MySQL 8 instance. Run these commands in PowerShell at the project root.

```powershell
php -m
Copy-Item .env.example .env
mysql -u root -p
```

At the MySQL prompt, import the schema and reference records. Replace the example token with a newly generated secret and put the same secret in .env.

```sql
SOURCE database/schema.sql
SOURCE database/seed.sql
CREATE USER 'nexora_app'@'localhost' IDENTIFIED BY '<generated-secret>';
GRANT SELECT, INSERT, UPDATE, DELETE ON nexora_db.* TO 'nexora_app'@'localhost';
EXIT
```

Adjust DB_PORT if the local database uses a different port. Then run:

```powershell
php scripts/seed-database.php
php scripts/smoke-test.php
php -S 127.0.0.1:8080 -t public scripts/router.php
```

Save generated demo credentials privately. Open http://127.0.0.1:8080. For local demo recovery run `php scripts/recover-account.php customer@nexora.example`. Replace the account name with the desired seeded role.

The implementation verification used portable PHP and MySQL executables in the Windows temporary directory and bound them to ports 8080 and 33316 on loopback. When using that instance, read the local demo credentials with `Get-Content "$env:TEMP/nexora-tools/demo-accounts.txt"`. Keep this file private. The runtime configuration and credentials are generated locally.

To run Compose alongside the portable instance, set `WEB_PORT=8081` and `APP_URL=http://127.0.0.1:8081` in .env before starting Compose.
