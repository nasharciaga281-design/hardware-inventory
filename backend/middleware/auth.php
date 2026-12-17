<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!defined('HIMS_ROLE_ADMIN')) {
    define('HIMS_ROLE_ADMIN', 'Admin');
}

if (!defined('HIMS_ROLE_INVENTORY_MANAGER')) {
    define('HIMS_ROLE_INVENTORY_MANAGER', 'Inventory Manager');
}

if (!defined('HIMS_ROLE_TECHNICIAN')) {
    define('HIMS_ROLE_TECHNICIAN', 'Technician');
}

if (!defined('HIMS_ROLE_STAFF')) {
    define('HIMS_ROLE_STAFF', 'Staff');
}

if (!defined('HIMS_ALLOWED_ROLES')) {
    define('HIMS_ALLOWED_ROLES', [
        HIMS_ROLE_ADMIN,
        HIMS_ROLE_INVENTORY_MANAGER,
        HIMS_ROLE_TECHNICIAN,
        HIMS_ROLE_STAFF
    ]);
}

// Roles that may hold assigned hardware. Admin accounts manage the register
// but are not themselves assignees.
if (!defined('HIMS_ASSIGNABLE_ROLES')) {
    define('HIMS_ASSIGNABLE_ROLES', [
        HIMS_ROLE_INVENTORY_MANAGER,
        HIMS_ROLE_TECHNICIAN,
        HIMS_ROLE_STAFF
    ]);
}

function auth_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function auth_valid_csrf(): bool
{
    $submitted = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    return is_string($submitted) && hash_equals(auth_csrf_token(), $submitted);
}

function auth_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function auth_flash(string $type, string $message, array $context = []): void
{
    $_SESSION['auth_flash'] = ['type' => $type, 'message' => $message] + $context;
}

function auth_take_flash(): ?array
{
    $flash = $_SESSION['auth_flash'] ?? null;
    unset($_SESSION['auth_flash']);
    return is_array($flash) ? $flash : null;
}

function auth_rate_limit_state_path(): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hims-auth-limits';
}

function auth_rate_limit(string $scope, string $identity, int $limit, int $window, bool $commit = true): int
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $key = hash('sha256', $scope . "\0" . strtolower($identity) . "\0" . $ip);
    $directory = auth_rate_limit_state_path();

    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        error_log('HIMS auth rate-limit storage could not be created.');
        return $window;
    }

    $filePath = $directory . DIRECTORY_SEPARATOR . 'limits.json';
    $file = fopen($filePath, 'c+');
    if ($file === false || !flock($file, LOCK_EX)) {
        if (is_resource($file)) {
            fclose($file);
        }
        error_log('HIMS auth rate-limit storage could not be locked.');
        return $window;
    }
    @chmod($filePath, 0600);

    rewind($file);
    $stored = json_decode(stream_get_contents($file) ?: '{}', true);
    $now = time();
    $limits = is_array($stored) ? $stored : [];
    foreach ($limits as $storedKey => $attempts) {
        $attempts = is_array($attempts) ? $attempts : [];
        $limits[$storedKey] = array_values(array_filter(
            $attempts,
            static fn($time) => is_int($time) && $time > $now - 3600
        ));
        if (!$limits[$storedKey]) {
            unset($limits[$storedKey]);
        }
    }
    if (count($limits) > 5000) {
        $limits = array_slice($limits, -5000, null, true);
    }

    $attempts = array_values(array_filter(
        $limits[$key] ?? [],
        static fn($time) => is_int($time) && $time > $now - $window
    ));

    $retryAfter = 0;
    if (count($attempts) >= $limit) {
        $retryAfter = max(1, $window - ($now - (int) min($attempts)));
    } elseif ($commit) {
        $attempts[] = $now;
    }

    if ($commit || isset($limits[$key])) {
        $limits[$key] = $attempts;
        if (!$attempts) {
            unset($limits[$key]);
        }
        ftruncate($file, 0);
        rewind($file);
        $encoded = json_encode($limits);
        if ($encoded === false || fwrite($file, $encoded) !== strlen($encoded)) {
            error_log('HIMS auth rate-limit storage could not be written.');
            $retryAfter = $window;
        }
        fflush($file);
    }

    flock($file, LOCK_UN);
    fclose($file);

    return $retryAfter;
}

function auth_rate_limit_remaining(string $scope, string $identity, int $limit, int $window): int
{
    return auth_rate_limit($scope, $identity, $limit, $window, false);
}

function auth_rate_limit_commit(string $scope, string $identity, int $limit, int $window): int
{
    return auth_rate_limit($scope, $identity, $limit, $window, true);
}

function auth_acquire_email_lock(string $email): bool
{
    global $pdo;
    $name = 'hims-email-' . substr(hash('sha256', strtolower($email)), 0, 53);
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 5)');
    $stmt->execute([$name]);
    return (int) $stmt->fetchColumn() === 1;
}

function auth_release_email_lock(string $email): void
{
    global $pdo;
    $name = 'hims-email-' . substr(hash('sha256', strtolower($email)), 0, 53);
    $stmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
    $stmt->execute([$name]);
}

function auth_logout_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]);
    }
    session_destroy();
}

