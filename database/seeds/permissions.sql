-- HIMS permission catalogue and default role grants.
--
-- Fresh install order: schema.sql -> roles.sql -> permissions.sql.
-- Re-runnable: permissions upsert by code and grants are INSERT IGNORE.
-- This file contains data only; it never drops or recreates the lockout
-- triggers, so it is safe to run against a database that already has them.
--
-- Expected result: 18 permissions, 38 role grants
-- (Admin 18, Inventory Manager 12, Technician 5, Staff 3).

USE `hardware_inventory`;
SET NAMES utf8mb4;

INSERT INTO permissions (permission_code, permission_name, module_name, description) VALUES
  ('dashboard.view',    'View dashboard',             'Dashboard',   'Open the dashboard overview.'),
  ('hardware.view',     'View hardware register',     'Hardware',    'Open the hardware register and asset details.'),
  ('hardware.manage',   'Manage hardware',            'Hardware',    'Create, edit, and delete hardware records.'),
  ('assignment.view',   'View assignments',           'Assignments', 'Open the assignment register.'),
  ('assignment.manage', 'Manage assignments',         'Assignments', 'Create and return assignments.'),
  ('maintenance.view',  'View maintenance log',       'Maintenance', 'Open the maintenance log.'),
  ('maintenance.manage','Manage maintenance',         'Maintenance', 'Record, update, and complete maintenance.'),
  ('category.view',     'View categories',            'Categories',  'Open the category register.'),
  ('category.manage',   'Manage categories',          'Categories',  'Create, edit, and delete categories.'),
  ('location.view',     'View locations',             'Locations',   'Open the location register.'),
  ('location.manage',   'Manage locations',           'Locations',   'Create, edit, and delete locations.'),
  ('department.view',   'View departments',           'Departments', 'Open the department register.'),
  ('department.manage', 'Manage departments',         'Departments', 'Create, edit, and delete departments.'),
  ('employee.view',     'View employees',             'Employees',   'Open the employee register.'),
  ('employee.manage',   'Manage employees',           'Employees',   'Create, edit, and delete employee records.'),
  ('user.manage',       'Manage users',               'Users',       'Open user access and approve, reject, enable, or disable accounts.'),
  ('report.view',       'View reports',               'Reports',     'Open the reports page and export CSVs.'),
  ('role.view',         'View roles and permissions', 'Roles',       'Open the read-only roles and permissions matrix.')
ON DUPLICATE KEY UPDATE
  permission_name = VALUES(permission_name),
  module_name = VALUES(module_name),
  description = VALUES(description);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Admin'
   OR (r.role_name = 'Inventory Manager' AND p.permission_code IN (
        'dashboard.view', 'hardware.view', 'hardware.manage',
        'assignment.view', 'assignment.manage',
        'maintenance.view', 'maintenance.manage',
        'category.view', 'category.manage',
        'location.view', 'location.manage',
        'report.view'))
   OR (r.role_name = 'Technician' AND p.permission_code IN (
        'dashboard.view', 'hardware.view', 'assignment.view',
        'maintenance.view', 'maintenance.manage'))
   OR (r.role_name = 'Staff' AND p.permission_code IN (
        'dashboard.view', 'hardware.view', 'assignment.view'));
