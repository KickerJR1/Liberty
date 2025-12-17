<?php
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Bible Games - Weekly Assignments</h3>
    <div class="d-flex gap-2">
      <a href="/bible/adventures" class="btn btn-outline-secondary btn-sm">Back to Games</a>
    </div>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h5 class="card-title mb-3">Assign Verse of the Week</h5>
      <form method="POST" class="row g-3">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? ($_SESSION['_token'] ?? '')) ?>">
        <div class="col-md-3">
          <label class="form-label">Group</label>
          <select name="group_id" class="form-select" required>
            <option value="">Select group</option>
            <?php foreach ($groups as $group): ?>
              <option value="<?= (int)$group['id'] ?>"><?= htmlspecialchars($group['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Book</label>
          <select name="book" class="form-select" id="assignBook" required>
            <option value="">Select book</option>
            <?php foreach ($books as $book): ?>
              <option value="<?= (int)$book['id'] ?>"><?= htmlspecialchars($book['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Chapter</label>
          <select name="chapter" id="assignChapter" class="form-select" required>
            <option value="">Select chapter</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Verse Start</label>
          <select name="verse_start" id="assignVerseStart" class="form-select" required>
            <option value="">Select verse</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Verse End (optional)</label>
          <select name="verse_end" id="assignVerseEnd" class="form-select">
            <option value="">(Same as start)</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Week Start</label>
          <input type="date" name="week_start" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Week End</label>
          <input type="date" name="week_end" class="form-control" required>
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-primary">Save Assignment</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="card-title mb-3">Upcoming & Recent Assignments</h5>
      <?php if (empty($assignments)): ?>
        <p class="text-muted mb-0">No assignments found.</p>
      <?php else: ?>
        <div class="d-flex justify-content-end flex-wrap gap-2 mb-2">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-export-target="assignments-table" data-export-format="csv">Download CSV</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" data-export-target="assignments-table" data-export-format="excel">Download Excel</button>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle" data-assignments-table id="assignments-table">
            <thead>
              <tr>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="group">
                    Group <span class="sort-indicator" aria-hidden="true"></span>
                  </button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="reference">
                    Reference <span class="sort-indicator" aria-hidden="true"></span>
                  </button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="week_start">
                    Verse Start <span class="sort-indicator" aria-hidden="true"></span>
                  </button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="week_end">
                    Week End <span class="sort-indicator" aria-hidden="true"></span>
                  </button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="created_by">
                    Created By <span class="sort-indicator" aria-hidden="true"></span>
                  </button>
                </th>
                <th scope="col">
                  <button type="button" class="btn btn-link p-0 text-decoration-none sort-btn" data-sort-key="created_at">
                    Created At <span class="sort-indicator" aria-hidden="true"></span>
                  </button>
                </th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($assignments as $row): ?>
                <?php
                  $bookName = '';
                  foreach ($books as $b) {
                    if ((int)$b['id'] === (int)$row['verse_book_id']) {
                      $bookName = $b['name'];
                      break;
                    }
                  }
                  $ref = $bookName . ' ' . (int)$row['verse_chapter'] . ':' . (int)$row['verse_start_verse'];
                  if (!empty($row['verse_end_verse']) && (int)$row['verse_end_verse'] !== (int)$row['verse_start_verse']) {
                    $ref .= '-' . (int)$row['verse_end_verse'];
                  }
                ?>
                <tr
                  data-sort-group="<?= htmlspecialchars($row['group_name'] ?? '') ?>"
                  data-sort-reference="<?= htmlspecialchars($ref) ?>"
                  data-sort-week-start="<?= htmlspecialchars($row['week_start'] ?? '') ?>"
                  data-sort-week-end="<?= htmlspecialchars($row['week_end'] ?? '') ?>"
                  data-sort-created-by="<?= htmlspecialchars($row['creator'] ?? '') ?>"
                  data-sort-created-at="<?= htmlspecialchars($row['created_at'] ?? '') ?>"
                >
                  <td><?= htmlspecialchars($row['group_name'] ?? '') ?></td>
                  <td><?= htmlspecialchars($ref) ?></td>
                  <td><?= htmlspecialchars($row['week_start']) ?></td>
                  <td><?= htmlspecialchars($row['week_end']) ?></td>
                  <td><?= htmlspecialchars($row['creator'] ?? '') ?></td>
                  <td><?= htmlspecialchars($row['created_at'] ?? '') ?></td>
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
    const bookSel = document.getElementById('assignBook');
    const chapSel = document.getElementById('assignChapter');
    const verseStartSel = document.getElementById('assignVerseStart');
    const verseEndSel = document.getElementById('assignVerseEnd');
    const chaptersByBook = <?= json_encode($chaptersByBook ?? []) ?>;
    const versesByBook = <?= json_encode($versesByBook ?? []) ?>;

    function clearSelect(sel, placeholder) {
      sel.innerHTML = '';
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = placeholder;
      sel.appendChild(opt);
    }

    function loadChapters(bookId) {
      clearSelect(chapSel, 'Select chapter');
      clearSelect(verseStartSel, 'Select verse');
      clearSelect(verseEndSel, '(Same as start)');
      if (!bookId) return;
      const key = String(bookId);
      const local = chaptersByBook[key] || chaptersByBook[Number(bookId)] || [];
      const fill = (arr) => {
        arr.forEach(ch => {
          const opt = document.createElement('option');
          opt.value = ch;
          opt.textContent = ch;
          chapSel.appendChild(opt);
        });
      };
      if (local.length) {
        fill(local);
      } else {
        fetch(`/bible/adventures/chapters/${bookId}`)
          .then(r => r.json())
          .then(data => fill(data.chapters || []))
          .catch(() => {});
      }
    }

    function loadVerses(bookId, chapter) {
      clearSelect(verseStartSel, 'Select verse');
      clearSelect(verseEndSel, '(Same as start)');
      if (!bookId || !chapter) return;
      const bKey = String(bookId);
      const cKey = String(chapter);
      const local = (versesByBook[bKey] && versesByBook[bKey][cKey]) ? versesByBook[bKey][cKey] : [];
      const fill = (verses) => {
        verses.forEach(v => {
          const opt1 = document.createElement('option');
          opt1.value = v;
          opt1.textContent = v;
          verseStartSel.appendChild(opt1);
          const opt2 = document.createElement('option');
          opt2.value = v;
          opt2.textContent = v;
          verseEndSel.appendChild(opt2);
        });
      };
      if (local.length) {
        fill(local);
      } else {
        fetch(`/bible/adventures/verses/${bookId}/${chapter}`)
          .then(r => r.json())
          .then(data => fill(data.verses || []))
          .catch(() => {});
      }
    }

    function validateEnd() {
      const start = parseInt(verseStartSel.value, 10);
      const end = parseInt(verseEndSel.value, 10);
      if (verseEndSel.value && !isNaN(start) && !isNaN(end) && end < start) {
        verseEndSel.setCustomValidity('End verse must be greater than or equal to start');
      } else {
        verseEndSel.setCustomValidity('');
      }
    }

    bookSel?.addEventListener('change', (e) => loadChapters(e.target.value));
    chapSel?.addEventListener('change', (e) => loadVerses(bookSel.value, e.target.value));
    verseEndSel?.addEventListener('change', validateEnd);
    verseStartSel?.addEventListener('change', validateEnd);

    // preload first book/chapters/verses similar to Bookmarks UX
    const firstBook = bookSel?.options && bookSel.options.length > 1 ? bookSel.options[1].value : '';
    if (firstBook) {
      bookSel.value = firstBook;
      loadChapters(firstBook);
      // delay to allow chapters to populate
      setTimeout(() => {
        if (chapSel.options.length > 1) {
          chapSel.value = chapSel.options[1].value;
          loadVerses(firstBook, chapSel.value);
        }
      }, 150);
    }

    const table = document.querySelector('[data-assignments-table]');
    if (table) {
      const tbody = table.querySelector('tbody');
      const headers = table.querySelectorAll('[data-sort-key]');
      const sortTypes = {
        group: 'text',
        reference: 'text',
        week_start: 'date',
        week_end: 'date',
        created_by: 'text',
        created_at: 'date',
      };
      const sortDataKeys = {
        group: 'sortGroup',
        reference: 'sortReference',
        week_start: 'sortWeekStart',
        week_end: 'sortWeekEnd',
        created_by: 'sortCreatedBy',
        created_at: 'sortCreatedAt',
      };
      let sortState = { key: 'week_start', dir: 'desc' };

      const parseDateValue = (value) => {
        if (!value) return null;
        const normalized = value.includes('T') ? value : value.replace(' ', 'T');
        const ts = Date.parse(normalized);
        return Number.isNaN(ts) ? null : ts;
      };

      const valueForRow = (row, key) => {
        const dataKey = sortDataKeys[key] || '';
        const raw = dataKey ? row.dataset[dataKey] || '' : '';
        if (sortTypes[key] === 'date') {
          return parseDateValue(raw);
        }
        return raw.toString().toLowerCase();
      };

      const updateIndicators = () => {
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
      };

      const applySort = (key, dir) => {
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const type = sortTypes[key] || 'text';
        rows.sort((a, b) => {
          const aVal = valueForRow(a, key);
          const bVal = valueForRow(b, key);
          if (type === 'date') {
            const aNum = typeof aVal === 'number' ? aVal : (dir === 'asc' ? Infinity : -Infinity);
            const bNum = typeof bVal === 'number' ? bVal : (dir === 'asc' ? Infinity : -Infinity);
            return dir === 'asc' ? aNum - bNum : bNum - aNum;
          }
          const cmp = aVal.localeCompare(bVal, undefined, { sensitivity: 'base' });
          return dir === 'asc' ? cmp : -cmp;
        });
        tbody.innerHTML = '';
        rows.forEach((row) => tbody.appendChild(row));
        sortState = { key, dir };
        updateIndicators();
      };

      headers.forEach((btn) => {
        btn.addEventListener('click', () => {
          const key = btn.dataset.sortKey;
          const nextDir = sortState.key === key && sortState.dir === 'desc' ? 'asc' : 'desc';
          applySort(key, nextDir);
        });
      });

      applySort(sortState.key, sortState.dir);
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

    document.addEventListener('click', handleExportClick);
  })();
  </script>
</div>


