<?php
declare(strict_types=1);

/**
 * Edit Student Page
 *
 * Loads an existing student by ?id=, pre-fills the form on GET,
 * and validates + saves updates via a prepared UPDATE statement on POST.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$id = parsePositiveId($_GET['id'] ?? null);
if ($id === null) {
    setFlash('error', 'Invalid student ID.');
    redirect('/admin/index.php');
}

$student = findStudentById($pdo, $id);
if ($student === null) {
    setFlash('error', 'Student not found.');
    redirect('/admin/index.php');
}

// Load department options dynamically from the departments table.
$departments = getDepartmentNames($pdo);

// Start with the existing student values from the database.
$values = $student;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/students/edit.php?id=' . $id);
    if (($_POST['action'] ?? '') === 'remove_photo') {
        deleteProfilePhotoFile($student['profile_photo']);
        $photoStmt = $pdo->prepare('UPDATE students SET profile_photo = NULL WHERE id = :id');
        $photoStmt->execute(['id' => $id]);

        setFlash('success', 'Profile photo removed for "' . $student['name'] . '".');
        redirect('/students/edit.php?id=' . $id);
    }

    $result = validateStudentInput($_POST, $departments);
    $values = $result['data'];
    $errors = $result['errors'];

    // Allow keeping the student's own phone/email, while blocking duplicates from other students.
    if (!isset($errors['phone']) && studentFieldValueExists($pdo, 'phone', $values['phone'], $id)) {
        $errors['phone'] = 'Another student is already using this phone number.';
    }
    if (!isset($errors['email']) && $values['email'] !== '' && studentFieldValueExists($pdo, 'email', $values['email'], $id)) {
        $errors['email'] = 'Another student is already using this email address.';
    }

    $passwordResult = validateOptionalPasswordUpdate($_POST);
    $newPassword = $passwordResult['password'];
    $errors = array_merge($errors, $passwordResult['errors']);

    if ($errors === []) {
        $setClauses = [
            'name = :name',
            'phone = :phone',
            'email = :email',
            'gender = :gender',
            'department = :department',
        ];
        $params = [
            'name' => $values['name'],
            'phone' => $values['phone'],
            'email' => $values['email'] === '' ? null : $values['email'],
            'gender' => $values['gender'],
            'department' => $values['department'],
            'id' => $id,
        ];

        if ($newPassword !== null) {
            $setClauses[] = 'password_hash = :password_hash';
            $params['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $sql = 'UPDATE students SET ' . implode(', ', $setClauses) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        setFlash('success', 'Student "' . $values['name'] . '" was updated successfully.');
        redirect('/admin/index.php');
    }
}

$pageTitle = 'Edit Student - Student Management System';
$submitLabel = 'Update Student';
$showPasswordFields = true;
$passwordLabel = 'Set / Reset Password';
$photoUrl = profilePhotoUrl($student['profile_photo']);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-sm border border-slate-200 p-6">
  <div class="flex items-center justify-between mb-6">
    <div>
      <h1 class="text-2xl font-bold text-slate-900">Edit Student</h1>
      <p class="text-sm text-slate-500 mt-1">Updating record #<?= e((string) $id) ?>.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/admin/index.php" class="text-sm text-slate-600 hover:text-slate-900 underline inline-flex items-center gap-1.5">
      <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
      <span>Back to list</span>
    </a>
  </div>

  <?php if ($photoUrl !== null): ?>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
      <div class="flex items-center gap-3">
        <button
          type="button"
          data-photo-src="<?= e($photoUrl) ?>"
          data-photo-name="<?= e($student['name']) ?>"
          title="Click to view full photo"
          class="shrink-0 rounded-full focus:outline-none hover:ring-2 hover:ring-sky-500 transition"
        >
          <img
            src="<?= e($photoUrl) ?>"
            alt="<?= e($student['name']) ?>"
            class="h-14 w-14 rounded-full object-cover border border-slate-300"
          >
        </button>
        <div>
          <p class="text-sm font-medium text-slate-900">Profile Photo</p>
          <p class="text-xs text-slate-500">Click the photo to view full size.</p>
        </div>
      </div>
      <form
        method="POST"
        action=""
        data-confirm="Remove <?= e($student['name']) ?>'s profile photo?"
      >
        <input type="hidden" name="action" value="remove_photo">
        <?= csrfField() ?>
        <button
          type="submit"
          class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 transition inline-flex items-center gap-1.5"
        >
          <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
          <span>Remove Photo</span>
        </button>
      </form>
    </div>
  <?php endif; ?>

  <?php require __DIR__ . '/../includes/student_form.php'; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
