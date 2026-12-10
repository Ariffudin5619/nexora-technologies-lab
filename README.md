# Nexora Technologies Sdn. Bhd.

A fictional Malaysian enterprise technology website, client portal, staff intranet and administration workspace. The PHP application uses a dedicated MySQL database and ships with local frontend assets.

## Features

- Public services, searchable product catalogue, news, careers and customer enquiries.
- Customer checkout, order history, invoices, support tickets and notifications.
- Employee directory, leave approvals, tasks, role-based document access and IT helpdesk.
- Administrator record management, database-backed reports and application audit logs.
- Fictional seed data and defensive assessment worksheets for a local university lab.

## Technology stack

PHP 8.1+ with PDO and Fileinfo, MySQL 8, Apache, Bootstrap 5.3.3, Chart.js 4.4.7 and vanilla JavaScript. Docker Compose provides an optional development environment. Frontend assets and their licence notices are bundled for offline use.

## Start on Windows

With Docker Desktop running, open PowerShell in the project folder and run:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/setup-windows.ps1
```

The script generates local configuration, starts the application and database, loads the fictional dataset and prints seven generated demo credentials on the initial seed. [Manual PHP and MySQL installation](docs/INSTALLATION-WINDOWS.md) is also available.

| Entry point | Default URL |
| --- | --- |
| Corporate website | http://127.0.0.1:8080/ |
| Customer sign-in and workspace | http://127.0.0.1:8080/login and /customer |
| Employee sign-in and workspace | http://127.0.0.1:8080/employee/login and /employee |
| Administration sign-in and workspace | http://127.0.0.1:8080/admin/login and /admin |

## Project layout

| Directory | Contents |
| --- | --- |
| app, bootstrap, routes | Views, controllers, PDO connection, routing and access checks |
| public | Apache document root and locally bundled CSS, JavaScript and artwork |
| database | MySQL DDL, reference rows, sample generator, ERD and dictionary |
| scripts | Setup, seeding, smoke check, database backup and reset |
| deployment | Apache, Docker and offline deployment materials |
| docs | Installation, bilingual user guides, admin guide and assessment worksheets |
| assessment-evidence | Evidence filing instructions |
| storage | Generated uploads and audit logs |

## Documentation

- [Local Windows setup](docs/INSTALLATION-WINDOWS.md)
- [Ubuntu setup](docs/INSTALLATION-UBUNTU.md) and [offline transfer](deployment/offline/README.md)
- [Database guide](database/README.md) and [data dictionary](database/DATA-DICTIONARY.md)
- [English guide](docs/USER-GUIDE-EN.md) and [panduan Bahasa Melayu](docs/USER-GUIDE-MS.md)
- [Administrator guide](docs/ADMIN-GUIDE.md)
- [Assessment scope](docs/assessment/BLACK-BOX-SCOPE.md) and [report template](docs/assessment/VAPT-REPORT-TEMPLATE.md)
- [Local verification results](TEST-RESULTS.md)

## Source and deployment

This repository publishes the application source and fictional fixtures. Run the application locally or in an authorised lab environment. Keep generated credentials, uploads, database backups, runtime logs and captured assessment evidence in private storage. Review staged files before pushing changes.
