-- HIMS Phase 7: assigned technician on maintenance records.
--
-- Apply manually as root AFTER backing up the database:
--   mysqldump -u root --routines --triggers --databases hardware_inventory > backup.sql
--   mysql -u root hardware_inventory < database/migrations/phase7_maintenance_technician_migration.sql
--
-- MySQL/MariaDB DDL auto-commits. Every block is guarded through
-- information_schema and is safe to re-run. The preflight SELECTs report the
-- current column/backfill sources and existing repairs before any ALTER runs.
--
-- Changes:
--   1. maintenance.technician_id INT(11) NULL.
--   2. Backfill existing rows with the demo technician (demo.tech@hims.test)
--      when that account exists, otherwise with the Admin account user_id = 1.
--   3. Make maintenance.technician_id NOT NULL.
--   4. Index idx_maintenance_technician on maintenance(technician_id).
--   5. FK fk_maintenance_technician -> users(user_id)
--      ON DELETE RESTRICT ON UPDATE CASCADE.

USE `hardware_inventory`;
SET NAMES utf8mb4;

-- ============================================================================
-- 0. PREFLIGHT (read-only)
-- ============================================================================
SELECT 'maintenance rows' AS check_name, COUNT(*) AS finding
FROM maintenance
UNION ALL
SELECT 'technician_id column already present', COUNT(*)
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'maintenance'
  AND COLUMN_NAME = 'technician_id';

SELECT 'backfill candidate' AS check_name, u.user_id, u.email,
       u.approval_status, u.account_status,
       SUM(p.permission_code = 'maintenance.manage') AS has_maintenance_manage
FROM users u
LEFT JOIN role_permissions rp ON rp.role_id = u.role_id
LEFT JOIN permissions p ON p.permission_id = rp.permission_id
WHERE u.email = 'demo.tech@hims.test' OR u.user_id = 1
GROUP BY u.user_id, u.email, u.approval_status, u.account_status
ORDER BY u.user_id;

-- ============================================================================
-- 1. Add the nullable technician column.
-- ============================================================================
SET @hims_has_tech_column = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'maintenance'
    AND COLUMN_NAME = 'technician_id'
);
SET @hims_sql = IF(@hims_has_tech_column = 0,
  'ALTER TABLE `maintenance` ADD COLUMN `technician_id` INT(11) NULL AFTER `hardware_id`',
  'SELECT 1');
PREPARE stmt FROM @hims_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 2. Backfill existing rows: demo technician, else Admin user_id 1.
-- ============================================================================
SET @hims_has_tech_column = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'maintenance'
    AND COLUMN_NAME = 'technician_id'
);
SET @hims_backfill = IF(@hims_has_tech_column > 0,
  'UPDATE `maintenance`
   SET `technician_id` = COALESCE(
     (SELECT `user_id` FROM `users` WHERE `email` = ''demo.tech@hims.test'' LIMIT 1),
     (SELECT `user_id` FROM `users` WHERE `user_id` = 1 LIMIT 1)
   )
   WHERE `technician_id` IS NULL',
  'SELECT 1');
PREPARE stmt FROM @hims_backfill;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 3. Make the column mandatory now that every row has a technician.
-- ============================================================================
SET @hims_tech_nullable = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'maintenance'
    AND COLUMN_NAME = 'technician_id'
    AND IS_NULLABLE = 'YES'
);
SET @hims_sql = IF(@hims_tech_nullable > 0,
  'ALTER TABLE `maintenance` MODIFY COLUMN `technician_id` INT(11) NOT NULL',
  'SELECT 1');
PREPARE stmt FROM @hims_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 4. Index for technician lookups and reports.
-- ============================================================================
SET @hims_has_tech_index = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'maintenance'
    AND INDEX_NAME = 'idx_maintenance_technician'
);
SET @hims_sql = IF(@hims_has_tech_index = 0,
  'ALTER TABLE `maintenance` ADD KEY `idx_maintenance_technician` (`technician_id`)',
  'SELECT 1');
PREPARE stmt FROM @hims_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 5. Foreign key to the eligible account (delete restricted).
-- ============================================================================
SET @hims_has_tech_fk = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'maintenance'
    AND CONSTRAINT_NAME = 'fk_maintenance_technician'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @hims_sql = IF(@hims_has_tech_fk = 0,
  'ALTER TABLE `maintenance` ADD CONSTRAINT `fk_maintenance_technician` FOREIGN KEY (`technician_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @hims_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 6. POSTFLIGHT (read-only)
-- ============================================================================
SELECT 'technician_id column' AS check_name,
       COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'maintenance'
  AND COLUMN_NAME = 'technician_id';

SELECT 'idx_maintenance_technician' AS check_name,
       IF(COUNT(*) > 0, 'present', 'MISSING') AS finding
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'maintenance'
  AND INDEX_NAME = 'idx_maintenance_technician';

SELECT 'fk_maintenance_technician' AS check_name,
       rc.REFERENCED_TABLE_NAME, rc.UPDATE_RULE, rc.DELETE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS rc
WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
  AND rc.TABLE_NAME = 'maintenance'
  AND rc.CONSTRAINT_NAME = 'fk_maintenance_technician';

SELECT 'maintenance rows without technician' AS check_name, COUNT(*) AS finding
FROM maintenance
WHERE technician_id IS NULL;

SELECT u.user_id, u.email, COUNT(m.maintenance_id) AS repairs
FROM maintenance m
INNER JOIN users u ON u.user_id = m.technician_id
GROUP BY u.user_id, u.email
ORDER BY repairs DESC, u.user_id;
