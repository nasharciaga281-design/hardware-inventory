<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/maintenance_sync.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('maintenance.manage');

try {
    $id = (int) ($_POST['id'] ?? 0);
    [$date, $cost, $status, $issue, $action] = maintenance_read_input();

    if ($id <= 0) {
        throw new Exception('Maintenance record ID is required.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT m.hardware_id, h.asset_tag, m.issue_description, m.action_taken,
                m.maintenance_date, m.repair_cost, m.status
         FROM maintenance m
         INNER JOIN hardware h ON h.hardware_id = m.hardware_id
         WHERE m.maintenance_id = ?
         FOR UPDATE'
    );
    $stmt->execute([$id]);
    $before = $stmt->fetch();
    if (!$before) {
        throw new Exception('Maintenance record not found.');
    }
    $hardwareId = (int) $before['hardware_id'];

    if ($status === 'Ongoing') {
        $stmt = $pdo->prepare("SELECT 1 FROM maintenance WHERE hardware_id = ? AND status = 'Ongoing' AND maintenance_id <> ?");
        $stmt->execute([$hardwareId, $id]);
        if ($stmt->fetchColumn()) {
            throw new Exception('This hardware already has an ongoing repair.');
        }
    }

    $stmt = $pdo->prepare(
        'UPDATE maintenance
         SET issue_description = ?, action_taken = ?, maintenance_date = ?, repair_cost = ?, status = ?
         WHERE maintenance_id = ?'
    );
    $stmt->execute([$issue, $action ?: null, $date, $cost, $status, $id]);

    maintenance_sync_hardware_status($pdo, $hardwareId);

    hardware_history_record($pdo, $hardwareId, $before['asset_tag'], 'maintenance_updated', [
        'maintenance_id' => $id,
        'maintenance_date' => $before['maintenance_date'],
        'repair_cost' => $before['repair_cost'],
        'status' => $before['status'],
        'issue_description' => $before['issue_description'],
        'action_taken' => $before['action_taken'],
    ], [
        'maintenance_id' => $id,
        'maintenance_date' => $date,
        'repair_cost' => $cost,
        'status' => $status,
        'issue_description' => $issue,
        'action_taken' => $action ?: null,
    ]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Maintenance record successfully updated!']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
