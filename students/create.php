<?php
declare(strict_types=1);

/**
 * Add Student Page
 *
 * Handles both:
 * - GET request: shows the empty "Add Student" form
 * - POST request: validates input, inserts into MySQL safely via PDO, and redirects
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

// Load department options dynamically from the departments table.
$departments = getDepartmentNames($pdo);

// Default empty values so the form renders cleanly on first visit (GET request).
$values = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'gender' => '',
    'department' => '',
];
$errors = [];

// Only process form data when the browser submits the form via POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/students/create.php');
    $result = validateStudentInput($_POST, $departments);
    $values = $result['data'];
    $errors = $result['errors'];

    // Check duplicate phone number and (if provided) duplicate email.
    if (!isset($errors['phone']) && studentFieldValueExists($pdo, 'phone', $values['phone'])) {
        $errors['phone'] = 'A student with this phone number already exists.';
    }
    if (!isset($errors['email']) && $values['email'] !== '' && studentFieldValueExists($pdo, 'email', $values['email'])) {
        $errors['email'] = 'A student with this email address already exists.';
    }

    // Only insert into the database if there are zero validation errors.
    if ($errors === []) {
        $sql = 'INSERT INTO students (name, phone, email, gender, department)
                VALUES (:name, :phone, :email, :gender, :department)';

        // Prepared statement: SQL structure and user data are sent separately, preventing SQL injection.
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'name' => $values['name'],
            'phone' => $values['phone'],
            'email' => $values['email'] === '' ? null : $values['email'],
            'gender' => $values['gender'],
            'department' => $values['department'],
        ]);

        // Post/Redirect/Get (PRG): redirecting after POST prevents duplicate inserts on browser refresh.
        setFlash('success', 'Student "' . $values['name'] . '" was added successfully.');
        redirect('/admin/index.php');
    }
}

$pageTitle = 'Add Student - Student Management System';
$submitLabel = 'Save Student';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-sm border border-slate-200 p-6">
  <div class="flex items-center justify-between mb-6">
    <div>
      <h1 class="text-2xl font-bold text-slate-900">Add New Student</h1>
      <p class="text-sm text-slate-500 mt-1">Fill in the student's details below.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/admin/index.php" class="text-sm text-slate-600 hover:text-slate-900 underline inline-flex items-center gap-1.5">
      <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
      <span>Back to list</span>
    </a>
  </div>

  <?php require __DIR__ . '/../includes/student_form.php'; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
