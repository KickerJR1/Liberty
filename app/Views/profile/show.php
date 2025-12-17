<?php
?>
<div class="py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h2 class="mb-0">
      <?= $isSelf ? 'My Profile' : 'Editing User: ' . htmlspecialchars($user['username'] ?? '') ?>
    </h2>
    <?php if ($isSelf): ?>
      <a href="/profile/preferences" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-universal-access-circle"></i> Accessibility & Appearance
      </a>
    <?php endif; ?>
    <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#passwordModal">
      <i class="bi bi-key"></i> Change Password
    </button>
  </div>

  <?php if (!empty($forcePasswordReset) && !empty($isSelf)): ?>
    <div class="alert alert-warning">
      <strong>Password update required.</strong> An administrator has requested that you reset your password before continuing to other areas of the site.
    </div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h5 class="card-title mb-3">Personal Information</h5>
      <form method="POST">
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">Username</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($user['username'] ?? '') ?>" disabled>
          </div>
          <div class="col-md-3">
            <label class="form-label">First Name</label>
            <input type="text" name="fName" class="form-control" value="<?= htmlspecialchars($user['fName'] ?? '') ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Last Name</label>
            <input type="text" name="lName" class="form-control" value="<?= htmlspecialchars($user['lName'] ?? '') ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
          </div>

          <div class="col-md-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($user['address'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">City</label>
            <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($user['city'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">State</label>
            <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($user['state'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">ZIP</label>
            <input type="text" name="zip" class="form-control" value="<?= htmlspecialchars($user['zip'] ?? '') ?>">
          </div>

          <div class="col-md-3">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($user['dob'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Parents</label>
            <input type="text" name="parents" class="form-control" value="<?= htmlspecialchars($user['parents'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">School</label>
            <input type="text" name="school" class="form-control" value="<?= htmlspecialchars($user['school'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Interests</label>
            <input type="text" name="interests" class="form-control" value="<?= htmlspecialchars($user['interests'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Bible Game Group</label>
            <select name="memory_group_id" class="form-select">
              <option value="">Choose...</option>
              <?php foreach ($memoryGroups as $group): ?>
                <option value="<?= (int)$group['id'] ?>" <?= isset($userMemoryGroupId) && (int)$group['id'] === (int)$userMemoryGroupId ? 'selected' : '' ?>>
                  <?= htmlspecialchars($group['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="mt-4 text-end">
          <button type="submit" name="update_profile" class="btn btn-primary">
            <i class="bi bi-save"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal fade" id="passwordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><?= $isSelf ? 'Change Password' : 'Change Password for ' . htmlspecialchars($user['username'] ?? '') ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST">
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control" required>
              </div>
              <div class="col-12">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" name="reset_password" class="btn btn-warning">
              <i class="bi bi-key"></i> Update Password
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>


