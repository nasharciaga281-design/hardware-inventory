<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
auth_json_require_permission('employee.manage');

try {
    $number = trim($_POST['employee_number'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $status = trim($_POST['employment_status'] ?? 'Active');
    $departmentId = (int) ($_POST['department_id'] ?? 0) ?: null;
    $userId = (int) ($_POST['user_id'] ?? 0) ?: null;

    if ($number === '' || $userId === null) {
        throw new Exception('Employee number and user account are required.');
    }
    if (!in_array($status, ['Active', 'Inactive', 'On Leave'], true)) {
        throw new Exception('Invalid employment status.');
    }

    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);
    if (!$stmt->fetchColumn()) {
        throw new Exception('Selected user account does not exist.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO employees
            (employee_number, phone, position, employment_status, department_id, user_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $number, $phone ?: null, $position ?: null, $status, $departmentId, $userId
    ]);

    echo json_encode(['success' => true, 'message' => 'Employee successfully saved!', 'id' => (int) $pdo->lastInsertId()]);
} catch (PDOException $e) {
    $driverCode = (int) ($e->errorInfo[1] ?? 0);
    if ($driverCode === 1062) {
        http_response_code(409);
        $msg = str_contains($e->getMessage(), 'uq_employees_user_id')
            ? 'That user account is already linked to another employee.'
            : 'That employee number already exists.';
        echo json_encode(['success' => false, 'message' => $msg]);
    } elseif ($driverCode === 1452) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Selected department or user account does not exist.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
