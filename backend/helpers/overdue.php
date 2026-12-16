<?php

// Overdue assignments are derived from v_active_assignments.days_overdue, which
// follows the MySQL session time zone (Asia/Manila, +08:00) set by database.php.
// Managers see every overdue assignment; everyone else sees only their own.

function overdue_assignment_scope(bool $canManageAll, int $userId): array
{
    return $canManageAll ? ['', []] : [' AND user_id = ?', [$userId]];
}

function overdue_assignment_count(PDO $pdo, int $userId, bool $canManageAll): int
{
    [$scope, $params] = overdue_assignment_scope($canManageAll, $userId);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM v_active_assignments WHERE days_overdue > 0' . $scope);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function overdue_assignments(PDO $pdo, int $userId, bool $canManageAll, int $limit = 10): array
{
    [$scope, $params] = overdue_assignment_scope($canManageAll, $userId);
    $limit = max(1, min(100, $limit));

    $stmt = $pdo->prepare(
        'SELECT assignment_id, asset_tag, assignee, days_overdue
         FROM v_active_assignments
         WHERE days_overdue > 0' . $scope . '
         ORDER BY days_overdue DESC, asset_tag
         LIMIT ' . $limit
    );
    $stmt->execute($params);

    return $stmt->fetchAll();
}
