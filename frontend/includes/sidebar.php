<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$menuGroups = [
    "OVERVIEW" => [
        ["dashboard.php", "bi-grid-1x2", "Dashboard"],
        ["reports.php", "bi-bar-chart-line", "Reports"],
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
        ["roles.php", "bi-shield-lock", "Roles & Permissions"],
    ],
];

$pagePermissions = [
    "dashboard.php"  => "dashboard.view",
    "reports.php"    => "report.view",
    "hardware.php"   => "hardware.view",
    "categories.php" => "category.view",
    "locations.php"  => "location.view",
    "assignments.php" => "assignment.view",
    "maintenance.php" => "maintenance.view",
    "employees.php"  => "employee.view",
    "departments.php" => "department.view",
    "users.php"      => "user.manage",
    "roles.php"      => "role.view",
];

foreach ($menuGroups as $group => $items) {
    $menuGroups[$group] = array_values(array_filter(
        $items,
        static fn($item) => isset($pagePermissions[$item[0]]) && auth_has_permission($pagePermissions[$item[0]])
    ));
}
$menuGroups = array_filter($menuGroups, static fn($items) => $items !== []);
?>
<aside class="sidebar" id="app-sidebar">
    <button class="sidebar-brand" type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="true" aria-label="Collapse navigation">
        <span class="landing-brand-mark" aria-hidden="true">H</span>
        <span class="brand-title">
            <span class="brand-name">HIMS</span>
            <span class="brand-subtitle">Hardware Inventory</span>
        </span>
        <span class="sidebar-brand-toggle" aria-hidden="true">
            <i class="bi bi-list"></i>
        </span>
    </button>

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
        <form method="POST" action="../account/logout.php"
              data-confirm="Log out?"
              data-confirm-message="You will be signed out and returned to the sign-in page."
              data-confirm-label="Log out">
            <?= auth_csrf_field() ?>
            <button type="submit" class="nav-link" title="Logout">
                <i class="bi bi-box-arrow-left" aria-hidden="true"></i><span>Logout</span>
            </button>
        </form>
    </div>
</aside>
<div class="sidebar-scrim" data-sidebar-scrim hidden></div>
