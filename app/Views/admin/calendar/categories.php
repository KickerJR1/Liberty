<?php
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="mb-0">Calendar Categories</h4>
          <a href="/calendar" class="btn btn-secondary btn-sm">Return</a>
        </div>
        <?php if (!empty($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Name</th>
              <th>Color</th>
              <th>Visibility</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $category): ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($category['name']) ?></strong>
                  <?php if (!empty($category['description'])): ?>
                    <div class="text-muted small"><?= htmlspecialchars($category['description']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge rounded-pill" style="background: <?= htmlspecialchars($category['color']) ?>">&nbsp;&nbsp;</span>
                </td>
                <td>
                  <span class="badge <?= $category['default_visibility'] === 'public' ? 'bg-success' : 'bg-secondary' ?>">
                    <?= ucfirst($category['default_visibility']) ?>
                  </span>
                </td>
                <td>
                  <?php if ((int)$category['is_active'] === 1): ?>
                    <span class="badge bg-primary">Active</span>
                  <?php else: ?>
                    <span class="badge bg-outline-secondary text-dark">Hidden</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <a href="/admin/calendar/categories?edit=<?= (int)$category['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                  <form method="POST" class="d-inline" action="/admin/calendar/categories/<?= (int)$category['id'] ?>/delete" onsubmit="return confirm('Delete this category?');">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h4 class="mb-3"><?= !empty($editing) ? 'Edit Category' : 'Add Category' ?></h4>
        <form method="POST" action="<?= !empty($editing) ? '/admin/calendar/categories/' . (int)$editing['id'] . '/update' : '/admin/calendar/categories' ?>">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($editing['name'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="description" rows="2"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Color</label>
            <input type="color" class="form-control form-control-color" name="color" value="<?= htmlspecialchars($editing['color'] ?? '#0d6efd') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Default Visibility</label>
            <select class="form-select" name="default_visibility">
              <option value="public" <?= ($editing['default_visibility'] ?? 'public') === 'public' ? 'selected' : '' ?>>Public</option>
              <option value="private" <?= ($editing['default_visibility'] ?? 'public') === 'private' ? 'selected' : '' ?>>Private</option>
            </select>
          </div>
          <div class="mb-3 form-check">
            <input class="form-check-input" type="checkbox" name="is_active" id="categoryActive" <?= empty($editing) || !empty($editing['is_active']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="categoryActive">Active</label>
          </div>
          <div class="d-flex justify-content-between">
            <a href="/admin/calendar/categories" class="btn btn-link px-0">Reset</a>
            <button class="btn btn-primary"><?= !empty($editing) ? 'Update Category' : 'Add Category' ?></button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>


