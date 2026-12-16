<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('assignment.manage');

final class BulkReturnFailure extends RuntimeException
{
    public function __construct(public array $failures)
    {
        parent::__construct('Bulk return could not be completed.');
    }
}

function bulk_return_ids(mixed $values): array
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
    $assignmentIds = bulk_return_ids($_POST['assignment_ids'] ?? null);
    $returned = trim($_POST['returned'] ?? '');
    $date = DateTime::createFromFormat('Y-m-d', $returned);

    if (!$assignmentIds) {
        throw new Exception('Select at least one active assignment.');
    }
    if (count($assignmentIds) > 50) {
        throw new Exception('You can return up to 50 assignments at once.');
    }
    if (!$date || $date->format('Y-m-d') !== $returned) {
        throw new Exception('Please enter a valid return date.');
    }
    if ($returned > date('Y-m-d', strtotime('+1 day'))) {
        throw new Exception('Return date cannot be in the future.');
    }

    sort($assignmentIds, SORT_NUMERIC);
    $assignmentPlaceholders = implode(', ', array_fill(0, count($assignmentIds), '?'));

    $pdo->beginTransaction();

    // Discover the hardware first, then lock every hardware row in one consistent order.
    $mapStmt = $pdo->prepare(
        "SELECT assignment_id, hardware_id FROM assignments WHERE assignment_id IN ($assignmentPlaceholders)"
    );
    $mapStmt->execute($assignmentIds);
    $assignmentMap = $mapStmt->fetchAll();
    $hardwareIds = array_values(array_unique(array_map(static fn(array $row): int => (int) $row['hardware_id'], $assignmentMap)));
    sort($hardwareIds, SORT_NUMERIC);

    $failures = [];
    $foundAssignmentIds = array_map(static fn(array $row): int => (int) $row['assignment_id'], $assignmentMap);
    foreach ($assignmentIds as $assignmentId) {
        if (!in_array($assignmentId, $foundAssignmentIds, true)) {
            $failures[] = ['item' => 'Assignment #' . $assignmentId, 'reason' => 'Assignment was not found.'];
        }
    }
    if ($failures) {
        throw new BulkReturnFailure($failures);
    }

    $hardwarePlaceholders = implode(', ', array_fill(0, count($hardwareIds), '?'));
    $hardwareStmt = $pdo->prepare(
        "SELECT hardware_id FROM hardware WHERE hardware_id IN ($hardwarePlaceholders) ORDER BY hardware_id FOR UPDATE"
    );
    $hardwareStmt->execute($hardwareIds);

    $assignmentStmt = $pdo->prepare(
        "SELECT a.assignment_id, a.hardware_id, a.assigned_date, a.returned_date, h.asset_tag, h.status
         FROM assignments a
         INNER JOIN hardware h ON h.hardware_id = a.hardware_id
         WHERE a.assignment_id IN ($assignmentPlaceholders)
         ORDER BY a.hardware_id, a.assignment_id
         FOR UPDATE"
    );
    $assignmentStmt->execute($assignmentIds);
    $assignments = $assignmentStmt->fetchAll();

    foreach ($assignments as $assignment) {
        if ($assignment['returned_date'] !== null) {
            $failures[] = ['item' => $assignment['asset_tag'], 'reason' => 'The assignment was already returned.'];
        } elseif ($returned < $assignment['assigned_date']) {
            $failures[] = ['item' => $assignment['asset_tag'], 'reason' => 'Return date is before its assigned date.'];
        }
    }
    if ($failures) {
        throw new BulkReturnFailure($failures);
    }

    $returnStmt = $pdo->prepare('UPDATE assignments SET returned_date = ? WHERE assignment_id = ?');
    $statusStmt = $pdo->prepare("UPDATE hardware SET status = 'Available' WHERE hardware_id = ?");
    foreach ($assignments as $assignment) {
        $assignmentId = (int) $assignment['assignment_id'];
        $hardwareId = (int) $assignment['hardware_id'];
        $returnStmt->execute([$returned, $assignmentId]);
        $statusStmt->execute([$hardwareId]);

        hardware_history_record($pdo, $hardwareId, $assignment['asset_tag'], 'returned', [
            'assignment_id' => $assignmentId,
            'returned_date' => null,
        ], [
            'assignment_id' => $assignmentId,
            'returned_date' => $returned,
        ]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => count($assignmentIds) . ' hardware items returned successfully.']);
} catch (BulkReturnFailure $exception) {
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
