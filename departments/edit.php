<?php
declare(strict_types=1);

/**
 * Edit Department Page
 *
 * Renames a department in the departments table and updates any enrolled students
 * inside a database transaction so both tables always stay in sync.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$id = parsePositiveId($_GET['id'] ?? null);
if ($id === null) {
    setFlash('error', 'Invalid department ID.');
    redirect('/departments/index.php');
}

$department = findDepartmentById($pdo, $id);
if ($department === null) {
    setFlash('error', 'Department not found.');
    redirect('/departments/index.php');
}

$name = $department['name'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/departments/edit.php?id=' . $id);
    $name = trim((string) ($_POST['name'] ?? ''));

    if ($name === '') {
        $errors['name'] = 'Please enter a department name.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Department name must be 100 characters or fewer.';
    } elseif (departmentNameExists($pdo, $name, $id)) {
        $errors['name'] = 'Another department already uses this name.';
    }

    if ($errors === []) {
        // Use a transaction so renaming the department and updating students happen together or not at all.
        $pdo->beginTransaction();
        try {
            $updateDepartment = $pdo->prepare('UPDATE departments SET name = :name WHERE id = :id');
            $updateDepartment->execute([
                'name' => $name,
                'id' => $id,
            ]);

            if ($name !== $department['name']) {
                $updateStudents = $pdo->prepare('UPDATE students SET department = :new_name WHERE department = :old_name');
                $updateStudents->execute([
                    'new_name' => $name,
                    'old_name' => $department['name'],
                ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        setFlash('success', 'Department "' . $department['name'] . '" was renamed to "' . $name . '".');
        redirect('/departments/index.php');
    }
}

$pageTitle = 'Edit Department - Student Management System';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-lg mx-auto bg-white rounded-xl shadow-sm border border-slate-200 p-6">
  <div class="flex items-center justify-between mb-6">
    <div>
      <h1 class="text-2xl font-bold text-slate-900">Edit Department</h1>
      <p class="text-sm text-slate-500 mt-1">
        Renaming this department also updates enrolled students automatically.
      </p>
    </div>
    <a href="<?= e(BASE_URL) ?>/departments/index.php" class="text-sm text-slate-600 hover:text-slate-900 underline inline-flex items-center gap-1.5">
      <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
      <span>Back</span>
    </a>
  </div>

  <form method="POST" action="" novalidate class="space-y-4">
    <?= csrfField() ?>
    <div>
      <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Department Name *</label>
      <input
        type="text"
        id="name"
        name="name"
        value="<?= e($name) ?>"
        class="w-full rounded-lg border <?= isset($errors['name']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
      >
      <?php if (isset($errors['name'])): ?>
        <p class="mt-1 text-xs text-red-600"><?= e($errors['name']) ?></p>
      <?php endif; ?>
    </div>

    <div class="flex items-center gap-3 pt-2">
      <button
        type="submit"
        class="px-5 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-medium transition inline-flex items-center gap-1.5"
      >
        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
        <span>Update Department</span>
      </button>
      <a
        href="<?= e(BASE_URL) ?>/departments/index.php"
        class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium transition inline-flex items-center gap-1.5"
      >
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        <span>Cancel</span>
      </a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
