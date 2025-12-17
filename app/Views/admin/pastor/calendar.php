<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for calendar.
 */
$format = function (string $value): string {
    try { return (new \DateTimeImmutable($value))->format('M j, Y g:ia'); } catch (\Throwable $e) { return $value; }
};

$monthDate = \DateTimeImmutable::createFromFormat('Y-m-d', $month . '-01') ?: new \DateTimeImmutable(date('Y-m-01'));
$startOfMonth = $monthDate->modify('first day of this month');
$startDay = (int)$startOfMonth->format('w'); // 0 Sunday
$daysInMonth = (int)$startOfMonth->format('t');

$eventsByDate = [];
foreach ($appointments as $appt) {
    $dayKey = substr($appt['requested_time'], 0, 10);
    $eventsByDate[$dayKey][] = $appt;
}

function badgeForStatus(string $status): string {
    $status = strtolower($status);
    return match($status) {
        'accepted' => 'success',
        'pending' => 'warning',
        'denied' => 'danger',
        'suggested' => 'info',
        'deleted' => 'secondary',
        default => 'secondary',
    };
}
?>
<style>
  .calendar-table td {
    width: 14%;
    height: 180px;
    vertical-align: top;
    padding: 0.5rem;
  }
  .calendar-event {
    border-radius: 0.35rem;
    padding: 0.35rem 0.45rem;
    margin-bottom: 0.4rem;
    cursor: pointer;
  }
  .calendar-event.pending {
    background-color: #ffebee;
    border: 1px solid #f44336;
  }
  .calendar-event.accepted {
    background-color: #e8f5e9;
    border: 1px solid #4caf50;
  }
  .calendar-event.suggested {
    background-color: #e3f2fd;
    border: 1px solid #2196f3;
  }
  .calendar-event.denied,
  .calendar-event.deleted {
    background-color: #f5f5f5;
    border: 1px solid #9e9e9e;
  }
  .calendar-event-title {
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .calendar-event-time {
    font-size: 0.85rem;
  }
</style>
<div class="card shadow-sm">
  <div class="card-body" data-selected-pastor="<?= (int)$selectedPastorId ?>" data-csrf="<?= htmlspecialchars($csrfToken) ?>">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
      <div class="d-flex align-items-center gap-2">
        <h4 class="mb-0">Pastor Calendar</h4>
        <form method="GET" class="d-flex align-items-center gap-2">
          <input type="hidden" name="month" value="<?= htmlspecialchars($month) ?>">
          <label class="form-label mb-0 small">Pastor</label>
          <select name="pastor_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php foreach ($pastors as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= (int)$p['id'] === (int)$selectedPastorId ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['username']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <div class="d-flex align-items-center gap-2">
        <?php
          $prevMonth = $startOfMonth->modify('-1 month')->format('Y-m');
          $nextMonth = $startOfMonth->modify('+1 month')->format('Y-m');
        ?>
        <a class="btn btn-outline-secondary btn-sm" href="?pastor_id=<?= (int)$selectedPastorId ?>&month=<?= $prevMonth ?>">&#8592; Prev</a>
        <div class="fw-semibold"><?= $startOfMonth->format('F Y') ?></div>
        <a class="btn btn-outline-secondary btn-sm" href="?pastor_id=<?= (int)$selectedPastorId ?>&month=<?= $nextMonth ?>">Next &#8594;</a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-bordered mb-3 calendar-table">
        <thead>
          <tr class="table-light text-center">
            <th scope="col">Sun</th><th scope="col">Mon</th><th scope="col">Tue</th><th scope="col">Wed</th><th scope="col">Thu</th><th scope="col">Fri</th><th scope="col">Sat</th>
          </tr>
        </thead>
        <tbody>
        <?php
          $day = 1;
          $weeks = [];
          $week = array_fill(0, 7, null);
          for ($i = 0; $i < $startDay; $i++) { $week[$i] = ''; }
          for ($d = 1; $d <= $daysInMonth; $d++) {
            $week[$startDay] = $d;
            $startDay++;
            if ($startDay === 7 || $d === $daysInMonth) {
              $weeks[] = $week;
              $week = array_fill(0,7,'');
              $startDay = 0;
            }
          }
        ?>
        <?php foreach ($weeks as $weekRow): ?>
          <tr>
            <?php foreach ($weekRow as $index => $cellDay): ?>
              <?php
                $dateKey = $cellDay ? $monthDate->format('Y-m-') . str_pad($cellDay, 2, '0', STR_PAD_LEFT) : null;
                $dayEvents = $dateKey && isset($eventsByDate[$dateKey]) ? $eventsByDate[$dateKey] : [];
              ?>
              <?php
                $cellLabel = $cellDay
                  ? sprintf('%s %d', $monthDate->format('F Y'), (int)$cellDay)
                  : 'No date';
              ?>
              <td class="calendar-cell" aria-label="<?= htmlspecialchars($cellLabel) ?>">
                <?php if ($cellDay): ?>
                  <div class="fw-semibold mb-1"><?= (int)$cellDay ?></div>
                  <?php foreach ($dayEvents as $ev): ?>
                    <?php
                      $status = strtolower((string)$ev['status']);
                      $requesterDisplay = $maskNames ? 'Appointment requester' : ($ev['requester_name'] ?? 'Unknown');
                      $eventLabel = sprintf(
                        '%s appointment for %s at %s by %s. Status %s',
                        $ev['topic'],
                        $monthDate->format('F') . ' ' . str_pad($cellDay, 2, '0', STR_PAD_LEFT),
                        substr($ev['requested_time'], 11, 5),
                        $requesterDisplay,
                        ucfirst($status)
                      );
                    ?>
                    <div class="calendar-event <?= htmlspecialchars($status) ?>"
                         data-calendar-event="true"
                         data-id="<?= (int)$ev['id'] ?>"
                         data-topic="<?= htmlspecialchars($ev['topic']) ?>"
                         data-requested="<?= htmlspecialchars($ev['requested_time']) ?>"
                         data-status="<?= htmlspecialchars($status) ?>"
                         data-requester="<?= htmlspecialchars($requesterDisplay) ?>"
                         data-requester-email="<?= htmlspecialchars($ev['requester_email'] ?? '') ?>"
                         data-reply="<?= htmlspecialchars($ev['reply_message'] ?? '') ?>"
                         data-suggested="<?= htmlspecialchars($ev['suggested_time'] ?? '') ?>"
                         tabindex="0"
                         role="button"
                         aria-label="<?= htmlspecialchars($eventLabel) ?>">
                      <div class="d-flex justify-content-between">
                        <span class="calendar-event-time"><?= htmlspecialchars(substr($ev['requested_time'], 11, 5)) ?></span>
                        <span class="badge bg-<?= badgeForStatus($status) ?> text-uppercase"><?= htmlspecialchars($status) ?></span>
                      </div>
                      <div class="calendar-event-title" title="<?= htmlspecialchars($ev['topic']) ?>">
                        <?= htmlspecialchars(mb_strimwidth($ev['topic'], 0, 24, 'â€¦')) ?>
                      </div>
                      <div class="text-muted small text-truncate" title="<?= htmlspecialchars($requesterDisplay) ?>">
                        <?= htmlspecialchars(mb_strimwidth($requesterDisplay, 0, 24, 'â€¦')) ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="appointmentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Appointment Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2">
          <strong>Topic:</strong>
          <div data-modal-topic></div>
        </div>
        <div class="mb-2">
          <strong>Requester:</strong>
          <div data-modal-requester></div>
        </div>
        <div class="mb-2">
          <strong>Requested Time:</strong>
          <div data-modal-requested></div>
        </div>
        <div class="mb-3">
          <label class="form-label">Reply / Notes to requester</label>
          <textarea class="form-control" rows= "3" data-modal-reply></textarea>
        </div>
        <div class="border rounded p-3 bg-light mb-3" data-propose-wrapper style="display:none;">
          <div class="mb-2">
            <label class="form-label">Proposed Date</label>
            <input type="date" class="form-control" data-propose-date>
          </div>
          <div class="mb-2">
            <label class="form-label">Proposed Time</label>
            <select class="form-select" data-propose-time>
              <option value="">Select date first</option>
            </select>
          </div>
          <button class="btn btn-sm btn-outline-secondary" type="button" data-load-slots>Load Available Times</button>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <div class="d-flex gap-2">
          <button class="btn btn-success" data-action="accepted">Approve</button>
          <button class="btn btn-danger" data-action="denied">Reject</button>
          <button class="btn btn-outline-primary" data-action="suggested">Propose New Time</button>
          <button class="btn btn-outline-danger" data-action="deleted">Delete</button>
        </div>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const container = document.querySelector('[data-selected-pastor]');
  if (!container) return;
  const csrf = container.getAttribute('data-csrf') || '';
  const pastorId = container.getAttribute('data-selected-pastor') || '';

  const modalEl = document.getElementById('appointmentModal');
  if (!modalEl || !window.bootstrap || !window.bootstrap.Modal) {
    return;
  }
  const modal = new window.bootstrap.Modal(modalEl);
  const topicEl = modalEl.querySelector('[data-modal-topic]');
  const requesterEl = modalEl.querySelector('[data-modal-requester]');
  const requestedEl = modalEl.querySelector('[data-modal-requested]');
  const replyEl = modalEl.querySelector('[data-modal-reply]');
  const proposeWrapper = modalEl.querySelector('[data-propose-wrapper]');
  const proposeDate = modalEl.querySelector('[data-propose-date]');
  const proposeTime = modalEl.querySelector('[data-propose-time]');
  const loadSlotsBtn = modalEl.querySelector('[data-load-slots]');
  const statusLabels = {
    accepted: 'Accepted',
    pending: 'Pending',
    denied: 'Denied',
    suggested: 'Suggested',
    deleted: 'Deleted'
  };
  const badgeClasses = {
    accepted: 'success',
    pending: 'warning',
    denied: 'danger',
    suggested: 'info',
    deleted: 'secondary'
  };
  const successMessages = {
    accepted: 'Appointment approved.',
    denied: 'Appointment rejected.',
    suggested: 'New time proposed to requester.',
    deleted: 'Appointment deleted.'
  };
  let currentEvent = null;
  let lastTrigger = null;

  const showMessage = (message, type = 'success') => {
    if (typeof window.showToast === 'function') {
      window.showToast(message, type);
    } else {
      alert(message);
    }
  };

  const updatePendingCount = (count) => {
    if (typeof count !== 'undefined' && typeof window.updatePastorAlert === 'function') {
      window.updatePastorAlert(count);
    } else if (typeof window.refreshPastorPending === 'function') {
      window.refreshPastorPending();
    }
  };

  const updateEventElement = (action) => {
    if (!currentEvent || !currentEvent.el) {
      return;
    }
    const eventEl = currentEvent.el;
    eventEl.dataset.status = action;
    eventEl.dataset.reply = replyEl.value;
    if (action === 'suggested') {
      eventEl.dataset.suggested = `${proposeDate.value} ${proposeTime.value}:00`;
    } else {
      eventEl.dataset.suggested = '';
    }
    ['pending', 'accepted', 'denied', 'suggested', 'deleted'].forEach((cls) => eventEl.classList.remove(cls));
    if (action === 'deleted' || action === 'denied') {
      eventEl.remove();
      return;
    }
    eventEl.classList.add(action);
    const badge = eventEl.querySelector('.badge');
    if (badge) {
      const badgeClass = badgeClasses[action] || 'secondary';
      badge.className = `badge bg-${badgeClass} text-uppercase`;
      badge.textContent = statusLabels[action] || action;
    }
  };

  const openEventModal = (eventEl) => {
    currentEvent = {
      id: eventEl.getAttribute('data-id'),
      topic: eventEl.getAttribute('data-topic'),
      requester: eventEl.getAttribute('data-requester'),
      requested: eventEl.getAttribute('data-requested'),
      status: eventEl.getAttribute('data-status'),
      reply: eventEl.getAttribute('data-reply') || '',
      suggested: eventEl.getAttribute('data-suggested') || '',
      el: eventEl
    };
    lastTrigger = eventEl;
    topicEl.textContent = currentEvent.topic || '';
    requesterEl.textContent = currentEvent.requester || '';
    requestedEl.textContent = currentEvent.requested || '';
    replyEl.value = currentEvent.reply || '';
    proposeWrapper.style.display = 'none';
    proposeDate.value = '';
    proposeTime.innerHTML = '<option value="">Select date first</option>';
    modal.show();
  };

  document.querySelectorAll('[data-calendar-event]').forEach((eventEl) => {
    eventEl.addEventListener('click', () => openEventModal(eventEl));
    eventEl.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openEventModal(eventEl);
      }
    });
  });

  modalEl.addEventListener('hidden.bs.modal', () => {
    if (lastTrigger) {
      lastTrigger.focus();
    }
  });

  modalEl.querySelectorAll('[data-action]').forEach((button) => {
    button.addEventListener('click', async () => {
      if (!currentEvent) return;
      const action = button.getAttribute('data-action');
      if (action === 'suggested') {
        if (proposeWrapper.style.display === 'none') {
          proposeWrapper.style.display = '';
          proposeDate.focus();
          return;
        }
        if (!proposeDate.value || !proposeTime.value) {
          showMessage('Select a proposed date and time.', 'error');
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
          id: currentEvent.id,
          status: action,
          reply: replyEl.value,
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
        const result = await response.json().catch(() => ({}));
        if (!response.ok || result.error) {
          throw new Error(result.error || 'Unable to update appointment.');
        }
        modal.hide();
        updateEventElement(action);
        updatePendingCount(result.pendingCount);
        showMessage(successMessages[action] || 'Appointment updated.');
        currentEvent = null;
      } catch (error) {
        showMessage(error.message || 'Unable to update appointment.', 'error');
      } finally {
        button.disabled = false;
      }
    });
  });

  const loadAvailableSlots = async () => {
    if (!proposeDate.value) {
      proposeTime.innerHTML = '<option value="">Select date first</option>';
      showMessage('Select a proposed date first.', 'error');
      return;
    }
    if (loadSlotsBtn) {
      loadSlotsBtn.setAttribute('disabled', 'disabled');
    }
    try {
      const resp = await fetch(`/pastor/appointment/slots?pastor_id=${encodeURIComponent(pastorId)}&date=${encodeURIComponent(proposeDate.value)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      const data = await resp.json().catch(() => ({}));
      const slots = data.slots || [];
      if (!slots.length) {
        proposeTime.innerHTML = '<option value="">No slots available</option>';
        return;
      }
      proposeTime.innerHTML = '<option value="">Select a time</option>';
      slots.forEach((slot) => {
        const opt = document.createElement('option');
        opt.value = slot;
        opt.textContent = slot;
        proposeTime.appendChild(opt);
      });
    } catch (error) {
      proposeTime.innerHTML = '<option value="">Unable to load slots</option>';
      showMessage('Unable to load available times.', 'error');
    } finally {
      if (loadSlotsBtn) {
        loadSlotsBtn.removeAttribute('disabled');
      }
    }
  };

  if (loadSlotsBtn) {
    loadSlotsBtn.addEventListener('click', loadAvailableSlots);
  }
  if (proposeDate) {
    proposeDate.addEventListener('change', () => {
      if (!proposeDate.value) {
        proposeTime.innerHTML = '<option value="">Select date first</option>';
        return;
      }
      loadAvailableSlots();
    });
  }
});
</script>
