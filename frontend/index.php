<?php
require_once __DIR__ . '/../backend/middleware/auth.php';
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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/public-header.css">
    <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body class="landing-page">
    <a class="landing-skip-link" href="#main-content">Skip to content</a>

    <?php
    $publicRoot = '';
    include __DIR__ . '/includes/public_header.php';
    ?>

    <main id="main-content">
        <section class="landing-hero" id="home" aria-labelledby="hero-heading">
            <div class="landing-container landing-hero-grid">
                <div class="landing-ledger">
                    <h1 id="hero-heading">Every asset has a record worth keeping.</h1>
                    <p class="landing-lede">HIMS keeps hardware, assignments, maintenance, and custody in one living accession register for the people responsible for them.</p>

                    <div class="landing-composition" role="group" aria-label="Illustrative HIMS analytics interface">
                        <div class="landing-composition-stage">
                            <div class="interface-backdrop" aria-hidden="true">
                                <div class="interface-backdrop-rail">
                                    <span class="interface-backdrop-brand">HIMS</span>
                                    <span class="interface-backdrop-rail-line interface-backdrop-rail-line-active"></span>
                                    <span class="interface-backdrop-rail-line"></span>
                                    <span class="interface-backdrop-rail-line"></span>
                                    <span class="interface-backdrop-rail-line interface-backdrop-rail-line-short"></span>
                                    <span class="interface-backdrop-rail-line"></span>
                                </div>
                                <div class="interface-backdrop-workspace">
                                    <div class="interface-backdrop-topbar">
                                        <span class="interface-backdrop-title">Dashboard</span>
                                        <span class="interface-backdrop-search"></span>
                                        <span class="interface-backdrop-mark"></span>
                                    </div>
                                    <div class="interface-backdrop-toolbar">
                                        <span class="interface-backdrop-action"></span>
                                        <span class="interface-backdrop-filter"></span>
                                        <span class="interface-backdrop-filter interface-backdrop-filter-short"></span>
                                    </div>
                                    <div class="interface-backdrop-charts">
                                        <div class="interface-backdrop-chart">
                                            <span class="interface-backdrop-chart-title"></span>
                                            <span class="interface-backdrop-chart-line"></span>
                                            <span class="interface-backdrop-chart-bars"><i></i><i></i><i></i><i></i><i></i></span>
                                        </div>
                                        <div class="interface-backdrop-chart">
                                            <span class="interface-backdrop-chart-title interface-backdrop-chart-title-short"></span>
                                            <span class="interface-backdrop-chart-line"></span>
                                            <span class="interface-backdrop-chart-bars"><i></i><i></i><i></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <article class="interface-float interface-float-overview">
                                <div class="panel-heading">
                                    <h2>Inventory Overview</h2>
                                    <span class="panel-note">Illustrative</span>
                                </div>
                                <div class="analytics-panel-body">
                                    <p class="analytics-caption">Asset distribution</p>
                                    <div class="distribution-chart" role="img" aria-label="Illustrative asset distribution: Laptops 42, Desktops 28, Network devices 18, Peripherals 12.">
                                        <div class="distribution-row">
                                            <span class="distribution-label">Laptops</span>
                                            <span class="distribution-track"><span class="distribution-fill fill-oxblood" style="--fill: 42%"></span></span>
                                            <strong>42</strong>
                                        </div>
                                        <div class="distribution-row">
                                            <span class="distribution-label">Desktops</span>
                                            <span class="distribution-track"><span class="distribution-fill fill-brass" style="--fill: 28%"></span></span>
                                            <strong>28</strong>
                                        </div>
                                        <div class="distribution-row">
                                            <span class="distribution-label">Network</span>
                                            <span class="distribution-track"><span class="distribution-fill fill-success" style="--fill: 18%"></span></span>
                                            <strong>18</strong>
                                        </div>
                                        <div class="distribution-row">
                                            <span class="distribution-label">Peripherals</span>
                                            <span class="distribution-track"><span class="distribution-fill fill-ink" style="--fill: 12%"></span></span>
                                            <strong>12</strong>
                                        </div>
                                    </div>
                                    <p class="chart-sample-note">Sample data — not live data</p>
                                </div>
                            </article>

                            <article class="interface-float interface-float-trends">
                                <div class="panel-heading">
                                    <h2>Asset Trends</h2>
                                    <span class="panel-note">Illustrative</span>
                                </div>
                                <div class="analytics-panel-body">
                                    <p class="analytics-caption">Monthly inventory total</p>
                                    <div class="trend-chart" role="img" aria-label="Illustrative monthly inventory totals: February 118, March 126, April 121, May 137, June 142, July 146.">
                                        <svg class="trend-svg" viewBox="0 0 260 96" preserveAspectRatio="none" aria-hidden="true">
                                            <path class="trend-grid-line" d="M0 24H260M0 48H260M0 72H260"></path>
                                            <polyline class="trend-line" points="12,64 56,52 100,58 144,38 188,32 232,22"></polyline>
                                            <circle class="trend-point" cx="12" cy="64" r="2.5"></circle>
                                            <circle class="trend-point" cx="56" cy="52" r="2.5"></circle>
                                            <circle class="trend-point" cx="100" cy="58" r="2.5"></circle>
                                            <circle class="trend-point" cx="144" cy="38" r="2.5"></circle>
                                            <circle class="trend-point" cx="188" cy="32" r="2.5"></circle>
                                            <circle class="trend-point" cx="232" cy="22" r="2.5"></circle>
                                        </svg>
                                        <div class="trend-labels" aria-hidden="true">
                                            <span>Feb</span><span>Mar</span><span>Apr</span><span>May</span><span>Jun</span><span>Jul</span>
                                        </div>
                                    </div>
                                    <p class="chart-sample-note">Sample data — not live data</p>
                                </div>
                            </article>

                            <article class="interface-float interface-float-maintenance">
                                <div class="panel-heading">
                                    <h2>Maintenance</h2>
                                    <span class="panel-note">Illustrative</span>
                                </div>
                                <div class="analytics-panel-body">
                                    <p class="analytics-caption">Workload by status</p>
                                    <div class="maintenance-chart" role="img" aria-label="Illustrative maintenance workload: week one 8 open, 5 in progress, 14 completed; week two 6 open, 7 in progress, 12 completed; week three 9 open, 4 in progress, 11 completed; week four 5 open, 6 in progress, 15 completed.">
                                        <div class="maintenance-row">
                                            <span class="maintenance-label">W1</span>
                                            <span class="maintenance-track">
                                                <span class="maintenance-segment status-open" style="--segment: 24%"></span>
                                                <span class="maintenance-segment status-progress" style="--segment: 15%"></span>
                                                <span class="maintenance-segment status-done" style="--segment: 42%"></span>
                                            </span>
                                        </div>
                                        <div class="maintenance-row">
                                            <span class="maintenance-label">W2</span>
                                            <span class="maintenance-track">
                                                <span class="maintenance-segment status-open" style="--segment: 18%"></span>
                                                <span class="maintenance-segment status-progress" style="--segment: 21%"></span>
                                                <span class="maintenance-segment status-done" style="--segment: 36%"></span>
                                            </span>
                                        </div>
                                        <div class="maintenance-row">
                                            <span class="maintenance-label">W3</span>
                                            <span class="maintenance-track">
                                                <span class="maintenance-segment status-open" style="--segment: 27%"></span>
                                                <span class="maintenance-segment status-progress" style="--segment: 12%"></span>
                                                <span class="maintenance-segment status-done" style="--segment: 33%"></span>
                                            </span>
                                        </div>
                                        <div class="maintenance-row">
                                            <span class="maintenance-label">W4</span>
                                            <span class="maintenance-track">
                                                <span class="maintenance-segment status-open" style="--segment: 15%"></span>
                                                <span class="maintenance-segment status-progress" style="--segment: 18%"></span>
                                                <span class="maintenance-segment status-done" style="--segment: 45%"></span>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="maintenance-legend" aria-hidden="true">
                                        <span><i class="status-open"></i>Open</span>
                                        <span><i class="status-progress"></i>In progress</span>
                                        <span><i class="status-done"></i>Completed</span>
                                    </div>
                                    <p class="chart-sample-note">Sample data — not live data</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>

                <aside class="landing-access-card" aria-labelledby="landing-access-heading">
                    <h2 id="landing-access-heading">Sign in to HIMS</h2>
                    <p>Sign in with your organization account.</p>
                    <form method="POST" action="account/login.php">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="action" value="login">
                        <label for="landing-email">Email</label>
                        <input id="landing-email" name="email" type="email" autocomplete="username" placeholder="name@organization.com" required>
                        <label for="landing-password">Password</label>
                        <div class="password-field">
                            <input id="landing-password" name="password" type="password" autocomplete="current-password" placeholder="Enter password" required>
                            <button class="password-toggle" type="button" aria-controls="landing-password" aria-label="Show password" aria-pressed="false" data-password-toggle>
                                <svg class="password-toggle-icon" data-password-icon="visible" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.6-6 9.5-6 9.5 6 9.5 6-3.6 6-9.5 6-9.5-6-9.5-6z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg class="password-toggle-icon" data-password-icon="hidden" viewBox="0 0 24 24" aria-hidden="true" hidden>
                                    <path d="M3 3l18 18M10.6 6.2A11.7 11.7 0 0 1 12 6c5.9 0 9.5 6 9.5 6a16.8 16.8 0 0 1-2.7 3.3M6.2 7.8A16.5 16.5 0 0 0 2.5 12s3.6 6 9.5 6c1.2 0 2.3-.2 3.3-.6"></path>
                                </svg>
                            </button>
                        </div>
                        <button class="landing-button landing-button-primary" type="submit">Login</button>
                    </form>
                    <p class="landing-access-note">Email verification and admin approval are required. <a href="account/register.php">Request an account</a></p>
                </aside>
            </div>
        </section>

        <section class="landing-section" id="features" aria-labelledby="features-heading">
            <div class="landing-container">
                <h2 id="features-heading">The complete hardware lifecycle, entered once.</h2>
                <p class="landing-section-intro">One record follows each device from receipt to assignment, return, and repair.</p>

                <div class="landing-register-rows">
                    <article>
                        <span class="landing-num">01</span>
                        <div><h3>Hardware</h3><p>Asset tag, specifications, condition, status, and purchase record.</p></div>
                        <span class="landing-row-note">Acquisition</span>
                    </article>
                    <article>
                        <span class="landing-num">02</span>
                        <div><h3>Categories and locations</h3><p>Clear grouping and room-level placement for every device.</p></div>
                        <span class="landing-row-note">Placement</span>
                    </article>
                    <article>
                        <span class="landing-num">03</span>
                        <div><h3>Assignments</h3><p>Named custodians, issued dates, expected returns, and completed handoffs.</p></div>
                        <span class="landing-row-note">Custody</span>
                    </article>
                    <article>
                        <span class="landing-num">04</span>
                        <div><h3>Maintenance and users</h3><p>Repair history, costs, approvals, and roles shaped by each job.</p></div>
                        <span class="landing-row-note">Accountability</span>
                    </article>
                </div>
            </div>
        </section>

        <section class="landing-section landing-steps-section" id="how-it-works" aria-labelledby="steps-heading">
            <div class="landing-container">
                <h2 id="steps-heading">A deliberate chain of custody.</h2>
                <ol class="landing-steps">
                    <li class="landing-step">
                        <span class="landing-num">01</span>
                        <h3>Request and verify</h3>
                        <p>Create an account with your details, then confirm your email address.</p>
                    </li>
                    <li class="landing-step">
                        <span class="landing-num">02</span>
                        <h3>Approve and assign</h3>
                        <p>An administrator reviews the request and assigns the appropriate role.</p>
                    </li>
                    <li class="landing-step">
                        <span class="landing-num">03</span>
                        <h3>Enter and sign</h3>
                        <p>Sign in to record hardware, acknowledge assignments, and close repairs.</p>
                    </li>
                </ol>
            </div>
        </section>

        <section class="landing-section landing-about-section" id="about" aria-labelledby="about-heading">
            <div class="landing-container landing-about-grid">
                <h2 id="about-heading">A clearer way to account for every hardware asset.</h2>
                <div class="landing-about-copy">
                    <p>HIMS is built for teams that need a dependable record of the devices they own and use. Asset details, categories, locations, assignments, maintenance, and users belong in the same register.</p>
                    <p>The purpose is simple: reduce lost equipment, make accountability visible, and support confident decisions with accurate inventory information.</p>
                    <div class="landing-about-points">
                        <span>Single source of truth</span>
                        <span>Role-based access</span>
                        <span>Traceable custody</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="landing-cta" aria-labelledby="cta-heading">
            <div class="landing-container landing-cta-inner">
                <div>
                    <h2 id="cta-heading">Ready to bring your inventory under control?</h2>
                    <p>Request an account today, or sign in if your access has already been approved.</p>
                </div>
                <div class="landing-cta-actions">
                    <a class="landing-button landing-button-primary" href="account/register.php">Create Account</a>
                    <a class="landing-button landing-button-secondary" href="account/login.php">Sign in</a>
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
                <a href="#features">Service</a>
                <a href="#how-it-works">Custody</a>
                <a href="#about">About</a>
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

    <script src="assets/js/landing.js" defer></script>
</body>
</html>
