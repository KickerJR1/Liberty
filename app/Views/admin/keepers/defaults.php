<?php
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h2 class="mb-1">Default Keeper Assignments</h2>
      <p class="text-muted mb-0">These positions are auto-populated for every new week.</p>
    </div>
    <a href="/keepers" class="btn btn-outline-secondary btn-sm">Back to Schedule</a>
  </div>

  <?php if (!empty($_GET['success'])): ?>
    <div class="alert alert-success">Changes saved.</div>
  <?php elseif (!empty($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h5 class="card-title">Add Position</h5>
      <form method="POST" action="/admin/keepers/defaults">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">Position Title</label>
            <input type="text" name="position_title" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= count($positions) + 1 ?>">
          </div>
        </div>
        <div class="text-end mt-3">
          <button class="btn btn-primary">Add Position</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="card-title">Existing Positions</h5>
      <?php if (empty($positions)): ?>
        <p class="text-muted mb-0">No default positions defined.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
            <tr>
              <th>Title</th>
              <th class="text-center">Sort</th>
              <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($positions as $position): ?>
              <tr>
                <td><?= htmlspecialchars($position['position_title']) ?></td>
                <td class="text-center"><?= (int)$position['sort_order'] ?></td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-secondary me-2" data-bs-toggle="collapse" data-bs-target="#edit-default-<?= $position['id'] ?>">Edit</button>
                  <form method="POST" action="/admin/keepers/defaults/<?= (int)$position['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this default position?');">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                </td>
              </tr>
              <tr class="collapse" id="edit-default-<?= $position['id'] ?>">
                <td colspan="3">
                  <form method="POST" action="/admin/keepers/defaults/<?= (int)$position['id'] ?>/update" class="row g-2 align-items-center">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <div class="col-md-6">
                      <input type="text" name="position_title" class="form-control form-control-sm" value="<?= htmlspecialchars($position['position_title']) ?>" required>
                    </div>
                    <div class="col-md-3">
                      <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= (int)$position['sort_order'] ?>">
                    </div>
                    <div class="col-md-3 text-end">
                      <button class="btn btn-sm btn-primary">Save Changes</button>
                    </div>
                  </form>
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



