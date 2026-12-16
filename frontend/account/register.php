<?php
require_once __DIR__ . '/../../backend/middleware/auth.php';
require_once __DIR__ . '/../../backend/services/mailer.php';

$registrationError = '';
$registrationSuccess = false;
$verificationSuccess = false;
$resendStatus = '';
$resendStatusType = '';
$resendEmail = '';
$resendRetryAfter = max(0, (int) ($_SESSION['auth_resend_retry'] ?? 0));
$showResendDialog = false;
unset($_SESSION['auth_resend_retry']);

$flash = auth_take_flash();
if ($flash) {
    if ($flash['type'] === 'registration-success') {
        $registrationSuccess = true;
        $resendEmail = is_string($flash['email'] ?? null) ? $flash['email'] : '';
        $resendRetryAfter = max($resendRetryAfter, (int) ($flash['retry_after'] ?? 0));
    } elseif ($flash['type'] === 'registration-verified') {
        $verificationSuccess = true;
        unset($_SESSION['auth_registration_email']);
    } elseif ($flash['type'] === 'registration-error') {
        $registrationError = $flash['message'];
    } elseif ($flash['type'] === 'registration-resend-success') {
        $registrationSuccess = true;
        $showResendDialog = true;
        $resendStatusType = 'success';
        $resendStatus = $flash['message'];
        $resendEmail = is_string($flash['email'] ?? null) ? $flash['email'] : '';
        $resendRetryAfter = max($resendRetryAfter, (int) ($flash['retry_after'] ?? 0));
    } elseif ($flash['type'] === 'registration-resend-error') {
        $showResendDialog = true;
        $resendStatusType = 'error';
        $resendStatus = $flash['message'];
        $resendEmail = is_string($flash['email'] ?? null) ? $flash['email'] : '';
        $resendRetryAfter = max($resendRetryAfter, (int) ($flash['retry_after'] ?? 0));
    } elseif ($flash['type'] === 'registration-resend-cooldown') {
        $showResendDialog = true;
        $resendStatusType = 'cooldown';
        $resendStatus = $flash['message'];
        $resendEmail = is_string($flash['email'] ?? null) ? $flash['email'] : '';
        $resendRetryAfter = max($resendRetryAfter, (int) ($flash['retry_after'] ?? 0));
    }
}

if ($resendEmail === '' && is_string($_SESSION['auth_registration_email'] ?? null)) {
    $resendEmail = $_SESSION['auth_registration_email'];
}
if (($registrationSuccess || $showResendDialog) && $resendEmail !== '') {
    $cooldownRetry = auth_rate_limit_remaining('verification-resend-cooldown', $resendEmail, 1, 60);
    $resendRetryAfter = max($resendRetryAfter, $cooldownRetry);
}

