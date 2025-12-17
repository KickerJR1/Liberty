<?php
?>
<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-1">Forms</h2>
      <p class="text-muted mb-0">Build and manage form experiences.</p>
    </div>
    <a href="/admin/forms/create" class="btn btn-primary">
      <i class="bi bi-plus-circle"></i> New Form
    </a>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <?php if (empty($forms)): ?>
        <p class="mb-0 text-muted">No forms yet. Create your first one.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th>Slug</th>
                <th>Status</th>
                <th class="text-center">Public</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($forms as $form): ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($form['name']) ?></td>
                  <td><code><?= htmlspecialchars($form['slug']) ?></code></td>
                  <td>
                    <span class="badge bg-secondary text-uppercase"><?= htmlspecialchars($form['status']) ?></span>
                  </td>
                  <td class="text-center">
                    <?php if (!empty($form['is_public'])): ?>
                      <span class="text-success"><i class="bi bi-unlock"></i></span>
                    <?php else: ?>
                      <span class="text-muted"><i class="bi bi-lock"></i></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <div class="d-flex flex-wrap justify-content-end align-items-center" style="gap: 10px;">
                      <a class="btn btn-sm btn-outline-secondary" href="/admin/forms/<?= (int)$form['id'] ?>/edit">Edit</a>
                      <a class="btn btn-sm btn-outline-secondary" href="/admin/forms/<?= (int)$form['id'] ?>/submissions">Submissions</a>
                      <form method="POST" action="/admin/forms/<?= (int)$form['id'] ?>/clone" class="d-inline mb-0">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Clone</button>
                      </form>
                      <form method="POST" action="/admin/forms/<?= (int)$form['id'] ?>/archive" class="d-inline mb-0" onsubmit="return confirm('Archive this form?');">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Archive</button>
                      </form>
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


