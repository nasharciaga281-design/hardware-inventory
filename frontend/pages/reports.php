<?php
require_once __DIR__ . '/../../backend/middleware/auth.php';
auth_require_page('report.view');

$pageTitle       = "Reports";
$pageDescription = "Register totals, overdue custody, and repair spending.";
$pageStyles      = ["reports"];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Spreadsheet programs run cells that start with these characters as formulas.
function csv_cell($value): string
{
    $value = (string) $value;
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
        return "'" . $value;
    }
    return $value;
}

$reports = [
    'hardware_by_category' => [
        'title' => 'Hardware by category',
        'sql' => <<<'SQL'
SELECT category_name AS category, COUNT(*) AS total
FROM v_hardware_overview
GROUP BY category_name
ORDER BY total DESC, category
SQL,
        'columns' => ['category', 'total'],
        'headers' => ['Category', 'Total'],
        'money' => [],
    ],
    'hardware_by_status' => [
        'title' => 'Hardware by status',
        'sql' => <<<'SQL'
SELECT status, COUNT(*) AS total
FROM v_hardware_overview
GROUP BY status
ORDER BY FIELD(status, 'Available', 'Assigned', 'Under Maintenance')
SQL,
        'columns' => ['status', 'total'],
        'headers' => ['Status', 'Total'],
        'money' => [],
    ],
    'overdue_assignments' => [
        'title' => 'Overdue assignments',
        'sql' => <<<'SQL'
SELECT asset_tag, hardware_name, assignee, expected_return, days_overdue
FROM v_active_assignments
WHERE days_overdue > 0
ORDER BY days_overdue DESC, asset_tag
SQL,
        'columns' => ['asset_tag', 'hardware_name', 'assignee', 'expected_return', 'days_overdue'],
        'headers' => ['Asset tag', 'Hardware', 'Assignee', 'Expected return', 'Days overdue'],
        'money' => [],
    ],
    'repair_cost_by_category' => [
        'title' => 'Repair cost by category',
        'sql' => <<<'SQL'
SELECT category_name AS category, SUM(repair_count) AS repairs, SUM(total_repair_cost) AS total_cost
FROM v_maintenance_costs
GROUP BY category_name
ORDER BY total_cost DESC, category
SQL,
        'columns' => ['category', 'repairs', 'total_cost'],
        'headers' => ['Category', 'Repairs', 'Total cost'],
        'money' => ['total_cost'],
    ],
    'repair_cost_by_month' => [
        'title' => 'Repair cost by month',
        'sql' => <<<'SQL'
SELECT DATE_FORMAT(m.maintenance_date, '%Y-%m') AS month, COUNT(*) AS repairs, SUM(m.repair_cost) AS total_cost
FROM maintenance m
GROUP BY month
ORDER BY month DESC
SQL,
        'columns' => ['month', 'repairs', 'total_cost'],
        'headers' => ['Month', 'Repairs', 'Total cost'],
        'money' => ['total_cost'],
    ],
    'repairs_by_technician' => [
        'title' => 'Repairs by technician',
        'sql' => <<<'SQL'
SELECT CONCAT(u.first_name, ' ', u.last_name) AS technician, COUNT(*) AS repairs, SUM(m.repair_cost) AS total_cost
FROM maintenance m
INNER JOIN users u ON u.user_id = m.technician_id
GROUP BY u.user_id, u.first_name, u.last_name
ORDER BY repairs DESC, total_cost DESC, technician
SQL,
        'columns' => ['technician', 'repairs', 'total_cost'],
        'headers' => ['Technician', 'Repairs', 'Total cost'],
        'money' => ['total_cost'],
    ],
    'most_repaired' => [
        'title' => 'Most-repaired devices',
        'sql' => <<<'SQL'
SELECT asset_tag, hardware_name, repair_count, total_repair_cost
FROM v_maintenance_costs
ORDER BY repair_count DESC, total_repair_cost DESC
LIMIT 5
SQL,
        'columns' => ['asset_tag', 'hardware_name', 'repair_count', 'total_repair_cost'],
        'headers' => ['Asset tag', 'Hardware', 'Repairs', 'Total cost'],
        'money' => ['total_repair_cost'],
    ],
];

// CSV export runs before any HTML is printed.
if (isset($_GET['export'])) {
    $exportKey = is_string($_GET['export']) ? $_GET['export'] : '';

    if (!isset($reports[$exportKey])) {
        http_response_code(400);
        exit('Unknown report.');
    }

    $exportRows = $pdo->query($reports[$exportKey]['sql'])->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="hims-' . str_replace('_', '-', $exportKey) . '.csv"');
    header('X-Content-Type-Options: nosniff');

    $exportHandle = fopen('php://output', 'w');
    fputcsv($exportHandle, $reports[$exportKey]['headers']);
    foreach ($exportRows as $exportRow) {
        $cells = array_map(
            static fn($column) => csv_cell($exportRow[$column] ?? ''),
            $reports[$exportKey]['columns']
        );
        fputcsv($exportHandle, $cells);
    }
    fclose($exportHandle);
    exit;
}

foreach ($reports as $key => $report) {
    $reports[$key]['rows'] = $pdo->query($report['sql'])->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include "../includes/head.php"; ?>
</head>
<body class="dashboard-page">

    <?php include "../includes/sidebar.php"; ?>

    <main class="main-content">
        <?php include "../includes/topbar.php"; ?>

        <section class="content-area">

            <p class="report-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                Repair cost totals include both Ongoing and Completed repairs.
            </p>

            <div class="report-grid">
                <?php foreach ($reports as $key => $report): ?>
                <article class="report-card" id="report-<?= e($key) ?>">
                    <div class="report-head">
                        <h2><?= e($report['title']) ?></h2>
                        <a class="secondary-button report-export" href="reports.php?export=<?= e($key) ?>">
                            <i class="bi bi-download" aria-hidden="true"></i> CSV
                        </a>
                    </div>

                    <div class="report-table">
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach ($report['headers'] as $header): ?>
                                    <th scope="col"><?= e($header) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($report['rows']): ?>
                                    <?php foreach ($report['rows'] as $row): ?>
                                    <tr>
                                        <?php foreach ($report['columns'] as $column): ?>
                                        <td class="<?= in_array($column, $report['money'], true) ? 'report-money' : '' ?>">
                                            <?php
                                            $value = $row[$column] ?? '';
                                            if ($value === null || $value === '') {
                                                echo '-';
                                            } elseif (in_array($column, $report['money'], true)) {
                                                echo '&#8369;' . number_format((float) $value, 2);
                                            } else {
                                                echo e((string) $value);
                                            }
                                            ?>
                                        </td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?= count($report['columns']) ?>" class="empty-message">No records.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <details class="query-toggle">
                        <summary>View query</summary>
                        <pre><code><?= e($report['sql']) ?></code></pre>
                    </details>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</body>
</html>
