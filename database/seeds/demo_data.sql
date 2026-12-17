-- HIMS demo data.
--
-- Re-runnable (idempotent): it first removes only the rows it owns (asset tags
-- starting with DEMO- and accounts at @hims.test), then rebuilds them.
-- Demo accounts: demo.im@hims.test, demo.tech@hims.test, demo.staff@hims.test.
-- Their password is intentionally not recorded in this file.
--
-- Requires: schema.sql applied and roles.sql loaded. Run as the application
-- database user (needs INSERT/UPDATE/DELETE only).

USE `hardware_inventory`;
SET NAMES utf8mb4;
SET time_zone = '+08:00';

START TRANSACTION;

-- ---------------------------------------------------------------------------
-- 1. Remove this seed's own rows (foreign-key order)
-- ---------------------------------------------------------------------------
DELETE uae FROM user_account_events uae
    INNER JOIN users u ON u.user_id = uae.user_id
    WHERE u.email LIKE '%@hims.test';

DELETE prt FROM password_reset_tokens prt
    INNER JOIN users u ON u.user_id = prt.user_id
    WHERE u.email LIKE '%@hims.test';

DELETE hh FROM hardware_history hh
    LEFT JOIN users u ON u.user_id = hh.user_id
    WHERE hh.asset_tag LIKE 'DEMO-%' OR u.email LIKE '%@hims.test';

DELETE a FROM assignments a
    LEFT JOIN hardware h ON h.hardware_id = a.hardware_id
    LEFT JOIN users u ON u.user_id = a.user_id
    WHERE h.asset_tag LIKE 'DEMO-%' OR u.email LIKE '%@hims.test';

DELETE m FROM maintenance m
    INNER JOIN hardware h ON h.hardware_id = m.hardware_id
    WHERE h.asset_tag LIKE 'DEMO-%';

DELETE FROM hardware WHERE asset_tag LIKE 'DEMO-%';

-- Employees are removed by ON DELETE CASCADE.
DELETE FROM users WHERE email LIKE '%@hims.test';

-- ---------------------------------------------------------------------------
-- 2. Lookup data
-- ---------------------------------------------------------------------------
INSERT INTO departments (department_name, description) VALUES
    ('Information Technology', 'IT systems, assets and support'),
    ('Facilities and Logistics', 'Building, transport and equipment services'),
    ('Finance', 'Accounting, budgeting and treasury')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO categories (category_name, description) VALUES
    ('Laptops', 'Portable computers and notebooks'),
    ('Desktop Computers', 'Workstations and mini PCs'),
    ('Monitors', 'Displays and screens'),
    ('Keyboards', 'Wired and wireless keyboards'),
    ('Mice', 'Pointing devices'),
    ('Printers', 'Inkjet and laser printers'),
    ('Network Equipment', 'Routers, switches and access points'),
    ('Projectors', 'Presentation projectors')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO locations (location_name, room, description) VALUES
    ('Main Office', 'HQ-101', 'Administration floor'),
    ('Computer Laboratory', 'LAB-201', 'Training and testing lab'),
    ('Finance Office', 'FO-105', 'Finance department'),
    ('Server Room', 'SR-001', 'Network and servers'),
    ('Storage Room', 'ST-010', 'Spare equipment'),
    ('Conference Room', 'CR-301', 'Meetings and presentations')
ON DUPLICATE KEY UPDATE room = VALUES(room), description = VALUES(description);

INSERT INTO brands (brand_name) VALUES
    ('Dell'), ('HP'), ('Lenovo'), ('Asus'), ('Acer'), ('Epson')
ON DUPLICATE KEY UPDATE brand_name = VALUES(brand_name);

-- ---------------------------------------------------------------------------
-- 3. Demo accounts (Approved, Enabled, verified - no email is queued)
-- ---------------------------------------------------------------------------
INSERT INTO users
    (first_name, middle_name, last_name, email, password_hash, approval_status,
     account_status, email_verified_at, role_id)
