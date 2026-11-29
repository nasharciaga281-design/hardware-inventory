<?php

date_default_timezone_set('Asia/Manila');

$topbarFirstName = (string) ($_SESSION['first_name'] ?? '');
$topbarLastName = (string) ($_SESSION['last_name'] ?? '');
$topbarName = trim($topbarFirstName . ' ' . $topbarLastName);
if ($topbarName === '') {
    $topbarName = 'User';
}
$topbarRole = (string) ($_SESSION['role'] ?? 'Unassigned');
$topbarSectionMap = [
    'dashboard.php' => 'Overview',
    'hardware.php' => 'Inventory',
    'categories.php' => 'Inventory',
    'locations.php' => 'Inventory',
    'assignments.php' => 'Operations',
    'maintenance.php' => 'Operations',
    'employees.php' => 'Organization',
    'departments.php' => 'Organization',
    'users.php' => 'Administration',
];
$topbarSection = (string) ($pageSection ?? ($topbarSectionMap[basename($_SERVER['PHP_SELF'])] ?? 'Service'));
?>
<header class="topbar">
    <button class="topbar-mobile-toggle" type="button" data-sidebar-mobile-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Open navigation">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>

    <div class="topbar-left">
        <p class="topbar-crumb"><?= htmlspecialchars($topbarSection) ?></p>
        <h1><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
        <p><?= htmlspecialchars($pageDescription ?? 'Manage and monitor your organization’s hardware assets.') ?></p>
    </div>

    <div class="topbar-right">
        <span class="topbar-date"><i class="bi bi-calendar3" aria-hidden="true"></i><?= date('M d, Y') ?></span>

        <div class="topbar-user">
            <div class="user-avatar"><?= htmlspecialchars(mb_substr($topbarFirstName, 0, 1), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="topbar-user-info">
                <strong><?= htmlspecialchars($topbarName, ENT_QUOTES, 'UTF-8') ?></strong>
                <span><?= htmlspecialchars($topbarRole, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>
</header>
