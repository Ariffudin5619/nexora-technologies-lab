# Test results

Verified on 10 December 2026 using portable PHP 8.4.16, MySQL 8.4.7 and Git 2.56.1 on Windows. The website used 127.0.0.1:8080 and the database used 127.0.0.1:33316. Neither listener required a system service installation.

## Passed

| Area | Observed result |
| --- | --- |
| PHP syntax | All application, route, database and CLI PHP files parsed. |
| MySQL and seed | Schema and reference SQL imported. The generator confirmed 12,718 rows across 34 tables. The smoke script checked connectivity, seed integrity and local assets. |
| Public pages | Home, company, eight service pages, product catalogue/search/detail, insights, careers, contact, FAQ, legal and sign-in pages returned expected content. An unknown route returned the custom 404. |
| Public submissions | Contact enquiry and fictional resume application succeeded. |
| Accounts | Registration, customer/employee/administrator sign-in, all seven seeded roles, password change and sign-in history worked. |
| Customer workflows | Basket, checkout, stock-backed order, invoice display/download, support ticket, attachment upload/download and reply succeeded. |
| Access checks | A customer received 403 for the admin workspace and 404 for another customer's order. The schema URL returned 404. |
| Employee workflows | Directory filter, private sample download, assigned task, leave request, manager approval, HR views, billing/expense views and IT ticket status update worked. |
| Administration | All listed modules loaded. Dashboard chart data and audit entries rendered in HTML. Document upload, download and deletion and product category create, update and delete succeeded. |
| Offline assets | The loopback server served the bundled Bootstrap and Chart.js assets. Public artwork URLs responded locally. |
| Confirmed reset | On a separate MySQL instance, rejected confirmation exited without resetting. Confirmed reset recreated all 12,718 baseline rows. An unrelated database retained its marker. |
| Git exclusions | The generated .env, runtime uploads and sample evidence paths were ignored. The repository was initialised locally on main. |

At the end of the two business-workflow runs, the running database contained 12,827 rows, including 652 users, 502 customers, 150 employees, 80 products, 1,002 orders, 1,002 invoices and 302 tickets. The additional rows are fictional workflow and audit records.

## Failed attempts and corrections

The first portable PHP invocation failed to load PDO MySQL because the Windows temporary path was parsed as an INI expression. A local php.ini with a quoted extension path corrected the runtime, and the subsequent application and database checks passed. The first reset test stopped on MySQL's normal initialization message under PowerShell's error handling. The separate-instance rerun passed.

## Checks pending

- Chrome screenshot capture was blocked by the execution policy. Responsive CSS is present and the local assets load over HTTP. Visual layout, browser chart rendering, print output and mobile interaction still require a browser check.
- Docker Desktop and a runnable Ubuntu environment were unavailable. The PowerShell setup script parsed. Compose build, native Apache configuration, Ubuntu offline package installation, backup/restore shell wrappers and PHP's forced 500 page remain untested.
- The packaged assessment is defensive. Training-service activation, isolation and exercise validation are outside the delivered implementation. No actual Hyper-V, OPNsense, Suricata, external host or Ubuntu VM was contacted.

Rerun the local business flow using [the integration test instructions](tests/README.md). Use the seed count command and the confirmed reset procedure before taking a clean lab baseline.
