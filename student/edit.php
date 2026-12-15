<?php
declare(strict_types=1);

/**
 * Edit Student Profile Page
 *
 * Uses the same circle + "+" profile photo upload system as My Profile,
 * plus Remove Profile Picture and form fields for updating student details.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$studentId = currentStudentId();
$student = $studentId !== null ? findStudentById($pdo, $studentId) : null;

if ($student === null) {
    logoutSession();
    redirect('/student/login.php');
}

$departments = getDepartmentNames($pdo);
$values = $student;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/student/edit.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload_photo') {
        processQuickPhotoUpload($pdo, $student, $_FILES['photo'] ?? [], '/student/edit.php');
    }

    if ($action === 'remove_photo') {
        deleteProfilePhotoFile($student['profile_photo']);
        $photoStmt = $pdo->prepare('UPDATE students SET profile_photo = NULL WHERE id = :id');
        $photoStmt->execute(['id' => $student['id']]);

        setFlash('success', 'Profile picture removed.');
        redirect('/student/edit.php');
    }

    $result = validateStudentInput($_POST, $departments);
    $values = $result['data'];
    $errors = $result['errors'];

    // Check uniqueness while ignoring the student's own current record ID.
    if (!isset($errors['phone']) && studentFieldValueExists($pdo, 'phone', $values['phone'], $student['id'])) {
        $errors['phone'] = 'Another student is already using this phone number.';
    }
    if (!isset($errors['email']) && $values['email'] !== '' && studentFieldValueExists($pdo, 'email', $values['email'], $student['id'])) {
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
            'id' => $student['id'],
        ];

        if ($newPassword !== null) {
            $setClauses[] = 'password_hash = :password_hash';
            $params['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $sql = 'UPDATE students SET ' . implode(', ', $setClauses) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // Keep the session display name in sync with the updated name.
        $_SESSION['student_name'] = $values['name'];

        setFlash('success', 'Your profile details were updated.');
        redirect('/student/profile.php');
    }
}

$photoUrl = profilePhotoUrl($student['profile_photo']);
$pageTitle = 'Edit My Profile - Student Management System';
$submitLabel = 'Save Changes';
$cancelUrl = BASE_URL . '/student/profile.php';
$showPasswordFields = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-sm border border-slate-200 p-6">
  <div class="flex items-center justify-between mb-6">
    <div>
      <h1 class="text-2xl font-bold text-slate-900">Edit My Profile</h1>
      <p class="text-sm text-slate-500 mt-1">Update your details and profile photo below.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/student/profile.php" class="text-sm text-slate-600 hover:text-slate-900 underline inline-flex items-center gap-1.5">
      <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
      <span>Back to profile</span>
    </a>
  </div>

  <!-- Same circle + "+" photo upload widget as My Profile -->
  <div class="mb-6 flex flex-wrap items-center gap-5 pb-6 border-b border-slate-200">
    <?php require __DIR__ . '/../includes/profile_photo_widget.php'; ?>

    <div class="flex-1 min-w-0">
      <?php if ($photoUrl === null): ?>
        <label
          for="quickPhotoInput"
          class="inline-block text-sm font-bold text-sky-700 hover:text-sky-600 cursor-pointer"
        >
          Add Profile Picture
        </label>
        <p class="text-xs text-slate-500 mt-1">Click the + icon to choose a JPG, PNG, or WebP image (max 2 MB).</p>
      <?php else: ?>
        <p class="text-sm font-bold text-slate-900 mb-2">Profile Picture</p>
        <form
          method="POST"
          action=""
          data-confirm="Remove your current profile picture?"
        >
          <input type="hidden" name="action" value="remove_photo">
          <?= csrfField() ?>
          <button
            type="submit"
            class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 transition inline-flex items-center gap-1.5"
          >
            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            <span>Remove Profile Picture</span>
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php require __DIR__ . '/../includes/student_form.php'; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
