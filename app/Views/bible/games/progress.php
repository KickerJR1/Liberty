<?php
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Bible Adventures - User Progress</h3>
    <a href="/bible/adventures" class="btn btn-outline-secondary btn-sm">Back</a>
  </div>

  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
        <h5 class="card-title mb-0">Streaks</h5>
        <?php if (!empty($streaks)): ?>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-export-target="streaks-table" data-export-format="csv">Download CSV</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-export-target="streaks-table" data-export-format="excel">Download Excel</button>
          </div>
        <?php endif; ?>
      </div>
      <?php if (empty($streaks)): ?>
        <p class="text-muted mb-0">No streak data yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle sortable-table" id="streaks-table">
            <thead>
              <tr>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="user" data-sort-type="text">User <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="current_streak" data-sort-type="number">Current Streak <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="longest_streak" data-sort-type="number">Longest Streak <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="last_completed_at" data-sort-type="date">Last Completed <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="badges" data-sort-type="text">Badges <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($streaks as $s): ?>
                <?php $userBadges = $badges[$s['user_id']] ?? []; ?>
                <?php $badgeText = trim(implode(', ', $userBadges)); ?>
                <tr
                  data-sort-user="<?= htmlspecialchars($s['username'] ?? '') ?>"
                  data-sort-current_streak="<?= (int)($s['current_streak'] ?? 0) ?>"
                  data-sort-longest_streak="<?= (int)($s['longest_streak'] ?? 0) ?>"
                  data-sort-last_completed_at="<?= htmlspecialchars($s['last_completed_at'] ?? '') ?>"
                  data-sort-badges="<?= htmlspecialchars($badgeText) ?>"
                >
                  <td><?= htmlspecialchars($s['username'] ?? '') ?></td>
                  <td><?= (int)($s['current_streak'] ?? 0) ?></td>
                  <td><?= (int)($s['longest_streak'] ?? 0) ?></td>
                  <td><?= htmlspecialchars($s['last_completed_at'] ?? '') ?></td>
                  <td>
                    <?php if (empty($userBadges)): ?>
                      <span class="text-muted small">None</span>
                    <?php else: ?>
                      <?php foreach ($userBadges as $badge): ?>
                        <span class="badge text-bg-info me-1 mb-1"><?= htmlspecialchars($badge) ?></span>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
        <h5 class="card-title mb-0">Recent Attempts</h5>
        <?php if (!empty($attempts)): ?>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-export-target="attempts-table" data-export-format="csv">Download CSV</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-export-target="attempts-table" data-export-format="excel">Download Excel</button>
          </div>
        <?php endif; ?>
      </div>
      <?php if (empty($attempts)): ?>
        <p class="text-muted mb-0">No attempts recorded.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle sortable-table" id="attempts-table">
            <thead>
              <tr>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="user" data-sort-type="text">User <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="group" data-sort-type="text">Group <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="mode" data-sort-type="text">Mode <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="score" data-sort-type="number">Score <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="accuracy" data-sort-type="number">Accuracy (%) <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="time_ms" data-sort-type="number">Time (ms) <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="created_at" data-sort-type="date">When <span class="sort-indicator" aria-hidden="true"></span></button>
                </th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($attempts as $a): ?>
                <tr
                  data-sort-user="<?= htmlspecialchars($a['username'] ?? '') ?>"
                  data-sort-group="<?= htmlspecialchars($a['group_name'] ?? '') ?>"
                  data-sort-mode="<?= htmlspecialchars($a['mode'] ?? '') ?>"
                  data-sort-score="<?= (int)($a['score'] ?? 0) ?>"
                  data-sort-accuracy="<?= (float)($a['accuracy_pct'] ?? 0) ?>"
                  data-sort-time_ms="<?= (int)($a['time_ms'] ?? 0) ?>"
                  data-sort-created_at="<?= htmlspecialchars($a['created_at'] ?? '') ?>"
                >
                  <td><?= htmlspecialchars($a['username'] ?? '') ?></td>
                  <td><?= htmlspecialchars($a['group_name'] ?? '') ?></td>
                  <td><?= htmlspecialchars($a['mode'] ?? '') ?></td>
                  <td><?= (int)($a['score'] ?? 0) ?></td>
                  <td><?= number_format((float)($a['accuracy_pct'] ?? 0), 2) ?></td>
                  <td><?= (int)($a['time_ms'] ?? 0) ?></td>
                  <td><?= htmlspecialchars($a['created_at'] ?? '') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
  (() => {
    function valueForRow(row, key, type) {
      const raw = row.getAttribute(`data-sort-${key}`) || '';
      if (type === 'number') {
        const num = parseFloat(raw);
        return Number.isNaN(num) ? 0 : num;
      }
      if (type === 'date') {
        const ts = Date.parse(raw);
        return Number.isNaN(ts) ? 0 : ts;
      }
      return raw.toString().toLowerCase();
    }

    function updateIndicators(headers, sortState) {
      headers.forEach((btn) => {
        const indicator = btn.querySelector('.sort-indicator');
        if (!indicator) return;
        if (sortState.key === btn.dataset.sortKey) {
          indicator.textContent = sortState.dir === 'asc' ? '^' : 'v';
          btn.classList.add('fw-semibold');
        } else {
          indicator.textContent = '';
          btn.classList.remove('fw-semibold');
        }
      });
    }

    function applySort(table, key, dir) {
      const tbody = table.querySelector('tbody');
      const headers = table.querySelectorAll('[data-sort-key]');
      const type = (table.querySelector(`[data-sort-key="${key}"]`)?.dataset.sortType) || 'text';
      const rows = Array.from(tbody.querySelectorAll('tr'));
      rows.sort((a, b) => {
        const aVal = valueForRow(a, key, type);
        const bVal = valueForRow(b, key, type);
        if (type === 'text') {
          const cmp = aVal.localeCompare(bVal, undefined, { sensitivity: 'base' });
          return dir === 'asc' ? cmp : -cmp;
        }
        return dir === 'asc' ? aVal - bVal : bVal - aVal;
      });
      tbody.innerHTML = '';
      rows.forEach((row) => tbody.appendChild(row));
      table.dataset.sortStateKey = key;
      table.dataset.sortStateDir = dir;
      updateIndicators(headers, { key, dir });
    }

    function initSorting(table) {
      const headers = table.querySelectorAll('[data-sort-key]');
      if (!headers.length) return;
      let sortState = { key: table.dataset.sortStateKey || headers[0].dataset.sortKey, dir: 'asc' };
      headers.forEach((btn) => {
        btn.addEventListener('click', () => {
          const key = btn.dataset.sortKey;
          const nextDir = sortState.key === key && sortState.dir === 'desc' ? 'asc' : 'desc';
          sortState = { key, dir: nextDir };
          applySort(table, key, nextDir);
        });
      });
      applySort(table, sortState.key, sortState.dir);
    }

    function tableToData(table) {
      const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
      const rows = Array.from(table.querySelectorAll('tbody tr')).map(tr =>
        Array.from(tr.cells).map(td => td.textContent.trim())
      );
      return { headers, rows };
    }

    function downloadFile(content, type, filename) {
      const blob = new Blob([content], { type });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    }

    function toCsv(data) {
      const esc = (val) => {
        const s = val.replace(/"/g, '""');
        if (/[",\r\n]/.test(s)) return `"${s}"`;
        return s;
      };
      const lines = [data.headers.map(esc).join(',')];
      data.rows.forEach(row => lines.push(row.map(esc).join(',')));
      return '\uFEFF' + lines.join('\r\n');
    }

    function handleExportClick(evt) {
      const btn = evt.target.closest('[data-export-target]');
      if (!btn) return;
      const tableId = btn.getAttribute('data-export-target');
      const format = btn.getAttribute('data-export-format');
      const table = document.getElementById(tableId);
      if (!table) return;
      const data = tableToData(table);
      const date = new Date();
      const stamp = date.toISOString().slice(0, 19).replace(/[:T]/g, '');
      const filename = `${tableId}-${stamp}.${format === 'excel' ? 'xls' : 'csv'}`;
      const csv = toCsv(data);
      if (format === 'excel') {
        downloadFile(csv, 'application/vnd.ms-excel', filename);
      } else {
        downloadFile(csv, 'text/csv', filename);
      }
    }

    document.querySelectorAll('.sortable-table').forEach(initSorting);
    document.addEventListener('click', handleExportClick);
  })();
  </script>
</div>


