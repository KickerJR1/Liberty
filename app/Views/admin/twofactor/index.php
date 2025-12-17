<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Two-Factor Administration</h2>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($message)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h5 class="card-title">Global Mode</h5>
      <form method="POST" class="row g-3 align-items-center">
        <input type="hidden" name="action" value="update_mode">
        <div class="col-auto">
          <select name="mode" class="form-select">
            <option value="off" <?= $mode === 'off' ? 'selected' : '' ?>>Off (disabled)</option>
            <option value="optional" <?= $mode === 'optional' ? 'selected' : '' ?>>Optional (users opt-in)</option>
            <option value="required" <?= $mode === 'required' ? 'selected' : '' ?>>Required (everyone)</option>
          </select>
        </div>
        <div class="col-auto">
          <button class="btn btn-primary">Save Mode</button>
        </div>
      </form>
      <p class="text-muted small mt-3 mb-0">
        Required mode enforces two-factor for every user. Optional mode allows users to enable it themselves.
      </p>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="card-title">User Overrides</h5>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>Username</th>
              <th>Email</th>
              <th>Enabled?</th>
              <th>Required?</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $user): ?>
              <tr>
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td><?= htmlspecialchars($user['email'] ?? '') ?></td>
                <td>
                  <?= !empty($user['two_factor_enabled']) && !empty($user['two_factor_secret'])
                      ? '<span class="badge bg-success">Yes</span>'
                      : '<span class="badge bg-secondary">No</span>' ?>
                </td>
                <td>
                  <?= !empty($user['two_factor_required'])
                      ? '<span class="badge bg-warning text-dark">Required</span>'
                      : '<span class="badge bg-light text-dark">Optional</span>' ?>
                </td>
                <td class="text-center">
                  <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="toggle_user">
                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                    <input type="hidden" name="require" value="<?= !empty($user['two_factor_required']) ? 0 : 1 ?>">
                    <button class="btn btn-sm <?= !empty($user['two_factor_required']) ? 'btn-outline-secondary' : 'btn-outline-primary' ?>">
                      <?= !empty($user['two_factor_required']) ? 'Mark Optional' : 'Require 2FA' ?>
                    </button>
                  </form>
                  <form method="POST" class="d-inline ms-1"
                        onsubmit="return confirm('Reset this user\'s 2FA setup? They will need to enroll again.');">
                    <input type="hidden" name="action" value="reset_user">
                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Reset</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>


