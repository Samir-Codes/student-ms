<?php
declare(strict_types=1);

/**
 * Delete Student Endpoint
 *
 * Accepts ONLY POST requests so a student cannot be deleted accidentally
 * by visiting a URL or clicking a prefetched link.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid request method for deleting a student.');
    redirect('/admin/index.php');
}

requireValidCsrf('/admin/index.php');

$id = parsePositiveId($_POST['id'] ?? null);
if ($id === null) {
    setFlash('error', 'Invalid student ID.');
    redirect('/admin/index.php');
}

$student = findStudentById($pdo, $id);
if ($student === null) {
    setFlash('error', 'Student not found (it may have already been deleted).');
    redirect('/admin/index.php');
}

$stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
$stmt->execute(['id' => $id]);

// Clean up the student's uploaded photo file if they had one.
deleteProfilePhotoFile($student['profile_photo']);

setFlash('success', 'Student "' . $student['name'] . '" was deleted.');
redirect('/admin/index.php');
