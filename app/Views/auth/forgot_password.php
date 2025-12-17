<?php
?>
<div class="row justify-content-center py-5">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <h4 class="mb-3 text-center">Forgot Password</h4>
        <p class="text-muted text-center">
          Enter your username and email address. If they match our records, you'll receive an email with a secure link to reset your password.
        </p>

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif (!empty($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" class="mt-3">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control"
                   value="<?= htmlspecialchars($input['username'] ?? '') ?>" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control"
                   value="<?= htmlspecialchars($input['email'] ?? '') ?>" required>
          </div>
          <div class="d-grid">
            <button class="btn btn-primary">Send Reset Link</button>
          </div>
        </form>
        <div class="mt-3 text-center">
          <a href="/login">Back to login</a>
        </div>
      </div>
    </div>
  </div>
</div>


