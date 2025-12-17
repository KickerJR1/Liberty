<?php
?>
<div class="py-5">
  <div class="alert alert-danger shadow-sm">
    <h1 class="h3 mb-3">403 Forbidden</h1>
    <p class="mb-4"><?= htmlspecialchars($message ?: 'You do not have permission to access this resource.') ?></p>
    <a href="/" class="btn btn-primary">Return Home</a>
    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#supportRequestModal">
      <i class="bi bi-envelope me-1"></i> Contact Support
    </button>
  </div>
</div>
<?php include view_path('partials/support-modal.php'); ?>


