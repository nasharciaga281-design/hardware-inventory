-- HIMS Phase 5: data-driven RBAC (permissions and role grants).
--
-- Apply manually as root after backing up:
--   mysqldump -u root --databases hardware_inventory > backup.sql
--   mysql -u root hardware_inventory < database/migrations/phase5_rbac_permissions_migration.sql
--
-- users.role_id stays the single role link; there is no user_roles table.
-- Re-running this file is safe: tables use IF NOT EXISTS, grants use INSERT IGNORE,
-- and the guard triggers are dropped and recreated.

USE `hardware_inventory`;
SET NAMES utf8mb4;

-- ============================================================================
-- 1. TABLES
-- ============================================================================
CREATE TABLE IF NOT EXISTS permissions (
  permission_id INT NOT NULL AUTO_INCREMENT,
  permission_code VARCHAR(80) NOT NULL,
  permission_name VARCHAR(120) NOT NULL,
  module_name VARCHAR(60) NOT NULL,
  description TEXT NULL,
  PRIMARY KEY (permission_id),
  UNIQUE KEY uq_permissions_permission_code (permission_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id TINYINT(3) UNSIGNED NOT NULL,
  permission_id INT NOT NULL,
  granted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (role_id, permission_id),
  KEY idx_role_permissions_permission (permission_id),
  CONSTRAINT fk_role_permissions_role
    FOREIGN KEY (role_id) REFERENCES roles(role_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_role_permissions_permission
    FOREIGN KEY (permission_id) REFERENCES permissions(permission_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. PERMISSION CATALOGUE
-- ============================================================================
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

-- ============================================================================
-- 3. ROLE GRANTS (reproduce the rules already used by the sidebar, page
--    guards, and controllers)
-- ============================================================================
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
        'dashboard.view', 'hardware.view',
        'maintenance.view', 'maintenance.manage'))
   OR (r.role_name = 'Staff' AND p.permission_code IN (
        'dashboard.view', 'hardware.view', 'assignment.view'));

-- ============================================================================
-- 4. LOCKOUT PROTECTION: the Admin role can never lose users.manage
-- ============================================================================
DROP TRIGGER IF EXISTS trg_protect_admin_user_manage_delete;
DROP TRIGGER IF EXISTS trg_protect_admin_user_manage_update;
DROP TRIGGER IF EXISTS trg_protect_user_manage_permission;

DELIMITER //
CREATE TRIGGER trg_protect_admin_user_manage_delete
BEFORE DELETE ON role_permissions
FOR EACH ROW
BEGIN
    IF OLD.role_id = (SELECT role_id FROM roles WHERE role_name = 'Admin' LIMIT 1)
       AND OLD.permission_id = (SELECT permission_id FROM permissions WHERE permission_code = 'user.manage' LIMIT 1) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The Admin role must keep the user.manage permission.';
    END IF;
END//

CREATE TRIGGER trg_protect_admin_user_manage_update
BEFORE UPDATE ON role_permissions
FOR EACH ROW
BEGIN
    IF OLD.role_id = (SELECT role_id FROM roles WHERE role_name = 'Admin' LIMIT 1)
       AND OLD.permission_id = (SELECT permission_id FROM permissions WHERE permission_code = 'user.manage' LIMIT 1)
       AND (NEW.role_id <> OLD.role_id OR NEW.permission_id <> OLD.permission_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The Admin role must keep the user.manage permission.';
    END IF;
END//

CREATE TRIGGER trg_protect_user_manage_permission
BEFORE DELETE ON permissions
FOR EACH ROW
BEGIN
    IF OLD.permission_code = 'user.manage' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The user.manage permission cannot be deleted.';
    END IF;
END//
DELIMITER ;

-- ============================================================================
-- 5. POSTFLIGHT
-- ============================================================================
SELECT r.role_name, COUNT(rp.permission_id) AS permission_count
FROM roles r
LEFT JOIN role_permissions rp ON rp.role_id = r.role_id
GROUP BY r.role_id, r.role_name
ORDER BY r.role_id;

SELECT COUNT(*) AS permission_rows FROM permissions;
SELECT COUNT(*) AS role_permission_rows FROM role_permissions;
