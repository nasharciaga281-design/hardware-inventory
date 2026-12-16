<?php

// Local database settings. This file is git-ignored: copy local.example.php to
// local.php and fill in the real credentials. Environment variables
// (HIMS_DB_HOST, HIMS_DB_NAME, HIMS_DB_USER, HIMS_DB_PASSWORD) take precedence.

$himsLocalConfig = [];
$himsLocalPath = __DIR__ . '/local.php';
if (is_file($himsLocalPath)) {
    $himsLoaded = require $himsLocalPath;
    if (is_array($himsLoaded)) {
        $himsLocalConfig = $himsLoaded;
    }
}

$host = getenv('HIMS_DB_HOST') ?: ($himsLocalConfig['host'] ?? '127.0.0.1');
$dbname = getenv('HIMS_DB_NAME') ?: ($himsLocalConfig['name'] ?? 'hardware_inventory');
$username = getenv('HIMS_DB_USER') ?: ($himsLocalConfig['user'] ?? '');
$password = getenv('HIMS_DB_PASSWORD') ?: ($himsLocalConfig['password'] ?? '');

// The application runs on Asia/Manila (UTC+8, no daylight saving). Keep the
// MySQL session in the same zone so CURDATE()/NOW() agree with PHP dates
// (for example v_active_assignments.days_overdue). The offset form works even
// when the server has no time-zone name tables loaded.
$timezone = getenv('HIMS_DB_TIMEZONE') ?: ($himsLocalConfig['timezone'] ?? '+08:00');
if (!preg_match('/\A(?:[+-]\d{2}:\d{2}|[A-Za-z_]+(?:\/[A-Za-z_]+)*)\z/', $timezone)) {
    $timezone = '+08:00';
}

if ($username === '') {
    $message = 'Database credentials are not configured. Copy backend/config/local.example.php to backend/config/local.php and fill in the user and password.';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
    http_response_code(503);
    exit('The service is temporarily unavailable.');
}

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . $timezone . "'"
        ]
    );
} catch (PDOException $exception) {
    error_log('HIMS database connection failed: ' . $exception->getMessage());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'HIMS database connection failed.' . PHP_EOL);
        exit(1);
    }
    http_response_code(503);
    exit('The service is temporarily unavailable.');
}
