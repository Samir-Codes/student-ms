<?php
declare(strict_types=1);

/**
 * Database Connection File (PDO)
 *
 * Centralizes the MySQL connection so every page can reuse the same $pdo object.
 * Default XAMPP MySQL credentials: user = "root", password = "" (empty).
 */

$host = '127.0.0.1';
$dbName = 'student_ms';
$username = 'root';
$password = '';
$charset = 'utf8mb4';

// DSN (Data Source Name) tells PDO which database driver, host, DB, and charset to use.
$dsn = "mysql:host={$host};dbname={$dbName};charset={$charset}";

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
    exit('Database connection failed. Make sure MySQL is running in XAMPP and that you imported database.sql.');
}
