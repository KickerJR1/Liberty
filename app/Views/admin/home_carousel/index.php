<?php
?>
<div class="d-flex justify-content-end align-items-center mb-3">
  <a class="btn btn-outline-secondary" href="/"><i class="bi bi-house"></i> Home</a>
</div>

<div class="row gy-4">
  <div class="col-lg-7">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h4 class="mb-1">Home Page Carousel</h4>
            <p class="text-muted mb-0">Drag to reorder and manage all slides that appear on the home page.</p>
          </div>
          <span class="badge bg-info text-dark">Unlimited slides</span>
        </div>

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" class="mb-3" id="slidesForm">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <input type="hidden" name="action" value="reorder">
          <?php if (empty($slides)): ?>
            <div class="text-center text-muted py-4">No slides found.</div>
          <?php else: ?>
            <div class="list-group" id="slidesSortable">
              <?php foreach ($slides as $slide): ?>
                <div class="list-group-item d-flex align-items-center gap-3 slide-row" draggable="true" data-id="<?= (int)$slide['id'] ?>">
                  <span class="text-muted drag-handle" title="Drag to reorder" style="cursor:grab;"><i class="bi bi-grip-vertical fs-4"></i></span>
                  <div style="width:120px; flex-shrink:0;">
                    <img src="<?= htmlspecialchars($slide['image_path']) ?>" alt="<?= htmlspecialchars($slide['title'] ?? 'Slide') ?>"
                         class="img-fluid rounded" style="max-height:70px; object-fit:cover;">
                  </div>
                  <div class="flex-grow-1">
                    <div class="fw-semibold"><?= htmlspecialchars($slide['title'] ?: 'Untitled Slide') ?></div>
                    <?php if (!empty($slide['caption'])):
                      $captionPreview = strlen($slide['caption']) > 80
                        ? substr($slide['caption'], 0, 77) . '...'
                        : $slide['caption'];
                    ?>
                      <div class="text-muted small"><?= htmlspecialchars($captionPreview) ?></div>
                    <?php endif; ?>
                  </div>
                  <div class="text-nowrap">
                    <?php
                      $visibility = (int)($slide['is_active'] ?? 1);
                      if ($visibility === 3) {
                        $badge = ['Public-ONLY', 'bg-info text-dark'];
                      } elseif ($visibility === 2) {
                        $badge = ['Private', 'bg-warning text-dark'];
                      } elseif ($visibility === 0) {
                        $badge = ['Hidden', 'bg-secondary'];
                      } else {
                        $badge = ['Public', 'bg-success'];
                      }
                    ?>
                    <span class="badge <?= $badge[1] ?>"><?= $badge[0] ?></span>
                  </div>
                  <div class="ms-auto d-flex align-items-center gap-2">
                    <a href="?edit=<?= (int)$slide['id'] ?>" class="btn btn-sm btn-outline-primary">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-danger delete-slide-btn" data-id="<?= (int)$slide['id'] ?>">
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                  <input type="hidden" name="sort_order[<?= (int)$slide['id'] ?>]" value="<?= (int)$slide['sort_order'] ?>" class="sort-order-input">
                </div>
              <?php endforeach; ?>
            </div>
            <div class="text-end mt-3">
              <button class="btn btn-primary">Save Order</button>
            </div>
          <?php endif; ?>
        </form>
        <form method="POST" id="deleteSlideForm" class="d-none">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="">
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h4 class="mb-3"><?= $editing ? 'Edit Slide' : 'Add Slide' ?></h4>
        <form method="POST" enctype="multipart/form-data" id="slideEditForm">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editing['title'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Caption</label>
            <textarea name="caption" rows="3" class="form-control"><?= htmlspecialchars($editing['caption'] ?? '') ?></textarea>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Button Label</label>
              <input type="text" name="button_label" class="form-control" value="<?= htmlspecialchars($editing['button_label'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Button URL</label>
              <input type="text" name="button_url" class="form-control" value="<?= htmlspecialchars($editing['button_url'] ?? '') ?>">
            </div>
          </div>
          <div class="mb-3 mt-3">
            <label class="form-label">Slide Image</label>
            <div class="border rounded p-3 bg-light dropzone" id="imageDropzone" style="cursor:pointer;">
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                  <div class="fw-semibold mb-1">Drop an image here or click to browse</div>
                  <div class="text-muted small">JPG, PNG, GIF, WEBP</div>
                </div>
                <i class="bi bi-upload fs-4 text-muted"></i>
              </div>
              <input type="file" name="image" id="imageInput" class="form-control mt-3" accept=".jpg,.jpeg,.png,.gif,.webp" style="display:none;">
            </div>
            <div class="form-text">Recommended size: 1920x600. Uploading replaces the existing image.</div>
            <?php if (!empty($editing['image_path'])): ?>
              <img src="<?= htmlspecialchars($editing['image_path']) ?>" class="img-fluid rounded mt-2" alt="Current slide preview">
            <?php endif; ?>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Sort Order</label>
              <input type="number"
                     name="sort_order_single"
                     class="form-control"
                     value="<?= (int)($editing['sort_order'] ?? 0) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Visibility</label>
              <?php $visibility = (int)($editing['is_active'] ?? 1); ?>
              <select name="is_active" class="form-select">
                <option value="1" <?= $visibility === 1 ? 'selected' : '' ?>>Public</option>
                <option value="3" <?= $visibility === 3 ? 'selected' : '' ?>>Public-ONLY (guests only)</option>
                <option value="2" <?= $visibility === 2 ? 'selected' : '' ?>>Private (hidden from guests)</option>
                <option value="0" <?= $visibility === 0 ? 'selected' : '' ?>>Hidden</option>
              </select>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center mt-4">
            <a href="/admin/home-carousel" class="btn btn-link px-0">Reset</a>
            <button class="btn btn-primary"><?= $editing ? 'Update Slide' : 'Add Slide' ?></button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  (function() {
    const list = document.getElementById('slidesSortable');
    const form = document.getElementById('slidesForm');
    if (list && form) {
      let dragged = null;
      list.querySelectorAll('.slide-row').forEach(row => {
        row.addEventListener('dragstart', (e) => {
          dragged = row;
          row.classList.add('opacity-50');
          e.dataTransfer.effectAllowed = 'move';
        });
        row.addEventListener('dragend', () => {
          if (dragged) dragged.classList.remove('opacity-50');
          dragged = null;
        });
        row.addEventListener('dragover', (e) => {
          e.preventDefault();
          const target = row;
          const bounding = target.getBoundingClientRect();
          const offset = bounding.y + (bounding.height / 2);
          if (e.clientY - offset > 0) {
            target.after(dragged);
          } else {
            target.before(dragged);
          }
          updateOrderInputs();
        });
      });

      function updateOrderInputs() {
        list.querySelectorAll('.slide-row').forEach((row, idx) => {
          const input = row.querySelector('.sort-order-input');
          if (input) {
            input.value = idx + 1;
          }
        });
      }
      updateOrderInputs();
      form.addEventListener('submit', updateOrderInputs);
    }

    const dropzone = document.getElementById('imageDropzone');
    const fileInput = document.getElementById('imageInput');
    if (dropzone && fileInput) {
      const activate = () => dropzone.classList.add('border-primary');
      const deactivate = () => dropzone.classList.remove('border-primary');
      dropzone.addEventListener('click', () => fileInput.click());
      ['dragenter','dragover'].forEach(ev => dropzone.addEventListener(ev, (e) => {
        e.preventDefault();
        e.stopPropagation();
        activate();
      }));
      ['dragleave','drop'].forEach(ev => dropzone.addEventListener(ev, (e) => {
        e.preventDefault();
        e.stopPropagation();
        deactivate();
      }));
      dropzone.addEventListener('drop', (e) => {
        if (e.dataTransfer && e.dataTransfer.files.length) {
          fileInput.files = e.dataTransfer.files;
        }
      });
    }

    const deleteForm = document.getElementById('deleteSlideForm');
    document.querySelectorAll('.delete-slide-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        if (!id) return;
        if (!confirm('Delete this slide?')) return;
        if (deleteForm) {
          deleteForm.querySelector('input[name="id"]').value = id;
          deleteForm.submit();
        }
      });
    });
  })();
</script>
