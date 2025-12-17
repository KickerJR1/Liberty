<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$activeTab = $activeTab ?? 'photos';
  $photos = $photos ?? [];
  $albums = $albums ?? [];
  $categories = $categories ?? [];
  $editingPhoto = $editingPhoto ?? null;
  $editingAlbum = $editingAlbum ?? null;
  $editingCategory = $editingCategory ?? null;
  $filterAlbum = $filterAlbum ?? null;
  $filterCategory = $filterCategory ?? null;
  $filterStatus = $filterStatus ?? '';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 mb-1">Photo Library Admin</h1>
    <p class="text-muted mb-0">Manage albums, categories, and photos. Only Administrators, Pastors, and Secretaries can see this tool.</p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-secondary" href="/photos">
      Return
    </a>
    <a class="btn btn-outline-primary" href="/photos" target="_blank" rel="noopener">
      <i class="bi bi-box-arrow-up-right me-1"></i> View Member Gallery
    </a>
  </div>
</div>

<?php if (!empty($success)): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($success) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<style>
  .photos-nav-tabs .nav-link {
    background-color: #6c757d;
    color: #ffffff;
  }
  .photos-nav-tabs .nav-link.active {
    background-color: #ffffff;
    color: #000000;
  }
</style>
<ul class="nav nav-tabs mb-4 photos-nav-tabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $activeTab === 'photos' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-photos" type="button" role="tab">
      Photos
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $activeTab === 'albums' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-albums" type="button" role="tab">
      Albums
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $activeTab === 'categories' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-categories" type="button" role="tab">
      Categories
    </button>
  </li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade <?= $activeTab === 'photos' ? 'show active' : '' ?>" id="tab-photos" role="tabpanel">
    <div class="row g-4">
      <div class="col-xl-7">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h2 class="h5 mb-1">Photo Library</h2>
                <p class="text-muted mb-0">Filter, review, and moderate the uploaded photos.</p>
              </div>
            </div>
            <form class="row g-3 align-items-end mb-4" method="get" action="/admin/photos">
              <input type="hidden" name="tab" value="photos">
              <div class="col-md-4">
                <label class="form-label">Album</label>
                <select class="form-select" name="filter_album">
                  <option value="">All albums</option>
                  <?php foreach ($albums as $album): ?>
                    <option value="<?= (int)$album['id'] ?>" <?= (int)$filterAlbum === (int)$album['id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($album['title']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Category</label>
                <select class="form-select" name="filter_category">
                  <option value="">All categories</option>
                  <?php foreach ($categories as $category): ?>
                    <option value="<?= (int)$category['id'] ?>" <?= (int)$filterCategory === (int)$category['id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($category['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="filter_status">
                  <option value="">Any status</option>
                  <option value="1" <?= $filterStatus === '1' ? 'selected' : '' ?>>Visible</option>
                  <option value="0" <?= $filterStatus === '0' ? 'selected' : '' ?>>Hidden</option>
                </select>
              </div>
              <div class="col-md-1 text-end">
                <button type="submit" class="btn btn-primary w-100">
                  Go
                </button>
              </div>
            </form>
            <?php if (empty($photos)): ?>
              <div class="alert alert-info mb-0">
                No photos match the selected filters.
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table align-middle">
                  <thead>
                  <tr>
                    <th style="width:120px;">Preview</th>
                    <th>Details</th>
                    <th style="width:110px;">Status</th>
                    <th class="text-end" style="width:140px;">Actions</th>
                  </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($photos as $photo): ?>
                    <tr>
                      <td>
                        <?php if (!empty($photo['thumbnail_path'])): ?>
                          <img src="<?= htmlspecialchars($photo['thumbnail_path']) ?>" alt="<?= htmlspecialchars($photo['subject']) ?>" class="rounded border" style="width: 110px; height: 70px; object-fit: cover;">
                        <?php else: ?>
                          <div class="bg-light rounded text-center text-muted" style="width: 110px; height: 70px; line-height: 70px;">
                            <i class="bi bi-image"></i>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <div class="fw-semibold"><?= htmlspecialchars($photo['subject']) ?></div>
                        <?php if (!empty($photo['description'])): ?>
                          <div class="text-muted small mb-1"><?= htmlspecialchars(mb_strimwidth($photo['description'], 0, 90, 'â€¦')) ?></div>
                        <?php endif; ?>
                        <div class="small text-muted">
                          Album: <?= htmlspecialchars($photo['album_title'] ?? 'N/A') ?><br>
                          Category: <?= htmlspecialchars($photo['category_name'] ?? 'None') ?>
                        </div>
                      </td>
                      <td>
                        <?php if ((int)$photo['is_active'] === 1): ?>
                          <span class="badge bg-success">Visible</span>
                        <?php else: ?>
                          <span class="badge bg-secondary">Hidden</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-end">
                        <a href="/admin/photos/<?= (int)$photo['id'] ?>/edit?tab=photos" class="btn btn-sm btn-outline-primary me-1">
                          Edit
                        </a>
                        <form method="post" action="/admin/photos/<?= (int)$photo['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this photo?');">
                          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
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
      <div class="col-xl-5">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h5 mb-3"><?= $editingPhoto ? 'Edit Photo' : 'Upload New Photo' ?></h2>
            <?php if ($editingPhoto): ?>
              <div class="alert alert-warning d-flex align-items-center justify-content-between">
                <div>Editing photo #<?= (int)$editingPhoto['id'] ?></div>
                <a href="/admin/photos?tab=photos" class="btn btn-sm btn-outline-dark">Cancel</a>
              </div>
            <?php endif; ?>
            <?php if (empty($albums)): ?>
              <div class="alert alert-info mb-0">
                Create an album first before trying to add photos.
              </div>
            <?php else: ?>
              <form method="post" action="<?= $editingPhoto ? '/admin/photos/' . (int)$editingPhoto['id'] . '/update' : '/admin/photos' ?>" enctype="multipart/form-data">
                <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <div class="mb-3">
                  <label class="form-label">Album</label>
                  <select class="form-select" name="album_id" required>
                    <option value="">Select an album</option>
                    <?php foreach ($albums as $album): ?>
                      <option value="<?= (int)$album['id'] ?>"
                        <?= (int)($editingPhoto['album_id'] ?? 0) === (int)$album['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($album['title']) ?><?= (int)$album['is_active'] === 0 ? ' (hidden)' : '' ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Category <span class="text-muted">(optional)</span></label>
                  <select class="form-select" name="category_id">
                    <option value="">No category</option>
                    <?php foreach ($categories as $category): ?>
                      <option value="<?= (int)$category['id'] ?>"
                        <?= (int)($editingPhoto['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['name']) ?><?= (int)$category['is_active'] === 0 ? ' (hidden)' : '' ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Subject</label>
                  <input type="text" class="form-control" name="subject" maxlength="200" required value="<?= htmlspecialchars($editingPhoto['subject'] ?? '') ?>">
                </div>
                <div class="mb-3">
                  <label class="form-label">Description</label>
                  <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($editingPhoto['description'] ?? '') ?></textarea>
                </div>
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" id="photoVisible" name="is_active" value="1" <?= !isset($editingPhoto) || (int)($editingPhoto['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                  <label class="form-check-label" for="photoVisible">Visible to members</label>
                </div>
                <?php if ($editingPhoto): ?>
                  <div class="mb-3">
                    <label class="form-label">Replace photo (optional)</label>
                    <input class="form-control" type="file" name="photo" accept=".jpg,.jpeg,.png,.gif,.webp">
                    <div class="form-text">Upload a new file to replace the existing photo.</div>
                  </div>
                <?php else: ?>
                  <div class="mb-3">
                    <label class="form-label">Photos</label>
                    <div class="photo-dropzone border border-2 rounded text-center p-4 position-relative" data-dropzone style="border-style: dashed;">
                      <input type="file"
                             class="visually-hidden"
                             data-drop-input
                             name="photos[]"
                             accept=".jpg,.jpeg,.png,.gif,.webp"
                             multiple>
                      <div class="py-3">
                        <i class="bi bi-cloud-arrow-up fs-3 text-primary d-block mb-2"></i>
                        <p class="mb-1 fw-semibold">Drag &amp; drop photos here</p>
                        <p class="text-muted small mb-2">or</p>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-drop-select>
                          Browse Files
                        </button>
                        <p class="text-muted small mt-3 mb-0">You can select multiple photos at once.</p>
                      </div>
                    </div>
                    <div class="form-text">
                      JPG, PNG, GIF, or WEBP up to 12MB each. Subjects and descriptions apply to every uploaded file.
                    </div>
                    <ul class="list-group list-group-flush small d-none mt-3" data-drop-file-list></ul>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                      <span class="text-muted small" data-drop-empty>Drop or choose files to upload.</span>
                      <button type="button" class="btn btn-link btn-sm text-decoration-none d-none" data-drop-clear>Clear selection</button>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if ($editingPhoto && !empty($editingPhoto['thumbnail_path'])): ?>
                  <div class="mb-3">
                    <span class="text-muted small d-block mb-2">Current preview</span>
                    <img src="<?= htmlspecialchars($editingPhoto['thumbnail_path']) ?>" alt="" class="rounded border" style="width: 160px; height: 110px; object-fit: cover;">
                  </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary w-100"><?= $editingPhoto ? 'Update Photo' : 'Upload Photo' ?></button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade <?= $activeTab === 'albums' ? 'show active' : '' ?>" id="tab-albums" role="tabpanel">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h2 class="h5 mb-1">Albums</h2>
                <p class="text-muted mb-0">Albums group related events or seasons for members.</p>
              </div>
            </div>
            <?php if (empty($albums)): ?>
              <div class="alert alert-info mb-0">No albums yet.</div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table align-middle">
                  <thead>
                  <tr>
                    <th>Album</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                  </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($albums as $album): ?>
                    <tr>
                      <td>
                        <div class="fw-semibold"><?= htmlspecialchars($album['title']) ?></div>
                        <?php if (!empty($album['description'])): ?>
                          <div class="text-muted small"><?= htmlspecialchars(mb_strimwidth($album['description'], 0, 90, 'â€¦')) ?></div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ((int)$album['is_active'] === 1): ?>
                          <span class="badge bg-success">Visible</span>
                        <?php else: ?>
                          <span class="badge bg-secondary">Hidden</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-end">
                        <a href="/admin/photos/albums/<?= (int)$album['id'] ?>/edit?tab=albums" class="btn btn-sm btn-outline-primary me-1">Edit</a>
                        <form method="post" action="/admin/photos/albums/<?= (int)$album['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this album? Photos remain hidden.');">
                          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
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
      <div class="col-lg-5">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h5 mb-3"><?= $editingAlbum ? 'Edit Album' : 'Create Album' ?></h2>
            <?php if ($editingAlbum): ?>
              <div class="alert alert-warning d-flex justify-content-between">
                <div>Editing <?= htmlspecialchars($editingAlbum['title']) ?></div>
                <a href="/admin/photos?tab=albums" class="btn btn-sm btn-outline-dark">Cancel</a>
              </div>
            <?php endif; ?>
            <form method="post" action="<?= $editingAlbum ? '/admin/photos/albums/' . (int)$editingAlbum['id'] . '/update' : '/admin/photos/albums' ?>">
              <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
              <div class="mb-3">
                <label class="form-label">Title</label>
                <input type="text" class="form-control" name="title" maxlength="160" required value="<?= htmlspecialchars($editingAlbum['title'] ?? '') ?>">
              </div>
              <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($editingAlbum['description'] ?? '') ?></textarea>
              </div>
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="albumVisible" <?= !isset($editingAlbum) || (int)($editingAlbum['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                <label class="form-check-label" for="albumVisible">Visible in gallery</label>
              </div>
              <button type="submit" class="btn btn-primary w-100"><?= $editingAlbum ? 'Update Album' : 'Create Album' ?></button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade <?= $activeTab === 'categories' ? 'show active' : '' ?>" id="tab-categories" role="tabpanel">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h2 class="h5 mb-1">Categories</h2>
                <p class="text-muted mb-0">Label photos with colors for quick filtering.</p>
              </div>
            </div>
            <?php if (empty($categories)): ?>
              <div class="alert alert-info mb-0">No categories yet.</div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table align-middle">
                  <thead>
                  <tr>
                    <th>Name</th>
                    <th>Color</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                  </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($categories as $category): ?>
                    <tr>
                      <td>
                        <div class="fw-semibold"><?= htmlspecialchars($category['name']) ?></div>
                        <?php if (!empty($category['description'])): ?>
                          <div class="text-muted small"><?= htmlspecialchars(mb_strimwidth($category['description'], 0, 90, 'â€¦')) ?></div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="badge border" style="background-color: <?= htmlspecialchars($category['color_hex'] ?? '#6c757d') ?>;">&nbsp;</span>
                        <span class="small text-muted"><?= htmlspecialchars($category['color_hex'] ?? '') ?></span>
                      </td>
                      <td>
                        <?php if ((int)$category['is_active'] === 1): ?>
                          <span class="badge bg-success">Visible</span>
                        <?php else: ?>
                          <span class="badge bg-secondary">Hidden</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-end">
                        <a href="/admin/photos/categories/<?= (int)$category['id'] ?>/edit?tab=categories" class="btn btn-sm btn-outline-primary me-1">Edit</a>
                        <form method="post" action="/admin/photos/categories/<?= (int)$category['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this category? Photos keep their metadata.');">
                          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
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
      <div class="col-lg-5">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h2 class="h5 mb-3"><?= $editingCategory ? 'Edit Category' : 'Create Category' ?></h2>
            <?php if ($editingCategory): ?>
              <div class="alert alert-warning d-flex justify-content-between">
                <div>Editing <?= htmlspecialchars($editingCategory['name']) ?></div>
                <a href="/admin/photos?tab=categories" class="btn btn-sm btn-outline-dark">Cancel</a>
              </div>
            <?php endif; ?>
            <form method="post" action="<?= $editingCategory ? '/admin/photos/categories/' . (int)$editingCategory['id'] . '/update' : '/admin/photos/categories' ?>">
              <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
              <div class="mb-3">
                <label class="form-label">Name</label>
                <input type="text" class="form-control" name="name" maxlength="120" required value="<?= htmlspecialchars($editingCategory['name'] ?? '') ?>">
              </div>
              <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($editingCategory['description'] ?? '') ?></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label d-flex align-items-center gap-2">Color
                  <input type="color" name="color_hex" class="form-control form-control-color ms-2" value="<?= htmlspecialchars($editingCategory['color_hex'] ?? '#0d6efd') ?>">
                </label>
              </div>
              <div class="mb-3">
                <label class="form-label">Sort order</label>
                <input type="number" class="form-control" name="sort_order" value="<?= htmlspecialchars((string)($editingCategory['sort_order'] ?? 0)) ?>">
              </div>
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" id="categoryVisible" name="is_active" value="1" <?= !isset($editingCategory) || (int)($editingCategory['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                <label class="form-check-label" for="categoryVisible">Visible to members</label>
              </div>
              <button type="submit" class="btn btn-primary w-100"><?= $editingCategory ? 'Update Category' : 'Create Category' ?></button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
  .photo-dropzone {
    cursor: pointer;
    transition: border-color 0.2s ease, background-color 0.2s ease;
  }
  .photo-dropzone.is-dragover {
    border-color: #0d6efd !important;
    background-color: #f8fbff;
  }
</style>
<script>
  (function () {
    const dropzone = document.querySelector('[data-dropzone]');
    const input = dropzone ? dropzone.querySelector('[data-drop-input]') : null;
    if (!dropzone || !input) {
      return;
    }

    const fileList = document.querySelector('[data-drop-file-list]');
    const emptyMsg = document.querySelector('[data-drop-empty]');
    const clearBtn = document.querySelector('[data-drop-clear]');
    const selectBtn = document.querySelector('[data-drop-select]');
    const files = [];
    const supportsDataTransfer = typeof window.DataTransfer !== 'undefined';

    function syncInputFiles() {
      if (!supportsDataTransfer) {
        return;
      }
      const transfer = new DataTransfer();
      files.forEach((file) => transfer.items.add(file));
      input.files = transfer.files;
    }

    function updateFileList() {
      if (!fileList) {
        return;
      }
      fileList.innerHTML = '';
      if (!files.length) {
        fileList.classList.add('d-none');
        if (emptyMsg) {
            emptyMsg.classList.remove('d-none');
        }
        if (clearBtn) {
            clearBtn.classList.add('d-none');
        }
        return;
      }

      fileList.classList.remove('d-none');
      if (emptyMsg) {
        emptyMsg.classList.add('d-none');
      }
      if (clearBtn) {
        clearBtn.classList.remove('d-none');
      }

      files.forEach((file) => {
        const item = document.createElement('li');
        item.className = 'list-group-item d-flex justify-content-between align-items-center';
        const sizeKb = file.size ? Math.max(1, Math.round(file.size / 1024)) : 0;
        item.innerHTML = `
          <span class="text-truncate pe-3" style="max-width: 240px;">${file.name}</span>
          <span class="text-muted small">${sizeKb.toLocaleString()} KB</span>
        `;
        fileList.appendChild(item);
      });
    }

    function addFiles(list) {
      if (!list) {
        return;
      }
      if (!supportsDataTransfer) {
        return;
      }
      Array.from(list).forEach((file) => {
        if (file && file.size) {
          files.push(file);
        }
      });
      syncInputFiles();
      updateFileList();
    }

    function clearFiles() {
      files.length = 0;
      input.value = '';
      syncInputFiles();
      updateFileList();
    }

    dropzone.addEventListener('click', () => input.click());

    if (supportsDataTransfer) {
      dropzone.addEventListener('dragover', (event) => {
        event.preventDefault();
        dropzone.classList.add('is-dragover');
      });

      dropzone.addEventListener('dragleave', (event) => {
        if (event.target === dropzone) {
          dropzone.classList.remove('is-dragover');
        }
      });

      dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        dropzone.classList.remove('is-dragover');
        addFiles(event.dataTransfer.files);
      });

      input.addEventListener('change', (event) => {
        addFiles(event.target.files);
        input.value = '';
      });
    }

    if (selectBtn) {
      selectBtn.addEventListener('click', (event) => {
        event.preventDefault();
        input.click();
      });
    }

    if (clearBtn && supportsDataTransfer) {
      clearBtn.addEventListener('click', (event) => {
        event.preventDefault();
        clearFiles();
      });
    }

    if (supportsDataTransfer) {
      updateFileList();
    }
  })();
</script>
