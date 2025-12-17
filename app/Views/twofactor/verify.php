<?php
?>
<div class="container py-5" style="max-width: 480px;">
  <div class="card shadow-sm">
    <div class="card-body">
      <h4 class="mb-3 text-center">Two-Factor Verification</h4>
      <p class="text-muted text-center">
        Enter the 6-digit code from your authenticator app to continue.
      </p>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Authentication Code</label>
          <input type="text" name="code" class="form-control text-center fs-4" maxlength="6" pattern="[0-9]*" inputmode="numeric" autofocus required>
        </div>
        <button class="btn btn-primary w-100">Verify</button>
      </form>

      <div class="mt-3 text-center">
        <a href="/two-factor/setup">Need to reconfigure your app?</a>
      </div>
    </div>
  </div>
</div>


