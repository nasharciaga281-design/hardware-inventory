<?php
require_once __DIR__ . '/../backend/middleware/auth.php';

$landingIcons = [
    'tag' => '<path d="M4 12.6 12.6 4H20v7.4L11.4 20z"/><circle cx="16.2" cy="7.8" r="1.3"/>',
    'grid' => '<rect x="4" y="4" width="6.4" height="6.4"/><rect x="13.6" y="4" width="6.4" height="6.4"/><rect x="4" y="13.6" width="6.4" height="6.4"/><path d="M16.8 13.6v2.6"/><circle cx="16.8" cy="18.4" r="1.7"/>',
    'handoff' => '<path d="M4 8.5h12l-3.4-3.4M20 15.5H8l3.4 3.4"/>',
    'gear' => '<circle cx="12" cy="12" r="5.4"/><circle cx="12" cy="12" r="1.5"/><path d="M12 3v2.8M12 18.2V21M3 12h2.8M18.2 12H21M5.6 5.6l2 2M16.4 16.4l2 2M18.4 5.6l-2 2M7.6 16.4l-2 2"/>',
    'shield' => '<path d="M12 3.4 19 6v5.6c0 4.3-3 7.4-7 9-4-1.6-7-4.7-7-9V6z"/><path d="M9 12l2.2 2.2L15.4 10"/>',
    'key' => '<circle cx="8" cy="12" r="3.4"/><path d="M11.4 12H20M17 12v3.4M14 12v2.4"/>',
    'book' => '<path d="M5.5 5H16a3 3 0 0 1 3 3v11H8.5a3 3 0 0 1-3-3z"/><path d="M8.5 5v14"/><path d="M11.5 9.5H16M11.5 13H16"/>',
    'eye' => '<path d="M3 12s3.5-6 9-6 9 6 9 6-3.5 6-9 6-9-6-9-6z"/><circle cx="12" cy="12" r="2.6"/>',
];

