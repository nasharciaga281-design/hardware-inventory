-- HIMS Phase 6: data integrity for hardware serial numbers and employee status.
--
-- Apply manually as root AFTER backing up the database:
--   mysqldump -u root --all-databases --routines --triggers --events > backup.sql
--   mysql -u root hardware_inventory < database/migrations/phase6_integrity_migration.sql
--
-- MySQL/MariaDB DDL auto-commits. Every block is guarded through
-- information_schema and is safe to re-run. The preflight SELECTs must report
-- zero duplicate serials and zero unexpected statuses before the ALTERs run;
-- if the unique key build fails, resolve the duplicates first instead of
-- forcing anything.
--
-- Changes:
--   1. Blank-string serial numbers become NULL (a serial is optional, and
--      MariaDB/MySQL unique keys allow multiple NULLs).
--   2. UNIQUE KEY uq_hardware_serial_number on hardware(serial_number).
--      The bulk-add form already refuses duplicate serials; this makes the
--      rule hold for single add/edit and for direct writes as well.
--   3. CHECK chk_employees_status restricts employment_status to the values
--      the app already offers: Active, On Leave, Inactive.

USE `hardware_inventory`;
SET NAMES utf8mb4;

-- ============================================================================
-- 0. PREFLIGHT (read-only)
-- ============================================================================
SELECT 'hardware duplicate serials' AS check_name, COUNT(*) AS finding
FROM (
  SELECT serial_number
  FROM hardware
  WHERE serial_number IS NOT NULL
  GROUP BY serial_number
  HAVING COUNT(*) > 1
) AS duplicated_serials
UNION ALL
SELECT 'hardware blank-string serials', COUNT(*) FROM hardware WHERE serial_number = ''
UNION ALL
SELECT 'hardware NULL serials', COUNT(*) FROM hardware WHERE serial_number IS NULL;

SELECT employment_status, COUNT(*) AS finding
FROM employees
GROUP BY employment_status
ORDER BY employment_status;

-- ============================================================================
-- 1. Blank strings are not serial numbers; store them as NULL.
-- ============================================================================
UPDATE hardware
SET serial_number = NULL
WHERE serial_number = '';

-- ============================================================================
-- 2. Unique serial number (multiple NULLs remain allowed).
-- ============================================================================
SET @hims_has_serial_key = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hardware'
    AND INDEX_NAME = 'uq_hardware_serial_number'
);
SET @hims_sql = IF(@hims_has_serial_key = 0,
  'ALTER TABLE `hardware` ADD UNIQUE KEY `uq_hardware_serial_number` (`serial_number`)',
  'SELECT 1');
PREPARE stmt FROM @hims_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 3. Constrain employee status to the values the app already writes.
-- ============================================================================
SET @hims_has_status_check = (
  SELECT COUNT(*)
  FROM information_schema.CHECK_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND CONSTRAINT_NAME = 'chk_employees_status'
);
SET @hims_sql = IF(@hims_has_status_check = 0,
  'ALTER TABLE `employees` ADD CONSTRAINT `chk_employees_status` CHECK (`employment_status` IN (''Active'', ''On Leave'', ''Inactive''))',
  'SELECT 1');
PREPARE stmt FROM @hims_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 4. POSTFLIGHT (read-only)
-- ============================================================================
SELECT 'uq_hardware_serial_number' AS check_name,
       IF(COUNT(*) = 1, 'present', 'MISSING') AS finding
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'hardware'
  AND INDEX_NAME = 'uq_hardware_serial_number';

SELECT 'chk_employees_status' AS check_name, CHECK_CLAUSE AS finding
FROM information_schema.CHECK_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND CONSTRAINT_NAME = 'chk_employees_status';

SELECT 'hardware blank-string serials' AS check_name, COUNT(*) AS finding
FROM hardware WHERE serial_number = ''
UNION ALL
SELECT 'hardware duplicate serials', COUNT(*)
FROM (
  SELECT serial_number
  FROM hardware
  WHERE serial_number IS NOT NULL
  GROUP BY serial_number
  HAVING COUNT(*) > 1
) AS duplicated_serials;
