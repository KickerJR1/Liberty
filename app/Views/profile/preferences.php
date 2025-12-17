<?php
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h2 class="mb-1">Accessibility & Personalization</h2>
      <p class="text-muted mb-0">Tune colors, typography, and Section 508 helpers for your account only.</p>
    </div>
    <a href="/profile" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left"></i> Back to Profile
    </a>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form method="POST" class="row g-4">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        <div class="col-12">
          <h5 class="mb-2">Color & Typography</h5>
          <p class="text-muted small">Provide custom colors or leave blank to fall back to the site defaults.</p>
        </div>
        <div class="col-md-4">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="custom_colors" name="custom_colors" value="1" <?= !empty($appearance['custom_colors']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="custom_colors">Use custom colors</label>
            <div class="form-text">When disabled, the site default palette is used everywhere.</div>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Background Color</label>
          <input type="color" name="background_color" class="form-control form-control-color"
                 data-custom-color
                 value="<?= htmlspecialchars($appearance['background_color'] ?? '#ffffff') ?>"
                 title="Pick a readable background color">
        </div>
        <div class="col-md-4">
          <label class="form-label">Font Color</label>
          <input type="color" name="font_color" class="form-control form-control-color"
                 data-custom-color
                 value="<?= htmlspecialchars($appearance['font_color'] ?? '#000000') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Base Font Size <span class="text-muted small">(14-26px)</span></label>
          <input type="number" min="14" max="26" name="font_size" class="form-control"
                 value="<?= htmlspecialchars((string)($appearance['font_size'] ?? 16)) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Preferred Font Family</label>
          <select name="font_family" class="form-select">
            <?php foreach ($fontOptions as $value => $label): ?>
              <option value="<?= htmlspecialchars($value) ?>" <?= ($appearance['font_family'] ?? 'inherit') === $value ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Line Height</label>
          <input type="range" class="form-range" min="12" max="25" step="1" name="line_height"
                 value="<?= (int)round(($appearance['line_height'] ?? 1.5) * 10) ?>"
                 oninput="document.getElementById('lineHeightValue').textContent = (this.value / 10).toFixed(1)">
          <div class="text-muted small">Current: <span id="lineHeightValue"><?= number_format((float)($appearance['line_height'] ?? 1.5), 1) ?></span></div>
        </div>

        <div class="col-12">
          <h5 class="mb-2">Section 508 Assistive Features</h5>
          <p class="text-muted small mb-3">Toggle the tools you need. These settings only affect your view of the site.</p>
        </div>
        <div class="col-md-6">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="high_contrast" name="high_contrast" value="1" <?= !empty($appearance['high_contrast']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="high_contrast">High contrast theme</label>
            <div class="form-text">Forces black background with light text for maximum contrast.</div>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="highlight_links" name="highlight_links" value="1" <?= !empty($appearance['highlight_links']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="highlight_links">Underline and bold links</label>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="extra_spacing" name="extra_spacing" value="1" <?= !empty($appearance['extra_spacing']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="extra_spacing">Increase letter & paragraph spacing</label>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="dyslexic_font" name="dyslexic_font" value="1" <?= !empty($appearance['dyslexic_font']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="dyslexic_font">Readability-friendly font</label>
            <div class="form-text">Switches to Atkinson Hyperlegible, designed for visual clarity.</div>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="reduce_motion" name="reduce_motion" value="1" <?= !empty($appearance['reduce_motion']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="reduce_motion">Reduce motion & animation</label>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="show_focus_outline" name="show_focus_outline" value="1" <?= !empty($appearance['show_focus_outline']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="show_focus_outline">Highlight keyboard focus</label>
          </div>
        </div>

        <div class="col-12 text-end">
          <button class="btn btn-primary">
            <i class="bi bi-save2"></i> Save Preferences
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  (function () {
    const toggle = document.getElementById('custom_colors');
    if (!toggle) {
      return;
    }
    const swatches = document.querySelectorAll('[data-custom-color]');
    const updateState = () => {
      const enabled = toggle.checked;
      swatches.forEach((input) => {
        input.disabled = !enabled;
        input.classList.toggle('opacity-50', !enabled);
      });
    };
    toggle.addEventListener('change', updateState);
    updateState();
  })();
</script>


