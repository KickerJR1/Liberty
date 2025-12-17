<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for sidebar-updates.
 */
if (!empty($sidebarUpdates)): ?>
  <aside class="card shadow-sm" data-updates-panel>
    <div class="card-header bg-light d-flex align-items-center justify-content-between">
      <h5 class="mb-0">Latest Pastoral Updates</h5>
      <button type="button" class="btn-close" aria-label="Close" data-close-updates></button>
    </div>
    <div class="list-group list-group-flush" id="sidebarUpdateList">
      <?php foreach ($sidebarUpdates as $update): ?>
        <div class="list-group-item d-flex align-items-start gap-2" data-update-id="<?= (int)$update['id'] ?>">
          <div class="form-check mt-1">
            <input class="form-check-input" type="checkbox" data-ack-checkbox value="<?= (int)$update['id'] ?>">
          </div>
          <div class="flex-grow-1">
            <div class="small text-muted mb-1"><?= date('M j', strtotime($update['created_at'])) ?></div>
            <div class="fw-semibold"><?= htmlspecialchars($update['title']) ?></div>
            <div class="text-muted small" style="white-space: pre-line;">
              <?= htmlspecialchars(mb_strimwidth($update['body'], 0, 80, '...')) ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center gap-2">
      <button type="button" class="btn btn-sm btn-outline-secondary" id="ackAllUpdatesBtn">Acknowledge all</button>
      <a class="btn btn-sm btn-outline-primary" href="/updates">View all updates</a>
    </div>
  </aside>
  <script>
    (function () {
      const panel = document.querySelector('[data-updates-panel]');
      const list = document.getElementById('sidebarUpdateList');
      const csrfToken = <?= json_encode($csrfToken ?? '') ?>;
      const ackAllBtn = document.getElementById('ackAllUpdatesBtn');

      function maybeHidePanel() {
        if (!panel || !list) return;
        const items = list.querySelectorAll('[data-update-id]');
        if (items.length === 0) {
          panel.remove();
        }
      }

      list?.addEventListener('change', (e) => {
        const checkbox = e.target.closest('[data-ack-checkbox]');
        if (!checkbox) return;
        const id = checkbox.value;
        fetch(`/updates/${id}/acknowledge`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify({ _token: csrfToken })
        }).then(() => {
          const item = checkbox.closest('[data-update-id]');
          if (item) {
            item.remove();
            maybeHidePanel();
          }
        }).catch(() => {
          // If it fails, uncheck to avoid confusing the user.
          checkbox.checked = false;
        });
      });

      ackAllBtn?.addEventListener('click', () => {
        fetch('/updates/acknowledge-all', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify({ _token: csrfToken })
        }).then(() => {
          list?.querySelectorAll('[data-update-id]')?.forEach((item) => item.remove());
          maybeHidePanel();
        });
      });

      maybeHidePanel();
    })();
  </script>
<?php endif; ?>
