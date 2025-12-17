<?php
?>
<div class="row justify-content-center py-5">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <h4 class="mb-3 text-center">Reset Password</h4>
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!empty($showForm)): ?>
          <p class="text-muted text-center">
            Choose a new password for <strong><?= htmlspecialchars($username ?? '') ?></strong>.
          </p>
          <form method="POST" class="mt-3">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>">
            <div class="mb-3">
              <label class="form-label">New Password</label>
              <input type="password" name="password" class="form-control" required autofocus minlength="8">
            </div>
            <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <input type="password" name="password_confirmation" class="form-control" required minlength="8">
            </div>
            <div class="d-grid gap-2">
              <button class="btn btn-primary">Update Password</button>
            </div>
          </form>
        <?php else: ?>
          <div class="text-center mt-3">
            <a href="/login" class="btn btn-outline-primary">Return to Login</a>
          </div>
        <?php endif; ?>
        <div class="text-center mt-3">
          <a href="/forgot-password">Need a new reset link?</a>
        </div>
      </div>
    </div>
  </div>
</div>


