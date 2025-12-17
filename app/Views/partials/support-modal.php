<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for support-modal.
 */
$supportToken = $csrfToken ?? ($_SESSION['_csrf_token'] ?? bin2hex(random_bytes(16)));
?>
<div class="modal fade" id="supportRequestModal" tabindex="-1" aria-labelledby="supportRequestModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="supportRequestModalLabel">Contact Support</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-success d-none" id="supportSuccess">Your request was sent.</div>
        <div class="alert alert-danger d-none" id="supportError"></div>
        <form id="supportRequestForm">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($supportToken) ?>">
          <div class="mb-3">
            <label class="form-label">Your Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Your Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Details</label>
            <textarea name="message" class="form-control" rows=4 required></textarea>
          </div>
          <button type="submit" class="btn btn-primary w-100" id="supportSubmitBtn">Send</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  (function () {
    const form = document.getElementById('supportRequestForm');
    if (!form) return;
    const success = document.getElementById('supportSuccess');
    const errorBox = document.getElementById('supportError');
    const submitBtn = document.getElementById('supportSubmitBtn');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      success.classList.add('d-none');
      errorBox.classList.add('d-none');
      submitBtn.disabled = true;
      const formData = new FormData(form);
      fetch('/support/request', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(r => r.json())
      .then(data => {
        if (data.success) {
          success.classList.remove('d-none');
          form.reset();
        } else {
          throw new Error(data.error || 'Unable to send request right now.');
        }
      })
      .catch(err => {
        errorBox.textContent = err.message;
        errorBox.classList.remove('d-none');
      })
      .finally(() => {
        submitBtn.disabled = false;
      });
    });
  })();
</script>

