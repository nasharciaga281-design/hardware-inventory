<?php
$publicRoot = $publicRoot ?? '';
$publicHomeUrl = $publicRoot . 'index.php';
$publicLoginUrl = $publicRoot . 'account/login.php';
$publicRegisterUrl = $publicRoot . 'account/register.php';
$publicEscape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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

        <button class="landing-menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="landing-primary-nav landing-header-actions" aria-label="Open navigation menu">
            <svg class="public-header-icon" data-menu-icon data-icon-open="M6 6l12 12M18 6L6 18" data-icon-closed="M4 7h16M4 12h16M4 17h16" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 7h16M4 12h16M4 17h16"></path>
            </svg>
        </button>

        <nav class="landing-nav" id="landing-primary-nav" aria-label="Primary navigation">
            <a class="landing-nav-home" href="<?= $publicEscape($publicHomeUrl) ?>#home">
                <svg class="public-header-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M3 11l9-7 9 7M5.5 9.5V21h13V9.5M9.5 21v-7h5v7"></path>
                </svg>
                Home
            </a>
            <a href="<?= $publicEscape($publicHomeUrl) ?>#features">Service</a>
            <a href="<?= $publicEscape($publicHomeUrl) ?>#how-it-works">Custody</a>
            <a href="<?= $publicEscape($publicHomeUrl) ?>#about">About</a>
        </nav>

        <div class="landing-header-actions" id="landing-header-actions">
            <a class="landing-text-link" href="<?= $publicEscape($publicLoginUrl) ?>">Sign in</a>
            <a class="landing-button landing-button-primary landing-button-small" href="<?= $publicEscape($publicRegisterUrl) ?>">Request access</a>
        </div>
    </div>
</header>
