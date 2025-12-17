<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
?>
<?php $teamOptions = ['Team 1', 'Team 2', 'Team 3', 'Team 4', 'Team 5', 'Special']; ?>
<div class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="mb-1">Keepers of the House</h2>
      <p class="text-muted mb-0">Weekly schedule of servants caring for the ministry.</p>
    </div>
    <?php if ($canManage): ?>
      <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#keeperWeekForm">
        <i class="bi bi-plus-circle"></i> Add Week
      </button>
    <?php endif; ?>
  </div>

  <?php if (!empty($_GET['success'])): ?>
    <div class="alert alert-success">Changes saved.</div>
  <?php elseif (!empty($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
  <?php endif; ?>

  <?php
    $canManageDefaults = !empty($canManageDefaults);
    $showDefaultsBtn = $canManageDefaults && (($_GET['success'] ?? '') === 'assignment');
  ?>
  <?php if ($showDefaultsBtn): ?>
    <div class="mb-3">
      <a class="btn btn-outline-primary" href="/admin/keepers/defaults">
        <i class="bi bi-people-fill"></i> Default Keepers
      </a>
    </div>
  <?php endif; ?>

  <?php if ($canManage): ?>
    <div id="keeperWeekForm" class="collapse mb-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title mb-3">Add Weekly Schedule</h5>
          <form method="POST" action="/keepers/weeks">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label">Week Start</label>
                <input type="date" name="week_start_date" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Week End (optional)</label>
                <input type="date" name="week_end_date" class="form-control">
              </div>
              <div class="col-md-4">
                <label class="form-label">Team</label>
                <select name="team" class="form-select" required>
                  <option value="">Select a team</option>
                  <?php foreach ($teamOptions as $opt): ?>
                    <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-12">
                <label class="form-label">Notes</label>
                <input type="text" name="notes" class="form-control">
              </div>
            </div>
            <div class="text-end mt-3">
              <button class="btn btn-primary">Save Week</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#keepers-current" type="button" role="tab">
        Current / Upcoming
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" data-bs-toggle="tab" data-bs-target="#keepers-history" type="button" role="tab">
        Historical
      </button>
    </li>
  </ul>

  <div class="tab-content">
    <div class="tab-pane fade show active" id="keepers-current" role="tabpanel">
      <?php if (empty($currentWeeks)): ?>
        <div class="alert alert-info">No upcoming assignments have been scheduled.</div>
      <?php else: ?>
        <?php foreach ($currentWeeks as $week): ?>
          <?php $isHistorical = false; include view_path('keepers/partials/week_card.php'); ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div class="tab-pane fade" id="keepers-history" role="tabpanel">
      <?php if (empty($historicalWeeks)): ?>
        <div class="alert alert-info">Historical records will appear here once schedules pass their week.</div>
      <?php else: ?>
        <?php foreach ($historicalWeeks as $week): ?>
          <?php $isHistorical = true; include view_path('keepers/partials/week_card.php'); ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="modal fade" id="duplicateWeekModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Duplicate Week</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info">Select a new date. You can not proceed until a new date is added.</div>
        <form method="POST" id="duplicateWeekForm">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <input type="hidden" name="week_id" value="">
          <div class="mb-3">
            <label class="form-label">Week Start</label>
            <input type="date" name="week_start_date" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Week End (optional)</label>
            <input type="date" name="week_end_date" class="form-control">
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="submit" form="duplicateWeekForm" class="btn btn-primary">Duplicate Week</button>
      </div>
    </div>
  </div>
</div>

<script>
  (function() {
    const duplicateForm = document.getElementById('duplicateWeekForm');
    const modalEl = document.getElementById('duplicateWeekModal');
    if (duplicateForm && modalEl) {
      modalEl.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        const weekId = button?.getAttribute('data-week-id') || '';
        duplicateForm.action = '/keepers/weeks/' + weekId + '/duplicate';
        duplicateForm.querySelector('input[name="week_id"]').value = weekId;
        duplicateForm.querySelector('input[name="week_start_date"]').value = '';
        duplicateForm.querySelector('input[name="week_end_date"]').value = '';
      });
    }
  })();

  document.addEventListener('DOMContentLoaded', function() {
    const tabKey = 'keepers_active_tab';
    const scrollKeyBase = 'keepers_scroll_';
    const params = new URLSearchParams(window.location.search);
    const stored = localStorage.getItem(tabKey);
    const desired = params.get('tab') || stored || '#keepers-current';
    const tabEl = document.querySelector(`[data-bs-target="${desired}"]`);
    const applyStoredScroll = (target) => {
      const key = scrollKeyBase + target;
      const val = localStorage.getItem(key);
      if (val !== null) {
        const pos = parseInt(val, 10);
        localStorage.removeItem(key);
        if (!Number.isNaN(pos)) {
          setTimeout(() => {
            window.scrollTo({ top: Math.max(pos - 40, 0), behavior: 'auto' });
          }, 100);
        }
      }
    };
    const activateTab = (target) => {
      const button = document.querySelector(`[data-bs-target="${target}"]`);
      const pane = document.querySelector(target);
      if (!button || !pane) return;
      if (window.bootstrap && typeof window.bootstrap.Tab === 'function') {
        const tab = new bootstrap.Tab(button);
        tab.show();
      } else {
        document.querySelectorAll('[data-bs-toggle="tab"]').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('show', 'active'));
        button.classList.add('active');
        pane.classList.add('show', 'active');
      }
      applyStoredScroll(target);
    };
    if (tabEl) {
      activateTab(desired);
    }
    const tabButtons = document.querySelectorAll('[data-bs-toggle="tab"][data-bs-target^="#keepers-"]');
    tabButtons.forEach(btn => {
      btn.addEventListener('shown.bs.tab', (event) => {
        const target = event.target.getAttribute('data-bs-target');
        if (target) {
          localStorage.setItem(tabKey, target);
          const search = new URLSearchParams(window.location.search);
          search.set('tab', target);
          const url = `${window.location.pathname}?${search.toString()}`;
          window.history.replaceState({}, '', url);
          applyStoredScroll(target);
        }
      });
      // Fallback for environments where bootstrap events may not fire
      if (!window.bootstrap || typeof window.bootstrap.Tab !== 'function') {
        btn.addEventListener('click', (event) => {
          const target = event.target.getAttribute('data-bs-target');
          if (target) {
            localStorage.setItem(tabKey, target);
            const search = new URLSearchParams(window.location.search);
            search.set('tab', target);
            const url = `${window.location.pathname}?${search.toString()}`;
            window.history.replaceState({}, '', url);
            activateTab(target);
          }
        });
      }
    });
    const trackForms = document.querySelectorAll('#keepers-current form, #keepers-history form');
    trackForms.forEach(form => {
      form.addEventListener('submit', () => {
        const active = document.querySelector('.nav-link.active[data-bs-target^="#keepers-"]');
        const target = active?.getAttribute('data-bs-target') || desired;
        localStorage.setItem(tabKey, target);
        localStorage.setItem(scrollKeyBase + target, String(window.scrollY));
      });
    });
    window.addEventListener('load', () => {
      const active = document.querySelector('.nav-link.active[data-bs-target^="#keepers-"]');
      const target = active?.getAttribute('data-bs-target') || desired;
      applyStoredScroll(target);
    });
  });
</script>
