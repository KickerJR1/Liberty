<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
/** @var array $albums */
  /** @var array $categories */
  /** @var array $photos */
  /** @var array $uploadInput */
  $albums = $albums ?? [];
  $categories = $categories ?? [];
  $photos = $photos ?? [];
  $albumCounts = $albumCounts ?? [];
  $albumCovers = $albumCovers ?? [];
  $selectedAlbum = $selectedAlbum ?? null;
  $selectedCategory = $selectedCategory ?? null;
  $uploadInput = $uploadInput ?? [
    'album_id' => null,
    'category_id' => null,
    'subject' => '',
    'description' => '',
  ];
  $showPhotoAdmin = false;
  if (!empty($currentUser)) {
    $userId = (int)$currentUser['id'];
    $userRoles = array_map('trim', (array)$auth->getUserRoles($userId));
    $normalizedRoles = array_map('strtolower', $userRoles);
    $allowedRoles = ['administrator', 'elevated_role', 'pastor', 'photo_admin', 'secretary'];
    $showPhotoAdmin = !empty(array_intersect($normalizedRoles, $allowedRoles));
  }
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
  <div class="d-flex flex-wrap align-items-start gap-3">
    <div>
      <h1 class="h3 mb-1">Church Photo Albums</h1>
      <p class="text-muted mb-0">Browse member photos, share new memories, and download selected moments. Only signed-in members can view this gallery.</p>
    </div>
    <?php if ($showPhotoAdmin): ?>
      <a href="/admin/photos" class="btn btn-outline-primary btn-sm mt-1">Photo Admin</a>
    <?php endif; ?>
  </div>
  <div class="text-end">
    <div class="badge bg-light text-dark">Max 10 photos per download</div>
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
<?php if (!empty($downloadError)): ?>
  <div class="alert alert-warning alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($downloadError) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <form class="row g-3 align-items-end" method="get" action="/photos">
          <div class="col-md-5">
            <label for="filterAlbum" class="form-label mb-1">Album</label>
            <select class="form-select" id="filterAlbum" name="album">
              <option value="">All albums</option>
              <?php foreach ($albums as $album): ?>
                <option value="<?= (int)$album['id'] ?>" <?= (int)$selectedAlbum === (int)$album['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($album['title']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label for="filterCategory" class="form-label mb-1">Category</label>
            <select class="form-select" id="filterCategory" name="category">
              <option value="">All categories</option>
              <?php foreach ($categories as $category): ?>
                <option value="<?= (int)$category['id'] ?>" <?= (int)$selectedCategory === (int)$category['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($category['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 text-end">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
            <a class="btn btn-link btn-sm mt-1 p-0" href="/photos">Clear filters</a>
          </div>
        </form>
      </div>
    </div>

    <form method="post" action="/photos/download" data-download-form>
      <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
          <h2 class="h5 mb-1">Album Photos</h2>
          <p class="text-muted mb-0">Select up to 10 photos to create a temporary zip download. Files are removed immediately after download.</p>
        </div>
        <div class="text-end">
          <div class="small text-muted mb-1">
            Selected: <span data-selection-count>0</span> / 10
          </div>
          <div class="btn-group">
            <button type="submit" class="btn btn-primary" disabled data-download-btn>Download Selected</button>
            <button type="button" class="btn btn-outline-secondary" data-clear-selection>Clear</button>
          </div>
        </div>
      </div>
      <div class="alert alert-warning d-none" data-selection-warning>
        You can include up to 10 photos per zip download.
      </div>

      <?php if (empty($photos)): ?>
        <div class="alert alert-info">
          No photos match the current filters. Be the first to add one!
        </div>
      <?php else: ?>
        <div class="row g-3" data-photo-grid>
          <?php foreach ($photos as $photo): ?>
            <div class="col-md-6 col-xl-4">
              <div class="card h-100 shadow-sm position-relative">
                <label class="form-check m-0 position-absolute top-0 start-0 ms-2 mt-2 bg-white rounded px-2 py-1 small fw-semibold">
                  <input class="form-check-input me-1" type="checkbox" value="<?= (int)$photo['id'] ?>" name="photo_ids[]" data-photo-checkbox>
                  Select
                </label>
                <?php $fullPath = $photo['optimized_path'] ?? $photo['thumbnail_path'] ?? ''; ?>
                <img src="<?= htmlspecialchars($photo['thumbnail_path'] ?? $photo['optimized_path'] ?? '') ?>"
                     class="card-img-top"
                     alt="<?= htmlspecialchars($photo['subject']) ?>"
                     data-full-image="<?= htmlspecialchars($fullPath) ?>"
                     style="height: 190px; object-fit: cover; cursor: pointer;">
                <div class="card-body">
                  <h3 class="h6 mb-1"><?= htmlspecialchars($photo['subject']) ?></h3>
                  <?php if (!empty($photo['description'])): ?>
                    <p class="text-muted mb-2 small"><?= htmlspecialchars($photo['description']) ?></p>
                  <?php endif; ?>
                  <div class="d-flex flex-wrap gap-2 align-items-center small">
                    <span class="badge bg-light text-dark border">
                      <?= htmlspecialchars($photo['album_title'] ?? 'Album') ?>
                    </span>
                    <?php if (!empty($photo['category_name'])): ?>
                      <span class="badge" style="background-color: <?= htmlspecialchars($photo['color_hex'] ?? '#0d6efd') ?>;">
                        <?= htmlspecialchars($photo['category_name']) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </form>
  </div>
  <div class="col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h5">Share a Photo</h2>
        <p class="text-muted small mb-4">Upload a JPG, PNG, GIF, or WEBP photo up to 12MB. The system optimizes it for the gallery and creates a thumbnail automatically.</p>
        <?php if (empty($albums)): ?>
          <div class="alert alert-info mb-0">
            Albums have not been created yet. Please contact the administrator to add an album before uploading photos.
          </div>
        <?php else: ?>
          <form method="post" action="/photos" enctype="multipart/form-data" data-upload-form>
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="mb-3">
              <label for="uploadAlbum" class="form-label">Album</label>
              <select class="form-select" id="uploadAlbum" name="album_id" required>
                <option value="">Choose an album</option>
                <?php foreach ($albums as $album): ?>
                  <option value="<?= (int)$album['id'] ?>" <?= (int)$uploadInput['album_id'] === (int)$album['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($album['title']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label for="uploadCategory" class="form-label">Category <span class="text-muted">(optional)</span></label>
              <select class="form-select" id="uploadCategory" name="category_id">
                <option value="">No category</option>
                <?php foreach ($categories as $category): ?>
                  <option value="<?= (int)$category['id'] ?>" <?= (int)$uploadInput['category_id'] === (int)$category['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($category['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label for="uploadSubject" class="form-label">Who or what is in the photo?</label>
              <input type="text" class="form-control" id="uploadSubject" name="subject" maxlength="200" required value="<?= htmlspecialchars($uploadInput['subject'] ?? '') ?>">
            </div>
            <div class="mb-3">
              <label for="uploadDescription" class="form-label">Details <span class="text-muted">(optional)</span></label>
              <textarea class="form-control" id="uploadDescription" name="description" rows="3" placeholder="Share where the photo was taken or other context."><?= htmlspecialchars($uploadInput['description'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
              <label for="uploadFile" class="form-label">Photo file</label>
              <input class="form-control" type="file" id="uploadFile" name="photo" accept=".jpg,.jpeg,.png,.gif,.webp" required>
              <div class="form-text">Maximum size 12MB.</div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Upload Photo</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="card shadow-sm mt-4">
      <div class="card-body">
        <h2 class="h6 mb-3">Albums Overview</h2>
        <?php if (empty($albums)): ?>
          <p class="text-muted mb-0">Albums will appear here once an administrator creates them.</p>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($albums as $album): ?>
              <?php $albumId = (int)$album['id']; ?>
              <div class="list-group-item">
                <div class="d-flex align-items-start">
                  <?php $cover = $albumCovers[$albumId]['thumbnail_path'] ?? null; ?>
                  <?php if ($cover): ?>
                    <img src="<?= htmlspecialchars($cover) ?>" alt="<?= htmlspecialchars($album['title']) ?>" class="rounded me-3" style="width: 64px; height: 64px; object-fit: cover;">
                  <?php else: ?>
                    <div class="bg-light rounded me-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                      <i class="bi bi-image text-muted fs-4"></i>
                    </div>
                  <?php endif; ?>
                  <div>
                    <div class="fw-semibold"><?= htmlspecialchars($album['title']) ?></div>
                    <?php if (!empty($album['description'])): ?>
                      <div class="text-muted small mb-1"><?= htmlspecialchars(mb_strimwidth($album['description'], 0, 80, 'â€¦')) ?></div>
                    <?php endif; ?>
                    <div class="small text-muted"><?= (int)($albumCounts[$albumId] ?? 0) ?> photo(s)</div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div id="photoOverlay" class="position-fixed top-0 start-0 w-100 h-100 d-none" style="background: rgba(0,0,0,0.85); z-index: 1050;">
  <button type="button"
          aria-label="Close photo"
          class="btn p-0 border-0 position-absolute text-white"
          style="top: 20px; right: 20px; font-size: 30px; background: rgba(0,0,0,0.35); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; line-height: 1;"
          data-photo-overlay-close>&times;</button>
  <div class="w-100 h-100 d-flex align-items-center justify-content-center p-3">
    <img src="" alt="Selected photo" style="max-width: 100%; max-height: 100%; object-fit: contain;" data-photo-overlay-img>
  </div>
</div>

<script>
  (function () {
    const MAX_SELECTION = 10;
    const form = document.querySelector('[data-download-form]');
    if (!form) {
      return;
    }
    const checkboxes = form.querySelectorAll('[data-photo-checkbox]');
    const downloadBtn = form.querySelector('[data-download-btn]');
    const clearBtn = form.querySelector('[data-clear-selection]');
    const counter = form.querySelector('[data-selection-count]');
    const warning = form.querySelector('[data-selection-warning]');

    function updateState() {
      let count = 0;
      checkboxes.forEach((box) => {
        if (box.checked) {
          count += 1;
        }
      });
      if (counter) {
        counter.textContent = String(count);
      }
      if (downloadBtn) {
        downloadBtn.disabled = count === 0;
      }
    }

    checkboxes.forEach((box) => {
      box.addEventListener('change', () => {
        const checked = Array.from(checkboxes).filter((cb) => cb.checked);
        if (checked.length > MAX_SELECTION) {
          box.checked = false;
          if (warning) {
            warning.classList.remove('d-none');
            clearTimeout(warning._timeoutId);
            warning._timeoutId = setTimeout(() => warning.classList.add('d-none'), 2500);
          }
          updateState();
          return;
        }
        updateState();
      });
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        checkboxes.forEach((box) => {
          box.checked = false;
        });
        updateState();
        if (warning) {
          warning.classList.add('d-none');
        }
      });
    }

    updateState();
  })();

  (function () {
    const overlay = document.getElementById('photoOverlay');
    if (!overlay) {
      return;
    }
    const overlayImg = overlay.querySelector('[data-photo-overlay-img]');
    const overlayClose = overlay.querySelector('[data-photo-overlay-close]');
    const images = document.querySelectorAll('[data-full-image]');

    function hideOverlay() {
      overlay.classList.add('d-none');
      if (overlayImg) {
        overlayImg.src = '';
      }
    }

    function showOverlay(src) {
      if (!src || !overlayImg) {
        return;
      }
      overlayImg.src = src;
      overlay.classList.remove('d-none');
    }

    images.forEach((img) => {
      img.addEventListener('click', () => {
        const full = img.getAttribute('data-full-image') || img.getAttribute('src');
        showOverlay(full);
      });
    });

    if (overlayClose) {
      overlayClose.addEventListener('click', hideOverlay);
    }
    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) {
        hideOverlay();
      }
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !overlay.classList.contains('d-none')) {
        hideOverlay();
      }
    });
  })();
</script>

