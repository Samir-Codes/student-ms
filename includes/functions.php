<?php
declare(strict_types=1);

/**
 * Shared Helper Functions
 *
 * Keeps common tasks (XSS escaping, sessions/flash messages, and form validation)
 * in one place so every page behaves consistently without copy-pasting code.
 */

/**
 * Determines the app's base URL path automatically:
 * - Uses BASE_URL env var if set
 * - Returns '/student-ms' when running in XAMPP htdocs/student-ms
 * - Returns '' when served from a domain root (e.g. Wasmer Edge)
 */
function detectBaseUrl(): string
{
    $envBase = getenv('BASE_URL');
    if ($envBase !== false) {
        return rtrim($envBase, '/');
    }

    $appRoot = realpath(__DIR__ . '/..');
    $docRootRaw = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
    $docRoot = $docRootRaw !== '' ? realpath($docRootRaw) : false;

    if ($appRoot === false || $docRoot === false) {
        return '';
    }

    $appNorm = rtrim(str_replace('\\', '/', $appRoot), '/');
    $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');

    $matchesDocRoot = PHP_OS_FAMILY === 'Windows'
        ? stripos($appNorm, $docNorm) === 0
        : str_starts_with($appNorm, $docNorm);

    if (!$matchesDocRoot) {
        return '';
    }

    $relative = substr($appNorm, strlen($docNorm));
    return $relative === '' ? '' : '/' . ltrim($relative, '/');
}

define('BASE_URL', detectBaseUrl());

// Allowed gender options (matches the ENUM in schema.sql).
const ALLOWED_GENDERS = ['Male', 'Female', 'Other'];

// Allowed MIME types and max byte size (1 MB) for database-stored profile pictures.
const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_PROFILE_IMAGE_BYTES = 1048576;

/**
 * Starts the PHP session if it hasn't been started yet.
 * Must run before any HTML is sent to the browser.
 */
function ensureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// Start the session right away whenever functions.php is loaded at the top of a page.
ensureSession();

/**
 * Escapes output for safe HTML rendering to prevent XSS (Cross-Site Scripting).
 * Every user-supplied value printed in HTML should go through this function.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Stores a one-time notification message in the session (shown after a redirect).
 */
function setFlash(string $type, string $message): void
{
    ensureSession();
    $_SESSION['flash'] = [
        'type' => $type, // e.g. 'success' or 'error'
        'message' => $message,
    ];
}

/**
 * Reads and removes the one-time flash message so it only appears once.
 */
