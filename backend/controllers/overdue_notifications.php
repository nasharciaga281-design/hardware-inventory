<?php

header('Content-Type: application/json');
header('Cache-Control: no-store');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/overdue.php';

auth_json_require_login();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

try {
    // Scope always comes from the server-side session, never from the request.
    $userId = (int) $_SESSION['user_id'];
    $canManageAll = auth_has_permission('assignment.manage');

    $items = array_map(static function (array $row): array {
        return [
            'id' => (int) $row['assignment_id'],
            'tag' => $row['asset_tag'],
            'assignee' => $row['assignee'],
            'days_overdue' => (int) $row['days_overdue'],
        ];
    }, overdue_assignments($pdo, $userId, $canManageAll, 10));

    echo json_encode([
        'success' => true,
        'count' => overdue_assignment_count($pdo, $userId, $canManageAll),
        'items' => $items,
    ]);
} catch (PDOException $exception) {
    error_log('HIMS overdue notifications failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load overdue notifications.']);
}
