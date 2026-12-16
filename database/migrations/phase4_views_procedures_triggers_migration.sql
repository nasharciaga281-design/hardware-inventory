-- HIMS Phase 4: reporting views, assignment guard trigger, hardware summary procedure.
--
-- Apply manually as root after backing up:
--   mysqldump -u root --databases hardware_inventory > backup.sql
--   mysql -u root hardware_inventory < database/migrations/phase4_views_procedures_triggers_migration.sql
--
-- Adds database objects only. No table or column is changed.
-- The GRANT statements at the end expect the hims_app accounts created for this deployment.

USE `hardware_inventory`;
SET NAMES utf8mb4;

-- ============================================================================
-- 1. REPORTING VIEWS
-- ============================================================================

-- Hardware with its lookup names and current status.
CREATE OR REPLACE VIEW v_hardware_overview AS
SELECT
    h.hardware_id,
    h.asset_tag,
    h.hardware_name,
    c.category_name,
    l.location_name,
    l.room,
    b.brand_name,
    h.model,
    h.serial_number,
    h.purchase_date,
    h.purchase_cost,
    h.condition_status,
    h.status
FROM hardware h
INNER JOIN categories c ON c.category_id = h.category_id
INNER JOIN locations l ON l.location_id = h.location_id
LEFT JOIN brands b ON b.brand_id = h.brand_id;

-- Assignments that have not been returned yet, with the custodian and overdue days.
-- days_overdue follows the caller's MySQL session time zone (the app sets it to +08:00).
CREATE OR REPLACE VIEW v_active_assignments AS
SELECT
    a.assignment_id,
    a.hardware_id,
    h.asset_tag,
    h.hardware_name,
    a.user_id,
    CONCAT(u.first_name, ' ', u.last_name) AS assignee,
    u.email AS assignee_email,
    a.assigned_date,
    a.expected_return,
    GREATEST(DATEDIFF(CURDATE(), a.expected_return), 0) AS days_overdue
FROM assignments a
INNER JOIN hardware h ON h.hardware_id = a.hardware_id
INNER JOIN users u ON u.user_id = a.user_id
WHERE a.returned_date IS NULL;

-- Repair totals per hardware, carrying its category.
-- Includes BOTH Ongoing and Completed repairs (maintenance.repair_cost is summed for every row).
CREATE OR REPLACE VIEW v_maintenance_costs AS
SELECT
    h.hardware_id,
    h.asset_tag,
    h.hardware_name,
    c.category_id,
    c.category_name,
    COUNT(m.maintenance_id) AS repair_count,
    COALESCE(SUM(m.repair_cost), 0) AS total_repair_cost
FROM maintenance m
INNER JOIN hardware h ON h.hardware_id = m.hardware_id
INNER JOIN categories c ON c.category_id = h.category_id
GROUP BY h.hardware_id, h.asset_tag, h.hardware_name, c.category_id, c.category_name;

-- ============================================================================
-- 2. TRIGGER: defense in depth for assignment inserts
-- ============================================================================
-- The application already checks availability under a FOR UPDATE lock; this
-- trigger protects the data when rows are written outside the application.
DROP TRIGGER IF EXISTS trg_assignments_available_only;

DELIMITER //
CREATE TRIGGER trg_assignments_available_only
BEFORE INSERT ON assignments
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
END//
DELIMITER ;

-- ============================================================================
-- 3. STORED PROCEDURE: one device's details, custodian, and repair totals
-- ============================================================================
DROP PROCEDURE IF EXISTS sp_hardware_summary;

DELIMITER //
CREATE PROCEDURE sp_hardware_summary(IN p_hardware_id INT)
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
END//
DELIMITER ;

-- ============================================================================
-- 4. PRIVILEGES for the application account (nothing beyond SELECT on the views
--    and EXECUTE on the procedure)
-- ============================================================================
GRANT SELECT ON hardware_inventory.v_hardware_overview TO 'hims_app'@'localhost';
GRANT SELECT ON hardware_inventory.v_active_assignments TO 'hims_app'@'localhost';
GRANT SELECT ON hardware_inventory.v_maintenance_costs TO 'hims_app'@'localhost';
GRANT EXECUTE ON PROCEDURE hardware_inventory.sp_hardware_summary TO 'hims_app'@'localhost';

GRANT SELECT ON hardware_inventory.v_hardware_overview TO 'hims_app'@'127.0.0.1';
GRANT SELECT ON hardware_inventory.v_active_assignments TO 'hims_app'@'127.0.0.1';
GRANT SELECT ON hardware_inventory.v_maintenance_costs TO 'hims_app'@'127.0.0.1';
GRANT EXECUTE ON PROCEDURE hardware_inventory.sp_hardware_summary TO 'hims_app'@'127.0.0.1';

FLUSH PRIVILEGES;

-- ============================================================================
-- 5. POSTFLIGHT
-- ============================================================================
SELECT TABLE_NAME AS view_name
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME;

SELECT ROUTINE_NAME, ROUTINE_TYPE
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = DATABASE()
ORDER BY ROUTINE_NAME;

SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = DATABASE();