function getFlash(): ?array
{
    ensureSession();
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Redirects to a path inside the app and stops script execution immediately.
 */
function redirect(string $path): never
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

/**
 * Returns (and lazily creates) a random CSRF token tied to the current session.
 */
function csrfToken(): string
{
    ensureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

/**
 * Renders a hidden CSRF input field for POST forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Checks a submitted CSRF token against the session token using timing-safe comparison.
 */
function verifyCsrfToken(?string $submittedToken): bool
{
    ensureSession();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($sessionToken === '' || $submittedToken === null || $submittedToken === '') {
        return false;
    }

    return hash_equals((string) $sessionToken, $submittedToken);
}

/**
 * Rejects a POST request if its CSRF token is missing or invalid.
 */
function requireValidCsrf(string $redirectPath): void
{
    $submitted = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    if (!verifyCsrfToken($submitted)) {
        setFlash('error', 'Security check failed (invalid or expired form token). Please try again.');
        redirect($redirectPath);
    }
}

/**
 * Validates and cleans student form input on the server.
 * Never trust browser/HTML validation alone because users can bypass it.
 *
 * @param array<int, string> $allowedDepartments Valid department names loaded from the departments table.
 * @return array{data: array<string, string>, errors: array<string, string>}
 */
function validateStudentInput(array $input, array $allowedDepartments): array
{
    // Trim whitespace from all fields so accidental leading/trailing spaces don't get saved.
    $data = [
        'name' => trim((string) ($input['name'] ?? '')),
        'email' => trim((string) ($input['email'] ?? '')),
        'phone' => trim((string) ($input['phone'] ?? '')),
        'gender' => trim((string) ($input['gender'] ?? '')),
        'department' => trim((string) ($input['department'] ?? '')),
    ];

    $errors = [];

    if ($data['name'] === '') {
        $errors['name'] = 'Please enter the student\'s full name.';
    } elseif (mb_strlen($data['name']) > 100) {
        $errors['name'] = 'Name must be 100 characters or fewer.';
    }

    // Email is optional: only validate format and length when the user provides one.
    if ($data['email'] !== '') {
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address (e.g. name@example.com).';
        } elseif (mb_strlen($data['email']) > 150) {
            $errors['email'] = 'Email must be 150 characters or fewer.';
        }
    }

    if ($data['phone'] === '') {
        $errors['phone'] = 'Please enter a phone number.';
    } else {
        // Allow digits, spaces, or dashes when typing, then verify the total digit count is exactly 11.
        $digitsOnly = preg_replace('/\D/', '', $data['phone']);
        if (!preg_match('/^[0-9\s\-]+$/', $data['phone']) || strlen($digitsOnly) !== 11) {
            $errors['phone'] = 'Phone number must be exactly 11 digits (e.g. 01712345678).';
        }
    }

    if (!in_array($data['gender'], ALLOWED_GENDERS, true)) {
        $errors['gender'] = 'Please select a valid gender option.';
    }

    if (!in_array($data['department'], $allowedDepartments, true)) {
        $errors['department'] = 'Please select a valid department.';
    }

    return [
        'data' => $data,
        'errors' => $errors,
    ];
}

/**
 * Converts a raw ID from $_GET or $_POST into a positive integer, or null if invalid.
 * Prevents unexpected input like "?id=abc" or "?id=-5" from reaching SQL queries.
 */
function parsePositiveId(mixed $rawId): ?int
{
    $id = filter_var($rawId, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);

    return $id === false ? null : $id;
}

/**
 * Fetches a single student record by ID, or returns null if no match exists.
 */
function findStudentById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, name, email, phone, gender, department, profile_picture_type, created_at
         FROM students
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $student = $stmt->fetch();

    return $student === false ? null : $student;
}

/**
 * Checks whether a unique student column (phone or email) is already used by another student.
 * When editing, pass $excludeId so the student's own current value does not trigger a false error.
 */
function studentFieldValueExists(PDO $pdo, string $column, string $value, ?int $excludeId = null): bool
{
    if (!in_array($column, ['phone', 'email'], true)) {
        throw new InvalidArgumentException('Unsupported column check: ' . $column);
    }

    if ($excludeId === null) {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE {$column} = :value LIMIT 1");
        $stmt->execute(['value' => $value]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE {$column} = :value AND id != :id LIMIT 1");
        $stmt->execute(['value' => $value, 'id' => $excludeId]);
    }

    return $stmt->fetch() !== false;
}

/**
 * Escapes SQL LIKE wildcards (% and _) so user search text is matched literally.
 */
function escapeLike(string $term): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
}

/**
 * Builds an admin dashboard URL for a given page number while keeping search & department filters.
 */
function pageUrl(int $page, string $search = '', string $department = ''): string
{
    $params = ['page' => $page];
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($department !== '') {
        $params['department'] = $department;
    }

    return BASE_URL . '/admin/index.php?' . http_build_query($params);
}

/**
 * Highlights matching search text with <mark> while keeping XSS escaping 100% intact.
 */
function highlightMatch(?string $text, string $search): string
{
    $text = (string) $text;
    if ($search === '') {
        return e($text);
    }

    // Split case-insensitively on the raw text and keep matched parts at odd indexes.
    // Escaping each chunk with e() guarantees HTML tags in $text or $search can never execute.
    $pattern = '/(' . preg_quote($search, '/') . ')/iu';
    $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return e($text);
    }

    $output = '';
    foreach ($parts as $index => $part) {
        if ($part === '') {
            continue;
        }
        if ($index % 2 === 1) {
            $output .= '<mark class="bg-amber-200 text-slate-900 rounded px-0.5">' . e($part) . '</mark>';
        } else {
            $output .= e($part);
        }
    }

    return $output;
}

