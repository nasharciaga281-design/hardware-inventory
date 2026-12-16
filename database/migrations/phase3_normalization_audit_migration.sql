-- HIMS Phase 3: normalization, audit trail, and referential integrity.
--
-- Apply manually as root AFTER backing up the database:
--   mysqldump -u root --databases hardware_inventory > backup.sql
--   mysql -u root hardware_inventory < database/migrations/phase3_normalization_audit_migration.sql
--
-- MySQL DDL auto-commits. Every block is guarded through information_schema and is
-- safe to re-run. Read the preflight and postflight SELECTs before and after applying.
-- If any employees row has no matching user, the migration stops on purpose:
-- resolve those rows first instead of guessing.

USE `hardware_inventory`;
SET NAMES utf8mb4;

-- ============================================================================
-- 0. PREFLIGHT
-- ============================================================================
SELECT 'assignments columns' AS check_name, GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION) AS finding
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments';

SELECT 'hardware columns' AS check_name, GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION) AS finding
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hardware';

SELECT 'users with NULL role_id' AS check_name, COUNT(*) AS finding FROM users WHERE role_id IS NULL
UNION ALL
SELECT 'users with NULL account_status', COUNT(*) FROM users WHERE account_status IS NULL;

SELECT 'employees total' AS check_name, COUNT(*) AS finding FROM employees
UNION ALL
SELECT 'employees without user_id', COUNT(*) FROM employees WHERE user_id IS NULL
UNION ALL
SELECT 'employees user_id not unique', COUNT(*) FROM (
  SELECT user_id FROM employees WHERE user_id IS NOT NULL GROUP BY user_id HAVING COUNT(*) > 1
) AS duplicated_links;

-- Stop when an employee has no user link and no email that matches a user account.
SET @hims_has_work_email = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'work_email'
);

SET @hims_sql = IF(
  @hims_has_work_email = 1,
  'SELECT COUNT(*) INTO @hims_orphan_employees
     FROM employees e
     LEFT JOIN users u ON u.user_id = e.user_id
     LEFT JOIN users ue ON ue.email = e.work_email
     WHERE u.user_id IS NULL AND ue.user_id IS NULL',
  'SET @hims_orphan_employees = (SELECT COUNT(*) FROM employees WHERE user_id IS NULL)'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

SET @hims_sql = IF(
  @hims_orphan_employees = 0,
  'SELECT 1',
  'SELECT MIGRATION_STOPPED__employees_rows_without_a_matching_user__resolve_them_first FROM DUAL'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- ============================================================================
-- 1. ASSIGNMENTS: employee_id -> user_id (FK to users, ON DELETE RESTRICT)
-- ============================================================================
SET @hims_has_employee_id = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments' AND COLUMN_NAME = 'employee_id'
);
SET @hims_has_user_id = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments' AND COLUMN_NAME = 'user_id'
);

