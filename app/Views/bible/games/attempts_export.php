<?php
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Bible Adventures - Attempts Export</h3>
    <a href="/bible/adventures" class="btn btn-outline-secondary btn-sm">Back</a>
  </div>

  <?php if (empty($attempts)): ?>
    <div class="alert alert-info">No attempts to export.</div>
  <?php else: ?>
    <div class="d-flex justify-content-end gap-2 mb-2 flex-wrap">
      <button type="button" class="btn btn-outline-secondary btn-sm" data-export-target="attempts-export-table" data-export-format="csv">Download CSV</button>
      <button type="button" class="btn btn-outline-secondary btn-sm" data-export-target="attempts-export-table" data-export-format="excel">Download Excel</button>
    </div>
    <div class="table-responsive">
      <table class="table table-sm align-middle sortable-table" id="attempts-export-table">
        <thead>
          <tr>
            <th scope="col"><button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="user" data-sort-type="text">User <span class="sort-indicator" aria-hidden="true"></span></button></th>
            <th scope="col"><button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="group" data-sort-type="text">Group <span class="sort-indicator" aria-hidden="true"></span></button></th>
            <th scope="col"><button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="mode" data-sort-type="text">Mode <span class="sort-indicator" aria-hidden="true"></span></button></th>
            <th scope="col"><button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="score" data-sort-type="number">Score <span class="sort-indicator" aria-hidden="true"></span></button></th>
            <th scope="col"><button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="accuracy" data-sort-type="number">Accuracy (%) <span class="sort-indicator" aria-hidden="true"></span></button></th>
            <th scope="col"><button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="time_ms" data-sort-type="number">Time (ms) <span class="sort-indicator" aria-hidden="true"></span></button></th>
            <th scope="col"><button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="created_at" data-sort-type="date">When <span class="sort-indicator" aria-hidden="true"></span></button></th>
            <th scope="col"><button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="detail" data-sort-type="text">Detail (JSON) <span class="sort-indicator" aria-hidden="true"></span></button></th>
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
              data-sort-detail="<?= htmlspecialchars($a['detail_json'] ?? '') ?>"
            >
              <td><?= htmlspecialchars($a['username'] ?? '') ?></td>
              <td><?= htmlspecialchars($a['group_name'] ?? '') ?></td>
              <td><?= htmlspecialchars($a['mode'] ?? '') ?></td>
              <td><?= (int)($a['score'] ?? 0) ?></td>
              <td><?= number_format((float)($a['accuracy_pct'] ?? 0), 2) ?></td>
              <td><?= (int)($a['time_ms'] ?? 0) ?></td>
              <td><?= htmlspecialchars($a['created_at'] ?? '') ?></td>
              <td><code class="small text-wrap"><?= htmlspecialchars($a['detail_json'] ?? '') ?></code></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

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


