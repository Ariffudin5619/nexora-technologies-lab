# Nexora user guide

1. From PowerShell run `powershell -ExecutionPolicy Bypass -File scripts/setup-windows.ps1`, or follow [manual installation](INSTALLATION-WINDOWS.md). Browse to http://127.0.0.1:8080.
2. Start with the generated demo credentials printed by the seed command. A customer can also use the Create a customer account link from /login. Use /employee/login for staff accounts and /admin/login for the administrator.
3. In the customer workspace, use the catalogue to add stock to your basket, enter a delivery address and submit an order. Open Invoices to print or download your sample billing record. Open Support tickets to contact the helpdesk or add a reply.
4. In the employee workspace, use the directory to find a colleague, open the leave form to submit dates for review, and use Assigned tasks to mark work complete. The Document centre lists files available to your role. Managers use Approvals to review leave for direct reports.
5. Use the administrator workspace to manage catalogue data, staff, ticket queues and company content. See the [administrator guide](ADMIN-GUIDE.md).
6. The [database guide](DATABASE-GUIDE.md) explains record counts, backup and confirmed reset. After reset, use the newly generated passwords.
7. View Apache access logs and storage/logs/application.log to review activity. Follow the [publication guidance](../README.md#source-and-deployment) before pushing source changes and the [Ubuntu guide](INSTALLATION-UBUNTU.md) to deploy on a separate VM.

Assessment materials are available to the project supervisor under docs/assessment. This workspace ships the corporate application and defensive assessment materials.
