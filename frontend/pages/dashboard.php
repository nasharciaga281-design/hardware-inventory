<?php
require_once __DIR__ . '/../../backend/middleware/auth.php';
auth_require_page('dashboard.view');
$pageNotice = auth_take_flash();

$pageTitle       = "Dashboard";
$pageDescription = "Inventory position and recent register activity.";
$pageStyles      = ["dashboard"];

$palette = ["blue", "green", "amber", "teal", "purple", "red"];

$niceDate = static fn(?string $value): string => $value ? date("M j, Y", strtotime($value)) : "—";
$code     = static fn(string $prefix, $id): string => $prefix . "-" . str_pad((string) $id, 3, "0", STR_PAD_LEFT);

$inventoryValue = (float) $pdo->query("SELECT COALESCE(SUM(purchase_cost), 0) FROM hardware")->fetchColumn();
$repairSpend    = (float) $pdo->query("SELECT COALESCE(SUM(repair_cost), 0) FROM maintenance")->fetchColumn();
$categoryTotal  = (int) $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

$statusRows = $pdo->query("SELECT status, COUNT(*) FROM hardware GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$statusCounts = [
    "available"   => (int) ($statusRows["Available"] ?? 0),
    "assigned"    => (int) ($statusRows["Assigned"] ?? 0),
    "maintenance" => (int) ($statusRows["Under Maintenance"] ?? 0),
];

$categories     = [];
$categoryValues = [];
$categoryRows = $pdo->query(
    "SELECT c.category_name AS label, COUNT(h.hardware_id) AS item_count,
            COALESCE(SUM(h.purchase_cost), 0) AS total_value
     FROM categories c
     LEFT JOIN hardware h ON h.category_id = c.category_id
     GROUP BY c.category_id, c.category_name
     ORDER BY item_count DESC, c.category_name
     LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($categoryRows as $index => $row) {
    $categories[]     = ["label" => $row["label"], "count" => (int) $row["item_count"], "color" => $palette[$index]];
    $categoryValues[] = ["label" => $row["label"], "value" => (float) $row["total_value"], "color" => $palette[$index]];
}

$conditionRows = $pdo->query("SELECT condition_status, COUNT(*) FROM hardware GROUP BY condition_status")->fetchAll(PDO::FETCH_KEY_PAIR);
$conditions = [];
foreach (["New" => "green", "Good" => "blue", "Fair" => "amber", "Poor" => "red"] as $label => $color) {
    $conditions[] = ["label" => $label, "count" => (int) ($conditionRows[$label] ?? 0), "color" => $color];
}

$recentHardware = $pdo->query(
    "SELECT h.asset_tag AS tag, h.hardware_name AS name, c.category_name AS category,
            l.location_name AS location, h.status
     FROM hardware h
     INNER JOIN categories c ON c.category_id = h.category_id
     INNER JOIN locations l ON l.location_id = h.location_id
     ORDER BY h.hardware_id DESC
     LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);

$maintenance = array_map(static function (array $row) use ($niceDate): array {
    $row["date"] = $niceDate($row["date"]);
    $row["cost"] = (float) $row["cost"];
    return $row;
}, $pdo->query(
    "SELECT h.asset_tag AS tag, h.hardware_name AS item, c.category_name AS category,
            m.issue_description AS issue, m.maintenance_date AS `date`,
            m.repair_cost AS cost, m.status
     FROM maintenance m
     INNER JOIN hardware h ON h.hardware_id = m.hardware_id
     INNER JOIN categories c ON c.category_id = h.category_id
     ORDER BY m.maintenance_date DESC, m.maintenance_id DESC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC));

$recentAssignments = array_map(static function (array $row) use ($niceDate, $code): array {
    return [
        "id"       => $code("ASG", $row["assignment_id"]),
        "tag"      => $row["tag"],
        "hardware" => $row["hardware"],
        "employee" => $row["user_name"],
        "date"     => $niceDate($row["assigned_date"]),
        "status"   => $row["returned_date"] === null ? "Active" : "Returned",
    ];
}, $pdo->query(
    "SELECT a.assignment_id, h.asset_tag AS tag, h.hardware_name AS hardware,
            CONCAT(u.first_name, ' ', u.last_name) AS user_name,
            a.assigned_date, a.returned_date
     FROM assignments a
     INNER JOIN hardware h ON h.hardware_id = a.hardware_id
     INNER JOIN users u ON u.user_id = a.user_id
     ORDER BY a.assigned_date DESC, a.assignment_id DESC
     LIMIT 3"
)->fetchAll(PDO::FETCH_ASSOC));

$ageRows = $pdo->query(
    "SELECT CASE
                WHEN purchase_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR) THEN 0
                WHEN purchase_date >= DATE_SUB(CURDATE(), INTERVAL 3 YEAR) THEN 1
                WHEN purchase_date >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR) THEN 2
                ELSE 3
            END AS bucket, COUNT(*)
     FROM hardware
     WHERE purchase_date IS NOT NULL
     GROUP BY bucket"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$assetAge = [];