VALUES
    ('Maria', NULL, 'Santos', 'demo.im@hims.test',
     '$2y$10$6Un/jHscXpKIXAW/p.TDR.LGDCAkfBQG6ERIV/EYvj387.LoRcamu',
     'Approved', 'Enabled', NOW(), (SELECT role_id FROM roles WHERE role_name = 'Inventory Manager')),
    ('Carlo', NULL, 'Reyes', 'demo.tech@hims.test',
     '$2y$10$pmuEbjcfQ9.ZMTwpLurJTuuQv1rIc3f/yX0YofAocujloa.N4mj8C',
     'Approved', 'Enabled', NOW(), (SELECT role_id FROM roles WHERE role_name = 'Technician')),
    ('Ana', NULL, 'Cruz', 'demo.staff@hims.test',
     '$2y$10$0Gfs6jKKzupy8ffXBJYBFOstLDAeVYBoHbdXHRYZhxrezByiuVuEW',
     'Approved', 'Enabled', NOW(), (SELECT role_id FROM roles WHERE role_name = 'Staff'))
ON DUPLICATE KEY UPDATE
    password_hash = VALUES(password_hash),
    approval_status = 'Approved',
    account_status = 'Enabled',
    email_verified_at = NOW(),
    role_id = VALUES(role_id);

INSERT INTO employees
    (employee_number, phone, position, employment_status, department_id, user_id)
SELECT 'EMP-DEMO-001', '0917 100 0001', 'IT Asset Manager', 'Active', d.department_id, u.user_id
FROM users u
INNER JOIN departments d ON d.department_name = 'Information Technology'
WHERE u.email = 'demo.im@hims.test'
ON DUPLICATE KEY UPDATE
    position = VALUES(position), department_id = VALUES(department_id), employment_status = 'Active';

INSERT INTO employees
    (employee_number, phone, position, employment_status, department_id, user_id)
SELECT 'EMP-DEMO-002', '0917 100 0002', 'IT Support Technician', 'Active', d.department_id, u.user_id
FROM users u
INNER JOIN departments d ON d.department_name = 'Information Technology'
WHERE u.email = 'demo.tech@hims.test'
ON DUPLICATE KEY UPDATE
    position = VALUES(position), department_id = VALUES(department_id), employment_status = 'Active';

INSERT INTO employees
    (employee_number, phone, position, employment_status, department_id, user_id)
SELECT 'EMP-DEMO-003', '0917 100 0003', 'Finance Assistant', 'Active', d.department_id, u.user_id
FROM users u
INNER JOIN departments d ON d.department_name = 'Finance'
WHERE u.email = 'demo.staff@hims.test'
ON DUPLICATE KEY UPDATE
    position = VALUES(position), department_id = VALUES(department_id), employment_status = 'Active';

-- ---------------------------------------------------------------------------
-- 4. Hardware (inserted Available; statuses change after assignments/repairs)
-- ---------------------------------------------------------------------------
INSERT INTO hardware
    (asset_tag, hardware_name, category_id, location_id, brand_id, model,
     serial_number, purchase_date, purchase_cost, condition_status, status, description)
