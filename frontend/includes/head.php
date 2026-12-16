<?php

$pageTitle  = $pageTitle ?? "Dashboard";
$pageStyles = $pageStyles ?? [];
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> | HIMS — Hardware Inventory Management System</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/components.css">

<script src="../assets/js/table-sort.js"></script>
<script src="../assets/js/app.js" defer></script>
<script src="../assets/js/notifications.js" defer></script>

<?php foreach ($pageStyles as $style): ?>
<link rel="stylesheet" href="../assets/css/<?= htmlspecialchars($style) ?>.css">
<?php endforeach; ?>
