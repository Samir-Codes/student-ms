<?php
declare(strict_types=1);

/**
 * Edit Student Profile Page
 *
 * Allows a logged-in student to update their name, phone, email,
 * gender, department, optional new password, and profile photo.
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
    if (($_POST['action'] ?? '') === 'remove_photo') {
        deleteProfilePhotoFile($student['profile_photo']);
        $photoStmt = $pdo->prepare('UPDATE students SET profile_photo = NULL WHERE id = :id');
        $photoStmt->execute(['id' => $student['id']]);

        setFlash('success', 'Profile photo removed.');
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

    // Only attempt saving an uploaded photo if all other form fields passed validation.
    $uploadedPhotoFilename = null;
    if ($errors === [] && isset($_FILES['photo']) && $student['profile_photo'] === null) {
        $uploadResult = handleProfilePhotoUpload($_FILES['photo'], (int) $student['id'], $student['profile_photo']);
        if ($uploadResult['error'] !== null) {
            $errors['photo'] = $uploadResult['error'];
        } else {
            $uploadedPhotoFilename = $uploadResult['filename'];
        }
    }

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

        if ($uploadedPhotoFilename !== null) {
            $setClauses[] = 'profile_photo = :profile_photo';
            $params['profile_photo'] = $uploadedPhotoFilename;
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
$showPhotoUpload = ($photoUrl === null);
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

  <?php if ($photoUrl !== null): ?>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
      <div class="flex items-center gap-3">
        <img
          src="<?= e($photoUrl) ?>"
          alt="<?= e($student['name']) ?>"
          class="h-14 w-14 rounded-full object-cover border border-slate-300"
        >
        <div>
          <p class="text-sm font-medium text-slate-900">Profile Photo</p>
          <p class="text-xs text-slate-500">Remove it if you want to upload a different photo.</p>
        </div>
      </div>
      <form
        method="POST"
        action=""
        data-confirm="Remove your current profile photo?"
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