VALUES
    ('DEMO-LAP-001', 'Dell Latitude 5440',
     (SELECT category_id FROM categories WHERE category_name = 'Laptops'),
     (SELECT location_id FROM locations WHERE location_name = 'Main Office'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Dell'),
     'Latitude 5440', 'SN-DL5440-0001', DATE_SUB(CURDATE(), INTERVAL 190 DAY),
     55000.00, 'New', 'Available', 'Standard office laptop'),
    ('DEMO-LAP-002', 'Lenovo ThinkPad E14',
     (SELECT category_id FROM categories WHERE category_name = 'Laptops'),
     (SELECT location_id FROM locations WHERE location_name = 'Finance Office'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Lenovo'),
     'ThinkPad E14 Gen 5', 'SN-LN-E14-0002', DATE_SUB(CURDATE(), INTERVAL 280 DAY),
     48000.00, 'Good', 'Available', 'Finance workstation laptop'),
    ('DEMO-LAP-003', 'HP EliteBook 840 G10',
     (SELECT category_id FROM categories WHERE category_name = 'Laptops'),
     (SELECT location_id FROM locations WHERE location_name = 'Computer Laboratory'),
     (SELECT brand_id FROM brands WHERE brand_name = 'HP'),
     'EliteBook 840 G10', 'SN-HP-840-0003', DATE_SUB(CURDATE(), INTERVAL 400 DAY),
     62000.00, 'Fair', 'Available', 'Shared training laptop'),
    ('DEMO-DSK-001', 'Dell OptiPlex 7010',
     (SELECT category_id FROM categories WHERE category_name = 'Desktop Computers'),
     (SELECT location_id FROM locations WHERE location_name = 'Computer Laboratory'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Dell'),
     'OptiPlex 7010', 'SN-DL-OPT-0004', DATE_SUB(CURDATE(), INTERVAL 330 DAY),
     38000.00, 'Good', 'Available', 'Lab workstation'),
    ('DEMO-DSK-002', 'HP ProDesk 400 G7',
     (SELECT category_id FROM categories WHERE category_name = 'Desktop Computers'),
     (SELECT location_id FROM locations WHERE location_name = 'Main Office'),
     (SELECT brand_id FROM brands WHERE brand_name = 'HP'),
     'ProDesk 400 G7', 'SN-HP-PD4-0005', DATE_SUB(CURDATE(), INTERVAL 140 DAY),
     34000.00, 'New', 'Available', 'Reception workstation'),
    ('DEMO-MON-001', 'Dell P2419H Monitor',
     (SELECT category_id FROM categories WHERE category_name = 'Monitors'),
     (SELECT location_id FROM locations WHERE location_name = 'Finance Office'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Dell'),
     'P2419H', 'SN-DL-P24-0006', DATE_SUB(CURDATE(), INTERVAL 470 DAY),
     9500.00, 'Good', 'Available', '24-inch office monitor'),
    ('DEMO-MON-002', 'Asus VA24E Monitor',
     (SELECT category_id FROM categories WHERE category_name = 'Monitors'),
     (SELECT location_id FROM locations WHERE location_name = 'Storage Room'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Asus'),
     'VA24E', 'SN-AS-VA24-0007', DATE_SUB(CURDATE(), INTERVAL 220 DAY),
     8200.00, 'New', 'Available', 'Spare monitor'),
    ('DEMO-KEY-001', 'Dell KB216 Keyboard',
     (SELECT category_id FROM categories WHERE category_name = 'Keyboards'),
     (SELECT location_id FROM locations WHERE location_name = 'Computer Laboratory'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Dell'),
     'KB216', 'SN-DL-KB-0008', DATE_SUB(CURDATE(), INTERVAL 530 DAY),
     950.00, 'Good', 'Available', 'USB keyboard'),
    ('DEMO-MOU-001', 'HP X500 Mouse',
     (SELECT category_id FROM categories WHERE category_name = 'Mice'),
     (SELECT location_id FROM locations WHERE location_name = 'Main Office'),
     (SELECT brand_id FROM brands WHERE brand_name = 'HP'),
     'X500', 'SN-HP-M500-0009', DATE_SUB(CURDATE(), INTERVAL 530 DAY),
     650.00, 'Good', 'Available', 'USB mouse'),
    ('DEMO-PRN-001', 'Epson L3250 Printer',
     (SELECT category_id FROM categories WHERE category_name = 'Printers'),
     (SELECT location_id FROM locations WHERE location_name = 'Finance Office'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Epson'),
     'L3250', 'SN-EP-L3250-0010', DATE_SUB(CURDATE(), INTERVAL 720 DAY),
     12500.00, 'Fair', 'Available', 'Finance inkjet printer'),
    ('DEMO-PRN-002', 'HP LaserJet M404dn',
     (SELECT category_id FROM categories WHERE category_name = 'Printers'),
     (SELECT location_id FROM locations WHERE location_name = 'Main Office'),
     (SELECT brand_id FROM brands WHERE brand_name = 'HP'),
     'LaserJet M404dn', 'SN-HP-M404-0011', DATE_SUB(CURDATE(), INTERVAL 1300 DAY),
     21000.00, 'Poor', 'Available', 'Main office laser printer'),
    ('DEMO-NET-001', 'Asus RT-AX58U Router',
     (SELECT category_id FROM categories WHERE category_name = 'Network Equipment'),
     (SELECT location_id FROM locations WHERE location_name = 'Server Room'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Asus'),
     'RT-AX58U', 'SN-AS-AX58-0012', DATE_SUB(CURDATE(), INTERVAL 260 DAY),
     6800.00, 'Good', 'Available', 'Wireless router'),
    ('DEMO-NET-002', 'Asus XG-U2008 Switch',
     (SELECT category_id FROM categories WHERE category_name = 'Network Equipment'),
     (SELECT location_id FROM locations WHERE location_name = 'Server Room'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Asus'),
     'XG-U2008', 'SN-AS-U2008-0013', DATE_SUB(CURDATE(), INTERVAL 430 DAY),
     7200.00, 'Good', 'Available', '10-port switch'),
    ('DEMO-PRJ-001', 'Epson EB-X51 Projector',
     (SELECT category_id FROM categories WHERE category_name = 'Projectors'),
     (SELECT location_id FROM locations WHERE location_name = 'Conference Room'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Epson'),
     'EB-X51', 'SN-EP-X51-0014', DATE_SUB(CURDATE(), INTERVAL 640 DAY),
     28500.00, 'Good', 'Available', 'Conference projector'),
    ('DEMO-PRJ-002', 'Acer X1327Wi Projector',
     (SELECT category_id FROM categories WHERE category_name = 'Projectors'),
     (SELECT location_id FROM locations WHERE location_name = 'Conference Room'),
     (SELECT brand_id FROM brands WHERE brand_name = 'Acer'),
     'X1327Wi', 'SN-AC-X1327-0015', DATE_SUB(CURDATE(), INTERVAL 1100 DAY),
     24500.00, 'Fair', 'Available', 'Backup projector');

-- ---------------------------------------------------------------------------
-- 5. Assignments (hardware is still Available here, as the trigger requires)
-- ---------------------------------------------------------------------------
INSERT INTO assignments (hardware_id, user_id, assigned_date, expected_return, returned_date)
SELECT h.hardware_id, u.user_id, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL
FROM hardware h
INNER JOIN users u ON u.email = 'demo.staff@hims.test'
WHERE h.asset_tag = 'DEMO-LAP-003';
SET @assign_overdue := LAST_INSERT_ID();

INSERT INTO assignments (hardware_id, user_id, assigned_date, expected_return, returned_date)
SELECT h.hardware_id, u.user_id, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), NULL
FROM hardware h
INNER JOIN users u ON u.email = 'demo.tech@hims.test'
WHERE h.asset_tag = 'DEMO-DSK-001';
SET @assign_lab := LAST_INSERT_ID();

INSERT INTO assignments (hardware_id, user_id, assigned_date, expected_return, returned_date)
SELECT h.hardware_id, u.user_id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL
FROM hardware h
INNER JOIN users u ON u.email = 'demo.im@hims.test'
WHERE h.asset_tag = 'DEMO-MON-001';
SET @assign_monitor := LAST_INSERT_ID();

INSERT INTO assignments (hardware_id, user_id, assigned_date, expected_return, returned_date)
SELECT h.hardware_id, u.user_id, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 23 DAY), DATE_SUB(CURDATE(), INTERVAL 25 DAY)
FROM hardware h
INNER JOIN users u ON u.email = 'demo.staff@hims.test'
WHERE h.asset_tag = 'DEMO-KEY-001';
SET @assign_returned_keyboard := LAST_INSERT_ID();

INSERT INTO assignments (hardware_id, user_id, assigned_date, expected_return, returned_date)
SELECT h.hardware_id, u.user_id, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 13 DAY), DATE_SUB(CURDATE(), INTERVAL 14 DAY)
FROM hardware h
INNER JOIN users u ON u.email = 'demo.im@hims.test'
WHERE h.asset_tag = 'DEMO-MOU-001';
SET @assign_returned_mouse := LAST_INSERT_ID();

UPDATE hardware SET status = 'Assigned'
WHERE asset_tag IN ('DEMO-LAP-003', 'DEMO-DSK-001', 'DEMO-MON-001');

-- ---------------------------------------------------------------------------
-- 6. Maintenance (1 ongoing, 2 completed)
-- ---------------------------------------------------------------------------
INSERT INTO maintenance (hardware_id, technician_id, issue_description, action_taken, maintenance_date, repair_cost, status)
SELECT h.hardware_id, u.user_id, 'Paper jam sensor keeps reporting a false jam.', NULL,
       DATE_SUB(CURDATE(), INTERVAL 3 DAY), 0.00, 'Ongoing'
FROM hardware h
INNER JOIN users u ON u.email = 'demo.tech@hims.test'
WHERE h.asset_tag = 'DEMO-PRN-002';
SET @maint_ongoing := LAST_INSERT_ID();

INSERT INTO maintenance (hardware_id, technician_id, issue_description, action_taken, maintenance_date, repair_cost, status)
SELECT h.hardware_id, u.user_id, 'Projector lamp replacement needed.', 'Replaced projector lamp',
       DATE_SUB(CURDATE(), INTERVAL 40 DAY), 3500.00, 'Completed'
FROM hardware h
INNER JOIN users u ON u.email = 'demo.tech@hims.test'
WHERE h.asset_tag = 'DEMO-PRJ-002';
SET @maint_projector := LAST_INSERT_ID();

INSERT INTO maintenance (hardware_id, technician_id, issue_description, action_taken, maintenance_date, repair_cost, status)
SELECT h.hardware_id, u.user_id, 'Intermittent port failure on the switch.', 'Replaced port module',
       DATE_SUB(CURDATE(), INTERVAL 15 DAY), 1200.00, 'Completed'
FROM hardware h
INNER JOIN users u ON u.email = 'demo.tech@hims.test'
WHERE h.asset_tag = 'DEMO-NET-002';
SET @maint_switch := LAST_INSERT_ID();

UPDATE hardware SET status = 'Under Maintenance' WHERE asset_tag = 'DEMO-PRN-002';

-- ---------------------------------------------------------------------------
-- 7. Hardware history (same shapes the app writes)
-- ---------------------------------------------------------------------------
INSERT INTO hardware_history
    (hardware_id, asset_tag, user_id, action, old_values, new_values, created_at)
SELECT h.hardware_id, h.asset_tag, u.user_id, 'created', NULL,
       JSON_OBJECT(
           'hardware_name', h.hardware_name,
           'category', c.category_name,
           'location', l.location_name,
           'brand', b.brand_name,
           'model', h.model,
           'serial_number', h.serial_number,
           'purchase_date', DATE_FORMAT(h.purchase_date, '%Y-%m-%d'),
           'purchase_cost', CAST(h.purchase_cost AS CHAR),
           'condition_status', h.condition_status,
           'status', 'Available',
           'description', h.description
       ),
       TIMESTAMP(h.purchase_date, '08:30:00')
FROM hardware h
INNER JOIN categories c ON c.category_id = h.category_id
INNER JOIN locations l ON l.location_id = h.location_id
LEFT JOIN brands b ON b.brand_id = h.brand_id
INNER JOIN users u ON u.email = 'demo.im@hims.test'
WHERE h.asset_tag LIKE 'DEMO-%';

INSERT INTO hardware_history
    (hardware_id, asset_tag, user_id, action, old_values, new_values, created_at)
SELECT a.hardware_id, h.asset_tag, a.user_id, 'assigned',
       JSON_OBJECT('status', 'Available'),
       JSON_OBJECT(
           'assignment_id', a.assignment_id,
           'user_id', a.user_id,
           'assigned_date', DATE_FORMAT(a.assigned_date, '%Y-%m-%d'),
           'expected_return', DATE_FORMAT(a.expected_return, '%Y-%m-%d'),
           'status', 'Assigned'
       ),
       TIMESTAMP(a.assigned_date, '09:15:00')
FROM assignments a
INNER JOIN hardware h ON h.hardware_id = a.hardware_id
WHERE h.asset_tag LIKE 'DEMO-%';

INSERT INTO hardware_history
    (hardware_id, asset_tag, user_id, action, old_values, new_values, created_at)
SELECT a.hardware_id, h.asset_tag, a.user_id, 'returned',
       JSON_OBJECT('assignment_id', a.assignment_id, 'returned_date', NULL),
       JSON_OBJECT('assignment_id', a.assignment_id, 'returned_date', DATE_FORMAT(a.returned_date, '%Y-%m-%d')),
       TIMESTAMP(a.returned_date, '16:40:00')
FROM assignments a
INNER JOIN hardware h ON h.hardware_id = a.hardware_id
WHERE h.asset_tag LIKE 'DEMO-%' AND a.returned_date IS NOT NULL;

INSERT INTO hardware_history
    (hardware_id, asset_tag, user_id, action, old_values, new_values, created_at)
SELECT m.hardware_id, h.asset_tag, u.user_id, 'maintenance_created', NULL,
       JSON_OBJECT(
           'maintenance_id', m.maintenance_id,
           'technician_id', m.technician_id,
           'technician_name', CONCAT(tu.first_name, ' ', tu.last_name),
           'maintenance_date', DATE_FORMAT(m.maintenance_date, '%Y-%m-%d'),
           'repair_cost', m.repair_cost,
           'status', m.status,
           'issue_description', m.issue_description,
           'action_taken', m.action_taken
       ),
       TIMESTAMP(m.maintenance_date, '10:00:00')
FROM maintenance m
INNER JOIN hardware h ON h.hardware_id = m.hardware_id
INNER JOIN users tu ON tu.user_id = m.technician_id
INNER JOIN users u ON u.email = 'demo.tech@hims.test'
WHERE h.asset_tag LIKE 'DEMO-%';

INSERT INTO hardware_history
    (hardware_id, asset_tag, user_id, action, old_values, new_values, created_at)
SELECT m.hardware_id, h.asset_tag, u.user_id, 'maintenance_completed',
       JSON_OBJECT(
           'maintenance_id', m.maintenance_id,
           'technician_id', m.technician_id,
           'technician_name', CONCAT(tu.first_name, ' ', tu.last_name),
           'status', 'Ongoing',
           'repair_cost', 0,
           'action_taken', NULL
       ),
       JSON_OBJECT(
           'maintenance_id', m.maintenance_id,
           'technician_id', m.technician_id,
           'technician_name', CONCAT(tu.first_name, ' ', tu.last_name),
           'status', 'Completed',
           'repair_cost', m.repair_cost,
           'action_taken', m.action_taken
       ),
       TIMESTAMP(DATE_ADD(m.maintenance_date, INTERVAL 2 DAY), '15:00:00')
FROM maintenance m
INNER JOIN hardware h ON h.hardware_id = m.hardware_id
INNER JOIN users tu ON tu.user_id = m.technician_id
INNER JOIN users u ON u.email = 'demo.tech@hims.test'
WHERE h.asset_tag LIKE 'DEMO-%' AND m.status = 'Completed';

COMMIT;
