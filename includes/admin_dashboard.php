<?php
declare(strict_types=1);

/**
 * Admin Students Dashboard (loaded by /admin/index.php)
 *
 * Lists students with search, pagination, photo thumbnails, and Edit/Delete actions.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

requireAdmin();

// Number of students shown per page (kept small so pagination is easy to test).
$perPage = 5;

// Load department options for the filter dropdown.
$departments = getDepartmentNames($pdo);

// Read search term, department filter, and page number from the URL query string (?q=...&department=...&page=...).
$search = trim((string) ($_GET['q'] ?? ''));
$departmentFilter = trim((string) ($_GET['department'] ?? ''));
if ($departmentFilter !== '' && !in_array($departmentFilter, $departments, true)) {
    $departmentFilter = '';
}
$requestedPage = parsePositiveId($_GET['page'] ?? null) ?? 1;
$hasActiveFilter = ($search !== '' || $departmentFilter !== '');

// Combine optional search and department filter clauses safely.
$conditions = [];
$filterParams = [];
if ($search !== '') {
    // Parentheses around the OR group ensure AND department = ... applies to every search match.
    // Distinct placeholders (:q_name, :q_email, ...) are required when EMULATE_PREPARES is false.
    $conditions[] = '(name LIKE :q_name
                      OR email LIKE :q_email
                      OR phone LIKE :q_phone
                      OR department LIKE :q_department)';
    $likeTerm = '%' . escapeLike($search) . '%';
    $filterParams['q_name'] = $likeTerm;
    $filterParams['q_email'] = $likeTerm;
    $filterParams['q_phone'] = $likeTerm;
    $filterParams['q_department'] = $likeTerm;
}
if ($departmentFilter !== '') {
    $conditions[] = 'department = :filter_department';
    $filterParams['filter_department'] = $departmentFilter;
}

$whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Step 1: Count total matching students so we know how many pages exist.
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM students {$whereSql}");
$countStmt->execute($filterParams);
$totalStudents = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalStudents / $perPage));
// Clamp the page number so visiting ?page=99 lands safely on the last existing page.
$page = min($requestedPage, $totalPages);
$offset = ($page - 1) * $perPage;

// Step 2: Fetch only the current page's slice of students (never select profile_picture BLOB in list queries).
$dataSql = "SELECT id, name, phone, email, gender, department, profile_picture_type, created_at
            FROM students
            {$whereSql}
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($dataSql);
foreach ($filterParams as $param => $value) {
    $stmt->bindValue(':' . $param, $value, PDO::PARAM_STR);
}
// LIMIT and OFFSET must be bound explicitly as integers when EMULATE_PREPARES is false.
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$students = $stmt->fetchAll();

// Calculate "Showing X–Y of Z" numbers for the subtitle.
$startItem = $totalStudents === 0 ? 0 : $offset + 1;
$endItem = $offset + count($students);

$pageTitle = 'Admin Dashboard - Student Management System';
require_once __DIR__ . '/header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Students</h1>
    <p class="text-sm text-slate-500 mt-1">
      <?php if ($totalStudents === 0): ?>
        0 students found<?= $search !== '' ? ' for "' . e($search) . '"' : '' ?><?= $departmentFilter !== '' ? ' in ' . e($departmentFilter) : '' ?>.
      <?php else: ?>
        Showing <?= e((string) $startItem) ?>&ndash;<?= e((string) $endItem) ?> of
        <?= e((string) $totalStudents) ?> student<?= $totalStudents === 1 ? '' : 's' ?><?= $search !== '' ? ' matching "' . e($search) . '"' : '' ?><?= $departmentFilter !== '' ? ' in ' . e($departmentFilter) : '' ?>.
      <?php endif; ?>
    </p>
  </div>
  <a
    href="<?= e(BASE_URL) ?>/students/create.php"
    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-medium shadow-sm transition"
  >
    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
    <span>Add Student</span>
  </a>
</div>

<!-- Search & Department Filter Form (uses GET so filters stay in the URL and work with pagination) -->
<form method="GET" action="<?= e(BASE_URL) ?>/admin/index.php" class="mb-6 flex flex-wrap items-center gap-2">
  <input
    type="text"
    name="q"
    value="<?= e($search) ?>"
    placeholder="Search by name, email, phone, or department..."
    class="flex-1 min-w-[220px] rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
  >
  <select
    name="department"
    aria-label="Filter by department"
    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
  >
    <option value="">All Departments</option>
    <?php foreach ($departments as $dept): ?>
      <option value="<?= e($dept) ?>" <?= $departmentFilter === $dept ? 'selected' : '' ?>>
        <?= e($dept) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <button
    type="submit"
    class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium transition inline-flex items-center gap-1.5"
  >
    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
    <span>Search</span>
  </button>
  <?php if ($hasActiveFilter): ?>
    <a
      href="<?= e(BASE_URL) ?>/admin/index.php"
      class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium transition inline-flex items-center gap-1.5"
    >
      <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      <span>Clear</span>
    </a>
  <?php endif; ?>
</form>

<?php if ($students === []): ?>
  <div class="bg-white rounded-xl border border-slate-200 p-10 text-center shadow-sm">
    <div class="text-slate-300 text-3xl mb-3">
      <i class="fa-solid fa-user-graduate" aria-hidden="true"></i>
    </div>
    <?php if ($hasActiveFilter): ?>
      <p class="text-slate-600 mb-4">No students matched your current search or department filter.</p>
      <a
        href="<?= e(BASE_URL) ?>/admin/index.php"
        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium transition"
      >
        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
        <span>Show All Students</span>
      </a>
    <?php else: ?>
      <p class="text-slate-600 mb-4">No students have been added yet.</p>
      <a
        href="<?= e(BASE_URL) ?>/students/create.php"
        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-medium transition"
      >
        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
        <span>Add Your First Student</span>
      </a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
          <tr>
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Name</th>
            <th class="px-4 py-3">Phone</th>
            <th class="px-4 py-3">Email</th>
            <th class="px-4 py-3">Gender</th>
            <th class="px-4 py-3">Department</th>
            <th class="px-4 py-3">Added</th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          <?php foreach ($students as $student): ?>
            <tr class="hover:bg-slate-50 transition">
              <td class="px-4 py-3 font-mono text-xs text-slate-500"><?= e((string) $student['id']) ?></td>
              <td class="px-4 py-3 font-medium text-slate-900">
                <div class="flex items-center gap-2.5">
                  <?php
                    $hasPhoto = !empty($student['profile_picture_type']);
                    $photoUrl = studentImageUrl((int) $student['id']);
                  ?>
                  <?php if ($hasPhoto): ?>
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
                        class="h-8 w-8 rounded-full object-cover border border-slate-200"
                      >
                    </button>
                  <?php else: ?>
                    <img
                      src="<?= e($photoUrl) ?>"
                      alt="<?= e($student['name']) ?>"
                      class="h-8 w-8 rounded-full object-cover border border-slate-200 shrink-0"
                    >
                  <?php endif; ?>
                  <span><?= highlightMatch($student['name'], $search) ?></span>
                </div>
              </td>
              <td class="px-4 py-3 text-slate-600 whitespace-nowrap"><?= highlightMatch($student['phone'], $search) ?></td>
              <td class="px-4 py-3 text-slate-600">
                <?php if ((string) $student['email'] !== ''): ?>
                  <?= highlightMatch($student['email'], $search) ?>
                <?php else: ?>
                  <span class="text-slate-400">&mdash;</span>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3 text-slate-600"><?= e($student['gender']) ?></td>
              <td class="px-4 py-3 text-slate-700"><?= highlightMatch($student['department'], $search) ?></td>
              <td class="px-4 py-3 text-slate-500 text-xs whitespace-nowrap">
                <?= e(date('Y-m-d', strtotime($student['created_at']))) ?>
              </td>
              <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                <a
                  href="<?= e(BASE_URL) ?>/students/edit.php?id=<?= e((string) $student['id']) ?>"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100 transition"
                >
                  <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                  <span>Edit</span>
                </a>
                <form
                  method="POST"
                  action="<?= e(BASE_URL) ?>/students/delete.php"
                  class="inline"
                  data-confirm="Are you sure you want to delete <?= e($student['name']) ?>? This cannot be undone."
                >
                  <input type="hidden" name="id" value="<?= e((string) $student['id']) ?>">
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
  </div>

  <?php if ($totalPages > 1): ?>
    <nav aria-label="Pagination" class="mt-6 flex flex-wrap items-center justify-between gap-4">
      <p class="text-xs text-slate-500">
        Page <?= e((string) $page) ?> of <?= e((string) $totalPages) ?>
      </p>

      <div class="flex items-center gap-1.5">
        <?php if ($page > 1): ?>
          <a
            href="<?= e(pageUrl($page - 1, $search, $departmentFilter)) ?>"
            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 transition inline-flex items-center gap-1.5"
          >
            <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
            <span>Previous</span>
          </a>
        <?php else: ?>
          <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-100 text-sm text-slate-400 cursor-not-allowed inline-flex items-center gap-1.5">
            <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
            <span>Previous</span>
          </span>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <?php if ($p === $page): ?>
            <span class="px-3 py-1.5 rounded-lg bg-sky-600 text-white text-sm font-medium">
              <?= e((string) $p) ?>
            </span>
          <?php else: ?>
            <a
              href="<?= e(pageUrl($p, $search, $departmentFilter)) ?>"
              class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 transition"
            >
              <?= e((string) $p) ?>
            </a>
          <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <a
            href="<?= e(pageUrl($page + 1, $search, $departmentFilter)) ?>"
            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 transition inline-flex items-center gap-1.5"
          >
            <span>Next</span>
            <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
          </a>
        <?php else: ?>
          <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-100 text-sm text-slate-400 cursor-not-allowed inline-flex items-center gap-1.5">
            <span>Next</span>
            <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
          </span>
        <?php endif; ?>
      </div>
    </nav>
  <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
