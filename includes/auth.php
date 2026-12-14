<?php
declare(strict_types=1);

/**
 * Authentication Helpers
 *
 * Manages separate PHP session states for Admins and Students,
 * and protects private pages from unauthorized access.
 */

require_once __DIR__ . '/functions.php';

/**
 * Returns true if an admin is currently signed in.
 */
function isAdminLoggedIn(): bool
{
    ensureSession();
    return isset($_SESSION['admin_id'], $_SESSION['admin_username']);
}

/**
 * Backwards-compatible alias for isAdminLoggedIn().
 */
function isLoggedIn(): bool
{
    return isAdminLoggedIn();
}

/**
 * Returns the signed-in admin's username, or null when logged out.
 */
function currentAdminUsername(): ?string
{
    ensureSession();
    return isAdminLoggedIn() ? (string) $_SESSION['admin_username'] : null;
}

/**
 * Returns true if a student is currently signed in.
 */
function isStudentLoggedIn(): bool
{
    ensureSession();
    return isset($_SESSION['student_id'], $_SESSION['student_name']);
}

/**
 * Returns the signed-in student's ID, or null when logged out.
 */
function currentStudentId(): ?int
{
    ensureSession();
    return isStudentLoggedIn() ? (int) $_SESSION['student_id'] : null;
}

/**
 * Returns the signed-in student's name, or null when logged out.
 */
function currentStudentName(): ?string
{
    ensureSession();
    return isStudentLoggedIn() ? (string) $_SESSION['student_name'] : null;
}

/**
 * Protects an admin-only page: redirects non-admins to the manual admin login page.
 */
function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        setFlash('error', 'Please log in as admin to access that page.');
        redirect('/admin/index.php');
    }
}

/**
 * Protects a student-only page: redirects non-students to the student login page.
 */
function requireStudent(): void
{
    if (!isStudentLoggedIn()) {
        setFlash('error', 'Please log in to view your student profile.');
        redirect('/student/login.php');
    }
}

/**
 * Saves the admin in the session, clears any student session, and regenerates the session ID.
 */
function loginAdmin(array $admin): void
{
    ensureSession();
    session_regenerate_id(true);
    unset($_SESSION['student_id'], $_SESSION['student_name']);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = (string) $admin['username'];
    // Rotate CSRF token on privilege change so pre-login tokens cannot be reused.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Saves the student in the session, clears any admin session, and regenerates the session ID.
 */
function loginStudent(array $student): void
{
    ensureSession();
    session_regenerate_id(true);
    unset($_SESSION['admin_id'], $_SESSION['admin_username']);
    $_SESSION['student_id'] = (int) $student['id'];
    $_SESSION['student_name'] = (string) $student['name'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Completely ends the current session (for either admin or student) and expires its cookie.
 */
function logoutSession(): void
{
    ensureSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Alias kept for readability.
 */
function logoutAdmin(): void
{
    logoutSession();
}
