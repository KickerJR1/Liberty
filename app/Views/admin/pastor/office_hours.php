<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for office_hours.
 */
$dayNames = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$csrf = $csrfToken ?? ($csrf ?? '');
?>
<div class="card shadow-sm">
  <div class="card-body">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
      <div>
        <h4 class="mb-1">Pastor Office Hours</h4>
        <p class="text-muted mb-0">Manage weekly office hours, date-specific overrides, and blockouts.</p>
      </div>
      <form method="GET" class="d-flex align-items-center gap-2">
        <label class="form-label mb-0 small">Pastor</label>
        <select name="pastor_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($pastors as $pastor): ?>
            <option value="<?= (int)$pastor['id'] ?>" <?= (int)$pastor['id'] === (int)$selectedPastorId ? 'selected' : '' ?>>
              <?= htmlspecialchars($pastor['username']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if (empty($pastors)): ?>
      <div class="alert alert-warning mb-0">No pastors found. Assign the Pastor role to at least one user.</div>
      <?php return; ?>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="card border">
          <div class="card-body">
            <h5 class="card-title">Weekly Hours</h5>
            <p class="text-muted">Set recurring availability by day of week.</p>
            <form id="weeklyHoursForm">
              <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="pastor_id" value="<?= (int)$selectedPastorId ?>">
              <div class="table-responsive">
                <table class="table align-middle">
                  <thead>
                    <tr>
                      <th>Day</th>
                      <th>Start</th>
                      <th>End</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($dayNames as $d => $label): ?>
                    <?php $slots = $weeklyHours[$d] ?? [['start_time' => '', 'end_time' => '']]; ?>
                    <?php foreach ($slots as $idx => $slot): ?>
                      <tr>
                        <td><?= htmlspecialchars($label) ?></td>
                        <td><input type="time" class="form-control" name="hours[<?= $d ?>][<?= $idx ?>][start]" value="<?= htmlspecialchars($slot['start_time']) ?>"></td>
                        <td><input type="time" class="form-control" name="hours[<?= $d ?>][<?= $idx ?>][end]" value="<?= htmlspecialchars($slot['end_time']) ?>"></td>
                        <td>
                          <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addSlot(<?= $d ?>, this)">+</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeSlot(this)">–</button>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <button class="btn btn-primary">Save Weekly Hours</button>
              <div class="small text-muted mt-2">Times use 24-hour format.</div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card border mb-4">
          <div class="card-body">
            <h5 class="card-title">Date Overrides</h5>
            <p class="text-muted">Set custom hours for a specific date.</p>
            <form id="overrideForm" class="row g-2 align-items-end">
              <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="pastor_id" value="<?= (int)$selectedPastorId ?>">
              <div class="col-md-4">
                <label class="form-label">Date</label>
                <input type="date" name="override_date" class="form-control" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Start</label>
                <input type="time" name="override_start" class="form-control" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">End</label>
                <input type="time" name="override_end" class="form-control" required>
              </div>
              <div class="col-md-2">
                <button class="btn btn-primary w-100">Add</button>
              </div>
            </form>
            <div class="table-responsive mt-3">
              <table class="table align-middle mb-0">
                <thead><tr><th>Date</th><th>Hours</th><th></th></tr></thead>
                <tbody id="overrideRows">
                  <?php if (empty($overrides)): ?>
                    <tr><td colspan="3" class="text-muted text-center">No overrides.</td></tr>
                  <?php else: ?>
                    <?php foreach ($overrides as $ov): ?>
                      <tr data-override-id="<?= (int)$ov['id'] ?>">
                        <td><?= htmlspecialchars($ov['effective_date']) ?></td>
                        <td><?= htmlspecialchars(substr($ov['start_time'],0,5)) ?> - <?= htmlspecialchars(substr($ov['end_time'],0,5)) ?></td>
                        <td><button class="btn btn-sm btn-outline-danger" onclick="deleteOverride(<?= (int)$ov['id'] ?>)">Delete</button></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card border">
          <div class="card-body">
            <h5 class="card-title">Blackout Times</h5>
            <p class="text-muted">Block specific dates (vacation, away, etc.).</p>
            <form id="blockoutForm" class="row g-2 align-items-end">
              <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="pastor_id" value="<?= (int)$selectedPastorId ?>">
              <div class="col-md-4">
                <label class="form-label">Date</label>
                <input type="date" name="block_date" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">End Date</label>
                <input type="date" name="block_date_end" class="form-control">
              </div>
              <div class="col-md-4">
                <label class="form-label">Reason (optional)</label>
                <input type="text" name="block_reason" class="form-control" maxlength="255" placeholder="Vacation, meeting, etc.">
              </div>
              <div class="col-md-12 col-lg-2">
                <button class="btn btn-primary w-100">Add</button>
              </div>
            </form>
            <div class="table-responsive mt-3">
              <table class="table align-middle mb-0">
                <thead><tr><th>Date</th><th>Reason</th><th></th></tr></thead>
                <tbody id="blockoutRows">
                  <?php if (empty($blockouts)): ?>
                    <tr><td colspan="3" class="text-muted text-center">No blockouts.</td></tr>
                  <?php else: ?>
                    <?php foreach ($blockouts as $b): ?>
                      <tr data-blockout-id="<?= (int)$b['id'] ?>">
                        <td><?= htmlspecialchars($b['block_date']) ?></td>
                        <td><?= htmlspecialchars($b['reason'] ?? '') ?></td>
                        <td><button class="btn btn-sm btn-outline-danger" onclick="deleteBlockout(<?= (int)$b['id'] ?>)">Delete</button></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="alert d-none mt-3" id="hoursAlert"></div>
  </div>
</div>

<script>
  (function () {
    const weeklyForm = document.getElementById('weeklyHoursForm');
    const overrideForm = document.getElementById('overrideForm');
    const blockoutForm = document.getElementById('blockoutForm');
    const alertBox = document.getElementById('hoursAlert');
    const weeklyTbody = weeklyForm ? weeklyForm.querySelector('tbody') : null;

    function setAlert(message, type = 'success') {
      if (!alertBox) return;
      alertBox.className = `alert alert-${type}`;
      alertBox.textContent = message;
      alertBox.classList.toggle('d-none', !message);
    }

    async function postForm(url, form) {
      const formData = new FormData(form);
      const body = Object.fromEntries(formData.entries());
      const response = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': formData.get('_token') || ''
        },
        body: JSON.stringify(body)
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || data.error) {
        throw new Error(data.error || 'Request failed');
      }
      return data;
    }

    if (weeklyForm) {
      weeklyForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        try {
          const formData = new FormData(weeklyForm);
          const response = await fetch('/admin/pastor/office-hours/weekly', {
            method: 'POST',
            headers: {
              'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
          });
          const data = await response.json().catch(() => ({}));
          if (!response.ok || data.error) {
            throw new Error(data.error || 'Request failed');
          }
          setAlert('Weekly hours saved.');
        } catch (err) {
          setAlert(err.message, 'danger');
        }
      });
    }

    if (overrideForm) {
      overrideForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        try {
          await postForm('/admin/pastor/office-hours/override', overrideForm);
          location.reload();
        } catch (err) {
          setAlert(err.message, 'danger');
        }
      });
    }

    if (blockoutForm) {
      blockoutForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        try {
          const start = blockoutForm.querySelector('input[name="block_date"]')?.value || '';
          const end = blockoutForm.querySelector('input[name="block_date_end"]')?.value || '';
          if (end && end < start) {
            setAlert('End date must be the same as or after the start date.', 'danger');
            return;
          }
          await postForm('/admin/pastor/office-hours/blockout', blockoutForm);
          location.reload();
        } catch (err) {
          setAlert(err.message, 'danger');
        }
      });
    }
  })();

  function deleteOverride(id) {
    const token = document.querySelector('#overrideForm input[name=\"_token\"]').value;
    const pastorId = document.querySelector('#overrideForm input[name=\"pastor_id\"]').value;
    fetch('/admin/pastor/office-hours/override/delete', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token
      },
      body: JSON.stringify({ _token: token, pastor_id: pastorId, override_id: id })
    }).then(() => location.reload());
  }

  function deleteBlockout(id) {
    const token = document.querySelector('#blockoutForm input[name=\"_token\"]').value;
    const pastorId = document.querySelector('#blockoutForm input[name=\"pastor_id\"]').value;
    fetch('/admin/pastor/office-hours/blockout/delete', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token
      },
      body: JSON.stringify({ _token: token, pastor_id: pastorId, blockout_id: id })
    }).then(() => location.reload());
  }

  function addSlot(day, btn) {
    const row = btn.closest('tr');
    const tbody = row.parentElement;
    const newRow = row.cloneNode(true);
    newRow.querySelectorAll('input').forEach(input => input.value = '');
    tbody.insertBefore(newRow, row.nextSibling);
  }

  function removeSlot(btn) {
    const row = btn.closest('tr');
    const tbody = row?.parentElement;
    if (!row || !tbody) return;

    // Count rows for this day
    const nameInput = row.querySelector('input[name^="hours["]');
    const match = nameInput?.name.match(/^hours\[(\d+)]\[(\d+)]\[start]/);
    if (!match) return;
    const day = match[1];
    const rowsForDay = Array.from(tbody.querySelectorAll('tr')).filter(tr => {
      const inp = tr.querySelector('input[name^="hours["]');
      const m = inp?.name.match(/^hours\[(\d+)]\[(\d+)]\[start]/);
      return m && m[1] === day;
    });

    if (rowsForDay.length > 1) {
      row.remove();
    } else {
      // If only one row for this day, clear it instead of removing
      row.querySelectorAll('input').forEach(input => input.value = '');
    }

    // Re-index names to keep sequence contiguous per day
    const dayBuckets = {};
    Array.from(tbody.querySelectorAll('tr')).forEach(tr => {
      const inp = tr.querySelector('input[name^="hours["]');
      const m = inp?.name.match(/^hours\[(\d+)]\[(\d+)]\[start]/);
      if (!m) return;
      const d = m[1];
      if (!dayBuckets[d]) dayBuckets[d] = [];
      dayBuckets[d].push(tr);
    });
    Object.keys(dayBuckets).forEach(d => {
      dayBuckets[d].forEach((tr, idx) => {
        tr.querySelectorAll('input').forEach(input => {
          const name = input.getAttribute('name') || '';
          input.setAttribute('name', name.replace(/^hours\[(\d+)]\[(\d+)]\[/, `hours[${d}][${idx}][`));
        });
      });
    });
  }
</script>
