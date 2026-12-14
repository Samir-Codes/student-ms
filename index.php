<?php
declare(strict_types=1);

/**
 * Application Entry Point
 *
 * Routes visitors cleanly:
 * - Signed-in Admin   -> /admin/index.php
 * - Signed-in Student -> /student/profile.php
 * - Visitor           -> /student/login.php
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (isAdminLoggedIn()) {
    redirect('/admin/index.php');
}
if (isStudentLoggedIn()) {
    redirect('/student/profile.php');
}

redirect('/student/login.php');