foreach ([["Under 1 year", "green"], ["1-3 years", "blue"], ["3-5 years", "amber"], ["Over 5 years", "red"]] as $i => [$label, $color]) {
    $assetAge[] = ["category" => $label, "label" => "Since purchase date", "count" => (int) ($ageRows[$i] ?? 0), "color" => $color];
}

$recentCategories = array_map(static function (array $row) use ($niceDate, $code): array {
    return ["id" => $code("CAT", $row["category_id"]), "name" => $row["name"],
            "description" => $row["description"], "date" => $niceDate($row["created_at"])];
}, $pdo->query(
    "SELECT category_id, category_name AS name, COALESCE(description, '') AS description, created_at
     FROM categories ORDER BY category_id DESC LIMIT 3"
)->fetchAll(PDO::FETCH_ASSOC));

$recentLocations = array_map(static function (array $row) use ($niceDate, $code): array {
    return ["id" => $code("LOC", $row["location_id"]), "name" => $row["name"],
            "address" => $row["room"], "date" => $niceDate($row["created_at"])];
}, $pdo->query(
    "SELECT location_id, location_name AS name, COALESCE(room, '') AS room, created_at
     FROM locations ORDER BY location_id DESC LIMIT 3"
)->fetchAll(PDO::FETCH_ASSOC));

$recentUsers = array_map(static function (array $row) use ($niceDate, $code): array {
    return ["id" => $code("USR", $row["user_id"]), "name" => $row["name"],
            "role" => $row["role_name"], "date" => $niceDate($row["created_at"])];
}, $pdo->query(
    "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) AS name, r.role_name, u.created_at
     FROM users u
     INNER JOIN roles r ON r.role_id = u.role_id
     ORDER BY u.created_at DESC, u.user_id DESC
     LIMIT 3"
)->fetchAll(PDO::FETCH_ASSOC));


$totalHardware = array_sum($statusCounts);

$summaryCards = [
    ["label" => "Total Hardware",     "value" => $totalHardware,                "note" => $categoryTotal . " categories", "icon" => "bi-boxes",        "tone" => "blue"],
    ["label" => "Available",          "value" => $statusCounts["available"],    "note" => "Ready to assign",                  "icon" => "bi-check-circle", "tone" => "green"],
    ["label" => "Assigned",           "value" => $statusCounts["assigned"],     "note" => "Currently issued to users",              "icon" => "bi-person-check", "tone" => "gray"],
    ["label" => "Under Maintenance",  "value" => $statusCounts["maintenance"],  "note" => "Ongoing repairs",                  "icon" => "bi-wrench",       "tone" => "amber"],
];


function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, "UTF-8"); }
function peso(float $amount): string { return "₱" . number_format($amount, 2); }
function percent(int $part, int $whole): int { return $whole > 0 ? (int) round($part / $whole * 100) : 0; }


$barAxisMax   = (int) (ceil((max(array_merge([0], array_column($categories, "count"))) + 2) / 2) * 2);
$barAxisTicks = range(0, $barAxisMax, 2);
$assetAgeMax = max(array_merge([1], array_column($assetAge, "count")));
$categoryValueMax = max(array_merge([1], array_column($categoryValues, "value")));


