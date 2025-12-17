<?php
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="card shadow-sm border-0">
        <div class="card-body text-center py-5">
          <div class="display-1 text-danger mb-4">
            <i class="bi bi-emoji-frown"></i>
          </div>
          <h1 class="h3 fw-bold mb-3">Something went wrong</h1>
          <p class="lead text-muted mb-4">
            An unexpected hiccup kept us from completing your request. Our team has been notified.
          </p>
          <?php if (!empty($referenceCode)): ?>
            <p class="text-muted mb-4">
              Reference code: <span class="badge bg-light text-dark"><?= htmlspecialchars('#' . $referenceCode) ?></span>
            </p>
          <?php endif; ?>
          <div class="d-flex justify-content-center gap-3">
            <a href="/" class="btn btn-primary">
              <i class="bi bi-house me-1"></i> Back to Home
            </a>
            <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#supportRequestModal">
              <i class="bi bi-envelope me-1"></i> Contact Support
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include view_path('partials/support-modal.php'); ?>


