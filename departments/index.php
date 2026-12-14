<?php
declare(strict_types=1);

/**
 * Departments Management Page
 *
 * Lets the signed-in admin view all departments (with enrolled student counts),
 * add a new department, or jump to edit/delete existing departments.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$departmentName = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('/departments/index.php');
    $departmentName = trim((string) ($_POST['name'] ?? ''));

    if ($departmentName === '') {
        $errors['name'] = 'Please enter a department name.';
    } elseif (mb_strlen($departmentName) > 100) {
        $errors['name'] = 'Department name must be 100 characters or fewer.';
    } elseif (departmentNameExists($pdo, $departmentName)) {
        $errors['name'] = 'This department already exists.';
    }

    if ($errors === []) {
        $stmt = $pdo->prepare('INSERT INTO departments (name) VALUES (:name)');
        $stmt->execute(['name' => $departmentName]);

        setFlash('success', 'Department "' . $departmentName . '" was added.');
        redirect('/departments/index.php');
    }
}

// LEFT JOIN keeps departments with 0 students visible in the list too.
$departments = $pdo->query(
    'SELECT departments.id, departments.name, departments.created_at, COUNT(students.id) AS student_count
     FROM departments
     LEFT JOIN students ON students.department = departments.name
     GROUP BY departments.id, departments.name, departments.created_at
     ORDER BY departments.name ASC'
)->fetchAll();

$pageTitle = 'Departments - Student Management System';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-building-columns text-sky-600" aria-hidden="true"></i>
        <span>Manage Departments</span>
      </h1>
      <p class="text-sm text-slate-500 mt-1">
        Departments listed here appear in the Add and Edit Student dropdowns.
      </p>
    </div>
    <a href="<?= e(BASE_URL) ?>/admin/index.php" class="text-sm text-slate-600 hover:text-slate-900 underline inline-flex items-center gap-1.5">
      <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
      <span>Back to students</span>
    </a>
  </div>

  <!-- Add New Department Form -->
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
    <h2 class="text-base font-semibold text-slate-900 mb-3">Add New Department</h2>
    <form method="POST" action="" novalidate class="flex flex-wrap items-start gap-3">
      <?= csrfField() ?>
      <div class="flex-1 min-w-[220px]">
        <input
          type="text"
          name="name"
          value="<?= e($departmentName) ?>"
          placeholder="e.g. Mechanical"
          class="w-full rounded-lg border <?= isset($errors['name']) ? 'border-red-400' : 'border-slate-300' ?> px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
        >
        <?php if (isset($errors['name'])): ?>
          <p class="mt-1 text-xs text-red-600"><?= e($errors['name']) ?></p>
        <?php endif; ?>
      </div>
      <button
        type="submit"
        class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-medium transition inline-flex items-center gap-1.5"
      >
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span>Add Department</span>
      </button>
    </form>
  </div>

  <!-- Departments Table -->
  <?php if ($departments === []): ?>
    <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-600 shadow-sm">
      No departments found. Add your first department above.
    </div>
  <?php else: ?>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
      <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
          <tr>
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Department Name</th>
            <th class="px-4 py-3">Students</th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          <?php foreach ($departments as $department): ?>
            <tr class="hover:bg-slate-50 transition">
              <td class="px-4 py-3 font-mono text-xs text-slate-500"><?= e((string) $department['id']) ?></td>
              <td class="px-4 py-3 font-medium text-slate-900"><?= e($department['name']) ?></td>
              <td class="px-4 py-3 text-slate-600">
                <i class="fa-solid fa-users text-slate-400 mr-1.5" aria-hidden="true"></i><?= e((string) $department['student_count']) ?>
              </td>
              <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                <a
                  href="<?= e(BASE_URL) ?>/departments/edit.php?id=<?= e((string) $department['id']) ?>"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100 transition"
                >
                  <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                  <span>Edit</span>
                </a>
                <form
                  method="POST"
                  action="<?= e(BASE_URL) ?>/departments/delete.php"
                  class="inline"
                  data-confirm="Are you sure you want to delete the department <?= e($department['name']) ?>?"
                >
                  <input type="hidden" name="id" value="<?= e((string) $department['id']) ?>">
                  <?= csrfField() ?>
                  <button
                    type="submit"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-red-200 bg-red-50 text-xs font-medium text-red-700 hover:bg-red-100 transition"
                  >
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span>Delete</span>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
