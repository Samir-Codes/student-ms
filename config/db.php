<?php
declare(strict_types=1);

/**
 * Database Connection File (PDO)
 *
 * Reads MySQL credentials from environment variables (for Wasmer Edge / production)
 * and falls back to default XAMPP local settings when env vars are not set.
 */

$env = static function (string $key, string $default): string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

$host = $env('DB_HOST', 'localhost');
$port = $env('DB_PORT', '3306');
$dbName = $env('DB_NAME', 'student_ms');
$username = $env('DB_USERNAME', 'root');

$rawPassword = getenv('DB_PASSWORD');
$password = $rawPassword === false ? '' : $rawPassword;

$charset = 'utf8mb4';

// DSN (Data Source Name) tells PDO which database driver, host, port, DB, and charset to use.
$dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";

$options = [
    // Throw an exception when a database error occurs so bugs are never hidden silently.
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

    // Return query results as associative arrays (e.g. $student['name']) instead of duplicated numeric + string keys.
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    // Use real MySQL prepared statements instead of PHP-emulated ones for stronger SQL injection safety.
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Log the technical error to PHP's error log instead of exposing sensitive details in the browser.
    error_log('Database connection error: ' . $e->getMessage());

    http_response_code(500);
    exit('Database connection failed. Please check your database configuration.');
}