-- Add user_id beside employee_id when only the legacy column exists.
SET @hims_sql = IF(
  @hims_has_employee_id = 1 AND @hims_has_user_id = 0,
  'ALTER TABLE assignments ADD COLUMN user_id INT NULL AFTER hardware_id',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- Carry the custodian over from the linked employee record.
SET @hims_sql = IF(
  @hims_has_employee_id = 1 AND @hims_has_user_id = 0,
  'UPDATE assignments a
     INNER JOIN employees e ON e.employee_id = a.employee_id
     SET a.user_id = e.user_id',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- Drop the legacy foreign key, index, and column.
SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments'
    AND CONSTRAINT_NAME = 'fk_assignments_employee' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @hims_sql = IF(@hims_exists = 1, 'ALTER TABLE assignments DROP FOREIGN KEY fk_assignments_employee', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments' AND INDEX_NAME = 'idx_assignments_employee_id'
);
SET @hims_sql = IF(@hims_exists = 1, 'ALTER TABLE assignments DROP INDEX idx_assignments_employee_id', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments' AND COLUMN_NAME = 'employee_id'
);
SET @hims_sql = IF(@hims_exists = 1, 'ALTER TABLE assignments DROP COLUMN employee_id', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- user_id must be present, filled, and NOT NULL.
SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments' AND COLUMN_NAME = 'user_id'
);
SET @hims_sql = IF(@hims_exists = 0, 'ALTER TABLE assignments ADD COLUMN user_id INT NULL AFTER hardware_id', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

SET @hims_is_nullable = (
  SELECT IS_NULLABLE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments' AND COLUMN_NAME = 'user_id'
);
SET @hims_sql = IF(@hims_is_nullable = 'YES', 'ALTER TABLE assignments MODIFY user_id INT NOT NULL', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- Ensure the custodian foreign key points at users(user_id) with ON DELETE RESTRICT.
SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments'
    AND CONSTRAINT_NAME = 'fk_assignments_user' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @hims_sql = IF(
  @hims_exists = 0,
  'ALTER TABLE assignments ADD CONSTRAINT fk_assignments_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- Deleting hardware must not erase its assignment history.
SET @hims_delete_rule = (
  SELECT rc.DELETE_RULE
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE() AND rc.TABLE_NAME = 'assignments'
    AND rc.CONSTRAINT_NAME = 'fk_assignments_hardware'
);
SET @hims_sql = IF(
  @hims_delete_rule IS NOT NULL AND @hims_delete_rule <> 'RESTRICT',
  'ALTER TABLE assignments DROP FOREIGN KEY fk_assignments_hardware',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments'
    AND CONSTRAINT_NAME = 'fk_assignments_hardware' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @hims_sql = IF(
  @hims_exists = 0,
  'ALTER TABLE assignments ADD CONSTRAINT fk_assignments_hardware FOREIGN KEY (hardware_id) REFERENCES hardware(hardware_id) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- ============================================================================
-- 2. MAINTENANCE: ON DELETE RESTRICT
-- ============================================================================
SET @hims_delete_rule = (
  SELECT rc.DELETE_RULE
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE() AND rc.TABLE_NAME = 'maintenance'
    AND rc.CONSTRAINT_NAME = 'fk_maintenance_hardware'
);
SET @hims_sql = IF(
  @hims_delete_rule IS NOT NULL AND @hims_delete_rule <> 'RESTRICT',
  'ALTER TABLE maintenance DROP FOREIGN KEY fk_maintenance_hardware',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'maintenance'
    AND CONSTRAINT_NAME = 'fk_maintenance_hardware' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @hims_sql = IF(
  @hims_exists = 0,
  'ALTER TABLE maintenance ADD CONSTRAINT fk_maintenance_hardware FOREIGN KEY (hardware_id) REFERENCES hardware(hardware_id) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- ============================================================================
-- 3. EMPLOYEES: HR-only profile linked to users (no duplicated identity data)
-- ============================================================================
-- Fill user_id from the work email when it was never linked.
SET @hims_sql = IF(
  @hims_has_work_email = 1,
  'UPDATE employees e
     INNER JOIN users u ON u.email = e.work_email
     SET e.user_id = u.user_id
     WHERE e.user_id IS NULL',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- Stop when rows still have no user (list them in preflight and resolve first).
SET @hims_sql = IF(
  (SELECT COUNT(*) FROM employees WHERE user_id IS NULL) = 0,
  'SELECT 1',
  'SELECT MIGRATION_STOPPED__employees_rows_without_a_matching_user__resolve_them_first FROM DUAL'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- Re-create the user link as NOT NULL with ON DELETE CASCADE.
SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'employees'
    AND CONSTRAINT_NAME = 'fk_employees_user' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @hims_sql = IF(@hims_exists = 1, 'ALTER TABLE employees DROP FOREIGN KEY fk_employees_user', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

SET @hims_is_nullable = (
  SELECT IS_NULLABLE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'user_id'
);
SET @hims_sql = IF(@hims_is_nullable = 'YES', 'ALTER TABLE employees MODIFY user_id INT NOT NULL', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

SET @hims_sql = IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'employees'
     AND CONSTRAINT_NAME = 'fk_employees_user' AND CONSTRAINT_TYPE = 'FOREIGN KEY') = 0,
  'ALTER TABLE employees ADD CONSTRAINT fk_employees_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql;
EXECUTE hims_stmt;
DEALLOCATE PREPARE hims_stmt;

-- Drop identity columns that already live in users.
SET @hims_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'first_name');
SET @hims_sql = IF(@hims_exists = 1, 'ALTER TABLE employees DROP COLUMN first_name', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'middle_name');
SET @hims_sql = IF(@hims_exists = 1, 'ALTER TABLE employees DROP COLUMN middle_name', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'last_name');
SET @hims_sql = IF(@hims_exists = 1, 'ALTER TABLE employees DROP COLUMN last_name', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'work_email');
SET @hims_sql = IF(@hims_exists = 1, 'ALTER TABLE employees DROP COLUMN work_email', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

-- ============================================================================
-- 4. BRANDS: hardware.brand -> hardware.brand_id
-- ============================================================================
CREATE TABLE IF NOT EXISTS brands (
  brand_id INT NOT NULL AUTO_INCREMENT,
  brand_name VARCHAR(100) NOT NULL,
  PRIMARY KEY (brand_id),
  UNIQUE KEY uq_brands_brand_name (brand_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @hims_has_brand = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hardware' AND COLUMN_NAME = 'brand'
);

-- Seed one brand per distinct existing value.
SET @hims_sql = IF(
  @hims_has_brand = 1,
  'INSERT IGNORE INTO brands (brand_name)
     SELECT DISTINCT TRIM(brand) FROM hardware
     WHERE brand IS NOT NULL AND TRIM(brand) <> ''''',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hardware' AND COLUMN_NAME = 'brand_id'
);
SET @hims_sql = IF(@hims_exists = 0, 'ALTER TABLE hardware ADD COLUMN brand_id INT NULL AFTER location_id', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

-- Point each asset at its brand.
SET @hims_sql = IF(
  @hims_has_brand = 1,
  'UPDATE hardware h
     INNER JOIN brands b ON b.brand_name = TRIM(h.brand)
     SET h.brand_id = b.brand_id
     WHERE h.brand_id IS NULL',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

-- Drop the free-text column it replaces.
SET @hims_sql = IF(@hims_has_brand = 1, 'ALTER TABLE hardware DROP COLUMN brand', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'hardware'
    AND CONSTRAINT_NAME = 'fk_hardware_brand' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @hims_sql = IF(
  @hims_exists = 0,
  'ALTER TABLE hardware ADD CONSTRAINT fk_hardware_brand FOREIGN KEY (brand_id) REFERENCES brands(brand_id) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

-- ============================================================================
-- 5. HARDWARE HISTORY: append-only audit trail
-- ============================================================================
CREATE TABLE IF NOT EXISTS hardware_history (
  history_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  hardware_id INT NULL,
  asset_tag VARCHAR(50) NOT NULL,
  user_id INT NULL,
  action VARCHAR(40) NOT NULL,
  old_values JSON NULL,
  new_values JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (history_id),
  KEY idx_hardware_history_hardware (hardware_id, created_at),
  KEY idx_hardware_history_user (user_id),
  CONSTRAINT fk_hardware_history_hardware
    FOREIGN KEY (hardware_id) REFERENCES hardware(hardware_id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_hardware_history_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 6. USERS: role_id and account_status NOT NULL
-- ============================================================================
SET @hims_staff_role = (SELECT role_id FROM roles WHERE role_name = 'Staff' LIMIT 1);
SET @hims_sql = IF(
  @hims_staff_role IS NULL,
  'SELECT MIGRATION_STOPPED__the_Staff_role_is_missing_from_roles FROM DUAL',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

UPDATE users SET role_id = @hims_staff_role WHERE role_id IS NULL;
UPDATE users SET account_status = 'Disabled' WHERE account_status IS NULL;

ALTER TABLE users
  MODIFY role_id TINYINT(3) UNSIGNED NOT NULL,
  MODIFY account_status ENUM('Enabled','Disabled') NOT NULL DEFAULT 'Disabled';

-- ============================================================================
-- 7. CHECK CONSTRAINTS
-- ============================================================================
SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'chk_assignments_dates'
);
SET @hims_sql = IF(
  @hims_exists = 0,
  'ALTER TABLE assignments ADD CONSTRAINT chk_assignments_dates CHECK (expected_return >= assigned_date)',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (
  SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'chk_maintenance_cost'
);
SET @hims_sql = IF(
  @hims_exists = 0,
  'ALTER TABLE maintenance ADD CONSTRAINT chk_maintenance_cost CHECK (repair_cost >= 0)',
  'SELECT 1'
);
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

-- ============================================================================
-- 8. LOOKUP INDEXES
-- ============================================================================
SET @hims_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hardware' AND INDEX_NAME = 'idx_hardware_status');
SET @hims_sql = IF(@hims_exists = 0, 'ALTER TABLE hardware ADD INDEX idx_hardware_status (status)', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments' AND INDEX_NAME = 'idx_assignments_returned_date');
SET @hims_sql = IF(@hims_exists = 0, 'ALTER TABLE assignments ADD INDEX idx_assignments_returned_date (returned_date)', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

SET @hims_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'maintenance' AND INDEX_NAME = 'idx_maintenance_status');
SET @hims_sql = IF(@hims_exists = 0, 'ALTER TABLE maintenance ADD INDEX idx_maintenance_status (status)', 'SELECT 1');
PREPARE hims_stmt FROM @hims_sql; EXECUTE hims_stmt; DEALLOCATE PREPARE hims_stmt;

-- ============================================================================
-- 9. POSTFLIGHT
-- ============================================================================
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('assignments', 'hardware', 'users', 'employees', 'brands', 'hardware_history')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT kcu.TABLE_NAME, kcu.CONSTRAINT_NAME, kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME, rc.DELETE_RULE, rc.UPDATE_RULE
FROM information_schema.KEY_COLUMN_USAGE kcu
INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
  ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
WHERE kcu.CONSTRAINT_SCHEMA = DATABASE() AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY kcu.TABLE_NAME, kcu.CONSTRAINT_NAME;

SELECT CONSTRAINT_NAME, CHECK_CLAUSE
FROM information_schema.CHECK_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
ORDER BY CONSTRAINT_NAME;

SELECT 'users without role' AS check_name, COUNT(*) AS finding FROM users WHERE role_id IS NULL
UNION ALL
SELECT 'users without account_status', COUNT(*) FROM users WHERE account_status IS NULL
UNION ALL
SELECT 'brands', COUNT(*) FROM brands
UNION ALL
SELECT 'hardware with brand_id', COUNT(*) FROM hardware WHERE brand_id IS NOT NULL;
