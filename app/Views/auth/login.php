<?php
?>
<div class="row justify-content-center py-5">
  <div class="col-md-5 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h4 class="mb-4 text-center">Member Login</h4>
        <?php if (!empty($timeoutMessage)): ?>
          <div class="alert alert-info"><?= htmlspecialchars($timeoutMessage) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (isset($passwordLoginEnabled) && !$passwordLoginEnabled): ?>
          <div class="alert alert-warning">
            Username and password login is currently disabled by an administrator.
          </div>
        <?php endif; ?>
        <form method="POST">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect ?? '/') ?>">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" <?= (!empty($passwordLoginEnabled) ? '' : 'disabled') ?> required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
              <input type="password" name="password" id="passwordField" class="form-control" <?= (!empty($passwordLoginEnabled) ? '' : 'disabled') ?> required>
              <button type="button" id="togglePassword" class="btn btn-outline-secondary" tabindex="-1">
                <i id="toggleIcon" class="bi bi-eye"></i>
              </button>
            </div>
          </div>
          <div class="d-grid">
            <button class="btn btn-primary" <?= (!empty($passwordLoginEnabled) ? '' : 'disabled') ?>>Login</button>
          </div>
        <div class="mt-3 text-center d-flex flex-column gap-1">
          <a href="/register">Need access? Request an account.</a>
          <a href="/forgot-password">Forgot your password?</a>
        </div>
      </form>
    </div>
  </div>
</div>
</div>
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
  const passwordField = document.getElementById('passwordField');
  const toggleIcon = document.getElementById('toggleIcon');
  const isPassword = passwordField.getAttribute('type') === 'password';
  passwordField.setAttribute('type', isPassword ? 'text' : 'password');
  toggleIcon.classList.toggle('bi-eye');
  toggleIcon.classList.toggle('bi-eye-slash');
});
</script>


