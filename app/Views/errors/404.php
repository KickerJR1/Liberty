<?php
?>
<div class="py-5 text-center">
  <h1 class="display-5 fw-bold mb-3">404 Not Found</h1>
  <p class="lead mb-4"><?= htmlspecialchars($message ?: 'The page you are looking for could not be found.') ?></p>
  <a href="/" class="btn btn-outline-primary">Back to Home</a>
  <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#supportRequestModal">
    <i class="bi bi-envelope me-1"></i> Contact Support
  </button>
</div>
<?php include view_path('partials/support-modal.php'); ?>


