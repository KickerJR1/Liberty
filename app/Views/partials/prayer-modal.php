<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for prayer-modal.
 */
$prayerToken = $csrfToken ?? ($_SESSION['_csrf_token'] ?? bin2hex(random_bytes(16)));
?>
<div class="modal fade" id="footerPrayerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Prayer Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="alert d-none" data-prayer-alert></div>
        <form data-prayer-form>
          <input type="hidden" name="_token" value="<?= htmlspecialchars($prayerToken) ?>">
          <div class="mb-3">
            <label class="form-label">Your Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Email (optional)</label>
              <input type="email" name="email" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone (optional)</label>
              <input type="text" name="phone" class="form-control">
            </div>
          </div>
          <div class="mt-3">
            <label class="form-label">Prayer Request</label>
            <textarea name="request" class="form-control" rows="4" required></textarea>
          </div>
          <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button class="btn btn-primary" data-prayer-submit>Send Request</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  (function () {
    const modalEl = document.getElementById('footerPrayerModal');
    if (!modalEl) return;
    const form = modalEl.querySelector('[data-prayer-form]');
    const alertBox = modalEl.querySelector('[data-prayer-alert]');
    const submitBtn = modalEl.querySelector('[data-prayer-submit]');
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      alertBox.classList.add('d-none');
      alertBox.classList.remove('alert-success', 'alert-danger');
      submitBtn.disabled = true;

      const formData = new FormData(form);
      const payload = {};
      formData.forEach((value, key) => { payload[key] = value; });

      fetch('/prayer-requests', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': window.csrfToken || formData.get('_token')
        },
        body: JSON.stringify(payload)
      })
      .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
      .then(({ ok, data }) => {
        if (!ok || data.success === false) {
          throw new Error(data.message || 'Unable to send request right now.');
        }
        form.reset();
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.hide();
      })
      .catch((err) => {
        alertBox.textContent = err.message;
        alertBox.classList.remove('d-none', 'alert-success');
        alertBox.classList.add('alert-danger');
      })
      .finally(() => {
        submitBtn.disabled = false;
      });
    });
  })();
</script>

