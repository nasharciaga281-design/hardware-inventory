<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$menuGroups = [
    "OVERVIEW" => [
        ["dashboard.php", "bi-grid-1x2", "Dashboard"],
    ],
    "INVENTORY" => [
        ["hardware.php", "bi-boxes", "Hardware"],
        ["categories.php", "bi-tags", "Categories"],
        ["locations.php", "bi-geo-alt", "Locations"],
    ],
    "OPERATIONS" => [
        ["assignments.php", "bi-clipboard-check", "Assignments"],
        ["maintenance.php", "bi-wrench", "Maintenance"],
    ],
    "ORGANIZATION" => [
        ["employees.php", "bi-person-badge", "Employees"],
        ["departments.php", "bi-building", "Departments"],
    ],
    "ADMINISTRATION" => [
        ["users.php", "bi-people", "Users"],
    ],
];

$allowedPagesByRole = [
    HIMS_ROLE_ADMIN => [
        "dashboard.php", "hardware.php", "categories.php", "locations.php",
        "assignments.php", "maintenance.php", "employees.php", "departments.php", "users.php",
    ],
    HIMS_ROLE_INVENTORY_MANAGER => [
        "dashboard.php", "hardware.php", "categories.php", "locations.php",
        "assignments.php", "maintenance.php", "employees.php", "departments.php",
    ],
    HIMS_ROLE_TECHNICIAN => ["dashboard.php", "hardware.php", "maintenance.php"],
    HIMS_ROLE_STAFF => ["dashboard.php", "hardware.php", "assignments.php"],
];

$currentRole = null;
foreach ($allowedPagesByRole as $role => $pages) {
    if (auth_has_role($role)) {
        $currentRole = $role;
        break;
    }
}
$allowedPages = $currentRole !== null ? $allowedPagesByRole[$currentRole] : ["dashboard.php"];

foreach ($menuGroups as $group => $items) {
    $menuGroups[$group] = array_values(array_filter(
        $items,
        static fn($item) => in_array($item[0], $allowedPages, true)
    ));
}
$menuGroups = array_filter($menuGroups, static fn($items) => $items !== []);
?>
<aside class="sidebar" id="app-sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-hdd-stack" aria-hidden="true"></i></div>
        <div class="brand-title">
            <h2>HIMS</h2>
            <span>Asset Register</span>
        </div>
        <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="true" aria-label="Collapse navigation">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="sidebar-nav" aria-label="Primary navigation">
        <?php foreach ($menuGroups as $group => $items): ?>
            <p class="sidebar-group-label"><?= htmlspecialchars($group) ?></p>
            <?php foreach ($items as [$file, $icon, $label]): ?>
                <?php $isActive = ($currentPage === $file); ?>
                <a href="<?= htmlspecialchars($file) ?>"
                   class="nav-link<?= $isActive ? ' active' : '' ?>"
                   title="<?= htmlspecialchars($label) ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= htmlspecialchars($icon) ?>" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($label) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <p class="sidebar-bottom-note sidebar-label">Accession register · <?= date('Y') ?></p>
        <form method="POST" action="../account/logout.php">
            <?= auth_csrf_field() ?>
            <button type="submit" class="nav-link" title="Logout">
                <i class="bi bi-box-arrow-left" aria-hidden="true"></i><span>Logout</span>
            </button>
        </form>
    </div>
</aside>
<div class="sidebar-scrim" data-sidebar-scrim hidden></div>
