<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Contact Center</h2>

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
  <?php else: ?>
    <div class="alert alert-info">Send email to an individual or select a group to reach everyone at once.</div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form method="POST" action="/contact/send">
        <div class="mb-3">
          <label class="form-label">Send To Group</label>
          <select name="group" class="form-select">
            <option value="">-- Select Group --</option>
            <?php foreach ($groups as $key => $label): ?>
              <option value="<?= $key ?>" <?= (($input['group'] ?? '') === $key) ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Optional. If selected, individual recipients are ignored.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Or Select Individuals</label>
          <div class="d-flex gap-2 mb-2">
            <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllUsers">Select All</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllUsers">Clear All</button>
          </div>
          <select name="recipients[]" class="form-select" multiple size="6" id="recipientSelect">
            <?php foreach ($users as $user): ?>
              <option value="<?= $user['id'] ?>" <?= in_array($user['id'], (array)($input['recipients'] ?? []), true) ? 'selected' : '' ?>>
                <?= htmlspecialchars($user['username'] . ' (' . $user['email'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Hold Ctrl/Cmd to select multiple. Leave blank if sending to a group.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-control" value="<?= htmlspecialchars($input['subject'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Message</label>
          <textarea name="message" class="form-control" rows="8" required><?= htmlspecialchars($input['message'] ?? '') ?></textarea>
        </div>

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" id="isHtml" name="is_html" value="1" <?= (($input['is_html'] ?? 1) ? 'checked' : '') ?>>
          <label class="form-check-label" for="isHtml">Send as HTML</label>
        </div>

        <button class="btn btn-primary">Send Message</button>
      </form>
    </div>
  </div>
</div>
<script>
(function(){
  const selectAllBtn = document.getElementById('selectAllUsers');
  const clearAllBtn = document.getElementById('clearAllUsers');
  const select = document.getElementById('recipientSelect');
  if (!select) return;

  function setAllSelected(value) {
    Array.from(select.options).forEach(option => {
      option.selected = value;
    });
  }

  if (selectAllBtn) {
    selectAllBtn.addEventListener('click', () => setAllSelected(true));
  }
  if (clearAllBtn) {
    clearAllBtn.addEventListener('click', () => setAllSelected(false));
  }
})();
</script>


