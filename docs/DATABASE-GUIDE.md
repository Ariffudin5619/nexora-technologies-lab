# Database operations

The `nexora_app` user needs SELECT, INSERT, UPDATE and DELETE on `nexora_db`. A database administrator imports schema.sql and seed.sql separately. For inspection, run `php scripts/seed-database.php --counts` or execute `SELECT reference,status,total FROM nexora_db.orders ORDER BY id DESC LIMIT 10;` from the MySQL client.

For backups create a private MySQL client option file containing a [client] section with the dedicated server hostname, port, user and secret. Set permissions to 0600. Use an account with the grants needed by mysqldump and store the resulting archive with restricted access.

```bash
bash scripts/backup-database.sh /secure/nexora-backup.cnf /secure/nexora-db.sql.gz
bash scripts/restore-database.sh /secure/nexora-admin.cnf /secure/nexora-db.sql.gz RESTORE-nexora_db
bash scripts/reset-lab.sh /secure/nexora-admin.cnf RESET-nexora_db
```

Pair each database backup with the corresponding private storage/uploads snapshot. Pause application writes while taking a paired snapshot or restoring. A seed reset replaces database records and regenerates sample files and demo credentials. Archive or remove old runtime files separately according to your evidence-retention process. A SQL backup can contain account hashes and private business records.

On Windows, run `php scripts/reset-lab.php C:\private\nexora-admin.cnf RESET-nexora_db` and enter the requested confirmation phrase. The reset compares the database server UUID from the administrative connection to the server UUID from the application connection before dropping the dedicated database. If the MySQL client is outside PATH, set MYSQL_CLIENT to its executable path.
