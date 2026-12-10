# Troubleshooting

| Symptom | Check |
| --- | --- |
| MySQL connection error | Verify credentials, host, port and the account grant. Run php scripts/smoke-test.php. |
| PHP reports missing driver | Enable pdo_mysql in the PHP configuration reported by php --ini. Check Fileinfo for uploads. |
| Port already used | Check the local listeners. Set WEB_PORT and APP_URL for Compose or change the manual PHP server port. |
| Apache shows another site | Check Host header, chosen vhost, document root and apache2ctl -S. |
| Staff signs in but workspace is unavailable | Verify that the account has an employee profile and department. |
| Sample file missing after restore | Restore the matching private storage/uploads snapshot. |
| Browser shows a generic 500 | Review application and server logs. Preserve the request timestamp before retrying. |
| Dashboard assets absent offline | Confirm the vendor files and artwork were included in the package. |
