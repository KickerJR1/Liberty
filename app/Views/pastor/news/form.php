<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for form.
 */
$isEdit = !empty($input['id']);
$csrf = $csrfToken ?? ($csrf ?? '');
$title = $input['title'] ?? '';
$body = $input['body'] ?? '';
$excerpt = $input['excerpt'] ?? '';
$authorId = $input['author_id'] ?? ($currentUser['id'] ?? 0);
$existingImage = $input['image_path'] ?? ($input['existing_image'] ?? '');
$isPublished = !empty($input['is_published']);
?>
<div class="card shadow-sm">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="mb-0"><?= $isEdit ? 'Edit News' : 'Add News' ?></h4>
      <a href="/pastor/news" class="btn btn-outline-secondary btn-sm">Back to News</a>
    </div>
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger" role="alert" aria-live="assertive"><?= htmlspecialchars($error) ?></div>
    <?php elseif (!empty($success)): ?>
      <div class="alert alert-success" role="status" aria-live="polite"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf) ?>">
      <div class="mb-3">
        <label class="form-label d-flex align-items-center gap-2" id="publishStatusText">
          Status:
          <span class="badge <?= $isPublished ? 'bg-success' : 'bg-danger' ?>" data-publish-status-label>
            <?= $isPublished ? 'Published' : 'Unpublished' ?>
          </span>
        </label>
        <div class="form-check form-switch publish-switch">
          <input class="form-check-input <?= $isPublished ? 'is-published' : 'is-unpublished' ?>"
                 type="checkbox"
                 role="switch"
                 id="publishSwitch"
                 name="is_published"
                 value="1"
                 <?= $isPublished ? 'checked' : '' ?>
                 data-publish-toggle
                 aria-describedby="publishStatusText">
          <label class="form-check-label fw-semibold" for="publishSwitch" data-publish-toggle-label>
            <?= $isPublished ? 'Published' : 'Unpublished' ?>
          </label>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="newsTitle">Title</label>
        <input type="text" id="newsTitle" name="title" class="form-control" maxlength="200" value="<?= htmlspecialchars($title) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="newsAuthor">Author</label>
        <select name="author_id" id="newsAuthor" class="form-select" required>
          <option value="">Select author</option>
          <?php foreach ($pastors as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= (int)$authorId === (int)$p['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($p['username']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Secretaries/Administrators can post on behalf of a pastor.</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="newsExcerpt">Excerpt (optional)</label>
        <textarea name="excerpt" id="newsExcerpt" class="form-control" rows="2" maxlength="300"><?= htmlspecialchars($excerpt) ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label" for="newsBody">Content</label>
        <textarea name="body" id="newsBody" class="form-control" rows="10" data-wysiwyg aria-describedby="newsBodyHelp"><?= htmlspecialchars($body) ?></textarea>
        <small id="newsBodyHelp" class="form-text text-muted">Use the formatting toolbar to style the article content.</small>
      </div>
      <div class="mb-3">
        <label class="form-label">Image (optional)</label>
        <input type="file" name="image" class="form-control" accept="image/*">
        <?php if ($existingImage): ?>
          <input type="hidden" name="existing_image" value="<?= htmlspecialchars($existingImage) ?>">
          <div class="mt-2">
            <img src="<?= htmlspecialchars($existingImage) ?>" alt="Current image" style="max-width:160px; border-radius:4px;">
          </div>
        <?php else: ?>
          <div class="form-text">If omitted, the default image is used.</div>
        <?php endif; ?>
      </div>
      <button class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Save Article' ?></button>
    </form>
  </div>
</div>

<style>
  .publish-switch .form-check-input {
    width: 3.5rem;
    height: 1.5rem;
    cursor: pointer;
  }
  .publish-switch .form-check-input.is-published {
    background-color: #28a745;
    border-color: #28a745;
  }
  .publish-switch .form-check-input.is-unpublished {
    background-color: #dc3545;
    border-color: #dc3545;
  }
</style>

<script src="/assets/tinymce/tinymce.min.js?v=<?= filemtime(base_path('public/assets/tinymce/tinymce.min.js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const toggle = document.querySelector('[data-publish-toggle]');
  const label = document.querySelector('[data-publish-toggle-label]');
  const statusBadge = document.querySelector('[data-publish-status-label]');
  const updateToggleState = () => {
    if (!toggle || !label || !statusBadge) return;
    const isOn = toggle.checked;
    toggle.classList.toggle('is-published', isOn);
    toggle.classList.toggle('is-unpublished', !isOn);
    label.textContent = isOn ? 'Published' : 'Unpublished';
    statusBadge.textContent = isOn ? 'Published' : 'Unpublished';
    statusBadge.classList.toggle('bg-success', isOn);
    statusBadge.classList.toggle('bg-danger', !isOn);
  };
  toggle?.addEventListener('change', updateToggleState);
  updateToggleState();

  if (window.tinymce) {
    tinymce.init({
      selector: '[data-wysiwyg]',
      base_url: '/assets/tinymce',
      suffix: '.min',
      license_key: 'gpl',
      menubar: false,
      plugins: 'link lists table image code',
      toolbar: 'undo redo | bold italic underline | alignleft aligncenter alignright | bullist numlist | link table | removeformat code',
      height: 420,
      branding: false,
    });
  } else {
    console.error('TinyMCE failed to load.');
  }
  const form = document.querySelector('form[method="POST"]');
  if (form) {
    form.noValidate = true;
    form.addEventListener('submit', function (event) {
      if (window.tinymce) {
        tinymce.triggerSave();
      }
      const bodyField = document.querySelector('textarea[name="body"]');
      if (bodyField && bodyField.value.trim() === '') {
        event.preventDefault();
        alert('Content is required.');
        bodyField.focus();
      }
    });
  }
});
</script>

