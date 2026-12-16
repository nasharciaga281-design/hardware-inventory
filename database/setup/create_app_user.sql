-- HIMS application database account.
--
-- Run once as a MySQL administrator (for example root) after importing
-- schema.sql. Replace CHANGE_ME below with the real password, then put the
-- same password in backend/config/local.php (never commit local.php).
--
-- The account gets data access plus read-only access to the reporting views
-- and the summary procedure. It needs no DDL privileges.

CREATE USER IF NOT EXISTS 'hims_app'@'localhost' IDENTIFIED BY 'CHANGE_ME';
CREATE USER IF NOT EXISTS 'hims_app'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME';

GRANT SELECT, INSERT, UPDATE, DELETE ON hardware_inventory.* TO 'hims_app'@'localhost';
GRANT SELECT ON hardware_inventory.v_hardware_overview TO 'hims_app'@'localhost';
GRANT SELECT ON hardware_inventory.v_active_assignments TO 'hims_app'@'localhost';
GRANT SELECT ON hardware_inventory.v_maintenance_costs TO 'hims_app'@'localhost';
GRANT EXECUTE ON PROCEDURE hardware_inventory.sp_hardware_summary TO 'hims_app'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE ON hardware_inventory.* TO 'hims_app'@'127.0.0.1';
GRANT SELECT ON hardware_inventory.v_hardware_overview TO 'hims_app'@'127.0.0.1';
GRANT SELECT ON hardware_inventory.v_active_assignments TO 'hims_app'@'127.0.0.1';
GRANT SELECT ON hardware_inventory.v_maintenance_costs TO 'hims_app'@'127.0.0.1';
GRANT EXECUTE ON PROCEDURE hardware_inventory.sp_hardware_summary TO 'hims_app'@'127.0.0.1';

FLUSH PRIVILEGES;
