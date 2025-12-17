<?php
?>
<div class="container py-5">
  <h2 class="mb-4">User Manager</h2>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h5 class="card-title"><?= $editUser ? 'Edit User' : 'Create New User' ?></h5>
      <form method="POST">
        <?php if ($editUser): ?>
          <input type="hidden" name="user_id" value="<?= $editUser['id'] ?>">
        <?php endif; ?>

        <div class="row mb-3">
          <div class="col-md-4">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control"
                   value="<?= htmlspecialchars($editUser['username'] ?? '') ?>"
                   <?= $editUser ? 'readonly' : 'required' ?>>
          </div>
          <div class="col-md-4">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control"
                   value="<?= htmlspecialchars($editUser['email'] ?? '') ?>">
          </div>
          <?php if (!$editUser): ?>
            <div class="col-md-4">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
          <?php endif; ?>
        </div>

        <div class="row mb-3">
          <div class="col-md-12">
            <label class="form-label">Assign Roles</label><br>
            <?php
            $assignedRoles = [];
            if (!empty($editUser['role_ids'])) {
                $assignedRoles = array_map('intval', explode(',', $editUser['role_ids']));
            }
            $assignedNames = [];
            foreach ($roles as $r) {
                if (in_array((int)$r['id'], $assignedRoles, true)) {
                    $assignedNames[] = $r['name'];
                }
            }
            if ($editUser): ?>
              <div class="mb-2">
                <span class="text-muted small">Current roles:</span>
                <?php if (!empty($assignedNames)): ?>
                  <div class="d-inline-flex flex-wrap gap-2 align-items-center">
                    <?php foreach ($assignedNames as $name): ?>
                      <span class="badge bg-info text-dark"><?= htmlspecialchars($name) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <span class="badge bg-secondary">None</span>
                <?php endif; ?>
              </div>
            <?php endif;
            foreach ($roles as $r): ?>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox"
                       name="roles[]" value="<?= $r['id'] ?>"
                       <?= in_array($r['id'], $assignedRoles, true) ? 'checked' : '' ?>>
                <label class="form-check-label"><?= htmlspecialchars($r['name']) ?></label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="d-flex justify-content-between">
          <?php if ($editUser): ?>
            <button type="submit" name="update_user" value="1" class="btn btn-warning">
              <i class="bi bi-save"></i> Update User
            </button>
            <a href="/admin/user-manager" class="btn btn-secondary">Cancel</a>
          <?php else: ?>
            <button type="submit" name="create_user" value="1" class="btn btn-primary">
              <i class="bi bi-person-plus"></i> Create User
            </button>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="card-title">Existing Users</h5>
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>Username</th>
            <th>Email</th>
            <th>Roles</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($users)): ?>
            <tr><td colspan="4" class="text-center text-muted py-3">No users found.</td></tr>
          <?php else: ?>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><i class="bi bi-person-circle text-primary"></i> <?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['roles']) ?></td>
                <td>
                  <a href="/admin/user-manager?edit=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i> Edit
                  </a>
                  <form method="POST" class="d-inline" onsubmit="return confirm('Delete this user?');">
                    <button type="submit" name="delete_user" value="<?= $u['id'] ?>"
                            class="btn btn-sm btn-outline-danger">
                      <i class="bi bi-trash"></i> Delete
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


