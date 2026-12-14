<?php
declare(strict_types=1);

/**
 * Logout Endpoint
 *
 * Accepts POST requests so clicking Logout ends the current session safely
 * and sends admins back to /admin/ or students back to /student/login.php.
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$wasAdmin = isAdminLoggedIn();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($wasAdmin ? '/admin/index.php' : '/student/login.php');
}

requireValidCsrf($wasAdmin ? '/admin/index.php' : '/student/profile.php');

logoutSession();
redirect($wasAdmin ? '/admin/index.php?logged_out=1' : '/student/login.php?logged_out=1');
