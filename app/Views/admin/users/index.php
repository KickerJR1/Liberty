<?php
?>
<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold">User Directory</h2>
    <form method="GET" class="d-flex" style="max-width: 320px;">
      <input type="text" name="search" class="form-control me-2" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
      <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
    </form>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Roles</th>
            <th class="text-center" style="width:220px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u):
            $assignedRoleIds = array_map('intval', array_filter(explode(',', $u['role_ids'] ?? '')));
            $roleLookup = [];
            foreach ($rolesList as $r) {
              $roleLookup[(int)$r['id']] = $r['name'];
            }
          ?>
            <tr>
              <td><?= $u['id'] ?></td>
              <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
              <td><?= htmlspecialchars(trim(($u['fName'] ?? '') . ' ' . ($u['lName'] ?? ''))) ?></td>
              <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
              <td><?= htmlspecialchars($u['phone'] ?? '') ?></td>
              <td>
                <?php if (!empty($assignedRoleIds)): ?>
                  <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($assignedRoleIds as $rid):
                      $name = $roleLookup[$rid] ?? ('Role #' . $rid);
                    ?>
                      <span class="badge bg-info text-dark"><?= htmlspecialchars($name) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <span class="badge bg-secondary">No Roles</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <a href="/profile?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-person-lines-fill"></i> Profile
                </a>
                <?php if ((int)($currentUser['id'] ?? 0) !== (int)$u['id']): ?>
                  <a href="/admin/users?delete=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger"
                     onclick="return confirm('Delete this user?');">
                    <i class="bi bi-trash"></i>
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($users)): ?>
            <tr><td colspan="7" class="text-center text-muted">No users found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


