<?php
declare(strict_types=1);

/**
 * Student Profile Page
 *
 * Protected page displaying the signed-in student's details and profile photo,
 * with a button to edit their profile and manage their photo.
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/student/profile.php');
    processQuickPhotoUpload($pdo, $student, $_FILES['photo'] ?? [], '/student/profile.php');
}

$hasPhoto = !empty($student['profile_picture_type']);
$photoUrl = $hasPhoto ? studentImageUrl((int) $student['id']) : null;
$pageTitle = 'My Profile - Student Management System';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <div class="flex flex-col sm:flex-row sm:items-center gap-6 pb-6 border-b border-slate-200">
      <?php require __DIR__ . '/../includes/profile_photo_widget.php'; ?>

      <div class="flex-1 min-w-0">
        <h1 class="text-2xl font-bold text-slate-900"><?= e($student['name']) ?></h1>
        <?php if ($photoUrl === null): ?>
          <label
            for="quickPhotoInput"
            class="inline-block mt-1 text-sm font-bold text-sky-700 hover:text-sky-600 cursor-pointer"
          >
            Add Profile Picture
          </label>
        <?php endif; ?>
      </div>

      <a
        href="<?= e(BASE_URL) ?>/student/edit.php"
        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 transition self-start sm:self-center"
      >
        <i class="fa-solid fa-user-pen" aria-hidden="true"></i>
        <span>Edit Profile</span>
      </a>
    </div>

    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-6 text-sm">
      <div class="bg-slate-50 rounded-lg p-3.5 border border-slate-200">
        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
          <i class="fa-solid fa-phone text-sky-600" aria-hidden="true"></i>
          <span>Phone Number</span>
        </dt>
        <dd class="mt-1 font-medium text-slate-900"><?= e($student['phone']) ?></dd>
      </div>
      <div class="bg-slate-50 rounded-lg p-3.5 border border-slate-200">
        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
          <i class="fa-solid fa-envelope text-sky-600" aria-hidden="true"></i>
          <span>Email Address</span>
        </dt>
        <dd class="mt-1 font-medium text-slate-900">
          <?= (string) $student['email'] !== '' ? e($student['email']) : 'Not provided' ?>
        </dd>
      </div>
      <div class="bg-slate-50 rounded-lg p-3.5 border border-slate-200">
        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
          <i class="fa-solid fa-venus-mars text-sky-600" aria-hidden="true"></i>
          <span>Gender</span>
        </dt>
        <dd class="mt-1 font-medium text-slate-900"><?= e($student['gender']) ?></dd>
      </div>
      <div class="bg-slate-50 rounded-lg p-3.5 border border-slate-200">
        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
          <i class="fa-solid fa-building-columns text-sky-600" aria-hidden="true"></i>
          <span>Department</span>
        </dt>
        <dd class="mt-1 font-medium text-slate-900"><?= e($student['department']) ?></dd>
      </div>
    </dl>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
