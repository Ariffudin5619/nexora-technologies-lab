# Data dictionary

Each table uses an auto-incrementing bigint primary key named `id` and a creation timestamp. Monetary fields store ringgit as decimal values. See schema.sql for constraints.

| Table | Business fields |
| --- | --- |
| roles | code, label |
| permissions | code, label |
| role_permissions | role_id, permission_id,  |
| users | role_id, name, email, password_hash, status |
| departments | name, description |
| employees | user_id, department_id, manager_id, staff_no, position, extension, status, leave_balance |
| customers | user_id, company, phone, address |
| product_categories | name, description |
| products | category_id @product_categories, sku, name, description, specifications, price, stock, featured |
| orders | customer_id, reference, status, total, delivery_address |
| order_items | order_id, product_id, description, quantity, unit_price |
| invoices | order_id, number, billing_name, billing_address, total, payment_status, due_date |
| invoice_items | invoice_id, description, quantity, unit_price |
| support_ticket_categories | name |
| support_tickets | requester_id, category_id @support_ticket_categories, assigned_to, channel, priority, subject, description, status |
| ticket_replies | ticket_id @support_tickets, user_id, body |
| ticket_attachments | ticket_id @support_tickets, original_name, storage_key |
| document_categories | name |
| documents | category_id @document_categories, title, description, original_name, storage_key |
| document_permissions | document_id, role_id,  |
| announcements | title, body, audience |
| news_articles | slug, title, category, summary, body, published_on |
| contact_enquiries | name, company, email, phone, subject, message, status |
| leave_requests | employee_id, type, starts_on, ends_on, reason, status, reviewed_by |
| employee_tasks | employee_id, title, description, due_date, priority, status |
| job_listings | department_id, title, description, status |
| job_applications | job_id @job_listings, name, email, cover_note, original_name, storage_key, status |
| it_assets | asset_no, hostname, category, os, employee_id, department_id, ip_address, purchased_on, warranty_until, status |
| maintenance_records | asset_id @it_assets, serviced_on, summary, diagnostic_result |
| notifications | user_id, body, seen |
| login_attempts | email, source_ip, successful |
| audit_logs | user_id, event, source_ip, request_id, resource, action, result |
| application_settings | setting_key, setting_value |
