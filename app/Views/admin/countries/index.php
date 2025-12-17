<?php
?>
<style>
  .countries-table td,
  .countries-table th {
    padding: 0.4rem 0.5rem;
  }
  .countries-table td:nth-child(1),
  .countries-table td:nth-child(2) {
    white-space: nowrap;
  }
  .countries-actions .btn {
    display: inline-flex;
    align-items: center;
    height: 30px;
    padding: 4px 10px;
    line-height: 1.1;
  }
</style>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h4 class="mb-1">Countries</h4>
            <p class="text-muted mb-0">Manage country, flag, continent, and map link.</p>
          </div>
        </div>

        <?php if (!empty($_GET['error'])): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>
        <?php if (!empty($_GET['success'])): ?>
          <div class="alert alert-success">Changes saved.</div>
        <?php endif; ?>

        <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
          <?php if (empty($countries)): ?>
            <div class="alert alert-info mb-0">No countries found. Add one using the form.</div>
          <?php else: ?>
            <table class="table table-sm align-middle countries-table">
              <thead>
              <tr>
                <th>Country</th>
                <th>Continent</th>
                <th>Flag</th>
                <th>Map</th>
                <th class="text-end">Actions</th>
              </tr>
              </thead>
              <tbody>
              <?php foreach ($countries as $country): ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($country['country']) ?></td>
                  <td><?= htmlspecialchars($country['continent'] ?? '') ?></td>
                  <td>
                    <?php if (!empty($country['image'])): ?>
                      <img src="/<?= ltrim(htmlspecialchars($country['image']), '/') ?>" alt="" style="height:20px;width:auto;">
                    <?php else: ?>
                      <span class="text-muted">N/A</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (!empty($country['map'])): ?>
                      <a href="<?= htmlspecialchars($country['map']) ?>" target="_blank" rel="noopener">View</a>
                    <?php else: ?>
                      <span class="text-muted">N/A</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <div class="d-flex justify-content-end gap-1 flex-wrap countries-actions">
                      <a href="/admin/countries?id=<?= (int)$country['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit Country">Edit</a>
                      <form method="POST" action="/admin/countries/<?= (int)$country['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this country?');">
                      <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <button class="btn btn-sm btn-outline-danger" title="Delete Country">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body">
          <?php if (!empty($editing)): ?>
            <div class="d-flex justify-content-between align-items-start mb-3">
              <div>
                <h4 class="mb-1">Edit Country</h4>
                <p class="text-muted mb-0">Update country details.</p>
              </div>
            <a href="/admin/countries" class="btn btn-outline-secondary btn-sm">Cancel</a>
          </div>
          <?php $actionUrl = '/admin/countries/' . (int)$editing['id'] . '/update'; ?>
        <?php else: ?>
          <h4 class="mb-3">Add Country</h4>
          <?php $actionUrl = '/admin/countries'; ?>
        <?php endif; ?>

        <form method="POST" action="<?= htmlspecialchars($actionUrl) ?>" enctype="multipart/form-data">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <div class="mb-3">
            <label class="form-label">Country Name</label>
            <input type="text" name="country" class="form-control" required value="<?= htmlspecialchars($editing['country'] ?? '') ?>">
            <div class="form-text">Example: United States, Canada, International Organization - Multinational</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Continent</label>
            <select name="continent" class="form-select" required>
              <option value="">Choose...</option>
              <?php foreach ($continents as $cont): ?>
                <option value="<?= htmlspecialchars($cont) ?>" <?= (isset($editing['continent']) && $editing['continent'] === $cont) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cont) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Flag Image</label>
            <div class="border rounded p-3 text-center bg-light" style="border-style: dashed;" id="flagDropZone">
              <p class="mb-2">Drag & drop or click to upload a flag image</p>
              <input type="file" name="flag_file" id="flagFileInput" class="form-control" accept=".png,.jpg,.jpeg,.gif,.svg,.webp">
              <?php if (!empty($editing['image'])): ?>
                <div class="small text-muted mt-2">Current: <?= htmlspecialchars($editing['image']) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Sort Order</label>
            <input type="number" name="sort" min="1" class="form-control" required value="<?= htmlspecialchars($editing['sort'] ?? 1) ?>">
            <div class="form-text">Lower numbers appear first. Use 99 for International Organization - Multinational.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Map URL (optional)</label>
            <input type="url" name="map" class="form-control" value="<?= htmlspecialchars($editing['map'] ?? '') ?>">
          </div>
          <div class="text-end">
            <button class="btn btn-primary">
              <?= !empty($editing) ? 'Update Country' : 'Add Country' ?>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  (function() {
    const dropZone = document.getElementById('flagDropZone');
    const fileInput = document.getElementById('flagFileInput');
    if (dropZone && fileInput) {
      const activate = () => dropZone.classList.add('border-primary');
      const deactivate = () => dropZone.classList.remove('border-primary');
      dropZone.addEventListener('click', () => fileInput.click());
      dropZone.addEventListener('dragover', (e) => { e.preventDefault(); activate(); });
      dropZone.addEventListener('dragleave', (e) => { e.preventDefault(); deactivate(); });
      dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        deactivate();
        if (e.dataTransfer.files.length) {
          fileInput.files = e.dataTransfer.files;
        }
      });
    fileInput.addEventListener('focus', activate);
    fileInput.addEventListener('blur', deactivate);
  }

  })();
</script>
