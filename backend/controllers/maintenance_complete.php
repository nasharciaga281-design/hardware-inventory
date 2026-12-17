<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/maintenance_sync.php';
require_once __DIR__ . '/../helpers/hardware_history.php';
auth_json_require_permission('maintenance.manage');

try {
    $id = (int) ($_POST['id'] ?? 0);
    $cost = trim($_POST['cost'] ?? '');
    $action = trim($_POST['action'] ?? '');

    if ($id <= 0) {
        throw new Exception('Maintenance record ID is required.');
    }
    if (!is_numeric($cost) || (float) $cost < 0 || (float) $cost > 99999999.99) {
        throw new Exception('Repair cost must be a number of 0 or more.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT m.hardware_id, m.technician_id, h.asset_tag, m.status, m.repair_cost, m.action_taken
         FROM maintenance m
         INNER JOIN hardware h ON h.hardware_id = m.hardware_id
         WHERE m.maintenance_id = ?
         FOR UPDATE'
    );
    $stmt->execute([$id]);
    $record = $stmt->fetch();
    if (!$record) {
        throw new Exception('Maintenance record not found.');
    }
    if ($record['status'] === 'Completed') {
        throw new Exception('This repair is already completed.');
    }

    $technicianId = (int) $record['technician_id'];
    if (maintenance_actor_is_technician() && $technicianId !== (int) ($_SESSION['user_id'] ?? 0)) {
        $pdo->rollBack();
        maintenance_forbid('Technicians can only complete repairs assigned to them.');
    }
    $technicianName = maintenance_technician_name($pdo, $technicianId);

    $stmt = $pdo->prepare("UPDATE maintenance SET status = 'Completed', repair_cost = ?, action_taken = ? WHERE maintenance_id = ?");
    $stmt->execute([(float) $cost, $action ?: null, $id]);

    maintenance_sync_hardware_status($pdo, (int) $record['hardware_id']);

    hardware_history_record($pdo, (int) $record['hardware_id'], $record['asset_tag'], 'maintenance_completed', [
        'maintenance_id' => $id,
        'technician_id' => $technicianId,
        'technician_name' => $technicianName,
        'status' => $record['status'],
        'repair_cost' => $record['repair_cost'],
        'action_taken' => $record['action_taken'],
    ], [
        'maintenance_id' => $id,
        'technician_id' => $technicianId,
        'technician_name' => $technicianName,
        'status' => 'Completed',
        'repair_cost' => (float) $cost,
        'action_taken' => $action ?: null,
    ]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Maintenance marked as completed!']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