if (isset($_GET['verify'])) {
    $token = is_string($_GET['verify']) ? $_GET['verify'] : '';
    $retryAfter = max(
        auth_rate_limit('email-verification', hash('sha256', $token), 10, 3600),
        auth_rate_limit('email-verification-ip', 'global', 30, 3600)
    );

    if (!preg_match('/\A[a-f0-9]{64}\z/', $token) || $retryAfter > 0) {
        $registrationError = 'This verification link is invalid or has expired. Request a new email from the verification dialog.';
        $showResendDialog = true;
    } else {
        $emailStmt = $pdo->prepare(
            'SELECT email FROM pending_registrations
             WHERE verification_token_hash = ? AND expires_at > UTC_TIMESTAMP() LIMIT 1'
        );
        $emailStmt->execute([hash('sha256', $token)]);
        $verificationEmail = $emailStmt->fetchColumn();

        if (!$verificationEmail || !auth_acquire_email_lock($verificationEmail)) {
            $registrationError = 'This verification link is invalid or has expired. Request a new email from the verification dialog.';
            $showResendDialog = true;
        } else {
            $emailLockAcquired = true;
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'SELECT registration_id, first_name, middle_name, last_name, email, password_hash
                     FROM pending_registrations
                     WHERE verification_token_hash = ? AND expires_at > UTC_TIMESTAMP()
                     LIMIT 1 FOR UPDATE'
                );
                $stmt->execute([hash('sha256', $token)]);
                $pending = $stmt->fetch();

                if (!$pending) {
                    $pdo->rollBack();
                    auth_release_email_lock($verificationEmail);
                    $emailLockAcquired = false;
                    $registrationError = 'This verification link is invalid or has expired. Request a new email from the verification dialog.';
                    $showResendDialog = true;
                } else {
                    $pdo->prepare(
                        "INSERT INTO users (
                            first_name, middle_name, last_name, email, password_hash, role_id,
                            approval_status, account_status, email_verified_at
                         ) VALUES (?, ?, ?, ?, ?, (SELECT role_id FROM roles WHERE role_name = 'Staff' LIMIT 1), 'Pending', 'Disabled', UTC_TIMESTAMP())"
                    )->execute([
                        $pending['first_name'],
                        $pending['middle_name'],
                        $pending['last_name'],
                        $pending['email'],
                        $pending['password_hash']
                    ]);
                    $pdo->prepare('DELETE FROM pending_registrations WHERE registration_id = ?')
                        ->execute([(int) $pending['registration_id']]);
                    $pdo->commit();
                    auth_release_email_lock($verificationEmail);
                    $emailLockAcquired = false;
                    auth_flash('registration-verified', 'Your email is verified. Your account is pending Admin approval.');
                    header('Location: register.php');
                    exit;
                }
            } catch (PDOException | RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($emailLockAcquired) {
                    auth_release_email_lock($verificationEmail);
                }
                error_log('HIMS email verification could not be completed.');
                $registrationError = 'This verification link could not be completed. Request a new email from the verification dialog.';
                $showResendDialog = true;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_valid_csrf()) {
        $registrationError = 'Your session expired. Please refresh the page and try again.';
    } else {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : 'register';
        $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));

        if ($action === 'resend') {
            $sessionEmail = is_string($_SESSION['auth_registration_email'] ?? null) ? $_SESSION['auth_registration_email'] : '';
            $email = $sessionEmail !== '' ? $sessionEmail : $email;
            $showResendDialog = true;

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                unset($_SESSION['auth_resend_retry']);
                auth_flash('registration-resend-error', 'Unable to resend the verification email. Please submit a new registration.', [
                    'email' => $sessionEmail,
                ]);
                header('Location: register.php');
                exit;
            }

            $retryAfter = max(
                auth_rate_limit_remaining('verification-resend-cooldown', $email, 1, 60),
                auth_rate_limit_remaining('verification-resend', $email, 3, 3600),
                auth_rate_limit_remaining('verification-resend-ip', 'global', 10, 3600)
            );

            if ($retryAfter > 0) {
                $_SESSION['auth_resend_retry'] = $retryAfter;
                auth_flash('registration-resend-cooldown', 'Resend available in ' . $retryAfter . ' seconds.', [
                    'email' => $email,
                    'retry_after' => $retryAfter,
                ]);
                header('Location: register.php');
                exit;
            }

            if (!system_email_configured()) {
                unset($_SESSION['auth_resend_retry']);
                auth_flash('registration-resend-error', 'Email verification is not configured. Contact the system administrator.', [
                    'email' => $email,
                ]);
                header('Location: register.php');
                exit;
            }

            $resendError = 'Unable to resend the verification email. Please try again.';
            $emailLockAcquired = false;
            try {
                if (!auth_acquire_email_lock($email)) {
                    $resendError = 'This registration is busy. Please try again.';
                    throw new RuntimeException('Registration is busy.');
                }
                $emailLockAcquired = true;
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'SELECT registration_id FROM pending_registrations WHERE email = ? LIMIT 1'
                );
                $stmt->execute([$email]);
                $registrationId = $stmt->fetchColumn();

                if (!$registrationId) {
                    $resendError = 'No pending registration was found for this email. Submit a new registration instead.';
                    throw new RuntimeException('No pending registration.');
                }

                $token = bin2hex(random_bytes(32));
                $pdo->prepare(
                    'UPDATE pending_registrations
                     SET verification_token_hash = ?,
                         expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR)
                     WHERE registration_id = ?'
                )->execute([hash('sha256', $token), (int) $registrationId]);
                $mailSettings = require __DIR__ . '/../../backend/config/mail.php';
                queue_system_email(
                    $email,
                    'Verify your HIMS account',
                    "Verify your email within 24 hours:\n\n" .
                        $mailSettings['app_url'] . '/account/register.php?verify=' . $token
                );
                $pdo->commit();
                auth_rate_limit_commit('verification-resend-cooldown', $email, 1, 60);
                auth_rate_limit_commit('verification-resend', $email, 3, 3600);
                auth_rate_limit_commit('verification-resend-ip', 'global', 10, 3600);
                unset($_SESSION['auth_resend_retry']);
                auth_flash('registration-resend-success', 'A fresh verification email has been queued for this address.', [
                    'email' => $email,
                    'retry_after' => 60,
                ]);
            } catch (PDOException | RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('HIMS verification email could not be resent.');
                $currentRetry = max(
                    auth_rate_limit_remaining('verification-resend-cooldown', $email, 1, 60),
                    auth_rate_limit_remaining('verification-resend', $email, 3, 3600),
                    auth_rate_limit_remaining('verification-resend-ip', 'global', 10, 3600)
                );
                unset($_SESSION['auth_resend_retry']);
                auth_flash('registration-resend-error', $resendError, [
                    'email' => $email,
                    'retry_after' => $currentRetry,
                ]);
            } finally {
                if ($emailLockAcquired) {
                    auth_release_email_lock($email);
                }
            }

            header('Location: register.php');
            exit;
        }

        $firstName = trim(is_string($_POST['first_name'] ?? null) ? $_POST['first_name'] : '');
        $middleName = trim(is_string($_POST['middle_name'] ?? null) ? $_POST['middle_name'] : '');
        $lastName = trim(is_string($_POST['last_name'] ?? null) ? $_POST['last_name'] : '');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        $retryAfter = max(
            auth_rate_limit_remaining('registration', $email, 5, 3600),
            auth_rate_limit_remaining('registration-ip', 'global', 10, 3600)
        );

        if ($retryAfter > 0) {
            $registrationError = 'Too many registration requests. Please try again later.';
        } elseif (
            $firstName === '' || $lastName === '' || $email === '' || $password === '' ||
            strlen($firstName) > 100 || strlen($middleName) > 100 || strlen($lastName) > 100
        ) {
            $registrationError = 'Please complete all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $registrationError = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            $registrationError = 'Password must be between 8 and 72 characters.';
        } elseif ($password !== $confirmPassword) {
            $registrationError = 'Passwords do not match.';
        } elseif (!system_email_configured()) {
            $registrationError = 'Email verification is not configured. Please contact the system administrator.';
        } else {
            $emailLockAcquired = false;
            $token = null;
            try {
                $emailLockAcquired = auth_acquire_email_lock($email);
                if (!$emailLockAcquired) {
                    throw new RuntimeException('Registration is busy.');
                }
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$email]);
                $existingUser = $stmt->fetchColumn();
                if (!$existingUser) {
                    $stmt = $pdo->prepare('SELECT registration_id FROM pending_registrations WHERE email = ? LIMIT 1');
                    $stmt->execute([$email]);
                    $registrationId = $stmt->fetchColumn();
                    $token = bin2hex(random_bytes(32));
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                    if ($registrationId) {
                        $pdo->prepare(
                            'UPDATE pending_registrations
                             SET first_name = ?, middle_name = ?, last_name = ?, password_hash = ?,
                                 verification_token_hash = ?,
                                 expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR)
                             WHERE registration_id = ?'
                        )->execute([
                            $firstName, $middleName !== '' ? $middleName : null, $lastName,
                            $passwordHash, hash('sha256', $token), (int) $registrationId
                        ]);
                    } else {
                        $pdo->prepare(
                            'INSERT INTO pending_registrations (
                                first_name, middle_name, last_name, email, password_hash,
                                verification_token_hash, expires_at
                             ) VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR))'
                        )->execute([
                            $firstName, $middleName !== '' ? $middleName : null, $lastName,
                            $email, $passwordHash, hash('sha256', $token)
                        ]);
                    }

                    $mailSettings = require __DIR__ . '/../../backend/config/mail.php';
                    queue_system_email(
                        $email,
                        'Verify your HIMS account',
                        "Verify your email within 24 hours:\n\n" .
                            $mailSettings['app_url'] . '/account/register.php?verify=' . $token
                    );
                }
                $pdo->commit();
                auth_release_email_lock($email);
                $emailLockAcquired = false;
                if ($token !== null) {
                    auth_rate_limit_commit('verification-resend-cooldown', $email, 1, 60);
                    auth_rate_limit_commit('registration', $email, 5, 3600);
                    auth_rate_limit_commit('registration-ip', 'global', 10, 3600);
                    $_SESSION['auth_registration_email'] = $email;
                    auth_flash('registration-success', 'A verification link has been sent to your email address.', [
                        'email' => $email,
                        'retry_after' => 60,
                    ]);
                } else {
                    auth_flash(
                        'registration-success',
                        'If this address can be registered, a verification link will be delivered when email service is available.'
                    );
                }
                header('Location: register.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($emailLockAcquired) {
                    auth_release_email_lock($email);
                }
                error_log('HIMS registration database operation failed: ' . $exception->getMessage());
                $registrationError = 'Unable to process this request. Please try again later.';
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($emailLockAcquired) {
                    auth_release_email_lock($email);
                }
                error_log('HIMS verification email could not be sent.');
                $registrationError = 'Email verification could not be completed. Please retry or contact the system administrator.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | HIMS — Hardware Inventory Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/public-header.css">
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body class="auth-page">
    <?php
    $publicRoot = '../';
    $publicActivePage = 'register';
    include __DIR__ . '/../includes/public_header.php';
    ?>

    <main class="auth-shell">
        <aside class="auth-welcome">
            <a class="auth-back-link" href="../index.php">
                <svg class="public-header-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M14 6l-6 6 6 6M8 12h12"></path>
                </svg>
                Back to site
            </a>
            <div class="auth-welcome-body">
                <div class="auth-mark" aria-hidden="true">H</div>
                <h1>Hardware Inventory Management System</h1>
                <p>Create an account to request access to your organization's hardware inventory.</p>
                <a class="auth-welcome-link" href="login.php">Sign in</a>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="register-heading">
            <div class="auth-panel-head">
                <h2 id="register-heading">Create account</h2>
                <p>Enter your details to request an account.</p>
            </div>

            <form class="auth-form" action="register.php" method="POST" data-loading-form data-auth-form="register">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="action" value="register">

                <div class="auth-grid">
                    <div class="auth-field">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" placeholder="First name" autocomplete="given-name" required>
                    </div>

                    <div class="auth-field">
                        <label for="middle_name">Middle Name <span>(optional)</span></label>
                        <input type="text" id="middle_name" name="middle_name" placeholder="Middle name (optional)" autocomplete="additional-name">
                    </div>

                    <div class="auth-field full">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" placeholder="Last name" autocomplete="family-name" required>
                    </div>

                    <div class="auth-field full">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="Email address" autocomplete="email" required>
                    </div>

                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Password" autocomplete="new-password" minlength="8" maxlength="72" required>
                            <button class="password-toggle" type="button" aria-controls="password" aria-label="Show password" aria-pressed="false" data-password-toggle>
                                <svg class="password-toggle-icon" data-password-icon="visible" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.6-6 9.5-6 9.5 6 9.5 6-3.6 6-9.5 6-9.5-6-9.5-6z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg class="password-toggle-icon" data-password-icon="hidden" viewBox="0 0 24 24" aria-hidden="true" hidden>
                                    <path d="M3 3l18 18M10.6 6.2A11.7 11.7 0 0 1 12 6c5.9 0 9.5 6 9.5 6a16.8 16.8 0 0 1-2.7 3.3M6.2 7.8A16.5 16.5 0 0 0 2.5 12s3.6 6 9.5 6c1.2 0 2.3-.2 3.3-.6"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="password-field">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" autocomplete="new-password" minlength="8" maxlength="72" required>
                            <button class="password-toggle" type="button" aria-controls="confirm_password" aria-label="Show password" aria-pressed="false" data-password-toggle>
                                <svg class="password-toggle-icon" data-password-icon="visible" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.6-6 9.5-6 9.5 6 9.5 6-3.6 6-9.5 6-9.5-6-9.5-6z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg class="password-toggle-icon" data-password-icon="hidden" viewBox="0 0 24 24" aria-hidden="true" hidden>
                                    <path d="M3 3l18 18M10.6 6.2A11.7 11.7 0 0 1 12 6c5.9 0 9.5 6 9.5 6a16.8 16.8 0 0 1-2.7 3.3M6.2 7.8A16.5 16.5 0 0 0 2.5 12s3.6 6 9.5 6c1.2 0 2.3-.2 3.3-.6"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <?php if ($registrationError !== ''): ?>
                    <div class="auth-error" role="alert" aria-live="polite">
                        <?= htmlspecialchars($registrationError, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <button type="submit" class="primary-button full-button" data-loading-text="Creating account...">Create Account</button>
            </form>

            <p class="auth-switch">
                Already have an account?
                <a href="login.php">Sign in</a>
            </p>
        </section>
    </main>

    <dialog class="auth-dialog modal modal-small auth-status-dialog" id="register-success-dialog" aria-labelledby="register-success-heading">
        <div class="modal-body">
            <div class="modal-header verification-dialog-head">
                <div>
                <?php if ($verificationSuccess): ?>
                    <div class="verification-success-mark is-verified" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false">
                            <path d="M5 12.5l4.2 4.2L19 6.9"></path>
                        </svg>
                    </div>
                    <h2 id="register-success-heading">Email verified</h2>
                    <p class="verification-message">Your registration is now pending Admin approval. You can sign in after it is approved.</p>
                <?php else: ?>
                    <div class="verification-success-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false">
                            <path d="M5 12.5l4.2 4.2L19 6.9"></path>
                        </svg>
                    </div>
                    <h2 id="register-success-heading">Check your email</h2>
                    <p class="verification-message">A verification link has been sent. Please check your inbox and spam folder to complete your registration.</p>
                    <?php if ($resendEmail !== ''): ?>
                        <p class="verification-email-label">Verification sent to</p>
                        <p class="verification-email"><?= htmlspecialchars($resendEmail, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                <?php endif; ?>
                </div>
                <button class="close-button" type="button" aria-label="Close dialog" data-dialog-close>&times;</button>
            </div>

            <?php if (!$verificationSuccess): ?>
                <p
                    class="resend-countdown"
                    role="status"
                    aria-live="polite"
                    <?php if ($resendRetryAfter > 0): ?>data-resend-retry="<?= $resendRetryAfter ?>"<?php endif; ?>
                    hidden
                ></p>

                <div
                    class="resend-status<?= $resendStatus !== '' ? ($resendStatusType === 'success' ? ' success' : ' error') : '' ?>"
                    role="<?= $resendStatusType === 'success' ? 'status' : 'alert' ?>"
                    aria-live="polite"
                    <?= $resendStatus === '' ? 'hidden' : '' ?>
                ><?= htmlspecialchars($resendStatus, ENT_QUOTES, 'UTF-8') ?></div>

                <form class="auth-form resend-form" action="register.php" method="POST" data-loading-form data-resend-form>
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="action" value="resend">
                    <button type="submit" class="primary-button full-button" data-loading-text="Sending..." <?= $resendRetryAfter > 0 ? 'disabled' : '' ?>>Resend verification email</button>
                </form>
            <?php endif; ?>

            <div class="modal-actions">
                <a class="landing-button landing-button-secondary" href="login.php">Back to login</a>
            </div>
        </div>
    </dialog>

    <script src="../assets/js/landing.js"></script>
    <script src="../assets/js/auth.js"></script>
    <script>
        <?php if ($registrationSuccess || $verificationSuccess || $showResendDialog): ?>
            document.getElementById('register-success-dialog').showModal();
        <?php endif; ?>
    </script>
</body>
</html>
