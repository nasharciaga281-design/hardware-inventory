-- HIMS schema extras: CHECK constraints, views, procedure and triggers.
--
-- Kept out of schema_workbench.sql because MySQL Workbench 8.0.x crashes in
-- db.mysql.parser.grt.dll when it parses CHECK constraints, DELIMITER blocks
-- or views during "Reverse Engineer SQL Script". Run this file afterwards
-- with the mysql client (or the Workbench SQL editor) to complete the schema:
--
--   mysql -u root hardware_inventory < database/schema_extras.sql
--
-- Requires: schema_workbench.sql (or schema.sql) applied first.
-- Re-runnable: drops each object before recreating it.

USE `hardware_inventory`;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- 1. CHECK constraints
-- ---------------------------------------------------------------------------
SET @has_chk_assignments = (
  SELECT COUNT(*) FROM information_schema.check_constraints
  WHERE constraint_schema = DATABASE()
    AND table_name = 'assignments'
    AND check_clause LIKE '%expected_return%assigned_date%'
);
SET @sql = IF(@has_chk_assignments = 0,
  'ALTER TABLE `assignments` ADD CONSTRAINT `chk_assignments_dates` CHECK (`expected_return` >= `assigned_date`)',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_chk_maintenance = (
  SELECT COUNT(*) FROM information_schema.check_constraints
  WHERE constraint_schema = DATABASE()
    AND table_name = 'maintenance'
    AND check_clause LIKE '%repair_cost%'
);
SET @sql = IF(@has_chk_maintenance = 0,
  'ALTER TABLE `maintenance` ADD CONSTRAINT `chk_maintenance_cost` CHECK (`repair_cost` >= 0)',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_chk_history_old = (
  SELECT COUNT(*) FROM information_schema.check_constraints
  WHERE constraint_schema = DATABASE()
    AND table_name = 'hardware_history'
    AND check_clause LIKE '%old_values%'
);
SET @sql = IF(@has_chk_history_old = 0,
  'ALTER TABLE `hardware_history` ADD CONSTRAINT `chk_hardware_history_old_json` CHECK (json_valid(`old_values`))',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_chk_history_new = (
  SELECT COUNT(*) FROM information_schema.check_constraints
  WHERE constraint_schema = DATABASE()
    AND table_name = 'hardware_history'
    AND check_clause LIKE '%new_values%'
);
SET @sql = IF(@has_chk_history_new = 0,
  'ALTER TABLE `hardware_history` ADD CONSTRAINT `chk_hardware_history_new_json` CHECK (json_valid(`new_values`))',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 2. Views
-- ---------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_hardware_overview` AS
SELECT
  h.`hardware_id`,
  h.`asset_tag`,
  h.`hardware_name`,
  c.`category_name`,
  l.`location_name`,
  l.`room`,
  b.`brand_name`,
  h.`model`,
  h.`serial_number`,
  h.`purchase_date`,
  h.`purchase_cost`,
  h.`condition_status`,
  h.`status`
FROM `hardware` h
JOIN `categories` c ON c.`category_id` = h.`category_id`
JOIN `locations` l ON l.`location_id` = h.`location_id`
LEFT JOIN `brands` b ON b.`brand_id` = h.`brand_id`;

CREATE OR REPLACE VIEW `v_active_assignments` AS
SELECT
  a.`assignment_id`,
  a.`hardware_id`,
  h.`asset_tag`,
  h.`hardware_name`,
  a.`user_id`,
  CONCAT(u.`first_name`, ' ', u.`last_name`) AS `assignee`,
  u.`email` AS `assignee_email`,
  a.`assigned_date`,
  a.`expected_return`,
  GREATEST(TO_DAYS(CURDATE()) - TO_DAYS(a.`expected_return`), 0) AS `days_overdue`
FROM `assignments` a
JOIN `hardware` h ON h.`hardware_id` = a.`hardware_id`
JOIN `users` u ON u.`user_id` = a.`user_id`
WHERE a.`returned_date` IS NULL;

CREATE OR REPLACE VIEW `v_maintenance_costs` AS
SELECT
  h.`hardware_id`,
  h.`asset_tag`,
  h.`hardware_name`,
  c.`category_id`,
  c.`category_name`,
  COUNT(m.`maintenance_id`) AS `repair_count`,
  COALESCE(SUM(m.`repair_cost`), 0) AS `total_repair_cost`
FROM `maintenance` m
JOIN `hardware` h ON h.`hardware_id` = m.`hardware_id`
JOIN `categories` c ON c.`category_id` = h.`category_id`
GROUP BY h.`hardware_id`, h.`asset_tag`, h.`hardware_name`, c.`category_id`, c.`category_name`;

-- ---------------------------------------------------------------------------
-- 3. Stored procedure
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS `sp_hardware_summary`;
DELIMITER ;;
CREATE PROCEDURE `sp_hardware_summary`(IN p_hardware_id INT)
    SQL SECURITY INVOKER
BEGIN
    SELECT
        h.hardware_id,
        h.asset_tag,
        h.hardware_name,
        c.category_name,
        l.location_name,
        b.brand_name,
        h.model,
        h.serial_number,
        h.condition_status,
        h.status,
        h.purchase_date,
        h.purchase_cost,
        CONCAT(u.first_name, ' ', u.last_name) AS current_assignee,
        u.email AS assignee_email,
        a.assigned_date,
        a.expected_return,
        (SELECT COUNT(*) FROM maintenance m WHERE m.hardware_id = h.hardware_id) AS repair_count,
        (SELECT COALESCE(SUM(m.repair_cost), 0) FROM maintenance m WHERE m.hardware_id = h.hardware_id) AS total_repair_cost
    FROM hardware h
    INNER JOIN categories c ON c.category_id = h.category_id
    INNER JOIN locations l ON l.location_id = h.location_id
    LEFT JOIN brands b ON b.brand_id = h.brand_id
    LEFT JOIN assignments a ON a.hardware_id = h.hardware_id AND a.returned_date IS NULL
    LEFT JOIN users u ON u.user_id = a.user_id
    WHERE h.hardware_id = p_hardware_id
    ORDER BY a.assigned_date DESC, a.assignment_id DESC
    LIMIT 1;
END ;;
DELIMITER ;

-- ---------------------------------------------------------------------------
-- 4. Triggers
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS `trg_assignments_available_only`;
DROP TRIGGER IF EXISTS `trg_protect_user_manage_permission`;
DROP TRIGGER IF EXISTS `trg_protect_admin_user_manage_update`;
DROP TRIGGER IF EXISTS `trg_protect_admin_user_manage_delete`;

DELIMITER ;;
CREATE TRIGGER `trg_assignments_available_only`
BEFORE INSERT ON `assignments`
FOR EACH ROW
BEGIN
    DECLARE current_status VARCHAR(32);

    SELECT status INTO current_status
    FROM hardware
    WHERE hardware_id = NEW.hardware_id;

    IF current_status IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cannot assign hardware that does not exist.';
    ELSEIF current_status <> 'Available' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cannot assign hardware that is not Available.';
    END IF;
END ;;

CREATE TRIGGER `trg_protect_user_manage_permission`
BEFORE DELETE ON `permissions`
FOR EACH ROW
BEGIN
    IF OLD.permission_code = 'user.manage' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The user.manage permission cannot be deleted.';
    END IF;
END ;;

CREATE TRIGGER `trg_protect_admin_user_manage_update`
BEFORE UPDATE ON `role_permissions`
FOR EACH ROW
BEGIN
    IF OLD.role_id = (SELECT role_id FROM roles WHERE role_name = 'Admin' LIMIT 1)
       AND OLD.permission_id = (SELECT permission_id FROM permissions WHERE permission_code = 'user.manage' LIMIT 1)
       AND (NEW.role_id <> OLD.role_id OR NEW.permission_id <> OLD.permission_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The Admin role must keep the user.manage permission.';
    END IF;
END ;;

CREATE TRIGGER `trg_protect_admin_user_manage_delete`
BEFORE DELETE ON `role_permissions`
FOR EACH ROW
BEGIN
    IF OLD.role_id = (SELECT role_id FROM roles WHERE role_name = 'Admin' LIMIT 1)
       AND OLD.permission_id = (SELECT permission_id FROM permissions WHERE permission_code = 'user.manage' LIMIT 1) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The Admin role must keep the user.manage permission.';
    END IF;
END ;;
DELIMITER ;
