USE nexora_db;
INSERT IGNORE INTO roles (id,code,label) VALUES (1,'customer','Customer'),(2,'employee','Employee'),(3,'hr','HR officer'),(4,'finance','Finance officer'),(5,'it','IT support officer'),(6,'manager','Department manager'),(7,'admin','Administrator');
INSERT IGNORE INTO departments (id,name,description) VALUES (1,'Operations','Service delivery and purchasing'),(2,'People & Culture','Recruitment and employee services'),(3,'Finance','Billing and financial operations'),(4,'Technology','Technical support and infrastructure'),(5,'Client Services','Customer success and account support'),(6,'Strategy','Planning and business operations');
INSERT IGNORE INTO support_ticket_categories (id,name) VALUES (1,'Technical support'),(2,'Billing'),(3,'Orders'),(4,'Access and devices');
INSERT IGNORE INTO document_categories (id,name) VALUES (1,'Policies'),(2,'Forms'),(3,'Operations');
INSERT IGNORE INTO application_settings (id,setting_key,setting_value) VALUES (1,'portal_notice','Need a hand? Contact your Nexora service team.');
INSERT IGNORE INTO permissions (id,code,label) VALUES (1,'people','Manage employee records'),(2,'billing','Manage invoices'),(3,'helpdesk','Manage support and IT assets'),(4,'approvals','Review reporting team leave');
INSERT IGNORE INTO role_permissions (role_id,permission_id) VALUES (3,1),(4,2),(5,3),(6,4),(7,1),(7,2),(7,3),(7,4);
