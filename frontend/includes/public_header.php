<?php
$publicRoot = $publicRoot ?? '';
$publicHomeUrl = $publicRoot . 'index.php';
$publicLoginUrl = $publicRoot . 'account/login.php';
$publicRegisterUrl = $publicRoot . 'account/register.php';
$publicActivePage = $publicActivePage ?? '';
$publicLoginModal = $publicLoginModal ?? false;
$publicEscape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$publicIsLogin = $publicActivePage === 'login';
$publicIsRegister = $publicActivePage === 'register';

$publicAnchorBase = $publicActivePage === '' ? '' : $publicHomeUrl;
$publicNavItems = [
    ['label' => 'Home', 'target' => '#home'],
    ['label' => 'Custody', 'target' => '#lifecycle'],
    ['label' => 'About', 'target' => '#capabilities'],
];
?>
<header class="landing-header" data-landing-header>
    <div class="landing-container landing-header-inner">
        <a class="landing-brand" href="<?= $publicEscape($publicHomeUrl) ?>#home" aria-label="HIMS home">
            <span class="landing-brand-mark" aria-hidden="true">H</span>
            <span class="landing-brand-copy">
                <strong>HIMS</strong>
                <small>Hardware Inventory</small>
            </span>
        </a>

        <nav class="landing-nav" aria-label="Primary">
            <?php foreach ($publicNavItems as $publicNavItem): ?>
                <a class="landing-nav-link" href="<?= $publicEscape($publicAnchorBase . $publicNavItem['target']) ?>"><?= $publicEscape($publicNavItem['label']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="landing-header-actions">
            <a class="landing-text-link landing-action-access<?= $publicIsRegister ? ' is-current' : '' ?>" href="<?= $publicEscape($publicRegisterUrl) ?>"<?= $publicIsRegister ? ' aria-current="page"' : '' ?>>Request access</a>
            <a class="landing-text-link landing-action-login<?= $publicIsLogin ? ' is-current' : '' ?>" href="<?= $publicEscape($publicLoginUrl) ?>"<?php if ($publicLoginModal && $publicActivePage === ''): ?> data-login-open<?php endif; ?><?= $publicIsLogin ? ' aria-current="page"' : '' ?>>Login</a>
        </div>
    </div>
</header>
