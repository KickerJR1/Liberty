<?php
?>
<div class="row justify-content-center">
  <div class="col-lg-10">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h4 class="mb-1">Welcome Band Content</h4>
            <p class="text-muted mb-0">Update the photos, captions, and invitation text that appear beneath the carousel.</p>
          </div>
          <span class="badge bg-primary text-uppercase">Home Page</span>
        </div>

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <div class="mb-4">
            <label class="form-label">Section Background Color</label>
            <input type="color"
                   class="form-control form-control-color"
                   name="section_bg_color"
                   value="<?= htmlspecialchars($record['section_bg_color'] ?? '#f8f9fa') ?>"
                   title="Choose a background color">
          </div>
          <div class="row g-4">
            <div class="col-lg-4">
              <div class="border rounded p-3 h-100">
                <h5 class="mb-3">Left Photo (Pastor)</h5>
                <?php if (!empty($record['left_image_path'])): ?>
                  <img src="<?= htmlspecialchars($record['left_image_path']) ?>" alt="Left preview" class="img-fluid rounded mb-3">
                <?php endif; ?>
                <div class="mb-3">
                  <label class="form-label">Upload New Image</label>
                  <input type="file" name="left_image" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp">
                </div>
                <div class="mb-0">
                  <label class="form-label">Caption</label>
                  <input type="text" name="left_caption" class="form-control" value="<?= htmlspecialchars($record['left_caption'] ?? '') ?>">
                </div>
                <div class="row g-2 mt-3">
                  <div class="col-6">
                    <label class="form-label">Caption Background</label>
                    <input type="color" class="form-control form-control-color" name="left_caption_bg_color" value="<?= htmlspecialchars($record['left_caption_bg_color'] ?? '#000000') ?>">
                  </div>
                  <div class="col-6">
                    <label class="form-label">Caption Text</label>
                    <input type="color" class="form-control form-control-color" name="left_caption_text_color" value="<?= htmlspecialchars($record['left_caption_text_color'] ?? '#ffffff') ?>">
                  </div>
                </div>
                <div class="mt-3">
                  <label class="form-label">Caption Font</label>
                  <select name="left_caption_font" class="form-select">
                    <?php foreach ($fontOptions as $fontValue => $fontLabel): ?>
                      <option value="<?= htmlspecialchars($fontValue) ?>" <?= ($record['left_caption_font'] ?? 'inherit') === $fontValue ? 'selected' : '' ?>>
                        <?= htmlspecialchars($fontLabel) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mt-3">
                  <label class="form-label">Photo Style</label>
                  <select name="left_photo_shape" class="form-select">
                    <?php foreach ($photoShapeOptions as $shapeValue => $shapeLabel): ?>
                      <option value="<?= htmlspecialchars($shapeValue) ?>" <?= ($record['left_photo_shape'] ?? 'rounded') === $shapeValue ? 'selected' : '' ?>>
                        <?= htmlspecialchars($shapeLabel) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="border rounded p-3 h-100">
                <h5 class="mb-3">Invitation Text</h5>
                <textarea name="body_text" rows="10" class="form-control" required><?= htmlspecialchars($record['body_text'] ?? '') ?></textarea>
                <small class="text-muted">This text displays between the two portraits.</small>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="border rounded p-3 h-100">
                <h5 class="mb-3">Right Photo (Youth Pastor)</h5>
                <?php if (!empty($record['right_image_path'])): ?>
                  <img src="<?= htmlspecialchars($record['right_image_path']) ?>" alt="Right preview" class="img-fluid rounded mb-3">
                <?php endif; ?>
                <div class="mb-3">
                  <label class="form-label">Upload New Image</label>
                  <input type="file" name="right_image" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp">
                </div>
                <div class="mb-0">
                  <label class="form-label">Caption</label>
                  <input type="text" name="right_caption" class="form-control" value="<?= htmlspecialchars($record['right_caption'] ?? '') ?>">
                </div>
                <div class="row g-2 mt-3">
                  <div class="col-6">
                    <label class="form-label">Caption Background</label>
                    <input type="color" class="form-control form-control-color" name="right_caption_bg_color" value="<?= htmlspecialchars($record['right_caption_bg_color'] ?? '#000000') ?>">
                  </div>
                  <div class="col-6">
                    <label class="form-label">Caption Text</label>
                    <input type="color" class="form-control form-control-color" name="right_caption_text_color" value="<?= htmlspecialchars($record['right_caption_text_color'] ?? '#ffffff') ?>">
                  </div>
                </div>
                <div class="mt-3">
                  <label class="form-label">Caption Font</label>
                  <select name="right_caption_font" class="form-select">
                    <?php foreach ($fontOptions as $fontValue => $fontLabel): ?>
                      <option value="<?= htmlspecialchars($fontValue) ?>" <?= ($record['right_caption_font'] ?? 'inherit') === $fontValue ? 'selected' : '' ?>>
                        <?= htmlspecialchars($fontLabel) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mt-3">
                  <label class="form-label">Photo Style</label>
                  <select name="right_photo_shape" class="form-select">
                    <?php foreach ($photoShapeOptions as $shapeValue => $shapeLabel): ?>
                      <option value="<?= htmlspecialchars($shapeValue) ?>" <?= ($record['right_photo_shape'] ?? 'rounded') === $shapeValue ? 'selected' : '' ?>>
                        <?= htmlspecialchars($shapeLabel) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>
          </div>
          <div class="text-end mt-4">
            <button class="btn btn-primary btn-lg">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>


