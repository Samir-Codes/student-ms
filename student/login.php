<?php
declare(strict_types=1);

/**
 * Student Login Page
 *
 * Default entry screen for visitors: students sign in using their
 * registered phone number and password (verified with password_verify()).
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isStudentLoggedIn()) {
    redirect('/student/profile.php');
}
if (isAdminLoggedIn()) {
    redirect('/admin/index.php');
}

$phone = '';
$errors = [];
$authError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/student/login.php');
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($phone === '') {
        $errors['phone'] = 'Please enter your phone number.';
    }
    if ($password === '') {
        $errors['password'] = 'Please enter your password.';
    }

    if ($errors === []) {
        $stmt = $pdo->prepare(
            'SELECT id, name, phone, password_hash FROM students WHERE phone = :phone LIMIT 1'
        );
        $stmt->execute(['phone' => $phone]);
        $student = $stmt->fetch();

        // Check that the student exists, has a password set, and matches password_verify().
        if (
            $student === false
            || $student['password_hash'] === null
            || !password_verify($password, (string) $student['password_hash'])
        ) {
            $authError = 'Invalid phone number or password.';
        } else {
            loginStudent($student);
            setFlash('success', 'Welcome, ' . $student['name'] . '!');
            redirect('/student/profile.php');
        }
    }
}

$pageTitle = 'Student Login - Student Management System';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-md mx-auto bg-white rounded-xl shadow-sm border border-slate-200 p-6 mt-4">
  <?php if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1'): ?>
    <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
      <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
      <span>You have been logged out.</span>
    </div>
  <?php endif; ?>

  <?php if ($authError !== ''): ?>
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 flex items-center gap-2">
      <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
      <span><?= e($authError) ?></span>
    </div>
  <?php endif; ?>

  <div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
      <i class="fa-solid fa-user-graduate text-sky-600" aria-hidden="true"></i>
      <span>Student Login</span>
    </h1>
    <p class="text-sm text-slate-500 mt-1">Sign in with your registered phone number and password.</p>
  </div>

  <form method="POST" action="" novalidate class="space-y-4">
    <?= csrfField() ?>
    <div>
      <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">
        <i class="fa-solid fa-phone text-slate-400 mr-1" aria-hidden="true"></i>Phone Number *
      </label>
      <input
        type="text"
        id="phone"
        name="phone"
        value="<?= e($phone) ?>"
        placeholder="e.g. 01712345678"
        autocomplete="tel"
        class="w-full rounded-lg border <?= isset($errors['phone']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
      >
      <?php if (isset($errors['phone'])): ?>
        <p class="mt-1 text-xs text-red-600"><?= e($errors['phone']) ?></p>
      <?php endif; ?>
    </div>

    <div>
      <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
        <i class="fa-solid fa-lock text-slate-400 mr-1" aria-hidden="true"></i>Password *
      </label>
      <input
        type="password"
        id="password"
        name="password"
        autocomplete="current-password"
        class="w-full rounded-lg border <?= isset($errors['password']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
      >
      <?php if (isset($errors['password'])): ?>
        <p class="mt-1 text-xs text-red-600"><?= e($errors['password']) ?></p>
      <?php endif; ?>
    </div>

    <button
      type="submit"
      class="w-full px-5 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-medium transition inline-flex items-center justify-center gap-2"
    >
      <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
      <span>Sign In</span>
    </button>
  </form>

  <p class="mt-5 text-center text-sm text-slate-600">
    Don't have an account?
    <a href="<?= e(BASE_URL) ?>/student/register.php" class="text-sky-600 hover:text-sky-500 font-medium underline inline-flex items-center gap-1">
      <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
      <span>Register here</span>
    </a>
  </p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
