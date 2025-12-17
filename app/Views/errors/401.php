<?php
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow-sm border-warning">
        <div class="card-body text-center py-5">
          <div class="display-1 text-warning mb-4">
            <i class="bi bi-shield-lock"></i>
          </div>
          <h1 class="h3 fw-bold mb-3">Please Sign In</h1>
          <p class="lead text-muted mb-4">
            We couldn't verify your session. Please log in again to continue.
          </p>
          <a href="/login" class="btn btn-primary">
            <i class="bi bi-box-arrow-in-right me-1"></i> Go to Login
          </a>
          <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#supportRequestModal">
            <i class="bi bi-envelope me-1"></i> Contact Support
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include view_path('partials/support-modal.php'); ?>


