<?php
/**
 * Book Order - Configurations
 */
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Book Order - Configurations</h3>
    <div class="d-flex gap-2">
      <a href="/bible/adventures/book-order/results" class="btn btn-outline-primary btn-sm">View Results</a>
      <a href="/bible/adventures" class="btn btn-outline-secondary btn-sm">Back to Bible Adventures</a>
    </div>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h5 class="card-title mb-3" id="formTitle">Add Configuration</h5>
      <form method="POST" action="/bible/adventures/book-order/configs" class="row g-3" id="configForm">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? ($_SESSION['_token'] ?? '')) ?>">
        <input type="hidden" name="config_id" id="configId" value="">
        <div class="col-md-6">
          <label class="form-label">Name</label>
          <input type="text" name="name" id="name" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Difficulty Key</label>
          <input type="text" name="difficulty_key" id="difficultyKey" class="form-control" placeholder="YOUTH_EASY_L1_OT" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Scope</label>
          <select name="testament_scope" id="testamentScope" class="form-select">
            <option value="FULL">Full</option>
            <option value="OT">Old Testament</option>
            <option value="NT">New Testament</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Min Books</label>
          <input type="number" name="min_books" id="minBooks" class="form-control" value="5" min="1">
        </div>
        <div class="col-md-3">
          <label class="form-label">Max Books</label>
          <input type="number" name="max_books" id="maxBooks" class="form-control" value="10" min="1">
        </div>
        <div class="col-md-3">
          <label class="form-label">Time Limit (seconds)</label>
          <input type="number" name="time_limit_seconds" id="timeLimit" class="form-control" placeholder="120">
          <div class="form-text">Leave blank for no timer.</div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Allowed Group</label>
          <select name="allowed_group" id="allowedGroup" class="form-select">
            <option value="ALL">All</option>
            <option value="YOUTH">Youth</option>
            <option value="TEEN">Teen</option>
            <option value="ADULT">Adult</option>
          </select>
        </div>
        <div class="col-md-3 d-flex align-items-center gap-2">
          <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="hints_enabled" id="hintsEnabled" checked>
            <label class="form-check-label" for="hintsEnabled">Hints Enabled</label>
          </div>
        </div>
        <div class="col-md-3 d-flex align-items-center gap-2">
          <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
            <label class="form-check-label" for="isActive">Active</label>
          </div>
        </div>
        <div class="col-12 text-end">
          <button type="submit" class="btn btn-primary" id="saveBtn">Save</button>
          <button type="button" class="btn btn-outline-secondary ms-2" id="resetBtn" style="display:none;">Cancel Edit</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="card-title mb-3">Existing Configurations</h5>
      <?php if (empty($configs)): ?>
        <p class="text-muted mb-0">No configurations found.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle" id="configTable">
            <thead>
              <tr>
                <th class="sortable" data-key="name">Name</th>
                <th class="sortable" data-key="difficulty_key">Key</th>
                <th class="sortable" data-key="testament_scope">Scope</th>
                <th class="sortable" data-key="books" data-type="number">Books</th>
                <th class="sortable" data-key="time_limit_seconds" data-type="number">Timer</th>
                <th class="sortable" data-key="hints_enabled" data-type="number">Hints</th>
                <th class="sortable" data-key="allowed_group">Group</th>
                <th class="sortable" data-key="is_active" data-type="number">Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($configs as $c): ?>
                <tr data-id="<?= (int)$c['id'] ?>"
                    data-name="<?= htmlspecialchars($c['name']) ?>"
                    data-difficulty_key="<?= htmlspecialchars($c['difficulty_key']) ?>"
                    data-testament_scope="<?= htmlspecialchars($c['testament_scope']) ?>"
                    data-min_books="<?= (int)$c['min_books'] ?>"
                    data-max_books="<?= (int)$c['max_books'] ?>"
                    data-time_limit_seconds="<?= $c['time_limit_seconds'] !== null ? (int)$c['time_limit_seconds'] : '' ?>"
                    data-hints_enabled="<?= (int)$c['hints_enabled'] ?>"
                    data-is_active="<?= (int)$c['is_active'] ?>"
                    data-allowed_group="<?= htmlspecialchars($c['allowed_group']) ?>"
                    class="<?= (int)$c['is_active'] ? '' : 'table-secondary' ?>">
                  <td data-name="<?= htmlspecialchars($c['name']) ?>"><?= htmlspecialchars($c['name']) ?></td>
                  <td data-difficulty_key="<?= htmlspecialchars($c['difficulty_key']) ?>"><code><?= htmlspecialchars($c['difficulty_key']) ?></code></td>
                  <td data-testament_scope="<?= htmlspecialchars($c['testament_scope']) ?>"><?= htmlspecialchars($c['testament_scope']) ?></td>
                  <td data-books="<?= (int)$c['min_books'] ?>" data-books-max="<?= (int)$c['max_books'] ?>"><?= (int)$c['min_books'] ?>-<?= (int)$c['max_books'] ?></td>
                  <td data-time_limit_seconds="<?= $c['time_limit_seconds'] !== null ? (int)$c['time_limit_seconds'] : 0 ?>"><?= $c['time_limit_seconds'] ? (int)$c['time_limit_seconds'] . 's' : 'None' ?></td>
                  <td data-hints_enabled="<?= (int)$c['hints_enabled'] ?>"><?= (int)$c['hints_enabled'] ? 'On' : 'Off' ?></td>
                  <td data-allowed_group="<?= htmlspecialchars($c['allowed_group']) ?>"><?= htmlspecialchars($c['allowed_group']) ?></td>
                  <td data-is_active="<?= (int)$c['is_active'] ?>">
                    <?php if ((int)$c['is_active']): ?>
                      <span class="badge bg-success">Active</span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <form method="POST"
                          action="/bible/adventures/book-order/configs/<?= (int)$c['id'] ?>/toggle"
                          class="d-inline">
                      <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? ($_SESSION['_token'] ?? '')) ?>">
                      <button class="btn btn-sm btn-outline-secondary">Toggle</button>
                    </form>
                    <button type="button"
                            class="btn btn-sm btn-outline-primary ms-1 edit-config"
                            data-id="<?= (int)$c['id'] ?>">
                      Edit
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
(function() {
  const table = document.getElementById('configTable');
  const form = document.getElementById('configForm');
  const formTitle = document.getElementById('formTitle');
  const saveBtn = document.getElementById('saveBtn');
  const resetBtn = document.getElementById('resetBtn');
  const configId = document.getElementById('configId');
  const nameInput = document.getElementById('name');
  const keyInput = document.getElementById('difficultyKey');
  const scopeInput = document.getElementById('testamentScope');
  const minInput = document.getElementById('minBooks');
  const maxInput = document.getElementById('maxBooks');
  const timeInput = document.getElementById('timeLimit');
  const allowedInput = document.getElementById('allowedGroup');
  const hintsInput = document.getElementById('hintsEnabled');
  const activeInput = document.getElementById('isActive');

  if (table) {
    const tbody = table.querySelector('tbody');
    let currentSort = { key: 'name', dir: 'asc', type: 'string' };

    table.querySelectorAll('.sortable').forEach(th => {
      th.style.cursor = 'pointer';
      th.addEventListener('click', () => {
        const key = th.dataset.key;
        const type = th.dataset.type || 'string';
        let dir = 'asc';
        if (currentSort.key === key && currentSort.dir === 'asc') {
          dir = 'desc';
        }
        currentSort = { key, dir, type };
        sortRows(key, type, dir);
        updateIndicators();
      });
    });

    function sortRows(key, type, dir) {
      const rows = Array.from(tbody.querySelectorAll('tr'));
      rows.sort((a, b) => {
        const va = a.querySelector(`[data-${key}]`)?.dataset[key] || '';
        const vb = b.querySelector(`[data-${key}]`)?.dataset[key] || '';
        let cmp;
        if (type === 'number') {
          cmp = (parseFloat(va) || 0) - (parseFloat(vb) || 0);
        } else {
          cmp = va.localeCompare(vb, undefined, { numeric: true, sensitivity: 'base' });
        }
        return dir === 'asc' ? cmp : -cmp;
      });
      rows.forEach(r => tbody.appendChild(r));
    }

    function updateIndicators() {
      table.querySelectorAll('.sortable').forEach(th => {
        th.querySelectorAll('.sort-indicator').forEach(el => el.remove());
        if (th.dataset.key === currentSort.key) {
          const indicator = document.createElement('span');
          indicator.className = 'sort-indicator ms-1';
          indicator.textContent = currentSort.dir === 'asc' ? '▲' : '▼';
          th.appendChild(indicator);
        }
      });
    }

    sortRows(currentSort.key, currentSort.type, currentSort.dir);
    updateIndicators();
  }

  function resetForm() {
    configId.value = '';
    form.action = '/bible/adventures/book-order/configs';
    nameInput.value = '';
    keyInput.value = '';
    scopeInput.value = 'FULL';
    minInput.value = 5;
    maxInput.value = 10;
    timeInput.value = '';
    allowedInput.value = 'ALL';
    hintsInput.checked = true;
    activeInput.checked = true;
    formTitle.textContent = 'Add Configuration';
    saveBtn.textContent = 'Save';
    resetBtn.style.display = 'none';
  }

  resetBtn?.addEventListener('click', resetForm);

  table?.querySelectorAll('.edit-config').forEach(btn => {
    btn.addEventListener('click', () => {
      const row = btn.closest('tr');
      if (!row) return;
      configId.value = row.dataset.id || '';
      form.action = `/bible/adventures/book-order/configs/${configId.value}/update`;
      nameInput.value = row.dataset.name || '';
      keyInput.value = row.dataset.difficulty_key || '';
      scopeInput.value = row.dataset.testament_scope || 'FULL';
      minInput.value = row.dataset.min_books || 1;
      maxInput.value = row.dataset.max_books || minInput.value;
      timeInput.value = row.dataset.time_limit_seconds || '';
      allowedInput.value = row.dataset.allowed_group || 'ALL';
      hintsInput.checked = row.dataset.hints_enabled === '1';
      activeInput.checked = row.dataset.is_active === '1';
      formTitle.textContent = 'Edit Configuration';
      saveBtn.textContent = 'Update';
      resetBtn.style.display = 'inline-block';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });
})();
</script>
