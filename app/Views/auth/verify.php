<?php
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow-sm">
        <div class="card-body text-center">
          <?php if (($status ?? '') === 'success'): ?>
            <div class="text-success mb-3"><i class="bi bi-check-circle-fill" style="font-size:2rem;"></i></div>
          <?php else: ?>
            <div class="text-danger mb-3"><i class="bi bi-exclamation-triangle-fill" style="font-size:2rem;"></i></div>
          <?php endif; ?>
          <p class="lead mb-0"><?= htmlspecialchars($message ?? 'Verification status unknown.') ?></p>
          <div class="mt-4">
            <a href="/" class="btn btn-outline-primary">Return Home</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>


