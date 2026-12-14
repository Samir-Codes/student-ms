<?php
declare(strict_types=1);

/**
 * Admin Login View & Handler (loaded by /admin/index.php)
 *
 * - If no admin exists in the admins table yet, shows a one-time setup form
 *   that hashes the chosen password with password_hash().
 * - Once at least one admin exists, shows the normal login form and checks
 *   passwords with password_verify().
 */

if (!isset($pdo)) {
    exit;
}

$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$isFirstTimeSetup = ($adminCount === 0);

$username = '';
$errors = [];
$authError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/admin/index.php');
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($isFirstTimeSetup) {
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($username === '') {
            $errors['username'] = 'Please choose an admin username.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            $errors['username'] = 'Username must be 3–50 characters (letters, numbers, ., _, or -).';
        }

        if (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters long.';
        }

        if ($confirmPassword !== $password) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        if ($errors === []) {
            // password_hash() creates a strong, salted hash automatically (never store plain-text passwords!).
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (:username, :password_hash)');
            $stmt->execute([
                'username' => $username,
                'password_hash' => $passwordHash,
            ]);

            loginAdmin([
                'id' => (int) $pdo->lastInsertId(),
                'username' => $username,
            ]);

            setFlash('success', 'Admin account created! You are now signed in.');
            redirect('/admin/index.php');
        }
    } else {
        if ($username === '') {
            $errors['username'] = 'Please enter your username.';
        }
        if ($password === '') {
            $errors['password'] = 'Please enter your password.';
        }

        if ($errors === []) {
            $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = :username LIMIT 1');
            $stmt->execute(['username' => $username]);
            $admin = $stmt->fetch();

            // password_verify() safely compares the typed password against the stored hash.
            // Use one generic error message so attackers cannot tell which usernames exist.
            if ($admin === false || !password_verify($password, $admin['password_hash'])) {
                $authError = 'Invalid username or password.';
            } else {
                loginAdmin($admin);
                setFlash('success', 'Welcome back, ' . $admin['username'] . '!');
                redirect('/admin/index.php');
            }
        }
    }
}

$pageTitle = ($isFirstTimeSetup ? 'Create Admin Account' : 'Admin Login') . ' - Student Management System';
$hideGuestNav = true;
require_once __DIR__ . '/header.php';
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

  <?php if ($isFirstTimeSetup): ?>
    <div class="mb-6">
      <span class="inline-block text-xs font-semibold uppercase tracking-wider text-sky-700 bg-sky-50 border border-sky-200 rounded-full px-2.5 py-0.5 mb-2">
        First-Time Setup
      </span>
      <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-user-shield text-sky-600" aria-hidden="true"></i>
        <span>Create Admin Account</span>
      </h1>
      <p class="text-sm text-slate-500 mt-1">
        No admin exists yet. Create your first admin login below.
      </p>
    </div>
  <?php else: ?>
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-user-shield text-sky-600" aria-hidden="true"></i>
        <span>Admin Login</span>
      </h1>
      <p class="text-sm text-slate-500 mt-1">
        Sign in to manage student records.
      </p>
    </div>
  <?php endif; ?>

  <form method="POST" action="" novalidate class="space-y-4">
    <?= csrfField() ?>
    <div>
      <label for="username" class="block text-sm font-medium text-slate-700 mb-1">
        <i class="fa-solid fa-user text-slate-400 mr-1" aria-hidden="true"></i>Username *
      </label>
      <input
        type="text"
        id="username"
        name="username"
        value="<?= e($username) ?>"
        autocomplete="username"
        placeholder="<?= $isFirstTimeSetup ? 'e.g. admin' : '' ?>"
        class="w-full rounded-lg border <?= isset($errors['username']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
      >
      <?php if (isset($errors['username'])): ?>
        <p class="mt-1 text-xs text-red-600"><?= e($errors['username']) ?></p>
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
        autocomplete="<?= $isFirstTimeSetup ? 'new-password' : 'current-password' ?>"
        class="w-full rounded-lg border <?= isset($errors['password']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
      >
      <?php if (isset($errors['password'])): ?>
        <p class="mt-1 text-xs text-red-600"><?= e($errors['password']) ?></p>
      <?php endif; ?>
    </div>

    <?php if ($isFirstTimeSetup): ?>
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
    <?php endif; ?>

    <button
      type="submit"
      class="w-full px-5 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-medium transition inline-flex items-center justify-center gap-2"
    >
      <i class="fa-solid <?= $isFirstTimeSetup ? 'fa-user-plus' : 'fa-right-to-bracket' ?>" aria-hidden="true"></i>
      <span><?= $isFirstTimeSetup ? 'Create Admin & Sign In' : 'Sign In' ?></span>
    </button>
  </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
