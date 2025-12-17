<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Admin - Reset User Password</h2>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form method="POST">
        <div class="row mb-3">
          <div class="col-md-4">
            <label class="form-label">Select User</label>
            <select name="user_id" class="form-select" required>
              <option value="">Choose user...</option>
              <?php foreach ($users as $u): ?>
                <option value="<?= $u['id']; ?>"><?= htmlspecialchars($u['username']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">New Password</label>
            <div class="input-group">
              <input type="password" name="new_password" id="newPass" class="form-control" required>
              <button type="button" class="btn btn-outline-secondary" id="toggleNew">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Confirm Password</label>
            <div class="input-group">
              <input type="password" name="confirm_password" id="confirmPass" class="form-control" required>
              <button type="button" class="btn btn-outline-secondary" id="toggleConfirm">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Reset Password</button>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('toggleNew').addEventListener('click', function () {
  const field = document.getElementById('newPass');
  const icon = this.querySelector('i');
  const isPass = field.type === 'password';
  field.type = isPass ? 'text' : 'password';
  icon.classList.toggle('bi-eye');
  icon.classList.toggle('bi-eye-slash');
});
document.getElementById('toggleConfirm').addEventListener('click', function () {
  const field = document.getElementById('confirmPass');
  const icon = this.querySelector('i');
  const isPass = field.type === 'password';
  field.type = isPass ? 'text' : 'password';
  icon.classList.toggle('bi-eye');
  icon.classList.toggle('bi-eye-slash');
});
</script>


