<?php
declare(strict_types=1);

/**
 * Student Profile Picture Endpoint (image.php?id=<student_id>)
 *
 * Reads only the requested student's profile picture from MySQL via PDO
 * and streams it with the proper Content-Type and private cache headers.
 * - Logged-in students can view only their own picture.
 * - Logged-in admins can view any student's picture.
 * - If no picture is stored, outputs a clean default SVG avatar.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$isAdmin = isAdminLoggedIn();
$isStudent = isStudentLoggedIn();

if (!$isAdmin && !$isStudent) {
    http_response_code(403);
    exit('Access denied.');
}

$id = parsePositiveId($_GET['id'] ?? null);
if ($id === null) {
    http_response_code(400);
    exit('Invalid student ID.');
}

// A logged-in student may only view their own profile picture.
if (!$isAdmin && $id !== currentStudentId()) {
    http_response_code(403);
    exit('Access denied.');
}

$stmt = $pdo->prepare(
    'SELECT name, profile_picture, profile_picture_type
     FROM students
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute(['id' => $id]);
$student = $stmt->fetch();

if ($student === false) {
    http_response_code(404);
    exit('Student not found.');
}

header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');

$picture = $student['profile_picture'];
if (is_resource($picture)) {
    $picture = stream_get_contents($picture);
}
$mimeType = (string) ($student['profile_picture_type'] ?? '');

if (is_string($picture) && $picture !== '' && in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) {
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . strlen($picture));
    echo $picture;
    exit;
}

// Default SVG avatar placeholder when the student has not uploaded a picture yet.
$initial = mb_strtoupper(mb_substr(trim((string) $student['name']), 0, 1));
if ($initial === '') {
    $initial = '?';
}
$safeInitial = htmlspecialchars($initial, ENT_QUOTES | ENT_XML1, 'UTF-8');

$svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="128" height="128">
  <rect width="128" height="128" rx="64" fill="#e0f2fe"/>
  <text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#0369a1" font-family="system-ui, -apple-system, sans-serif" font-size="52" font-weight="700">{$safeInitial}</text>
</svg>
SVG;

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Content-Length: ' . strlen($svg));
echo $svg;
