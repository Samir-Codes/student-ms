<?php
declare(strict_types=1);

/**
 * Shared Page Header
 *
 * Renders the navigation bar appropriate for the current user:
 * - Admin: All Students, Department, Admin username, Logout
 * - Student: My Profile, Student name, Logout
 * - Visitor: Student Login, Register (no Admin Login link; admin uses /admin directly)
 */

require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'Student Management System';
$hideGuestNav = $hideGuestNav ?? false;
$flash = getFlash();
$adminLoggedIn = isAdminLoggedIn();
$studentLoggedIn = isStudentLoggedIn();
$adminUsername = currentAdminUsername();
$studentName = currentStudentName();
$brandUrl = $hideGuestNav ? (BASE_URL . '/admin/index.php') : (BASE_URL . '/index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <!-- Tailwind CSS via CDN: zero build step required -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Font Awesome 6 Free via CDN -->
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    crossorigin="anonymous"
    referrerpolicy="no-referrer"
  >
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col">
  <header class="bg-slate-900 text-white shadow-sm">
    <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
      <a href="<?= e($brandUrl) ?>" class="text-lg font-bold tracking-tight hover:text-sky-300 transition inline-flex items-center gap-2">
        <i class="fa-solid fa-graduation-cap text-sky-400" aria-hidden="true"></i>
        <span>Student Management System</span>
      </a>
      <nav class="flex flex-wrap items-center gap-3 text-sm">
        <?php if ($adminLoggedIn): ?>
          <a href="<?= e(BASE_URL) ?>/admin/index.php" class="px-3 py-1.5 rounded-md hover:bg-slate-800 transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-users" aria-hidden="true"></i>
            <span>All Students</span>
          </a>
          <a href="<?= e(BASE_URL) ?>/departments/index.php" class="px-3 py-1.5 rounded-md hover:bg-slate-800 transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-building-columns" aria-hidden="true"></i>
            <span>Department</span>
          </a>
          <span class="text-xs text-slate-300 border-l border-slate-700 pl-3 inline-flex items-center gap-1.5">
            <i class="fa-solid fa-user-shield text-sky-400" aria-hidden="true"></i>
            <span>Signed in as Admin: <strong class="text-white"><?= e($adminUsername) ?></strong></span>
          </span>
          <form method="POST" action="<?= e(BASE_URL) ?>/logout.php" class="inline">
            <?= csrfField() ?>
            <button
              type="submit"
              class="px-3 py-1.5 rounded-md border border-slate-700 hover:bg-slate-800 text-slate-200 transition inline-flex items-center gap-1.5"
            >
              <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
              <span>Logout</span>
            </button>
          </form>
        <?php elseif ($studentLoggedIn): ?>
          <a href="<?= e(BASE_URL) ?>/student/profile.php" class="px-3 py-1.5 rounded-md hover:bg-slate-800 transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-id-card" aria-hidden="true"></i>
            <span>My Profile</span>
          </a>
          <span class="text-xs text-slate-300 border-l border-slate-700 pl-3 inline-flex items-center gap-1.5">
            <i class="fa-solid fa-user text-sky-400" aria-hidden="true"></i>
            <span>Signed in as <strong class="text-white"><?= e($studentName) ?></strong></span>
          </span>
          <form method="POST" action="<?= e(BASE_URL) ?>/logout.php" class="inline">
            <?= csrfField() ?>
            <button
              type="submit"
              class="px-3 py-1.5 rounded-md border border-slate-700 hover:bg-slate-800 text-slate-200 transition inline-flex items-center gap-1.5"
            >
              <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
              <span>Logout</span>
            </button>
          </form>
        <?php elseif (!$hideGuestNav): ?>
          <a href="<?= e(BASE_URL) ?>/student/login.php" class="px-3 py-1.5 rounded-md hover:bg-slate-800 transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
            <span>Student Login</span>
          </a>
          <a href="<?= e(BASE_URL) ?>/student/register.php" class="px-3 py-1.5 rounded-md bg-sky-600 hover:bg-sky-500 font-medium transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
            <span>Register</span>
          </a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="max-w-6xl w-full mx-auto px-4 py-8 flex-1">
    <?php if ($flash !== null): ?>
      <?php
        $bannerClasses = $flash['type'] === 'error'
            ? 'bg-red-50 border-red-200 text-red-800'
            : 'bg-emerald-50 border-emerald-200 text-emerald-800';
        $bannerIcon = $flash['type'] === 'error'
            ? 'fa-circle-exclamation'
            : 'fa-circle-check';
      ?>
      <div class="mb-6 rounded-lg border px-4 py-3 text-sm font-medium flex items-center gap-2 <?= $bannerClasses ?>">
        <i class="fa-solid <?= e($bannerIcon) ?>" aria-hidden="true"></i>
        <span><?= e($flash['message']) ?></span>
      </div>
    <?php endif; ?>
