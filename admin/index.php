<?php
declare(strict_types=1);

/**
 * Admin Entry Point (/admin/)
 *
 * Accessible manually at /admin (e.g. http://localhost/student-ms/admin locally or https://your-domain/admin)
 * - When not signed in as admin: shows Admin Login (or First-Time Admin Setup)
 * - When signed in as admin: shows the Admin Students Dashboard
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isAdminLoggedIn()) {
    require __DIR__ . '/../includes/admin_login.php';
    exit;
}

require __DIR__ . '/../includes/admin_dashboard.php';
