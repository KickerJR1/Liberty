<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Banner Manager</h2>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

    <div class="card shadow-sm mb-5">
    <div class="card-body">
      <h4 class="mb-3"><?= $editData ? 'Edit Banner' : 'Add New Banner' ?></h4>
      <form method="POST" enctype="multipart/form-data">
        <?php if ($editData): ?>
          <input type="hidden" name="id" value="<?= $editData['id'] ?>">
        <?php endif; ?>

        <div class="row">
          <div class="col-md-3 mb-3">
            <label class="form-label">Page Key</label>
            <input type="text" name="page_key" class="form-control" value="<?= htmlspecialchars($editData['page_key'] ?? '') ?>" required>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editData['title'] ?? '') ?>">
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label">Subtitle</label>
            <input type="text" name="subtitle" class="form-control" value="<?= htmlspecialchars($editData['subtitle'] ?? '') ?>">
          </div>
        </div>

        <div class="row g-3 align-items-stretch">
          <div class="col-lg-4 col-md-6 d-flex flex-column">
            <label class="form-label d-flex justify-content-between align-items-center">
              <span>Banner Image</span>
              <small class="text-muted">Recommended: 1920 x 520 px</small>
            </label>
            <div class="border rounded p-3 drop-zone text-center" data-drop-zone>
              <div class="fw-semibold">Drag &amp; drop an image here, or click to browse</div>
              <div class="small text-muted">JPG, PNG, GIF, or WEBP</div>
              <div class="small text-primary mt-1" data-drop-filename></div>
            </div>
            <div class="small text-muted mt-2" data-existing-label>
              <?php if (!empty($editData['image_path'])): ?>
                Selected: <code><?= htmlspecialchars($editData['image_path']); ?></code>
              <?php else: ?>
                No existing image selected.
              <?php endif; ?>
            </div>
          </div>
          <div class="col-lg-4 col-md-3 d-flex align-items-center justify-content-center">
            <label class="form-label mb-0 existing-label text-center">Or reuse an existing image</label>
          </div>
          <div class="col-lg-4 col-md-3 d-flex align-items-end">
            <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editData['image_path'] ?? '') ?>" data-existing-input>
            <button type="button" class="btn btn-outline-secondary existing-btn w-100" data-open-existing>Use Existing Image</button>
          </div>
          <input type="file" name="image" class="form-control d-none" accept="image/*" data-drop-input>
        </div>

        <button type="submit" class="btn btn-primary"><?= $editData ? 'Update Banner' : 'Save Banner' ?></button>
        <?php if ($editData): ?>
          <a href="/admin/banners" class="btn btn-secondary">Cancel</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h4 class="mb-3">Existing Banners</h4>
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th>ID</th>
            <th>Preview</th>
            <th>Page Key</th>
            <th>Title</th>
            <th>Subtitle</th>
            <th>Image Path</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($banners as $b): ?>
            <tr>
              <td><?= $b['id'] ?></td>
              <td><img src="<?= htmlspecialchars($b['image_path']) ?>" style="width:160px;height:70px;object-fit:cover;border-radius:6px"></td>
              <td><strong><?= htmlspecialchars($b['page_key']) ?></strong></td>
              <td><?= htmlspecialchars($b['title']) ?></td>
              <td><?= htmlspecialchars($b['subtitle']) ?></td>
              <td><code><?= htmlspecialchars($b['image_path']) ?></code></td>
              <td>
                <div class="d-flex flex-wrap gap-2">
                  <a href="/admin/banners?edit=<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit Banner">Edit</a>
                  <a href="/admin/banners?delete=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger"
                     title="Delete Banner"
                     onclick="return confirm('Delete this banner?');">Delete</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($banners)): ?>
            <tr><td colspan="7" class="text-center text-muted">No banners found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<style>
  .drop-zone {
    background: #f8f9fa;
    cursor: pointer;
    transition: border-color 0.2s ease, background-color 0.2s ease;
  }
  .drop-zone.drop-active {
    border-color: #0d6efd;
    background: #e7f1ff;
  }
  .existing-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 1rem;
  }
  .existing-choice {
    border: 2px solid transparent;
    padding: 0.5rem;
    border-radius: 10px;
    background: #f8f9fa;
    transition: border-color 0.15s ease, transform 0.12s ease;
  }
  .existing-choice:hover {
    border-color: #0d6efd;
    transform: translateY(-2px);
  }
  .existing-choice.active {
    border-color: #0d6efd;
    background: #e7f1ff;
  }
  .existing-label {
    font-size: 22px;
  }
  .existing-btn {
    font-size: 14px !important;
    height: 70px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 1.25rem;
    position: relative;
    top: -30px;
    width: calc(100% - 120px);
  }
