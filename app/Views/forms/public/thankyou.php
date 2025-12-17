<?php
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body text-center p-5">
          <div class="display-6 mb-3 text-success"><i class="bi bi-check-circle"></i></div>
          <h1 class="h3 fw-bold mb-2">Thank you!</h1>
          <p class="text-muted mb-4">We received your submission<?php if (!empty($form['name'])): ?> for <strong><?= htmlspecialchars($form['name']) ?></strong><?php endif; ?>.</p>
          <a class="btn btn-primary" href="/">Return home</a>
        </div>
      </div>
    </div>
  </div>
</div>


