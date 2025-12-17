<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for appointment_request.
 */
$csrf = $csrfToken ?? ($csrf ?? ''); ?>
<div class="card shadow-sm">
  <div class="card-body">
    <h4 class="mb-3">Request an Appointment with a Pastor</h4>
    <p class="text-muted">Select a pastor, choose an available time during their office hours, and tell us your topic.</p>
    <div class="alert d-none" id="apptAlert" role="alert" aria-live="assertive"></div>
    <form id="apptForm" class="row g-3">
      <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf) ?>">
      <div class="col-md-6">
        <label class="form-label" for="appointmentPastor">Pastor</label>
        <select name="pastor_id" id="appointmentPastor" class="form-select" required>
          <option value="">Select a pastor</option>
          <?php foreach ($pastors as $p): ?>
            <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['username']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="appointmentDate">Date</label>
        <input type="date" name="date" id="appointmentDate" class="form-control" min="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="appointmentTime">Available Times</label>
        <select name="time" id="appointmentTime" class="form-select" required aria-live="polite">
          <option value="">Select date first</option>
        </select>
      </div>
      <div class="col-12">
        <label class="form-label" for="appointmentTopic">Topic</label>
        <input type="text" name="topic" id="appointmentTopic" class="form-control" maxlength="255" placeholder="Brief topic for the meeting" required>
      </div>
      <div class="col-12">
        <button class="btn btn-primary">Submit Request</button>
      </div>
    </form>
  </div>
</div>

<script>
  (function () {
    const form = document.getElementById('apptForm');
    const alertEl = document.getElementById('apptAlert');
    const timeSelect = form?.querySelector('select[name="time"]');
    const pastorSelect = form?.querySelector('select[name="pastor_id"]');
    const dateInput = form?.querySelector('input[name="date"]');
    let redirectTimer = null;

    function setAlert(msg, type = 'success') {
      if (!alertEl) return;
      alertEl.className = `alert alert-${type}`;
      alertEl.textContent = msg;
      alertEl.classList.toggle('d-none', !msg);
    }

    async function loadSlots() {
      if (!pastorSelect || !dateInput || !timeSelect) return;
      const pastor = pastorSelect.value;
      const date = dateInput.value;
      timeSelect.innerHTML = '<option value="">Loading...</option>';
      if (!pastor || !date) {
        timeSelect.innerHTML = '<option value="">Select pastor and date</option>';
        return;
      }
      try {
        const resp = await fetch(`/pastor/appointment/slots?pastor_id=${encodeURIComponent(pastor)}&date=${encodeURIComponent(date)}`, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await resp.json();
        const slots = data.slots || [];
        if (!slots.length) {
          timeSelect.innerHTML = '<option value="">No slots available</option>';
          return;
        }
        timeSelect.innerHTML = '<option value="">Select a time</option>';
        slots.forEach((slot) => {
          const opt = document.createElement('option');
          opt.value = slot;
          opt.textContent = slot;
          timeSelect.appendChild(opt);
        });
      } catch (e) {
        timeSelect.innerHTML = '<option value="">Unable to load slots</option>';
      }
    }

    pastorSelect?.addEventListener('change', loadSlots);
    dateInput?.addEventListener('change', loadSlots);

    form?.addEventListener('submit', async function (e) {
      e.preventDefault();
      setAlert('');
      const formData = new FormData(form);
      const payload = Object.fromEntries(formData.entries());
      try {
        const resp = await fetch('/pastor/appointment', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': payload._token || ''
          },
          body: JSON.stringify(payload)
        });
        const data = await resp.json().catch(() => ({}));
        if (!resp.ok || data.error) {
          throw new Error(data.error || 'Unable to submit request');
        }
        setAlert('Appointment request submitted', 'success');
        form.reset();
        timeSelect.innerHTML = '<option value="">Select date first</option>';
        if (redirectTimer) {
          clearTimeout(redirectTimer);
        }
        redirectTimer = setTimeout(() => {
          window.location.href = '/';
        }, 10000);
      } catch (err) {
        setAlert(err.message, 'danger');
        if (redirectTimer) {
          clearTimeout(redirectTimer);
          redirectTimer = null;
        }
        alertEl?.classList.remove('d-none');
      }
    });
  })();
</script>