$donutOuter = 90;
$donutInner = 56;
$conditionTotal = array_sum(array_column($conditions, "count"));

function polar(float $radius, float $degrees): array {
    $rad = deg2rad($degrees - 90);
    return [100 + $radius * cos($rad), 100 + $radius * sin($rad)];
}

function slicePath(float $start, float $end, float $outer, float $inner): string {
    [$x1, $y1] = polar($outer, $start);
    [$x2, $y2] = polar($outer, $end);
    [$x3, $y3] = polar($inner, $end);
    [$x4, $y4] = polar($inner, $start);
    $large = ($end - $start) > 180 ? 1 : 0;

    return sprintf(
        "M%.2f %.2fA%d %d 0 %d 1 %.2f %.2fL%.2f %.2fA%d %d 0 %d 0 %.2f %.2fZ",
        $x1, $y1, $outer, $outer, $large, $x2, $y2, $x3, $y3, $inner, $inner, $large, $x4, $y4
    );
}

$angle = 0;
foreach ($conditions as $i => $slice) {
    $sweep = $conditionTotal > 0 ? $slice["count"] / $conditionTotal * 360 : 0;
    $sweep = min($sweep, 359.99); // a full 360° arc collapses to nothing in SVG
    $conditions[$i]["percent"] = percent($slice["count"], $conditionTotal);
    $conditions[$i]["path"]    = slicePath($angle, $angle + $sweep, $donutOuter, $donutInner);
    $angle += $sweep;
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

        <section class="dashboard-content">

            <?php if ($pageNotice && ($pageNotice['type'] ?? '') === 'no-access'): ?>
            <div class="page-notice" role="status">
                <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                <p><?= htmlspecialchars((string) ($pageNotice['message'] ?? 'You do not have access to that page.'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php endif; ?>

            
            <div class="dashboard-toolbar">
                <p class="inventory-value">Inventory value: <strong><?= peso($inventoryValue) ?></strong></p>

                <div class="toolbar-actions">
                    <?php if (auth_has_permission('hardware.manage')): ?>
                    <a href="hardware.php" class="primary-button">
                        <i class="bi bi-plus-lg"></i> Add Asset
                    </a>
                    <?php endif; ?>
                    <a href="assignments.php" class="secondary-button">
                        <i class="bi bi-clipboard-check"></i> New Assignment
                    </a>
                </div>
            </div>

            
            <div class="summary-grid">
                <?php foreach ($summaryCards as $card): ?>
                    <article class="summary-card">
                        <div class="summary-top">
                            <span><?= e($card["label"]) ?></span>
                            <span class="summary-icon <?= e($card["tone"]) ?>"><i class="bi <?= e($card["icon"]) ?>"></i></span>
                        </div>
                        <h3><?= $card["value"] ?></h3>
                        <p><?= e($card["note"]) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>

            
            <div class="dashboard-grid inventory-grid">
                <section class="panel">
                    <div class="panel-heading">
                        <h3>Recently Added Assets</h3>
                        <a href="hardware.php" class="text-link">View all</a>
                    </div>

                    <div class="table-wrapper">
                        <table class="hardware-table dashboard-hardware-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Hardware</th>
                                    <th>Category</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentHardware as $item): ?>
                                    <tr>
                                        <td class="asset-tag"><?= e($item["tag"]) ?></td>
                                        <td class="hardware-name"><?= e($item["name"]) ?></td>
                                        <td><?= e($item["category"]) ?></td>
                                        <td><?= e($item["location"]) ?></td>
                                        <td><span class="status-badge <?= e(["Available" => "available", "Assigned" => "assigned", "Under Maintenance" => "maintenance"][$item["status"]] ?? "status-inactive") ?>"><?= e($item["status"]) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="dashboard-grid chart-grid">
                <section class="panel">
                    <div class="panel-heading"><h3>Category Value vs. Count</h3></div>
                    <div class="panel-body">
                        <div class="category-value-chart">
                            <?php foreach ($categories as $index => $row): ?>
                                <div class="category-value-row">
                                    <span class="category-value-label"><?= e($row["label"]) ?></span>
                                    <div class="category-value-track">
                                        <span class="bar bar-<?= e($row["color"]) ?>" style="width: <?= $row["count"] / $barAxisMax * 100 ?>%"></span>
                                        <strong><?= $row["count"] ?></strong>
                                    </div>
                                    <strong class="category-value-total"><?= peso($categoryValues[$index]["value"]) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="category-value-axis">
                            <?php foreach ($barAxisTicks as $tick): ?>
                                <span style="left: <?= $tick / $barAxisMax * 100 ?>%"><?= $tick ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading"><h3>Asset Age Distribution</h3></div>
                    <div class="panel-body">
                        <div class="metric-chart">
                            <?php foreach ($assetAge as $row): ?>
                                <div class="metric-row">
                                    <span><strong><?= e($row["category"]) ?></strong><small><?= e($row["label"]) ?></small></span>
                                    <div class="metric-track"><div class="metric-bar bar-<?= e($row["color"]) ?>" style="width: <?= $row["count"] / $assetAgeMax * 100 ?>%"></div></div>
                                    <strong><?= $row["count"] ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            </div>

            
            <div class="dashboard-grid">

                <section class="panel">
                    <div class="panel-heading">
                        <h3>Recent Service</h3>
                        <a href="maintenance.php" class="text-link">View all</a>
                    </div>

                    <div class="table-wrapper">
                        <table class="hardware-table dashboard-data-table">
                            <thead><tr><th>ID</th><th>Asset Name</th><th>Category</th><th>Issue</th><th>Date</th><th>Cost</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($maintenance as $job): ?>
                                    <tr>
                                        <td class="asset-tag"><?= e($job["tag"]) ?></td>
                                        <td class="hardware-name"><?= e($job["item"]) ?></td>
                                        <td><?= e($job["category"]) ?></td>
                                        <td><?= e($job["issue"]) ?></td>
                                        <td><?= e($job["date"]) ?></td>
                                        <td><?= peso($job["cost"]) ?></td>
                                        <td><span class="status-badge <?= $job["status"] === "Completed" ? "available" : "maintenance" ?>"><?= e($job["status"]) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading">
                        <h3>Asset Condition</h3>
                    </div>

                    <div class="panel-body">
                        <div class="condition-chart">

                            <div class="donut">
                                <svg viewBox="0 0 200 200" role="img" aria-label="Pie chart of hardware condition">
                                    <?php foreach ($conditions as $slice): ?>
                                        <path class="donut-slice bar-<?= e($slice["color"]) ?>"
                                              d="<?= $slice["path"] ?>"
                                              tabindex="0"
                                              data-tip-title="<?= e($slice["label"]) ?>"
                                              data-tip-value="<?= $slice["count"] ?> items · <?= $slice["percent"] ?>%"/>
                                    <?php endforeach; ?>
                                </svg>
                                <?php if ($donutInner > 0): ?>
                                    <div class="donut-center">
                                        <strong><?= $conditionTotal ?></strong>
                                        <span>Total</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <ul class="legend">
                                <?php foreach ($conditions as $slice): ?>
                                    <li>
                                        <span class="legend-dot bar-<?= e($slice["color"]) ?>"></span>
                                        <span class="legend-label"><?= e($slice["label"]) ?></span>
                                        <span class="legend-value"><?= $slice["count"] ?> · <?= $slice["percent"] ?>%</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                        </div>

                        <dl class="condition-stats">
                            <div>
                                <dt>Active assignments</dt>
                                <dd><?= $statusCounts["assigned"] ?></dd>
                            </div>
                            <div>
                                <dt>Repair spend</dt>
                                <dd><?= peso($repairSpend) ?></dd>
                            </div>
                        </dl>
                    </div>
                </section>

            </div>

            <div class="dashboard-grid recent-grid">
                <section class="panel">
                    <div class="panel-heading">
                        <h3>Recent Assignments</h3>
                        <a href="assignments.php" class="text-link">View all</a>
                    </div>
                    <div class="table-wrapper">
                        <table class="hardware-table dashboard-data-table">
                            <thead><tr><th>ID</th><th>Asset ID</th><th>Asset Name</th><th>Assigned To</th><th>Date</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentAssignments as $item): ?>
                                    <tr>
                                        <td class="asset-tag"><?= e($item["id"]) ?></td>
                                        <td class="asset-tag"><?= e($item["tag"]) ?></td>
                                        <td class="hardware-name"><?= e($item["hardware"]) ?></td>
                                        <td><?= e($item["employee"]) ?></td>
                                        <td><?= e($item["date"]) ?></td>
                                        <td><span class="status-badge <?= $item["status"] === "Active" ? "assigned" : "available" ?>"><?= e($item["status"]) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading">
                        <h3>Recently Created Categories</h3>
                        <a href="categories.php" class="text-link">View all</a>
                    </div>
                    <div class="table-wrapper">
                        <table class="hardware-table dashboard-data-table">
                            <thead><tr><th>ID</th><th>Name</th><th>Description</th><th>Date Created</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentCategories as $item): ?>
                                    <tr><td class="asset-tag"><?= e($item["id"]) ?></td><td class="hardware-name"><?= e($item["name"]) ?></td><td><?= e($item["description"] ?? "") ?: "—" ?></td><td><?= e($item["date"]) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading">
                        <h3>Recently Added Locations</h3>
                        <a href="locations.php" class="text-link">View all</a>
                    </div>
                    <div class="table-wrapper">
                        <table class="hardware-table dashboard-data-table">
                            <thead><tr><th>ID</th><th>Name</th><th>Room</th><th>Date Added</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentLocations as $item): ?>
                                    <tr><td class="asset-tag"><?= e($item["id"]) ?></td><td class="hardware-name"><?= e($item["name"]) ?></td><td><?= e($item["address"] ?? "") ?: "—" ?></td><td><?= e($item["date"]) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading">
                        <h3>Recently Added Accounts</h3>
                        <a href="users.php" class="text-link">View all</a>
                    </div>
                    <div class="table-wrapper">
                        <table class="hardware-table dashboard-data-table">
                            <thead><tr><th>ID</th><th>Name</th><th>Role</th><th>Date Added</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentUsers as $item): ?>
                                    <tr><td class="asset-tag"><?= e($item["id"]) ?></td><td class="hardware-name"><?= e($item["name"]) ?></td><td><?= e($item["role"] ?? "") ?: "—" ?></td><td><?= e($item["date"]) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

        </section>
    </main>

    
    <script>
    (() => {
        const tip = document.createElement("div");
        tip.className = "chart-tooltip";
        tip.setAttribute("role", "tooltip");
        document.body.append(tip);

        const place = (x, y) => {
            const gap = 14;
            const { offsetWidth: w, offsetHeight: h } = tip;
            tip.style.left = Math.min(x + gap, window.innerWidth - w - 8) + "px";
            tip.style.top  = Math.min(y + gap, window.innerHeight - h - 8) + "px";
        };

        const show = (target, x, y) => {
            tip.replaceChildren();
            const title = document.createElement("strong");
            const value = document.createElement("span");
            title.textContent = target.dataset.tipTitle;
            value.textContent = target.dataset.tipValue;
            tip.append(title, value);
            tip.classList.add("visible");
            place(x, y);
        };

        const hide = () => tip.classList.remove("visible");

        document.addEventListener("pointermove", (event) => {
            const target = event.target.closest("[data-tip-title]");
            target ? show(target, event.clientX, event.clientY) : hide();
        });

        document.addEventListener("focusin", (event) => {
            const target = event.target.closest("[data-tip-title]");
            if (!target) return;
            const box = target.getBoundingClientRect();
            show(target, box.left + box.width / 2, box.top + box.height / 2);
        });

        document.addEventListener("focusout", hide);
        document.addEventListener("pointerleave", hide);
    })();
    </script>

</body>
</html>