function auth_fetch_current_user(): ?array
{
    global $pdo;

    $roles = HIMS_ALLOWED_ROLES;
    $placeholders = [];
    foreach ($roles as $index => $role) {
        $placeholders[] = ':role_' . $index;
    }

    $stmt = $pdo->prepare(
        "SELECT u.user_id, u.first_name, u.last_name, u.email, u.role_id, r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         WHERE u.user_id = :user_id
           AND u.email_verified_at IS NOT NULL
           AND u.approval_status = 'Approved'
           AND u.account_status = 'Enabled'
           AND r.role_name IN (" . implode(', ', $placeholders) . ")
         LIMIT 1"
    );

    $params = ['user_id' => (int) $_SESSION['user_id']];
    foreach ($roles as $index => $role) {
        $params['role_' . $index] = $role;
    }

    $stmt->execute($params);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user !== false ? $user : null;
}

function auth_require_user(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ../account/login.php');
        exit;
    }

    $user = auth_fetch_current_user();

    if (!$user) {
        auth_logout_session();
        header('Location: ../account/login.php?status=session-expired');
        exit;
    }

    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role_id'] = $user['role_id'] !== null ? (int) $user['role_id'] : null;
    $_SESSION['role'] = $user['role_name'];
}

function auth_has_role(array|string $allowedRoles): bool
{
    $currentRole = $_SESSION['role'] ?? null;
    if (!is_string($currentRole) || $currentRole === '') {
        return false;
    }
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    return in_array($currentRole, $roles, true);
}

function auth_require_role(array|string $allowedRoles): void
{
    auth_require_user();
    if (!auth_has_role($allowedRoles)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function auth_require_admin(): void
{
    auth_require_role(HIMS_ROLE_ADMIN);
}

// Permission codes held by the signed-in role, read from the database once per
// request (never stored in the session, so revoked grants apply immediately).
function auth_current_permissions(): array
{
    static $permissionCodes = null;

    if ($permissionCodes !== null) {
        return $permissionCodes;
    }

    $permissionCodes = [];
    $roleId = $_SESSION['role_id'] ?? null;
    global $pdo;

    if ($roleId === null || !($pdo instanceof PDO)) {
        return $permissionCodes;
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT p.permission_code
             FROM role_permissions rp
             INNER JOIN permissions p ON p.permission_id = rp.permission_id
             WHERE rp.role_id = ?'
        );
        $stmt->execute([(int) $roleId]);
        $permissionCodes = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $exception) {
        // A failed lookup denies everything rather than granting access.
        error_log('HIMS permission lookup failed: ' . $exception->getMessage());
        $permissionCodes = [];
    }

    return $permissionCodes;
}

function auth_has_permission(string $permissionCode): bool
{
    return in_array($permissionCode, auth_current_permissions(), true);
}

function auth_has_any_permission(array $permissionCodes): bool
{
    foreach ($permissionCodes as $permissionCode) {
        if (auth_has_permission($permissionCode)) {
            return true;
        }
    }

    return false;
}

// Page guard: signed-in users without one of the allowed permissions go back
// to the dashboard with a short notice.
function auth_require_page(array|string $permissions): void
{
    auth_require_user();

    $codes = is_array($permissions) ? $permissions : [$permissions];
    if (!auth_has_any_permission($codes)) {
        // Never bounce a user into a dashboard they also cannot open.
        if (auth_has_permission('dashboard.view')) {
            auth_flash('no-access', 'You do not have access to that page.');
            header('Location: dashboard.php');
        } else {
            auth_logout_session();
            header('Location: ../account/login.php');
        }
        exit;
    }
}

function auth_json_require_role(array|string $allowedRoles): void
{
    auth_json_require_user();
    if (!auth_has_role($allowedRoles)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. You do not have permission to perform this action.']);
        exit;
    }
}

function auth_json_require_permission(array|string $permissions): void
{
    auth_json_require_user();
    $codes = is_array($permissions) ? $permissions : [$permissions];
    if (!auth_has_any_permission($codes)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. You do not have permission to perform this action.']);
        exit;
    }
}

function auth_require_csrf(): void
{
    if (!auth_valid_csrf()) {
        http_response_code(403);
        exit('Invalid request. Refresh the page and try again.');
    }
}

// Read-only JSON endpoints (for example notifications) accept any HTTP method
// but still require a valid signed-in account. No CSRF token is needed because
// nothing is written.
function auth_json_require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please sign in again.']);
        exit;
    }

    $user = auth_fetch_current_user();
    if (!$user) {
        auth_logout_session();
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please sign in again.']);
        exit;
    }

    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role_id'] = $user['role_id'] !== null ? (int) $user['role_id'] : null;
    $_SESSION['role'] = $user['role_name'];
}

function auth_json_require_user(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
        exit;
    }

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please sign in again.']);
        exit;
    }

    $user = auth_fetch_current_user();
    if (!$user) {
        auth_logout_session();
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please sign in again.']);
        exit;
    }

    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role_id'] = $user['role_id'] !== null ? (int) $user['role_id'] : null;
    $_SESSION['role'] = $user['role_name'];

    if (!auth_valid_csrf()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid request. Refresh the page and try again.']);
        exit;
    }
}
