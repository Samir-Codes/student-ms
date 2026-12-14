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
  </script>
</body>
</html>
