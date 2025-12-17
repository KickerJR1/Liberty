<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Pending Account Requests</h2>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <?php if (empty($pending)): ?>
        <p class="text-muted mb-0">There are no pending account requests.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Username</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Submitted</th>
                <th class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pending as $user): ?>
                <tr>
                  <td><?= htmlspecialchars($user['username']) ?></td>
                  <td><?= htmlspecialchars(($user['fName'] ?? '') . ' ' . ($user['lName'] ?? '')) ?></td>
                  <td><?= htmlspecialchars($user['email'] ?? '') ?></td>
                  <td><?= htmlspecialchars($user['phone'] ?? '') ?></td>
                  <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($user['created_at']))) ?></td>
                  <td class="text-center">
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#details-<?= $user['id'] ?>">
                      Details
                    </button>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Approve this user?');">
                      <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                      <button class="btn btn-sm btn-success">Approve</button>
                    </form>
                  </td>
                </tr>
                <tr class="collapse" id="details-<?= $user['id'] ?>">
                  <td colspan="6">
                    <div class="bg-light p-3 rounded">
                      <div class="row g-2">
                        <div class="col-md-4"><strong>School:</strong> <?= htmlspecialchars($user['school'] ?? '') ?></div>
                        <div class="col-md-4"><strong>Parents:</strong> <?= htmlspecialchars($user['parents'] ?? '') ?></div>
                        <div class="col-md-4"><strong>DOB:</strong> <?= htmlspecialchars($user['dob'] ?? '') ?></div>
                        <div class="col-md-4"><strong>Address:</strong> <?= htmlspecialchars($user['address'] ?? '') ?></div>
                        <div class="col-md-4"><strong>City/State:</strong> <?= htmlspecialchars(($user['city'] ?? '') . ', ' . ($user['state'] ?? '')) ?></div>
                        <div class="col-md-4"><strong>ZIP:</strong> <?= htmlspecialchars($user['zip'] ?? '') ?></div>
                        <div class="col-12"><strong>Interests:</strong> <?= nl2br(htmlspecialchars($user['interests'] ?? '')) ?></div>
                        <?php if (!empty($roles)): ?>
                          <div class="col-12">
                            <strong>Assign Roles:</strong>
                            <form method="POST" class="mt-2 d-flex flex-wrap gap-3 align-items-start" onsubmit="return confirm('Approve this user?');">
                              <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                              <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                              <?php foreach ($roles as $rid => $name):
                                $isRestricted = in_array($rid, $restrictedRoleIds ?? [], true);
                              ?>
                                <label class="form-check form-check-inline mb-0" title="<?= $isRestricted ? 'Not assignable' : '' ?>">
                                  <input class="form-check-input"
                                         type="checkbox"
                                         name="assign_roles[]"
                                         value="<?= $rid ?>"
                                         <?= $isRestricted ? 'disabled' : '' ?>>
                                  <span class="form-check-label <?= $isRestricted ? 'text-muted' : '' ?>">
                                    <?= htmlspecialchars($name) ?>
                                  </span>
                                </label>
                              <?php endforeach; ?>
                              <div class="ms-auto">
                                <button class="btn btn-sm btn-success">Approve with Roles</button>
                              </div>
                            </form>
                          </div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>


