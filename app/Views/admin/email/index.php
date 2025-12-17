<?php
?>
<div class="container py-5">
  <h2 class="mb-4 page-title">Send Email</h2>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <ul class="mb-0">
        <?php foreach ($errors as $err): ?>
          <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data" id="adminEmailForm">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="mb-3 row g-3 align-items-stretch">
          <div class="col-md-6 d-flex flex-column">
            <label class="form-label">Recipients</label>
            <div class="d-flex gap-2 mb-2">
              <button type="button" class="btn btn-sm btn-outline-primary" id="adminSelectAll">Select All</button>
              <button type="button" class="btn btn-sm btn-outline-secondary" id="adminClearAll">Clear All</button>
            </div>
            <select name="recipients[]" class="form-select email-multiselect" multiple size="8" required id="adminRecipientSelect">
              <?php foreach ($users as $user): ?>
                <option value="<?= $user['id'] ?>" <?= in_array($user['id'], $input['recipients'] ?? []) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($user['username'] . ' (' . $user['email'] . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Hold Ctrl/Cmd to select multiple recipients.</div>
          </div>
          <div class="col-md-6 d-flex flex-column" style="margin-top: 55px;">
            <label class="form-label">Roles</label>
            <select name="recipient_roles[]" class="form-select email-multiselect" multiple size="8" id="adminRoleSelect">
              <?php foreach ($roles as $role): ?>
                <option value="<?= (int)$role['id'] ?>" <?= in_array($role['id'], $input['recipient_roles'] ?? []) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($role['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Select one or more roles to email all users in those roles.</div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-control" value="<?= htmlspecialchars($input['subject'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Message</label>
          <textarea name="message" id="emailMessage" class="form-control" rows="12"><?= htmlspecialchars($input['message'] ?? '') ?></textarea>
          <div class="form-text">Use the editor to format text and insert images (drag & drop supported).</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Attachments</label>
          <input type="file" name="attachments[]" class="form-control" multiple>
          <div class="form-text">Optional. Attachments are sent with the email and erased afterwards.</div>
        </div>

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" id="isHtml" name="is_html" value="1" <?= (($input['is_html'] ?? 1) ? 'checked' : '') ?>>
          <label class="form-check-label" for="isHtml">Send as HTML</label>
        </div>

        <button class="btn btn-primary">Send Email</button>
      </form>
    </div>
  </div>
</div>
<script src="/assets/tinymce/tinymce.min.js?v=<?= filemtime(base_path('public/assets/tinymce/tinymce.min.js')) ?>"></script>
<script>
(function() {
  document.querySelectorAll('.email-multiselect').forEach((el) => {
    el.style.maxHeight = '220px';
    el.style.overflowY = 'auto';
  });
})();
(function(){
  const selectAll = document.getElementById('adminSelectAll');
  const clearAll = document.getElementById('adminClearAll');
  const select = document.getElementById('adminRecipientSelect');
  if (!select) return;

  const setSelected = (value) => {
    Array.from(select.options).forEach(option => option.selected = value);
  };

  if (selectAll) {
    selectAll.addEventListener('click', () => setSelected(true));
  }
  if (clearAll) {
    clearAll.addEventListener('click', () => setSelected(false));
  }
})();

document.addEventListener('DOMContentLoaded', function () {
  console.info('TinyMCE init starting… compatMode =', document.compatMode);
  if (document.compatMode !== 'CSS1Compat') {
    console.error('Page is in quirks mode; TinyMCE requires standards mode.');
  }
  if (typeof tinymce !== 'undefined' && document.compatMode === 'CSS1Compat') {
    tinymce.init({
      selector: '#emailMessage',
      base_url: '/assets/tinymce',
      suffix: '.min',
      plugins: 'lists link image table code autoresize',
      toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image | table | removeformat | code',
      menubar: false,
      branding: false,
      height: 420,
      convert_urls: false,
      paste_data_images: true,
      images_file_types: 'jpeg,jpg,png,gif,webp',
      automatic_uploads: false,
      init_instance_callback: () => console.info('TinyMCE initialized on #emailMessage'),
      images_upload_handler: (blobInfo, success, failure) => {
        const reader = new FileReader();
        reader.onload = () => success(reader.result);
        reader.onerror = () => failure('Unable to read image');
        reader.readAsDataURL(blobInfo.blob());
      }
    });
  } else {
    console.error('TinyMCE failed to load.');
  }

  const emailForm = document.getElementById('adminEmailForm');
  if (emailForm) {
    emailForm.addEventListener('submit', function (event) {
      if (window.tinymce) {
        tinymce.triggerSave();
      }
      const editorField = document.getElementById('emailMessage');
      if (editorField && editorField.value.trim() === '') {
        event.preventDefault();
        alert('Please enter a message before sending.');
      }
    });
  }
});
</script>


