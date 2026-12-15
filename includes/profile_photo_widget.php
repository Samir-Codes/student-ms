<?php
declare(strict_types=1);

/**
 * Shared Profile Photo Circle + Quick Upload Widget
 *
 * Used identically on both student/profile.php and student/edit.php so the
 * "+" file-manager upload experience is consistent everywhere.
 *
 * Expects: $student (array), $photoUrl (?string)
 */
?>
<?php if ($photoUrl !== null): ?>
  <button
    type="button"
    data-photo-src="<?= e($photoUrl) ?>"
    data-photo-name="<?= e($student['name']) ?>"
    title="Click to view full photo"
    class="group shrink-0 h-24 w-24 rounded-full focus:outline-none focus:ring-2 focus:ring-sky-500"
  >
    <img
      src="<?= e($photoUrl) ?>"
      alt="<?= e($student['name']) ?>"
      class="h-24 w-24 rounded-full object-cover border-2 border-sky-200 shadow-sm group-hover:brightness-90 transition"
    >
  </button>
<?php else: ?>
  <!-- Hidden quick-upload form triggered by the + button or "Add Profile Picture" label -->
  <form id="quickPhotoForm" method="POST" action="" enctype="multipart/form-data" class="hidden">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="upload_photo">
    <input
      type="file"
      id="quickPhotoInput"
      name="photo"
      accept="image/jpeg,image/png,image/webp"
      onchange="if (this.files.length > 0) { this.form.submit(); }"
    >
  </form>

  <label
    for="quickPhotoInput"
    title="Add Profile Picture"
    class="cursor-pointer h-24 w-24 rounded-full bg-sky-50 hover:bg-sky-100 border-2 border-dashed border-sky-300 text-sky-600 flex items-center justify-center shrink-0 transition"
  >
    <i class="fa-solid fa-plus text-2xl" aria-hidden="true"></i>
    <span class="sr-only">Add Profile Picture</span>
  </label>
<?php endif; ?>