</style>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const zone = document.querySelector('[data-drop-zone]');
    const input = document.querySelector('[data-drop-input]');
    const fileName = document.querySelector('[data-drop-filename]');
    const existingInput = document.querySelector('[data-existing-input]');
    const existingLabel = document.querySelector('[data-existing-label]');

    function setFile(file) {
      if (!input) return;
      const dt = new DataTransfer();
      dt.items.add(file);
      input.files = dt.files;
      if (fileName) {
        fileName.textContent = `${file.name} (${Math.round(file.size / 1024)} KB)`;
      }
      if (existingInput) {
        existingInput.value = '';
      }
      if (existingLabel) {
        existingLabel.textContent = 'Using uploaded file.';
      }
    }

    if (zone && input) {
      zone.addEventListener('click', () => input.click());
      zone.addEventListener('dragover', (e) => {
        e.preventDefault();
        zone.classList.add('drop-active');
      });
      zone.addEventListener('dragleave', () => zone.classList.remove('drop-active'));
      zone.addEventListener('drop', (e) => {
        e.preventDefault();
        zone.classList.remove('drop-active');
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
          setFile(e.dataTransfer.files[0]);
        }
      });
      input.addEventListener('change', (e) => {
        if (e.target.files && e.target.files[0]) {
          setFile(e.target.files[0]);
        }
      });
    }

    const modalEl = document.getElementById('existingImageModal');
    const openExistingBtn = document.querySelector('[data-open-existing]');
    const saveExistingBtn = modalEl?.querySelector('[data-save-existing]');
    const choiceButtons = modalEl ? Array.from(modalEl.querySelectorAll('[data-existing-path]')) : [];
    let selectedPath = existingInput?.value || '';

    function updateExistingLabel() {
      if (!existingLabel) return;
      existingLabel.textContent = selectedPath ? `Selected: ${selectedPath}` : 'No existing image selected.';
    }
    updateExistingLabel();

    function setActiveChoice() {
      choiceButtons.forEach((btn) => {
        btn.classList.toggle('active', btn.dataset.existingPath === selectedPath);
      });
    }
    setActiveChoice();

    choiceButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        selectedPath = btn.dataset.existingPath || '';
        setActiveChoice();
      });
    });

    if (openExistingBtn && modalEl) {
      openExistingBtn.addEventListener('click', () => {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
      });
    }

    if (saveExistingBtn && existingInput) {
      saveExistingBtn.addEventListener('click', () => {
        if (!selectedPath) {
          return;
        }
        existingInput.value = selectedPath;
        updateExistingLabel();
        if (fileName) {
          fileName.textContent = `Using existing: ${selectedPath}`;
        }
        if (input) {
          input.value = '';
        }
        const modal = bootstrap.Modal.getInstance(modalEl);
        modal?.hide();
      });
    }
  });
</script>

<div class="modal fade" id="existingImageModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Select Existing Image</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php if (!empty($availableImages)): ?>
          <div class="existing-grid">
            <?php foreach ($availableImages as $img): ?>
              <button type="button" class="existing-choice text-start" data-existing-path="<?= htmlspecialchars($img) ?>">
                <div class="ratio ratio-16x9 mb-2">
                  <img src="<?= htmlspecialchars($img) ?>" alt="<?= basename($img) ?>" class="w-100 h-100 rounded" style="object-fit: cover;">
                </div>
                <div class="small text-muted"><?= htmlspecialchars(basename($img)) ?></div>
              </button>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-muted">No banner images found in /assets/images/banner.</div>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" data-save-existing <?= empty($availableImages) ? 'disabled' : '' ?>>Save</button>
      </div>
    </div>
  </div>
</div>
