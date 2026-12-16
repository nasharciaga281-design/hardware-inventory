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
    'reports.php' => 'Overview',
    'hardware.php' => 'Inventory',
    'categories.php' => 'Inventory',
    'locations.php' => 'Inventory',
    'assignments.php' => 'Operations',
    'maintenance.php' => 'Operations',
    'employees.php' => 'Organization',
    'departments.php' => 'Organization',
    'users.php' => 'Administration',
    'roles.php' => 'Administration',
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

        <div class="notif" id="notif">
            <button type="button" class="notif-toggle" id="notifBell"
                    aria-label="Overdue notifications: 0 items"
                    aria-haspopup="true" aria-expanded="false" aria-controls="notifMenu">
                <i class="bi bi-bell" aria-hidden="true"></i>
                <span class="notif-badge" id="notifBadge" hidden>0</span>
            </button>
            <span class="visually-hidden" id="notifLive" aria-live="polite"></span>
            <div class="notif-menu" id="notifMenu" hidden>
                <div class="notif-head">Overdue assignments</div>
                <ul class="notif-list" id="notifList"></ul>
                <p class="notif-empty" id="notifEmpty">No overdue items</p>
                <?php if (auth_has_permission('assignment.view')): ?>
                <a class="notif-view-all" href="assignments.php?status=overdue">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="topbar-user">
            <div class="user-avatar"><?= htmlspecialchars(mb_substr($topbarFirstName, 0, 1), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="topbar-user-info">
                <strong><?= htmlspecialchars($topbarName, ENT_QUOTES, 'UTF-8') ?></strong>
                <span><?= htmlspecialchars($topbarRole, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>
</header>
