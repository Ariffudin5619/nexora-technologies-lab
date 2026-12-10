# Ubuntu Server installation

These commands target a newly provisioned Nexora site on Ubuntu Server 24.04. Use your own deployment account and keep the existing sites and virtual hosts in place. On an offline server, prepare packages and source using the [offline guide](../deployment/offline/README.md).

## Check the VM

```bash
df -h
free -h
sudo ss -lntp
systemctl status apache2 mysql
```

Review port 80 and other active listeners before enabling the vhost. Apache can serve multiple named sites on a shared listener. Verify that the lab clients resolve `www.nexora.test` to the intended endpoint and send that Host header.

## Packages and files

```bash
sudo apt update
sudo apt install apache2 php libapache2-mod-php php-mysql mysql-server
sudo install -d -m 0755 /var/www/nexora-technologies
sudo cp -a /path/to/nexora-source/. /var/www/nexora-technologies/
cd /var/www/nexora-technologies
php -m
sudo install -d -m 0750 -o www-data -g www-data storage storage/logs storage/uploads
sudo install -m 0640 -o root -g www-data .env.example .env
sudoedit .env
```

Set `APP_ENV=production`, `APP_URL=http://www.nexora.test` and the dedicated database credentials. Set PHP's Apache `upload_max_filesize` to 5M and `post_max_size` to 7M if using the default application upload allowance.

```bash
sudo mysql < database/schema.sql
sudo mysql < database/seed.sql
sudo mysql
```

```sql
CREATE USER 'nexora_app'@'localhost' IDENTIFIED BY '<generated-secret>';
GRANT SELECT, INSERT, UPDATE, DELETE ON nexora_db.* TO 'nexora_app'@'localhost';
EXIT
```

```bash
sudo -u www-data php scripts/seed-database.php
sudo -u www-data php scripts/smoke-test.php
sudo install -m 0644 deployment/apache/nexora.conf /etc/apache2/sites-available/nexora.conf
sudo a2ensite nexora.conf
sudo apache2ctl configtest
sudo systemctl reload apache2
curl -f -H 'Host: www.nexora.test' http://127.0.0.1/
```

The default vhost uses the fictional domain. Change ServerName, aliases and application URL together if the lab uses a different hostname. Keep MySQL on loopback for a single-server deployment. Use a dedicated Apache worker account as configured by the package and give it write permission to storage only. Review `/var/log/apache2/nexora-access.log`, `/var/log/apache2/nexora-error.log` and `storage/logs/application.log`. Use [the database guide](DATABASE-GUIDE.md) for backups and restore.
