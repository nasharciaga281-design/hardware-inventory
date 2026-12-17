<?php

// Keeps hardware.status in step with its repair records:
// any ongoing repair => 'Under Maintenance'; none left => back to 'Assigned' or 'Available'.
function maintenance_sync_hardware_status(PDO $pdo, int $hardwareId): void
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM maintenance WHERE hardware_id = ? AND status = 'Ongoing'");
    $stmt->execute([$hardwareId]);

    if ((int) $stmt->fetchColumn() > 0) {
        $pdo->prepare("UPDATE hardware SET status = 'Under Maintenance' WHERE hardware_id = ?")->execute([$hardwareId]);
    } else {
        // Repair finished: back to Assigned if still issued to someone, otherwise Available.
        $stmt = $pdo->prepare('SELECT 1 FROM assignments WHERE hardware_id = ? AND returned_date IS NULL');
        $stmt->execute([$hardwareId]);
        $backTo = $stmt->fetchColumn() ? 'Assigned' : 'Available';

        $pdo->prepare("UPDATE hardware SET status = ? WHERE hardware_id = ? AND status = 'Under Maintenance'")->execute([$backTo, $hardwareId]);
    }
}

// A Technician has maintenance.manage but not assignment.manage.
function maintenance_actor_is_technician(): bool
{
    return auth_has_permission('maintenance.manage') && !auth_has_permission('assignment.manage');
}

// Approved, enabled Technician accounts whose role holds maintenance.manage
// (looked up in the database, so a grant or revocation applies immediately).
function maintenance_eligible_technicians(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) AS technician_name,
                u.email, r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         INNER JOIN role_permissions rp ON rp.role_id = u.role_id
         INNER JOIN permissions p ON p.permission_id = rp.permission_id
         WHERE p.permission_code = 'maintenance.manage'
           AND r.role_name = ?
           AND u.approval_status = 'Approved'
           AND u.account_status = 'Enabled'
         ORDER BY u.first_name, u.last_name, u.user_id"
    );
    $stmt->execute([HIMS_ROLE_TECHNICIAN]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return array_map(static function (array $row): array {
        $row['user_id'] = (int) $row['user_id'];
        return $row;
    }, $rows);
}

function maintenance_technician_name(PDO $pdo, int $userId): string
{
    $stmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $name = $stmt->fetchColumn();
    return $name !== false ? (string) $name : '';
}

// Validates the submitted technician and applies the Technician self-assignment rule.
function maintenance_resolve_technician(PDO $pdo): array
{
    if (maintenance_actor_is_technician()) {
        $technicianId = (int) ($_SESSION['user_id'] ?? 0);
    } else {
        $technicianId = (int) ($_POST['technician_id'] ?? 0);
    }

    if ($technicianId <= 0) {
        throw new Exception('Please select an assigned technician.');
    }

    $stmt = $pdo->prepare(
        "SELECT CONCAT(u.first_name, ' ', u.last_name)
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         INNER JOIN role_permissions rp ON rp.role_id = u.role_id
         INNER JOIN permissions p ON p.permission_id = rp.permission_id
         WHERE p.permission_code = 'maintenance.manage'
           AND r.role_name = ?
           AND u.user_id = ?
           AND u.approval_status = 'Approved'
           AND u.account_status = 'Enabled'
         LIMIT 1"
    );
    $stmt->execute([HIMS_ROLE_TECHNICIAN, $technicianId]);
    $technicianName = $stmt->fetchColumn();
    if ($technicianName === false) {
        throw new Exception('Selected technician must be an approved, enabled Technician account.');
    }

    return [$technicianId, (string) $technicianName];
}

function maintenance_forbid(string $message): void
{
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Shared input checks for add and edit.
function maintenance_read_input(): array
{
    $date = trim($_POST['date'] ?? '');
    $cost = trim($_POST['cost'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $issue = trim($_POST['issue'] ?? '');
    $action = trim($_POST['action'] ?? '');

    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        throw new Exception('Please enter a valid date.');
    }
    if (!is_numeric($cost) || (float) $cost < 0 || (float) $cost > 99999999.99) {
        throw new Exception('Repair cost must be a number of 0 or more.');
    }
    if (!in_array($status, ['Ongoing', 'Completed'], true)) {
        throw new Exception('Invalid status.');
    }
    if ($issue === '') {
        throw new Exception('Issue description is required.');
    }

    return [$date, (float) $cost, $status, $issue, $action];
}
