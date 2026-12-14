<?php
declare(strict_types=1);

/**
 * Shared Student Form Fields
 *
 * Reused by students/create.php, students/edit.php, and student/edit.php so we don't duplicate
 * the form HTML and validation error display across files.
 *
 * Expects: $values (array), $errors (array), $departments (array), $submitLabel (string)
 * Optional: $cancelUrl (string), $showPasswordFields (bool), $passwordLabel (string), $showPhotoUpload (bool)
 */
$cancelUrl = $cancelUrl ?? (BASE_URL . '/admin/index.php');
$showPasswordFields = $showPasswordFields ?? false;
$passwordLabel = $passwordLabel ?? 'New Password';
$showPhotoUpload = $showPhotoUpload ?? false;
?>
<?php if ($errors !== []): ?>
  <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
    Please fix the highlighted errors below and try again.
  </div>
<?php endif; ?>

<form method="POST" action=""<?= $showPhotoUpload ? ' enctype="multipart/form-data"' : '' ?> novalidate class="space-y-4">
  <?= csrfField() ?>
  <?php if ($showPhotoUpload): ?>
    <div class="pb-4 border-b border-slate-200">
      <label for="photo" class="block text-sm font-medium text-slate-700 mb-1">
        <i class="fa-solid fa-camera text-slate-400 mr-1" aria-hidden="true"></i>Choose Profile Photo <span class="text-slate-400 font-normal">(optional, JPG/PNG/WebP max 2 MB)</span>
      </label>
      <input
        type="file"
        id="photo"
        name="photo"
        accept="image/jpeg,image/png,image/webp"
        class="text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100"
      >
      <?php if (isset($errors['photo'])): ?>
        <p class="mt-1 text-xs text-red-600"><?= e($errors['photo']) ?></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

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
        value="<?= e($values['email'] ?? '') ?>"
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
      <?php if ($departments === []): ?>
        <p class="mt-1 text-xs text-amber-700">
          No departments exist yet.
          <a href="<?= e(BASE_URL) ?>/departments/index.php" class="underline font-medium">Add a department first</a>.
        </p>
      <?php endif; ?>
      <?php if (isset($errors['department'])): ?>
        <p class="mt-1 text-xs text-red-600"><?= e($errors['department']) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($showPasswordFields): ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-200">
      <div>
        <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1">
          <i class="fa-solid fa-lock text-slate-400 mr-1" aria-hidden="true"></i><?= e($passwordLabel) ?> <span class="text-slate-400 font-normal">(optional)</span>
        </label>
        <input
          type="password"
          id="new_password"
          name="new_password"
          autocomplete="new-password"
          placeholder="Leave blank to keep current"
          class="w-full rounded-lg border <?= isset($errors['new_password']) ? 'border-red-400' : 'border-slate-300' ?> px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
        >
        <?php if (isset($errors['new_password'])): ?>
          <p class="mt-1 text-xs text-red-600"><?= e($errors['new_password']) ?></p>
        <?php endif; ?>
      </div>

      <div>
        <label for="confirm_password" class="block text-sm font-medium text-slate-700 mb-1">
          Confirm New Password
        </label>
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
  <?php endif; ?>

  <div class="pt-2 flex items-center gap-3">
    <button
      type="submit"
      class="px-5 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-medium transition inline-flex items-center gap-1.5"
    >
      <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
      <span><?= e($submitLabel) ?></span>
    </button>
    <a
      href="<?= e($cancelUrl) ?>"
      class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium transition inline-flex items-center gap-1.5"
    >
      <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      <span>Cancel</span>
    </a>
  </div>
</form>