$landingIcon = static function (string $name, string $class = 'landing-icon') use ($landingIcons): string {
    if (!isset($landingIcons[$name])) {
        return '';
    }

    return '<svg class="' . $class . '" viewBox="0 0 24 24" aria-hidden="true">' . $landingIcons[$name] . '</svg>';
};
?>
<!DOCTYPE html>
<html lang="en" class="landing-document">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="HIMS keeps hardware, assignments, maintenance, and custody in one role-controlled accession register.">
    <title>HIMS — Hardware Inventory Management System</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/public-header.css">
    <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body class="landing-page">
    <a class="landing-skip-link" href="#main-content">Skip to content</a>
    <div class="scroll-progress" data-scroll-progress aria-hidden="true"></div>

    <?php
    $publicRoot = '';
    $publicLoginModal = true;
    include __DIR__ . '/includes/public_header.php';
    ?>

    <main id="main-content">
        <section class="landing-hero" id="home" aria-labelledby="hero-heading">
            <div class="landing-container landing-hero-inner">
                <p class="landing-eyebrow"><span aria-hidden="true"></span>HIMS · Accession register</p>
                <h1 id="hero-heading">Every asset has a record worth keeping.</h1>
                <p class="landing-lede">HIMS keeps hardware, assignments, maintenance, and custody in one living register for the people responsible for them.</p>

                <div class="landing-hero-actions">
                    <a class="landing-button landing-button-primary" href="account/register.php">Request access</a>
                    <a class="landing-button landing-button-secondary" href="account/login.php" data-login-open>Sign in</a>
                </div>

                <p class="landing-hero-note">Verified email <span aria-hidden="true">·</span> Admin approval required</p>
            </div>

            <?php
            $railItems = [
                ['Laptop', 'Custodian named', 'state-assigned'],
                ['Monitor', 'Available', 'state-available'],
                ['Keyboard', 'Available', 'state-available'],
                ['Printer', 'Under maintenance', 'state-maintenance'],
                ['Mouse', 'Custodian named', 'state-assigned'],
                ['Router', 'Available', 'state-available'],
                ['Docking station', 'Available', 'state-available'],
                ['Projector', 'Under maintenance', 'state-maintenance'],
            ];
            ?>
            <aside class="landing-rail" aria-hidden="true">
                <div class="rail-head">
                    <span>Hardware</span>
                    <span>Register</span>
                </div>
                <div class="rail-window">
                    <ul class="rail-track">
                        <?php for ($railCopy = 0; $railCopy < 2; $railCopy++): ?>
                            <?php foreach ($railItems as $railItem): ?>
                                <li class="rail-item">
                                    <span class="rail-name"><?= htmlspecialchars($railItem[0], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="rail-state <?= $railItem[2] ?>"><?= htmlspecialchars($railItem[1], ENT_QUOTES, 'UTF-8') ?></span>
                                </li>
                            <?php endforeach; ?>
                        <?php endfor; ?>
                    </ul>
                </div>
            </aside>

            <figure class="landing-register-card" aria-labelledby="register-card-heading">
                <div class="register-card-head">
                    <h2 id="register-card-heading">Custody chain</h2>
                    <span class="register-card-note">Lifecycle</span>
                </div>
                <ol class="register-card-chain">
                    <li>
                        <span class="register-card-step">01</span>
                        <span class="register-card-name">Acquired</span>
                        <span class="register-card-state state-available">Available</span>
                    </li>
                    <li>
                        <span class="register-card-step">02</span>
                        <span class="register-card-name">Assigned</span>
                        <span class="register-card-state state-assigned">Custodian named</span>
                    </li>
                    <li>
                        <span class="register-card-step">03</span>
                        <span class="register-card-name">In repair</span>
                        <span class="register-card-state state-maintenance">Under maintenance</span>
                    </li>
                    <li>
                        <span class="register-card-step">04</span>
                        <span class="register-card-name">Returned</span>
                        <span class="register-card-state state-available">Available</span>
                    </li>
                </ol>
                <figcaption class="register-card-foot">
                    <span class="register-card-stamp" aria-hidden="true">H</span>
                    <span>HIMS · Accession register</span>
                </figcaption>
            </figure>
        </section>

        <section class="landing-section" id="lifecycle" aria-labelledby="lifecycle-heading">
            <div class="landing-container">
                <div class="landing-section-head" data-reveal-group>
                    <h2 id="lifecycle-heading" data-reveal>The complete hardware lifecycle, entered once.</h2>
                </div>

                <div class="landing-lifecycle" data-reveal-group>
                    <article class="landing-lifecycle-row" data-reveal>
                        <span class="landing-row-icon" aria-hidden="true"><?= $landingIcon('tag') ?></span>
                        <div class="landing-row-body">
                            <h3>Hardware</h3>
                            <p>Asset tag, specifications, condition, status, and purchase record.</p>
                        </div>
                        <span class="landing-row-note">Acquisition</span>
                    </article>
                    <article class="landing-lifecycle-row" data-reveal>
                        <span class="landing-row-icon" aria-hidden="true"><?= $landingIcon('grid') ?></span>
                        <div class="landing-row-body">
                            <h3>Categories and locations</h3>
                            <p>Clear grouping and room-level placement for every device.</p>
                        </div>
                        <span class="landing-row-note">Placement</span>
                    </article>
                    <article class="landing-lifecycle-row" data-reveal>
                        <span class="landing-row-icon" aria-hidden="true"><?= $landingIcon('handoff') ?></span>
                        <div class="landing-row-body">
                            <h3>Assignments</h3>
                            <p>Named custodians, issued dates, expected returns, and completed handoffs.</p>
                        </div>
                        <span class="landing-row-note">Custody</span>
                    </article>
                    <article class="landing-lifecycle-row" data-reveal>
                        <span class="landing-row-icon" aria-hidden="true"><?= $landingIcon('gear') ?></span>
                        <div class="landing-row-body">
                            <h3>Maintenance and users</h3>
                            <p>Repair history, costs, approvals, and roles shaped by each job.</p>
                        </div>
                        <span class="landing-row-note">Accountability</span>
                    </article>
                </div>
            </div>
        </section>

        <section class="landing-section landing-roles-section" id="roles" aria-labelledby="roles-heading">
            <div class="landing-container">
                <div class="landing-section-head landing-roles-head" data-reveal-group>
                    <h2 id="roles-heading" data-reveal>Access shaped by the job each person does.</h2>
                </div>

                <div class="landing-role-cards" data-reveal-group>
                    <article class="landing-role-card" data-reveal>
                        <span class="landing-role-glyph" aria-hidden="true"><?= $landingIcon('shield') ?></span>
                        <div class="landing-role-head">
                            <h3>Admin</h3>
                            <span class="landing-role-note">Governance</span>
                        </div>
                        <p>Approves registrations, assigns roles, enables or disables accounts, and reviews account events.</p>
                    </article>
                    <article class="landing-role-card" data-reveal>
                        <span class="landing-role-glyph" aria-hidden="true"><?= $landingIcon('book') ?></span>
                        <div class="landing-role-head">
                            <h3>Inventory Manager</h3>
                            <span class="landing-role-note">Lifecycle</span>
                        </div>
                        <p>Maintains hardware records, categories, locations, assignments and returns, and maintenance.</p>
                    </article>
                    <article class="landing-role-card" data-reveal>
                        <span class="landing-role-glyph" aria-hidden="true"><?= $landingIcon('gear') ?></span>
                        <div class="landing-role-head">
                            <h3>Technician</h3>
                            <span class="landing-role-note">Repair</span>
                        </div>
                        <p>Views the inventory and adds, updates, or completes maintenance records.</p>
                    </article>
                    <article class="landing-role-card" data-reveal>
                        <span class="landing-role-glyph" aria-hidden="true"><?= $landingIcon('eye') ?></span>
                        <div class="landing-role-head">
                            <h3>Staff</h3>
                            <span class="landing-role-note">Read</span>
                        </div>
                        <p>Reads the dashboard, hardware inventory, and assignments, with no create, edit, or delete controls.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="landing-section" id="capabilities" aria-labelledby="capabilities-heading">
            <div class="landing-container">
                <div class="landing-section-head" data-reveal-group>
                    <h2 id="capabilities-heading" data-reveal>One register for the whole working record.</h2>
                </div>

                <div class="landing-capabilities" data-reveal-group>
                    <article class="landing-capability" data-reveal>
                        <h3><?= $landingIcon('tag', 'landing-icon landing-icon-inline') ?>Hardware records</h3>
                        <p>Asset tag, specifications, condition, status, and purchase record.</p>
                        <span class="landing-capability-meta">Asset tag · Condition · Cost</span>
                    </article>
                    <article class="landing-capability" data-reveal>
                        <h3><?= $landingIcon('grid', 'landing-icon landing-icon-inline') ?>Categories and locations</h3>
                        <p>Room-level grouping, with deletion guards that protect the record.</p>
                        <span class="landing-capability-meta">Category · Location</span>
                    </article>
                    <article class="landing-capability" data-reveal>
                        <h3><?= $landingIcon('handoff', 'landing-icon landing-icon-inline') ?>Assignments and returns</h3>
                        <p>Named custodians, issued and expected dates, full handoff history.</p>
                        <span class="landing-capability-meta">Custodian · Expected return</span>
                    </article>
                    <article class="landing-capability" data-reveal>
                        <h3><?= $landingIcon('gear', 'landing-icon landing-icon-inline') ?>Maintenance and costs</h3>
                        <p>Repair history, status, and cost, synced to each asset.</p>
                        <span class="landing-capability-meta">Ongoing · Completed · Cost</span>
                    </article>
                    <article class="landing-capability" data-reveal>
                        <h3><?= $landingIcon('shield', 'landing-icon landing-icon-inline') ?>Account governance</h3>
                        <p>Approval, role assignment, enable or disable, and account events.</p>
                        <span class="landing-capability-meta">Approval · Role · Audit</span>
                    </article>
                    <article class="landing-capability" data-reveal>
                        <h3><?= $landingIcon('key', 'landing-icon landing-icon-inline') ?>Role-based access</h3>
                        <p>Each role sees and does only what its job requires.</p>
                        <span class="landing-capability-meta">Admin · Manager · Technician · Staff</span>
                    </article>
                </div>
            </div>
        </section>

        <section class="landing-access" id="access" aria-labelledby="access-heading">
            <div class="landing-container landing-access-inner" data-reveal-group>
                <div class="landing-access-copy" data-reveal>
                    <h2 id="access-heading">Ready to bring your inventory under control?</h2>
                    <p>Request an account today, or sign in if your access has already been approved.</p>
                    <div class="landing-access-actions">
                        <a class="landing-button landing-button-primary" href="account/register.php">Create account</a>
                        <a class="landing-button landing-button-secondary" href="account/login.php" data-login-open>Sign in</a>
                    </div>
                </div>
                <div class="landing-access-stamp" aria-hidden="true">
                    <span>HIMS</span>
                    <span>· Accession ·</span>
                    <span>Register</span>
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-container landing-footer-grid">
            <div class="landing-footer-brand">
                <a class="landing-brand" href="#home" aria-label="HIMS home">
                    <span class="landing-brand-mark" aria-hidden="true">H</span>
                    <span class="landing-brand-copy"><strong>HIMS</strong><small>Hardware Inventory</small></span>
                </a>
                <p>Hardware Inventory Management System — a clear, organized way to track hardware, assignments, maintenance, and users.</p>
            </div>
            <nav aria-label="Footer navigation">
                <h3>Explore</h3>
                <a href="#lifecycle">Lifecycle</a>
                <a href="#roles">Roles</a>
                <a href="#capabilities">Capabilities</a>
            </nav>
            <nav aria-label="Account navigation">
                <h3>Account</h3>
                <a href="account/login.php">Sign in</a>
                <a href="account/register.php">Request access</a>
            </nav>
        </div>
        <div class="landing-container landing-footer-bottom">
            <p>&copy; <?= date('Y') ?> HIMS. All rights reserved.</p>
            <p>Built for reliable hardware inventory control.</p>
        </div>
    </footer>

    <dialog class="login-dialog" id="login-dialog" aria-labelledby="login-dialog-heading">
        <div class="login-dialog-card">
            <button class="login-dialog-close" type="button" aria-label="Close sign-in dialog" data-login-close>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18"></path>
                </svg>
            </button>

            <p class="login-dialog-eyebrow">HIMS · Account</p>
            <h2 id="login-dialog-heading">Sign in to the register</h2>
            <p class="login-dialog-intro">Use your organization account.</p>

            <form method="POST" action="account/login.php">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="login">
                <label for="login-email">Email</label>
                <input id="login-email" name="email" type="email" autocomplete="username" placeholder="name@organization.com" required>
                <label for="login-password">Password</label>
                <div class="password-field">
                    <input id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Enter password" required>
                    <button class="password-toggle" type="button" aria-controls="login-password" aria-label="Show password" aria-pressed="false" data-password-toggle>
                        <svg class="password-toggle-icon" data-password-icon="visible" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2.5 12s3.6-6 9.5-6 9.5 6 9.5 6-3.6 6-9.5 6-9.5-6-9.5-6z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="password-toggle-icon" data-password-icon="hidden" viewBox="0 0 24 24" aria-hidden="true" hidden>
                            <path d="M3 3l18 18M10.6 6.2A11.7 11.7 0 0 1 12 6c5.9 0 9.5 6 9.5 6a16.8 16.8 0 0 1-2.7 3.3M6.2 7.8A16.5 16.5 0 0 0 2.5 12s3.6 6 9.5 6c1.2 0 2.3-.2 3.3-.6"></path>
                        </svg>
                    </button>
                </div>
                <button class="login-dialog-submit" type="submit">Login</button>
            </form>

            <p class="login-dialog-note">Email verification and admin approval are required. <a href="account/register.php">Request an account</a></p>
        </div>
    </dialog>

    <script src="assets/js/landing.js" defer></script>
</body>
</html>