/**
 * Loads all department names alphabetically from the departments table for dropdowns and validation.
 *
 * @return array<int, string>
 */
function getDepartmentNames(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT name FROM departments ORDER BY name ASC');
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Fetches a single department row by ID, or returns null if not found.
 */
function findDepartmentById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, created_at FROM departments WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $department = $stmt->fetch();

    return $department === false ? null : $department;
}

/**
 * Checks whether a department name already exists (optionally excluding a department being edited).
 */
function departmentNameExists(PDO $pdo, string $name, ?int $excludeId = null): bool
{
    if ($excludeId === null) {
        $stmt = $pdo->prepare('SELECT id FROM departments WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $name]);
    } else {
        $stmt = $pdo->prepare('SELECT id FROM departments WHERE name = :name AND id != :id LIMIT 1');
        $stmt->execute(['name' => $name, 'id' => $excludeId]);
    }

    return $stmt->fetch() !== false;
}

/**
 * Builds the image.php URL for a student's profile picture (with cache-busting after updates).
 */
function studentImageUrl(int $studentId): string
{
    $url = BASE_URL . '/image.php?id=' . $studentId;
    if (isset($_SESSION['photo_v'][$studentId])) {
        $url .= '&v=' . (int) $_SESSION['photo_v'][$studentId];
    }

    return $url;
}

/**
 * Validates an uploaded image (JPEG, PNG, or WebP, max 1 MB) using real file bytes
 * via finfo and returns its binary contents + detected MIME type.
 *
 * @return array{data: ?string, type: ?string, error: ?string}
 */
function validateAndReadProfilePicture(array $file): array
{
    $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['data' => null, 'type' => null, 'error' => null];
    }

    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        return ['data' => null, 'type' => null, 'error' => 'Photo is too large. Maximum allowed size is 1 MB.'];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['data' => null, 'type' => null, 'error' => 'Upload failed. Please try again with an image up to 1 MB.'];
    }

    if (($file['size'] ?? 0) > MAX_PROFILE_IMAGE_BYTES) {
        return ['data' => null, 'type' => null, 'error' => 'Photo is too large. Maximum allowed size is 1 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['data' => null, 'type' => null, 'error' => 'Invalid uploaded file.'];
    }

    // Detect the real MIME type from file bytes instead of trusting $_FILES['type'] or filename extension.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($tmpPath);

    if (!is_string($mimeType) || !in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) {
        return ['data' => null, 'type' => null, 'error' => 'Invalid image type. Only JPEG, PNG, and WebP images are allowed.'];
    }

    $binaryData = file_get_contents($tmpPath);
    if ($binaryData === false || $binaryData === '') {
        return ['data' => null, 'type' => null, 'error' => 'Could not read the uploaded image.'];
    }

    $resized = resizeProfilePictureIfPossible($binaryData, $mimeType, $tmpPath);

    return ['data' => $resized['data'], 'type' => $resized['type'], 'error' => null];
}

/**
 * Resizes an uploaded image proportionally to fit within 400x400 when PHP's GD
 * extension is available, keeping aspect ratio, transparency, and EXIF rotation.
 * Falls back safely to the original bytes if GD is not enabled.
 *
 * @return array{data: string, type: string}
 */
