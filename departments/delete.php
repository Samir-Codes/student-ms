<?php
declare(strict_types=1);

/**
 * Delete Department Endpoint
 *
 * Accepts POST only and blocks deleting a department if any students are still enrolled in it.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid request method for deleting a department.');
    redirect('/departments/index.php');
}

requireValidCsrf('/departments/index.php');

$id = parsePositiveId($_POST['id'] ?? null);
if ($id === null) {
    setFlash('error', 'Invalid department ID.');
    redirect('/departments/index.php');
}

$department = findDepartmentById($pdo, $id);
if ($department === null) {
    setFlash('error', 'Department not found.');
    redirect('/departments/index.php');
}

// Prevent deleting a department while students are still assigned to it.
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM students WHERE department = :department');
$countStmt->execute(['department' => $department['name']]);
$enrolledCount = (int) $countStmt->fetchColumn();

if ($enrolledCount > 0) {
    setFlash(
        'error',
        'Cannot delete "' . $department['name'] . '" because ' . $enrolledCount . ' student(s) are enrolled in it.'
    );
    redirect('/departments/index.php');
}

$stmt = $pdo->prepare('DELETE FROM departments WHERE id = :id');
$stmt->execute(['id' => $id]);

setFlash('success', 'Department "' . $department['name'] . '" was deleted.');
redirect('/departments/index.php');
