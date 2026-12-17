<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('assignment.manage');

function valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

try {
    $tag = trim($_POST['tag'] ?? '');
    $userId = (int) ($_POST['user_id'] ?? 0);
    $assigned = trim($_POST['assigned'] ?? '');
    $expected = trim($_POST['expected'] ?? '');

    if ($tag === '') {
        throw new Exception('Please select a hardware item.');
    }
    if ($userId <= 0) {
        throw new Exception('Please select who the hardware is assigned to.');
    }
    if (!valid_date($assigned) || !valid_date($expected)) {
        throw new Exception('Please enter valid dates.');
    }
    if ($expected < $assigned) {
        throw new Exception("Expected return can't be before the assigned date.");
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT hardware_id, status FROM hardware WHERE asset_tag = ? FOR UPDATE');
    $stmt->execute([$tag]);
    $hardware = $stmt->fetch();
    if (!$hardware) {
        throw new Exception('Hardware not found.');
    }
    if ($hardware['status'] !== 'Available') {
        throw new Exception('This hardware is not available (current status: ' . $hardware['status'] . ').');
    }

    $stmt = $pdo->prepare(
        "SELECT r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         WHERE u.user_id = ? AND u.approval_status = 'Approved' AND u.account_status = 'Enabled'"
    );
    $stmt->execute([$userId]);
    $assigneeRole = $stmt->fetchColumn();
    if ($assigneeRole === false || !in_array($assigneeRole, HIMS_ASSIGNABLE_ROLES, true)) {
        throw new Exception('Selected user must be an approved, enabled Inventory Manager, Technician, or Staff account.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO assignments (hardware_id, user_id, assigned_date, expected_return) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([(int) $hardware['hardware_id'], $userId, $assigned, $expected]);
    $assignmentId = (int) $pdo->lastInsertId();

    $pdo->prepare("UPDATE hardware SET status = 'Assigned' WHERE hardware_id = ?")
        ->execute([(int) $hardware['hardware_id']]);

    hardware_history_record($pdo, (int) $hardware['hardware_id'], $tag, 'assigned', [
        'status' => 'Available',
    ], [
        'assignment_id' => $assignmentId,
        'user_id' => $userId,
        'assigned_date' => $assigned,
        'expected_return' => $expected,
        'status' => 'Assigned',
    ]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Assignment successfully created!']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