function resizeProfilePictureIfPossible(string $binaryData, string $mimeType, string $tmpPath = '', int $maxDimension = 400): array
{
    if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
        return ['data' => $binaryData, 'type' => $mimeType];
    }

    $source = @imagecreatefromstring($binaryData);
    if ($source === false) {
        return ['data' => $binaryData, 'type' => $mimeType];
    }

    // Fix rotated phone camera JPEGs when EXIF extension is available.
    if ($mimeType === 'image/jpeg' && $tmpPath !== '' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmpPath);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($source, 180, 0),
            6 => imagerotate($source, -90, 0),
            8 => imagerotate($source, 90, 0),
            default => false,
        };
        if ($rotated !== false) {
            $source = $rotated;
        }
    }

    $origWidth = imagesx($source);
    $origHeight = imagesy($source);
    if ($origWidth <= 0 || $origHeight <= 0) {
        return ['data' => $binaryData, 'type' => $mimeType];
    }

    // Keep original dimensions if already <= 400x400, otherwise scale down proportionally.
    $scale = min(1.0, $maxDimension / max($origWidth, $origHeight));
    $targetWidth = max(1, (int) round($origWidth * $scale));
    $targetHeight = max(1, (int) round($origHeight * $scale));

    $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
    if ($canvas === false) {
        return ['data' => $binaryData, 'type' => $mimeType];
    }

    if ($mimeType === 'image/png' || $mimeType === 'image/webp') {
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
    }

    if (!imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $origWidth, $origHeight)) {
        return ['data' => $binaryData, 'type' => $mimeType];
    }

    // Capture the encoded image output into memory instead of writing temp files to disk.
    ob_start();
    $encodedType = $mimeType;
    $ok = false;

    if ($mimeType === 'image/webp' && function_exists('imagewebp')) {
        $ok = imagewebp($canvas, null, 85);
    } elseif ($mimeType === 'image/png' && function_exists('imagepng')) {
        $ok = imagepng($canvas, null, 6);
    } elseif (function_exists('imagejpeg')) {
        $encodedType = 'image/jpeg';
        $ok = imagejpeg($canvas, null, 85);
    }

    $output = ob_get_clean();
    if (!$ok || !is_string($output) || $output === '') {
        return ['data' => $binaryData, 'type' => $mimeType];
    }

    // Keep the smaller version if the original was already <= 400x400 and smaller on disk.
    if ($scale === 1.0 && strlen($binaryData) <= strlen($output)) {
        return ['data' => $binaryData, 'type' => $mimeType];
    }

    return ['data' => $output, 'type' => $encodedType];
}

/**
 * Saves an uploaded profile picture into MySQL using PDO::PARAM_LOB and redirects with feedback.
 */
function processQuickPhotoUpload(PDO $pdo, array $student, array $file, string $redirectPath): never
{
    $uploadResult = validateAndReadProfilePicture($file);
    if ($uploadResult['error'] !== null) {
        setFlash('error', $uploadResult['error']);
        redirect($redirectPath);
    }

    if ($uploadResult['data'] !== null && $uploadResult['type'] !== null) {
        $studentId = (int) $student['id'];
        $stmt = $pdo->prepare(
            'UPDATE students
             SET profile_picture = :picture,
                 profile_picture_type = :mime_type
             WHERE id = :id'
        );
        $stmt->bindValue(':picture', $uploadResult['data'], PDO::PARAM_LOB);
        $stmt->bindValue(':mime_type', $uploadResult['type'], PDO::PARAM_STR);
        $stmt->bindValue(':id', $studentId, PDO::PARAM_INT);
        $stmt->execute();

        $_SESSION['photo_v'][$studentId] = time();
        setFlash('success', 'Profile picture updated!');
    }

    redirect($redirectPath);
}

/**
 * Clears a student's stored profile picture from MySQL.
 */
function clearStudentProfilePicture(PDO $pdo, int $studentId): void
{
    $stmt = $pdo->prepare(
        'UPDATE students
         SET profile_picture = NULL,
             profile_picture_type = NULL
         WHERE id = :id'
    );
    $stmt->execute(['id' => $studentId]);
    $_SESSION['photo_v'][$studentId] = time();
}

/**
 * Validates optional password reset/change fields shared by student and admin edit pages.
 * Returns null password when both fields are left blank (meaning keep the current password).
 *
 * @return array{password: ?string, errors: array<string, string>}
 */
function validateOptionalPasswordUpdate(array $input): array
{
    $newPassword = (string) ($input['new_password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');
    $errors = [];

    if ($newPassword === '' && $confirmPassword === '') {
        return ['password' => null, 'errors' => []];
    }

    if (strlen($newPassword) < 6) {
        $errors['new_password'] = 'Password must be at least 6 characters long.';
    }
    if ($confirmPassword !== $newPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    return [
        'password' => $errors === [] ? $newPassword : null,
        'errors' => $errors,
    ];
}
