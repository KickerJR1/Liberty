<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for pending.
 */
?>
<div class="card shadow-sm" data-pastor-id="<?= (int)$pastorId ?>" data-csrf="<?= htmlspecialchars($csrfToken) ?>">
  <div class="card-body">
    <div class="visually-hidden" role="status" aria-live="assertive" data-ajax-status></div>
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <div>
        <h4 class="mb-1">Pending Appointment Requests</h4>
        <p class="text-muted mb-0">Review and respond to requests waiting for approval.</p>
      </div>
      <a href="/pastor/calendar" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-calendar-week"></i> View Calendar
      </a>
    </div>

    <?php if (empty($appointments)): ?>
      <div class="alert alert-success">
        No pending appointment requests at this time.
      </div>
    <?php else: ?>
      <div class="list-group">
        <?php foreach ($appointments as $appt): ?>
          <div class="list-group-item flex-column align-items-start" data-appointment-id="<?= (int)$appt['id'] ?>">
            <div class="d-flex justify-content-between align-items-center">
              <h5 class="mb-1"><?= htmlspecialchars($appt['topic']) ?></h5>
              <span class="badge bg-warning text-dark text-uppercase">Pending</span>
            </div>
            <div class="text-muted small mb-2">
              Requested: <?= htmlspecialchars(date('M j, Y g:ia', strtotime($appt['requested_time']))) ?> â€¢
              Requester: <?= htmlspecialchars($appt['requester_name'] ?? 'Unknown') ?>
            </div>
            <div class="mb-2">
              <label class="form-label">Reply / Notes</label>
              <textarea class="form-control" rows="2" data-reply></textarea>
            </div>
            <div class="border rounded p-3 bg-light mb-2" data-propose-wrapper style="display:none;">
              <div class="row g-2">
                <div class="col-md-6">
                  <label class="form-label">Proposed Date</label>
                  <input type="date" class="form-control" data-propose-date>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Proposed Time</label>
                  <select class="form-select" data-propose-time>
                    <option value="">Select date first</option>
                  </select>
                </div>
              </div>
              <button class="btn btn-sm btn-outline-secondary mt-2" type="button" data-load-slots>Load Available Times</button>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <button class="btn btn-success btn-sm" data-action="accepted">Approve</button>
              <button class="btn btn-danger btn-sm" data-action="denied">Reject</button>
              <button class="btn btn-outline-primary btn-sm" data-action="suggested">Propose New Time</button>
              <button class="btn btn-outline-danger btn-sm" data-action="deleted">Delete</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  const container = document.querySelector('[data-pastor-id]');
  if (!container) return;
  const csrf = container.getAttribute('data-csrf') || '';
  const pastorId = container.getAttribute('data-pastor-id') || '';
  const liveRegion = container.querySelector('[data-ajax-status]');

  const listGroup = container.querySelector('.list-group');
  const successMessages = {
    accepted: 'Appointment approved.',
    denied: 'Appointment rejected.',
    suggested: 'New time proposed.',
    deleted: 'Appointment deleted.'
  };

  const showMessage = (message, type = 'success') => {
    if (typeof window.showToast === 'function') {
      window.showToast(message, type);
    } else {
      alert(message);
    }
    if (liveRegion) {
      liveRegion.textContent = message;
    }
  };

  const updatePendingCount = (count) => {
    if (typeof count !== 'undefined' && typeof window.updatePastorAlert === 'function') {
      window.updatePastorAlert(count);
    } else if (typeof window.refreshPastorPending === 'function') {
      window.refreshPastorPending();
    }
  };

  const removeCard = (card) => {
    card.remove();
    if (!listGroup) {
      return;
    }
    if (listGroup.querySelectorAll('[data-appointment-id]').length === 0) {
      const emptyAlert = document.createElement('div');
      emptyAlert.className = 'alert alert-success';
      emptyAlert.textContent = 'No pending appointment requests at this time.';
      listGroup.replaceWith(emptyAlert);
    }
  };

  container.querySelectorAll('[data-action]').forEach((button) => {
    button.addEventListener('click', async () => {
      const card = button.closest('[data-appointment-id]');
      if (!card) return;
      const action = button.getAttribute('data-action');
      const reply = card.querySelector('[data-reply]').value;
      const proposeWrapper = card.querySelector('[data-propose-wrapper]');
      const proposeDate = card.querySelector('[data-propose-date]');
      const proposeTime = card.querySelector('[data-propose-time]');

      if (action === 'suggested') {
        if (proposeWrapper.style.display === 'none') {
          proposeWrapper.style.display = '';
          proposeDate.focus();
          return;
        }
        if (!proposeDate.value || !proposeTime.value) {
          showMessage('Select a proposed date and time first.', 'error');
          return;
        }
      } else {
        proposeWrapper.style.display = 'none';
      }

      if (action === 'deleted' && !confirm('Delete this appointment?')) {
        return;
      }

      button.disabled = true;
      try {
        const payload = {
          _token: csrf,
          id: card.getAttribute('data-appointment-id'),
          status: action,
          reply,
          suggested_date: action === 'suggested' ? proposeDate.value : '',
          suggested_time: action === 'suggested' ? proposeTime.value : ''
        };
        const response = await fetch('/pastor/appointments/update', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf
          },
          body: JSON.stringify(payload)
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.error) {
          throw new Error(data.error || 'Unable to update appointment.');
        }
        removeCard(card);
        updatePendingCount(data.pendingCount);
        showMessage(successMessages[action] || 'Appointment updated.');
      } catch (error) {
        showMessage(error.message || 'Unable to update appointment.', 'error');
      } finally {
        button.disabled = false;
      }
    });
  });

  const loadSlotsForCard = async (card, triggerBtn = null) => {
    if (!card) return;
    const dateEl = card.querySelector('[data-propose-date]');
    const timeEl = card.querySelector('[data-propose-time]');
    if (!dateEl.value) {
      timeEl.innerHTML = '<option value="">Select date first</option>';
      showMessage('Select a proposed date first.', 'error');
      return;
    }
    if (triggerBtn) triggerBtn.disabled = true;
    try {
      const resp = await fetch(`/pastor/appointment/slots?pastor_id=${encodeURIComponent(pastorId)}&date=${encodeURIComponent(dateEl.value)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      const data = await resp.json().catch(() => ({}));
      const slots = data.slots || [];
      if (!slots.length) {
        timeEl.innerHTML = '<option value="">No slots available</option>';
        return;
      }
      timeEl.innerHTML = '<option value="">Select a time</option>';
      slots.forEach((slot) => {
        const opt = document.createElement('option');
        opt.value = slot;
        opt.textContent = slot;
        timeEl.appendChild(opt);
      });
    } catch (error) {
      timeEl.innerHTML = '<option value="">Unable to load slots</option>';
      showMessage('Unable to load available times.', 'error');
    } finally {
      if (triggerBtn) triggerBtn.disabled = false;
    }
  };

  container.querySelectorAll('[data-load-slots]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const card = btn.closest('[data-appointment-id]');
      loadSlotsForCard(card, btn);
    });
  });

  container.querySelectorAll('[data-propose-date]').forEach((input) => {
    input.addEventListener('change', () => {
      const card = input.closest('[data-appointment-id]');
      if (!input.value) {
        const timeEl = card ? card.querySelector('[data-propose-time]') : null;
        if (timeEl) {
          timeEl.innerHTML = '<option value="">Select date first</option>';
        }
        return;
      }
      loadSlotsForCard(card);
    });
  });
})();
</script>



