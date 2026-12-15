<?php
declare(strict_types=1);

/**
 * Shared Page Footer
 *
 * Closes the <main>, <body>, and <html> tags opened in header.php.
 */
?>
  </main>

  <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
    <i class="fa-solid fa-graduation-cap mr-1 text-slate-400" aria-hidden="true"></i>
    Student Management System &middot; Plain PHP 8 + PDO + MySQL
  </footer>

  <!-- Full-size Profile Photo Viewer Modal -->
  <div
    id="photoModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/80 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="photoModalTitle"
  >
    <div class="relative max-w-2xl w-full bg-white rounded-2xl shadow-2xl overflow-hidden">
      <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200">
        <h2 id="photoModalTitle" class="text-sm font-semibold text-slate-900 truncate"></h2>
        <div class="flex items-center gap-3">
          <a
            id="photoModalNewTab"
            href="#"
            target="_blank"
            rel="noopener"
            class="text-xs text-sky-600 hover:text-sky-500 underline inline-flex items-center gap-1"
          >
            <i class="fa-solid fa-up-right-from-square" aria-hidden="true"></i>
            <span>Open full image</span>
          </a>
          <button
            type="button"
            id="photoModalClose"
            aria-label="Close photo preview"
            class="h-8 w-8 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 inline-flex items-center justify-center transition"
          >
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
          </button>
        </div>
      </div>
      <div class="bg-slate-100 p-4 flex items-center justify-center">
        <img
          id="photoModalImg"
          src=""
          alt=""
          class="max-h-[75vh] max-w-full rounded-lg object-contain shadow-sm"
        >
      </div>
    </div>
  </div>

  <script>
    // Attach a browser confirmation dialog to any form with a data-confirm attribute.
    // Reading from data-confirm keeps quotes and special characters in student names safe.
    document.addEventListener('submit', function (event) {
      const form = event.target;
      if (form instanceof HTMLFormElement && form.dataset.confirm) {
        if (!window.confirm(form.dataset.confirm)) {
          event.preventDefault();
        }
      }
    });

    // Open full-size photo modal when clicking any button/element with data-photo-src.
    const photoModal = document.getElementById('photoModal');
    const photoModalImg = document.getElementById('photoModalImg');
    const photoModalTitle = document.getElementById('photoModalTitle');
    const photoModalNewTab = document.getElementById('photoModalNewTab');
    const photoModalClose = document.getElementById('photoModalClose');

    function closePhotoModal() {
      photoModal.classList.add('hidden');
      photoModal.classList.remove('flex');
      photoModalImg.src = '';
    }

    document.addEventListener('click', function (event) {
      const trigger = event.target instanceof Element ? event.target.closest('[data-photo-src]') : null;
      if (trigger) {
        const src = trigger.getAttribute('data-photo-src') || '';
        const name = trigger.getAttribute('data-photo-name') || 'Profile Photo';
        photoModalImg.src = src;
        photoModalImg.alt = name;
        photoModalTitle.textContent = name;
        photoModalNewTab.href = src;
        photoModal.classList.remove('hidden');
        photoModal.classList.add('flex');
      }
    });

    photoModalClose.addEventListener('click', closePhotoModal);
    photoModal.addEventListener('click', function (event) {
      if (event.target === photoModal) {
        closePhotoModal();
      }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !photoModal.classList.contains('hidden')) {
        closePhotoModal();
      }
    });
  </script>
</body>
</html>
