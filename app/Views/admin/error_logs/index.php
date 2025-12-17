<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
/**
 * @var array $logs
 * @var array $meta
 * @var array $searchTerms
 * @var array $statusOptions
 * @var string $error
 * @var string $success
 */

$currentSort = $meta['sort'];
$currentDirection = $meta['direction'];
$buildSortUrl = function (string $column) use ($meta, $currentSort, $currentDirection): string {
    $direction = ($currentSort === $column && $currentDirection === 'ASC') ? 'DESC' : 'ASC';
    $query = array_merge($meta['filters'], [
        'sort' => $column,
        'direction' => $direction,
        'page' => 1,
        'per_page' => $meta['per_page'],
    ]);
    return '?' . http_build_query($query);
};
$sortIndicator = function (string $column) use ($currentSort, $currentDirection): string {
    if ($currentSort !== $column) {
        return '';
    }
    return $currentDirection === 'ASC'
        ? '<i class="bi bi-arrow-up ms-1"></i>'
        : '<i class="bi bi-arrow-down ms-1"></i>';
};
$exportUrl = '?' . http_build_query(array_merge($meta['filters'], [
    'sort' => $meta['sort'],
    'direction' => $meta['direction'],
    'per_page' => $meta['per_page'],
    'export' => 'csv',
]));
?>
<div class="container-fluid py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-0">Error Analytics</h2>
      <p class="text-muted mb-0">Search, review, and triage captured application errors.</p>
    </div>
    <div class="text-end d-flex flex-column align-items-end gap-2">
      <span class="badge bg-secondary">Total records: <?= number_format($meta['total']) ?></span>
      <a href="<?= $exportUrl ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-download me-1"></i> Export CSV
      </a>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($success) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <form class="row gy-3 gx-3 align-items-end" method="GET">
        <div class="col-md-4">
          <label class="form-label">Smart search</label>
          <input type="text" name="q" class="form-control" placeholder="Message, class, user..."
                 value="<?= htmlspecialchars($meta['filters']['q'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="">Any</option>
            <?php foreach ($statusOptions as $status): ?>
              <option value="<?= $status ?>" <?= ($meta['filters']['status'] ?? '') === $status ? 'selected' : '' ?>>
                <?= ucfirst($status) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Level</label>
          <select name="level" class="form-select">
            <option value="">Any</option>
            <?php foreach (['error', 'warning', 'info'] as $level): ?>
              <option value="<?= $level ?>" <?= ($meta['filters']['level'] ?? '') === $level ? 'selected' : '' ?>>
                <?= ucfirst($level) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">User</label>
          <input type="text" name="user" class="form-control" value="<?= htmlspecialchars($meta['filters']['user'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Class</label>
          <input type="text" name="class" class="form-control" value="<?= htmlspecialchars($meta['filters']['class'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Status code</label>
          <input type="number" name="code" class="form-control" value="<?= htmlspecialchars($meta['filters']['code'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date from</label>
          <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($meta['filters']['date_from'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date to</label>
          <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($meta['filters']['date_to'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Per page</label>
          <select name="per_page" class="form-select">
            <?php foreach ($meta['per_page_options'] as $option): ?>
              <option value="<?= $option ?>" <?= (int)$meta['per_page'] === $option ? 'selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-12 d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-search me-1"></i> Apply filters
          </button>
          <a href="/admin/error-logs" class="btn btn-outline-secondary">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <form method="POST" class="card shadow-sm" id="bulkForm">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-3">
        <div class="d-flex gap-2 align-items-center">
          <select name="new_status" class="form-select form-select-sm" style="max-width: 200px;">
            <?php foreach ($statusOptions as $status): ?>
              <option value="<?= $status ?>"><?= ucfirst($status) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="note" class="form-control form-control-sm" placeholder="Resolution note (optional)" style="max-width: 280px;">
          <button type="submit" name="action" value="update_status" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-check2-circle me-1"></i> Update selected
          </button>
        </div>
        <div class="small text-muted">
          Showing page <?= $meta['page'] ?> of <?= $meta['total_pages'] ?>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-light">
          <tr>
            <th style="width:30px;">
              <input type="checkbox" id="checkAll">
            </th>
            <th>ID</th>
            <th>
              <a href="<?= $buildSortUrl('created_at') ?>" class="text-decoration-none text-dark">
                When <?= $sortIndicator('created_at') ?>
              </a>
            </th>
            <th>
              <a href="<?= $buildSortUrl('status') ?>" class="text-decoration-none text-dark">
                Status <?= $sortIndicator('status') ?>
              </a>
            </th>
            <th>
              <a href="<?= $buildSortUrl('level') ?>" class="text-decoration-none text-dark">
                Level <?= $sortIndicator('level') ?>
              </a>
            </th>
            <th>
              <a href="<?= $buildSortUrl('username') ?>" class="text-decoration-none text-dark">
                User <?= $sortIndicator('username') ?>
              </a>
            </th>
            <th>
              <a href="<?= $buildSortUrl('status_code') ?>" class="text-decoration-none text-dark">
                Code <?= $sortIndicator('status_code') ?>
              </a>
            </th>
            <th>Location</th>
            <th style="width:35%;">Message</th>
            <th style="width:70px;"></th>
          </tr>
          </thead>
          <tbody id="logTable" data-search-terms='<?= htmlspecialchars(json_encode($searchTerms, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>'>
          <?php foreach ($logs as $log): ?>
            <tr class="log-row">
              <td>
                <input type="checkbox" name="ids[]" value="<?= $log['id'] ?>">
              </td>
              <td class="text-muted">#<?= $log['id'] ?></td>
              <td><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($log['created_at']))) ?></td>
              <td>
                <span class="badge bg-<?= $log['status'] === 'open' ? 'danger' : ($log['status'] === 'acknowledged' ? 'success' : 'secondary') ?>">
                  <?= ucfirst($log['status']) ?>
                </span>
              </td>
              <td><?= ucfirst(htmlspecialchars($log['level'])) ?></td>
              <td><?= htmlspecialchars($log['username'] ?? 'Guest') ?></td>
              <td><?= htmlspecialchars($log['status_code'] ?? '-') ?></td>
              <td class="log-highlight">
                <?= htmlspecialchars($log['class_name'] ?? 'n/a') ?>
                <?php if (!empty($log['function_name'])): ?>
                  <div class="small text-muted"><?= htmlspecialchars($log['function_name']) ?></div>
                <?php endif; ?>
              </td>
              <td class="log-highlight">
                <?= htmlspecialchars(mb_strimwidth($log['message'], 0, 120, 'â€¦')) ?>
                <?php if (!empty($log['resolution_note'])): ?>
                  <div class="small text-muted">Note: <?= htmlspecialchars($log['resolution_note']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#log-details-<?= $log['id'] ?>">
                  Details
                </button>
              </td>
            </tr>
            <tr class="collapse log-details" id="log-details-<?= $log['id'] ?>">
              <td colspan="10">
                <div class="p-3 bg-light rounded border">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <h6 class="text-uppercase small text-muted">Request</h6>
                      <p class="mb-2 log-highlight">
                        <strong>URL:</strong> <?= htmlspecialchars($log['request_uri'] ?? '') ?><br>
                        <strong>Method:</strong> <?= htmlspecialchars($log['http_method'] ?? '') ?><br>
                        <strong>IP:</strong> <?= htmlspecialchars($log['ip_address'] ?? '') ?><br>
                        <strong>User Agent:</strong> <?= htmlspecialchars($log['user_agent'] ?? '') ?>
                      </p>
                      <h6 class="text-uppercase small text-muted mt-3">Context</h6>
                      <pre class="bg-white rounded border p-2 small log-highlight"><?= htmlspecialchars($log['context'] ?? 'No additional context.') ?></pre>
                    </div>
                    <div class="col-md-6">
                      <h6 class="text-uppercase small text-muted">Stack trace</h6>
                      <pre class="bg-white rounded border p-2 small"><?= htmlspecialchars($log['stack_trace'] ?? 'No trace available.') ?></pre>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?>
            <tr>
              <td colspan="10" class="text-center text-muted py-5">
                No error logs match your filters.
              </td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </form>

  <nav aria-label="Error log pagination" class="mt-3">
    <ul class="pagination justify-content-center">
      <?php $query = $meta['filters']; ?>
      <?php for ($i = 1; $i <= $meta['total_pages']; $i++): ?>
        <?php $query['page'] = $i; ?>
        <li class="page-item <?= $i === $meta['page'] ? 'active' : '' ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($meta['filters'], [
              'page' => $i,
              'per_page' => $meta['per_page'],
              'sort' => $meta['sort'],
              'direction' => $meta['direction'],
          ])) ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
</div>

<script>
  (function () {
    const table = document.getElementById('logTable');
    if (!table) return;

    const terms = JSON.parse(table.dataset.searchTerms || '[]');
    if (terms.length === 0) return;

    const regexes = terms.map(term => new RegExp(term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'gi'));

    table.querySelectorAll('.log-highlight').forEach(node => {
      let html = node.innerHTML;
      regexes.forEach(regex => {
        html = html.replace(regex, match => `<mark class="bg-warning text-dark">${match}</mark>`);
      });
      node.innerHTML = html;
    });
  })();

  (function () {
    const checkAll = document.getElementById('checkAll');
    if (!checkAll) return;
    const checkboxes = document.querySelectorAll('#logTable input[type="checkbox"]');
    checkAll.addEventListener('change', () => {
      checkboxes.forEach(cb => cb.checked = checkAll.checked);
    });
  })();
</script>

