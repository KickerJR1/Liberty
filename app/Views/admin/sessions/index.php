<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$formatDate = function (string $value): string {
    try {
        return (new \DateTimeImmutable($value))->format('M j, Y g:ia');
    } catch (\Throwable $e) {
        return $value;
    }
};
?>
<div class="card shadow-sm">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
      <div>
        <h4 class="mb-1">Real-Time Session Monitor</h4>
        <p class="text-muted mb-0">Active sessions from the last 30 minutes. Refreshes automatically.</p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-secondary" title="Polling interval">Refresh: <?= (int)$pollSeconds ?>s</span>
      </div>
    </div>

    <div class="alert d-none" data-session-alert></div>

    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>User</th>
            <th>Email</th>
            <th>Roles</th>
            <th>Last Activity</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody data-session-rows>
          <?php if (empty($sessions)): ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-4">No active sessions detected.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($sessions as $session): ?>
              <tr data-session-row="<?= htmlspecialchars($session['session_id']) ?>">
                <td class="fw-semibold">
                  <?= htmlspecialchars($session['username']) ?>
                  <div class="small text-muted"><?= htmlspecialchars($session['session_id']) ?></div>
                </td>
                <td><?= htmlspecialchars($session['email']) ?></td>
                <td>
                  <?php if (!empty($session['roles'])): ?>
                    <span class="badge bg-secondary"><?= htmlspecialchars($session['roles']) ?></span>
                  <?php else: ?>
                    <span class="text-muted">None</span>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($formatDate($session['last_activity'])) ?></td>
                <td>
                  <?php if (!empty($session['is_locked'])): ?>
                    <span class="badge bg-danger">Locked</span>
                  <?php else: ?>
                    <span class="badge bg-success">Active</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="btn-group btn-group-sm" role="group">
                    <?php if (!empty($session['is_locked'])): ?>
                      <button class="btn btn-outline-success" data-unlock-user="<?= (int)$session['user_id'] ?>">
                        <i class="bi bi-unlock"></i> Unlock
                      </button>
                    <?php else: ?>
                      <button class="btn btn-outline-warning" data-lock-user="<?= (int)$session['user_id'] ?>">
                        <i class="bi bi-lock-fill"></i> Lock
                      </button>
                    <?php endif; ?>
                    <button class="btn btn-outline-danger" data-kill-session="<?= htmlspecialchars($session['session_id']) ?>">
                      <i class="bi bi-x-circle"></i> Kick
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
  (function () {
    const rowsEl = document.querySelector('[data-session-rows]');
    const alertEl = document.querySelector('[data-session-alert]');
    const csrf = window.csrfToken || <?= json_encode($csrfToken ?? '') ?>;
    const pollSeconds = <?= (int)$pollSeconds ?>;
    let pollTimer = null;

    function setAlert(message, type = 'info') {
      if (!alertEl) return;
      if (!message) {
        alertEl.classList.add('d-none');
        alertEl.textContent = '';
        return;
      }
      alertEl.className = 'alert alert-' + type;
      alertEl.textContent = message;
    }

    function renderRows(data) {
      if (!rowsEl) return;
      rowsEl.innerHTML = '';
      if (!data || !data.length) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.className = 'text-center text-muted py-4';
        td.textContent = 'No active sessions detected.';
        tr.appendChild(td);
        rowsEl.appendChild(tr);
        return;
      }

      data.forEach((session) => {
        const tr = document.createElement('tr');
        tr.dataset.sessionRow = session.session_id;

        const tdUser = document.createElement('td');
        tdUser.className = 'fw-semibold';
        tdUser.innerHTML = `${escapeHtml(session.username)}<div class="small text-muted">${escapeHtml(session.session_id)}</div>`;
        tr.appendChild(tdUser);

        const tdEmail = document.createElement('td');
        tdEmail.textContent = session.email || '';
        tr.appendChild(tdEmail);

        const tdRoles = document.createElement('td');
        if (session.roles) {
          tdRoles.innerHTML = `<span class="badge bg-secondary">${escapeHtml(session.roles)}</span>`;
        } else {
          tdRoles.innerHTML = '<span class="text-muted">None</span>';
        }
        tr.appendChild(tdRoles);

        const tdActivity = document.createElement('td');
        tdActivity.textContent = formatDate(session.last_activity);
        tr.appendChild(tdActivity);

        const tdStatus = document.createElement('td');
        tdStatus.innerHTML = session.is_locked
          ? '<span class="badge bg-danger">Locked</span>'
          : '<span class="badge bg-success">Active</span>';
        tr.appendChild(tdStatus);

        const tdActions = document.createElement('td');
        tdActions.innerHTML = `
          <div class="btn-group btn-group-sm" role="group">
            ${session.is_locked
              ? `<button class="btn btn-outline-success" data-unlock-user="${session.user_id}"><i class="bi bi-unlock"></i> Unlock</button>`
              : `<button class="btn btn-outline-warning" data-lock-user="${session.user_id}"><i class="bi bi-lock-fill"></i> Lock</button>`
            }
            <button class="btn btn-outline-danger" data-kill-session="${escapeHtml(session.session_id)}"><i class="bi bi-x-circle"></i> Kick</button>
          </div>
        `;
        tr.appendChild(tdActions);

        rowsEl.appendChild(tr);
      });
    }

    function escapeHtml(value) {
      const span = document.createElement('span');
      span.textContent = value ?? '';
      return span.innerHTML;
    }

    function formatDate(value) {
      try {
        const d = new Date(value);
        if (!Number.isNaN(d.getTime())) {
          return d.toLocaleString();
        }
      } catch (e) {}
      return value;
    }

    async function fetchData(showError = true) {
      try {
        const response = await fetch('/admin/sessions/active/data', {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok) throw new Error('Request failed');
        const payload = await response.json();
        renderRows(payload.sessions || []);
        setAlert('');
      } catch (e) {
        if (showError) {
          setAlert('Unable to refresh sessions right now.', 'warning');
        }
      }
    }

    async function postAction(url, body) {
      const response = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrf
        },
        body: JSON.stringify(Object.assign({ _token: csrf }, body || {}))
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || data.error) {
        throw new Error(data.error || 'Request failed');
      }
      return data;
    }

    function wireActions() {
      if (!rowsEl) return;
      rowsEl.addEventListener('click', async (event) => {
        const lockBtn = event.target.closest('[data-lock-user]');
        const unlockBtn = event.target.closest('[data-unlock-user]');
        const killBtn = event.target.closest('[data-kill-session]');

        try {
          if (lockBtn) {
            const userId = parseInt(lockBtn.getAttribute('data-lock-user'), 10);
            await postAction('/admin/sessions/lock', { user_id: userId });
            await fetchData(false);
            return;
          }
          if (unlockBtn) {
            const userId = parseInt(unlockBtn.getAttribute('data-unlock-user'), 10);
            await postAction('/admin/sessions/unlock', { user_id: userId });
            await fetchData(false);
            return;
          }
          if (killBtn) {
            const sessionId = killBtn.getAttribute('data-kill-session');
            await postAction('/admin/sessions/terminate', { session_id: sessionId });
            await fetchData(false);
            return;
          }
        } catch (e) {
          setAlert(e.message || 'Request failed', 'danger');
        }
      });
    }

    function startPolling() {
      if (pollTimer) {
        clearInterval(pollTimer);
      }
      pollTimer = setInterval(() => fetchData(false), pollSeconds * 1000);
    }

    wireActions();
    startPolling();
    fetchData(false);
  })();
</script>

