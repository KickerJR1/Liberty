<?php
?>
<div class="card shadow-sm mb-4">
<?php /** @var string $csrfToken */ ?>
<?php $success = $success ?? null; $error = $error ?? null; ?>
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h4 class="mb-1">About Us Content</h4>
        <p class="text-muted mb-0">These sections power the public â€œAbout Usâ€ page.</p>
      </div>
      <a href="/about" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">
        View Page
      </a>
    </div>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($sections)): ?>
      <div class="alert alert-info mb-0">No sections have been added. Use the form below to get started.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
          <tr>
            <th>Title</th>
            <th>Type</th>
            <th class="text-center">Order</th>
            <th class="text-center">Status</th>
            <th class="text-end">Actions</th>
          </tr>
          </thead>
          <tbody>
          <?php foreach ($sections as $section): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($section['title']) ?></td>
              <td class="text-capitalize"><?= htmlspecialchars($section['section_type']) ?></td>
              <td class="text-center"><?= (int)$section['sort_order'] ?></td>
              <td class="text-center">
                <?php if ((int)$section['is_active'] === 1): ?>
                  <span class="badge bg-success">Visible</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Hidden</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a href="/admin/about/<?= (int)$section['id'] ?>/edit" class="btn btn-sm btn-outline-primary me-2">Edit</a>
                <form method="POST" action="/admin/about/<?= (int)$section['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this section?');">
                  <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                  <button class="btn btn-sm btn-outline-danger">Delete</button>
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

<?php
  $formAction = !empty($editing) ? '/admin/about/' . (int)$editing['id'] . '/update' : '/admin/about';
?>

<div class="card shadow-sm">
  <div class="card-body">
    <?php if (!empty($editing)): ?>
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <h5 class="mb-1">Edit Section</h5>
          <p class="text-muted mb-0">Update the selected section.</p>
        </div>
        <a href="/admin/about" class="btn btn-outline-secondary btn-sm">Cancel</a>
      </div>
    <?php else: ?>
      <h5 class="mb-3">Add Section</h5>
    <?php endif; ?>

    <form method="POST" action="<?= htmlspecialchars($formAction) ?>" data-about-form>
      <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Title</label>
          <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($editing['title'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Section Type</label>
          <select name="section_type" class="form-select">
            <?php
              $types = [
                'history' => 'History / Narrative',
                'address' => 'Address / Location',
                'contact' => 'Contact Info',
                'additional' => 'Pastor Notes',
                'general' => 'General',
              ];
              $selectedType = strtolower($editing['section_type'] ?? 'general');
            ?>
            <?php foreach ($types as $value => $label): ?>
              <option value="<?= $value ?>" <?= $value === $selectedType ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Display Order</label>
          <input type="number" name="sort_order" class="form-control" value="<?= htmlspecialchars((string)($editing['sort_order'] ?? 0)) ?>">
        </div>
      </div>
      <div class="mb-3 mt-3">
        <label class="form-label">Content</label>
        <textarea name="content" rows="8" class="form-control" data-rich-text="1" required><?= htmlspecialchars($editing['content'] ?? '') ?></textarea>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="about-active-toggle" name="is_active" value="1" <?= (!empty($editing) ? ((int)$editing['is_active'] === 1 ? 'checked' : '') : 'checked') ?>>
        <label class="form-check-label" for="about-active-toggle">Visible on public site</label>
      </div>
      <div class="text-end">
        <button class="btn btn-primary"><?= !empty($editing) ? 'Update Section' : 'Add Section' ?></button>
      </div>
    </form>
  </div>
</div>

<script src="/assets/tinymce/tinymce.min.js?v=<?= filemtime(base_path('public/assets/tinymce/tinymce.min.js')) ?>"></script>
<script>
  (function () {
    if (typeof tinymce === 'undefined') {
      console.error('TinyMCE failed to load.');
      return;
    }
    tinymce.init({
      selector: 'textarea[data-rich-text="1"]',
      base_url: '/assets/tinymce',
      suffix: '.min',
      menubar: 'file edit view insert format tools table help',
      plugins: 'link lists table code',
      toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link table | removeformat | code',
      height: 300,
      branding: false
    });
    const form = document.querySelector('[data-about-form]');
    if (form) {
      form.addEventListener('submit', function () {
        if (window.tinymce) {
          tinymce.triggerSave();
        }
      });
    }
  })();
</script>


