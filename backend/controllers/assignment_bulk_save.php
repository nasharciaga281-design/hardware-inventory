<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('assignment.manage');

final class BulkAssignmentFailure extends RuntimeException
{
    public function __construct(public array $failures)
    {
        parent::__construct('Bulk assignment could not be completed.');
    }
}

function bulk_assignment_date_is_valid(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

function bulk_assignment_ids(mixed $values): array
{
    if (!is_array($values)) {
        return [];
    }

    $ids = [];
    foreach ($values as $value) {
        if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
            $ids[] = (int) $value;
        }
    }

    return array_values(array_unique($ids));
}

try {
    $hardwareIds = bulk_assignment_ids($_POST['hardware_ids'] ?? null);
    $userId = (int) ($_POST['user_id'] ?? 0);
    $assigned = trim($_POST['assigned'] ?? '');
    $expected = trim($_POST['expected'] ?? '');

    if (!$hardwareIds) {
        throw new Exception('Select at least one available hardware item.');
    }
    if (count($hardwareIds) > 100) {
        throw new Exception('You can assign up to 100 hardware items at once.');
    }
    if ($userId <= 0) {
        throw new Exception('Please select who the hardware is assigned to.');
    }
    if (!bulk_assignment_date_is_valid($assigned) || !bulk_assignment_date_is_valid($expected)) {
        throw new Exception('Please enter valid dates.');
    }
    if ($expected < $assigned) {
        throw new Exception("Expected return can't be before the assigned date.");
    }

    sort($hardwareIds, SORT_NUMERIC);
    $placeholders = implode(', ', array_fill(0, count($hardwareIds), '?'));

    $pdo->beginTransaction();

    // Always lock hardware in ascending primary-key order so concurrent batches cannot deadlock.
    $hardwareStmt = $pdo->prepare(
        "SELECT hardware_id, asset_tag, hardware_name, status
         FROM hardware
         WHERE hardware_id IN ($placeholders)
         ORDER BY hardware_id
         FOR UPDATE"
    );
    $hardwareStmt->execute($hardwareIds);
    $hardware = $hardwareStmt->fetchAll();
    $byId = [];
    foreach ($hardware as $row) {
        $byId[(int) $row['hardware_id']] = $row;
    }

    $failures = [];
    foreach ($hardwareIds as $hardwareId) {
        if (!isset($byId[$hardwareId])) {
            $failures[] = ['item' => 'Hardware #' . $hardwareId, 'reason' => 'Hardware was not found.'];
        } elseif ($byId[$hardwareId]['status'] !== 'Available') {
            $failures[] = [
                'item' => $byId[$hardwareId]['asset_tag'],
                'reason' => 'Current status is ' . $byId[$hardwareId]['status'] . '.',
            ];
        }
    }
    if ($failures) {
        throw new BulkAssignmentFailure($failures);
    }

    $userStmt = $pdo->prepare(
        "SELECT r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         WHERE u.user_id = ? AND u.approval_status = 'Approved' AND u.account_status = 'Enabled'"
    );
    $userStmt->execute([$userId]);
    $assigneeRole = $userStmt->fetchColumn();
    if ($assigneeRole === false || !in_array($assigneeRole, HIMS_ASSIGNABLE_ROLES, true)) {
        throw new Exception('Selected user must be an approved, enabled Inventory Manager, Technician, or Staff account.');
    }

    $insertStmt = $pdo->prepare(
        'INSERT INTO assignments (hardware_id, user_id, assigned_date, expected_return) VALUES (?, ?, ?, ?)'
    );
    $statusStmt = $pdo->prepare("UPDATE hardware SET status = 'Assigned' WHERE hardware_id = ?");

    foreach ($hardwareIds as $hardwareId) {
        $row = $byId[$hardwareId];
        $insertStmt->execute([$hardwareId, $userId, $assigned, $expected]);
        $assignmentId = (int) $pdo->lastInsertId();
        $statusStmt->execute([$hardwareId]);

        hardware_history_record($pdo, $hardwareId, $row['asset_tag'], 'assigned', [
            'status' => 'Available',
        ], [
            'assignment_id' => $assignmentId,
            'user_id' => $userId,
            'assigned_date' => $assigned,
            'expected_return' => $expected,
            'status' => 'Assigned',
        ]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => count($hardwareIds) . ' hardware items assigned successfully.']);
} catch (BulkAssignmentFailure $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => $exception->getMessage(), 'failures' => $exception->failures]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
} catch (Exception $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $exception->getMessage()]);
}
