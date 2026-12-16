<?php
require_once __DIR__ . '/../../backend/middleware/auth.php';
auth_require_page('role.view');

$pageTitle       = "Roles & Permissions";
$pageDescription = "Read-only matrix of what each role may access.";
$pageStyles      = ["roles"];

$roles = $pdo->query('SELECT role_id, role_name FROM roles ORDER BY role_id')->fetchAll(PDO::FETCH_ASSOC);
$permissions = $pdo->query(
    'SELECT permission_id, permission_code, permission_name, module_name
     FROM permissions
     ORDER BY module_name, permission_name'
)->fetchAll(PDO::FETCH_ASSOC);

$granted = [];
foreach ($pdo->query('SELECT role_id, permission_id FROM role_permissions')->fetchAll(PDO::FETCH_ASSOC) as $grant) {
    $granted[(int) $grant['role_id']][(int) $grant['permission_id']] = true;
}

$permissionsByModule = [];
foreach ($permissions as $permission) {
    $permissionsByModule[$permission['module_name']][] = $permission;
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
            <div class="table-card matrix-card">
                <div class="matrix-head">
                    <h2>Role × Permission</h2>
                    <p>Read-only. Grants are stored in <code>role_permissions</code>; the Admin role always keeps <code>user.manage</code>, enforced by the database.</p>
                </div>

                <div class="table-wrapper">
                    <table class="permission-matrix">
                        <thead>
                            <tr>
                                <th scope="col">Permission</th>
                                <?php foreach ($roles as $role): ?>
                                <th scope="col" class="matrix-role"><?= htmlspecialchars($role['role_name'], ENT_QUOTES, 'UTF-8') ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($permissionsByModule as $module => $modulePermissions): ?>
                            <tr class="matrix-module">
                                <th colspan="<?= count($roles) + 1 ?>"><?= htmlspecialchars($module, ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                                <?php foreach ($modulePermissions as $permission): ?>
                                <tr>
                                    <td class="matrix-permission">
                                        <strong><?= htmlspecialchars($permission['permission_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <code><?= htmlspecialchars($permission['permission_code'], ENT_QUOTES, 'UTF-8') ?></code>
                                    </td>
                                    <?php foreach ($roles as $role): ?>
                                        <?php $has = isset($granted[(int) $role['role_id']][(int) $permission['permission_id']]); ?>
                                    <td class="matrix-cell<?= $has ? ' is-granted' : '' ?>">
                                        <?php if ($has): ?>
                                        <span class="matrix-mark" aria-label="Granted">✓</span>
                                        <?php else: ?>
                                        <span class="matrix-empty" aria-label="Not granted">·</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
