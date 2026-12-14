<?php
declare(strict_types=1);

/**
 * Student Registration Page
 *
 * Allows a new student to register with their name, phone, password,
 * optional email, gender, and department, then redirects to Student Login.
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

$departments = getDepartmentNames($pdo);

$values = [
    'name' => '',
    'phone' => '',
    'email' => '',
    'gender' => '',
    'department' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/student/register.php');
    // Reuse the shared student validation rules (name, 11-digit phone, optional email, gender, department).
    $result = validateStudentInput($_POST, $departments);
    $values = $result['data'];
    $errors = $result['errors'];

    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters long.';
    }
    if ($confirmPassword !== $password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!isset($errors['phone']) && studentFieldValueExists($pdo, 'phone', $values['phone'])) {
        $errors['phone'] = 'This phone number is already registered.';
    }
    if (!isset($errors['email']) && $values['email'] !== '' && studentFieldValueExists($pdo, 'email', $values['email'])) {
        $errors['email'] = 'This email address is already registered.';
    }

    if ($errors === []) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = 'INSERT INTO students (name, phone, email, gender, department, password_hash)
                VALUES (:name, :phone, :email, :gender, :department, :password_hash)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'name' => $values['name'],
            'phone' => $values['phone'],
            'email' => $values['email'] === '' ? null : $values['email'],
            'gender' => $values['gender'],
            'department' => $values['department'],
            'password_hash' => $passwordHash,
        ]);

        setFlash('success', 'Registration successful! You can now sign in with your phone number and password.');
        redirect('/student/login.php');
    }
}

$pageTitle = 'Student Registration - Student Management System';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-xl mx-auto bg-white rounded-xl shadow-sm border border-slate-200 p-6">
  <div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
      <i class="fa-solid fa-user-plus text-sky-600" aria-hidden="true"></i>
      <span>Student Registration</span>
    </h1>
    <p class="text-sm text-slate-500 mt-1">Create your student account below.</p>
  </div>

  <?php if ($errors !== []): ?>
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 flex items-center gap-2">
      <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
      <span>Please fix the highlighted errors below and try again.</span>
    </div>
  <?php endif; ?>

  <form method="POST" action="" novalidate class="space-y-4">
    <?= csrfField() ?>
    <div>
      <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
        <i class="fa-solid fa-user text-slate-400 mr-1" aria-hidden="true"></i>Full Name *
      </label>
      <input
        type="text"
        id="name"
        name="name"
        value="<?= e($values['name']) ?>"
        placeholder="e.g. Ayesha Rahman"
        class="w-full rounded-lg border <?= isset($errors['name']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
      >
      <?php if (isset($errors['name'])): ?>
        <p class="mt-1 text-xs text-red-600"><?= e($errors['name']) ?></p>
      <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">
          <i class="fa-solid fa-phone text-slate-400 mr-1" aria-hidden="true"></i>Phone Number *
        </label>
        <input
          type="text"
          id="phone"
          name="phone"
          value="<?= e($values['phone']) ?>"
          placeholder="e.g. 01712345678"
          class="w-full rounded-lg border <?= isset($errors['phone']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
        >
        <?php if (isset($errors['phone'])): ?>
          <p class="mt-1 text-xs text-red-600"><?= e($errors['phone']) ?></p>
        <?php endif; ?>
      </div>

      <div>
        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
          <i class="fa-solid fa-envelope text-slate-400 mr-1" aria-hidden="true"></i>Email Address <span class="text-slate-400 font-normal">(optional)</span>
        </label>
        <input
          type="email"
          id="email"
          name="email"
          value="<?= e($values['email']) ?>"
          placeholder="e.g. ayesha@example.com"
          class="w-full rounded-lg border <?= isset($errors['email']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
        >
        <?php if (isset($errors['email'])): ?>
          <p class="mt-1 text-xs text-red-600"><?= e($errors['email']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label for="gender" class="block text-sm font-medium text-slate-700 mb-1">
          <i class="fa-solid fa-venus-mars text-slate-400 mr-1" aria-hidden="true"></i>Gender *
        </label>
        <select
          id="gender"
          name="gender"
          class="w-full rounded-lg border <?= isset($errors['gender']) ? 'border-red-400' : 'border-slate-300' ?> bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
        >
          <option value="">-- Select gender --</option>
          <?php foreach (ALLOWED_GENDERS as $option): ?>
            <option value="<?= e($option) ?>" <?= $values['gender'] === $option ? 'selected' : '' ?>>
              <?= e($option) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['gender'])): ?>
          <p class="mt-1 text-xs text-red-600"><?= e($errors['gender']) ?></p>
        <?php endif; ?>
      </div>

      <div>
        <label for="department" class="block text-sm font-medium text-slate-700 mb-1">
          <i class="fa-solid fa-building-columns text-slate-400 mr-1" aria-hidden="true"></i>Department *
        </label>
        <select
          id="department"
          name="department"
          class="w-full rounded-lg border <?= isset($errors['department']) ? 'border-red-400' : 'border-slate-300' ?> bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
        >
          <option value="">-- Select department --</option>
          <?php foreach ($departments as $option): ?>
            <option value="<?= e($option) ?>" <?= $values['department'] === $option ? 'selected' : '' ?>>
              <?= e($option) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['department'])): ?>
          <p class="mt-1 text-xs text-red-600"><?= e($errors['department']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
          <i class="fa-solid fa-lock text-slate-400 mr-1" aria-hidden="true"></i>Password *
        </label>
        <input
          type="password"
          id="password"
          name="password"
          autocomplete="new-password"
          class="w-full rounded-lg border <?= isset($errors['password']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
        >
        <?php if (isset($errors['password'])): ?>
          <p class="mt-1 text-xs text-red-600"><?= e($errors['password']) ?></p>
        <?php endif; ?>
      </div>

      <div>
        <label for="confirm_password" class="block text-sm font-medium text-slate-700 mb-1">Confirm Password *</label>
        <input
          type="password"
          id="confirm_password"
          name="confirm_password"
          autocomplete="new-password"
          class="w-full rounded-lg border <?= isset($errors['confirm_password']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
        >
        <?php if (isset($errors['confirm_password'])): ?>
          <p class="mt-1 text-xs text-red-600"><?= e($errors['confirm_password']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <button
      type="submit"
      class="w-full px-5 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-medium transition inline-flex items-center justify-center gap-2"
    >
      <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
      <span>Register</span>
    </button>
  </form>

  <p class="mt-5 text-center text-sm text-slate-600">
    Already registered?
    <a href="<?= e(BASE_URL) ?>/student/login.php" class="text-sky-600 hover:text-sky-500 font-medium underline inline-flex items-center gap-1">
      <i class="fa-solid fa-right-to-bracket text-xs" aria-hidden="true"></i>
      <span>Sign in here</span>
    </a>
  </p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
