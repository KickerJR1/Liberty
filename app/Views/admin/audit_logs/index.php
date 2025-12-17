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
 */
$filters = $meta['filters'];
$perPageOptions = $meta['per_page_options'];
?>

<div class="container-fluid py-4" data-audit-log>
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-0">Audit Log Viewer</h2>
      <p class="text-muted mb-0">Track page visits and navigation paths across the site.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="?<?= http_build_query(array_merge($filters, ['export' => 'csv'])) ?>" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
      </a>
      <a href="?<?= http_build_query(array_merge($filters, ['export' => 'pdf'])) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-file-pdf"></i> Export PDF
      </a>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" class="row g-3">
        <div class="col-md-3">
          <label class="form-label">User</label>
          <input type="text" name="user" class="form-control" value="<?= htmlspecialchars($filters['user'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">HTTP Method</label>
          <input type="text" name="method" class="form-control" value="<?= htmlspecialchars($filters['method'] ?? '') ?>" placeholder="GET">
        </div>
        <div class="col-md-3">
          <label class="form-label">Path contains</label>
          <input type="text" name="path" class="form-control" value="<?= htmlspecialchars($filters['path'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">IP Address</label>
          <input type="text" name="ip" class="form-control" value="<?= htmlspecialchars($filters['ip'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Per Page</label>
          <select name="per_page" class="form-select">
            <?php foreach ($perPageOptions as $option): ?>
              <option value="<?= $option ?>" <?= (int)$filters['per_page'] === $option ? 'selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Date From</label>
          <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Date To</label>
          <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
        </div>
        <div class="col-12 d-flex gap-2">
          <button class="btn btn-primary"><i class="bi bi-funnel"></i> Apply Filters</button>
          <a href="/admin/audit-log" class="btn btn-outline-secondary">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-striped table-hover mb-0 align-middle">
          <thead class="table-light">
          <tr>
            <th>Timestamp</th>
            <th>User</th>
            <th>Method</th>
            <th>Path</th>
            <th>IP</th>
            <th>User Agent</th>
          </tr>
          </thead>
          <tbody data-log-table>
          <?php if (empty($logs)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No audit entries found.</td></tr>
          <?php else: ?>
            <?php foreach ($logs as $log): ?>
              <tr>
                <td><?= htmlspecialchars($log['created_at']) ?></td>
                <td><?= htmlspecialchars($log['username'] ?? 'Guest') ?></td>
                <td><span class="badge bg-secondary"><?= htmlspecialchars($log['method']) ?></span></td>
                <td class="text-break"><?= htmlspecialchars($log['path']) ?></td>
                <td><?= htmlspecialchars($log['ip_address'] ?? '-') ?></td>
                <td class="text-break small"><?= htmlspecialchars($log['user_agent'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <nav class="mt-3">
    <ul class="pagination justify-content-center">
      <?php for ($page = 1; $page <= $meta['total_pages']; $page++): ?>
        <li class="page-item <?= $page === $meta['page'] ? 'active' : '' ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($filters, ['page' => $page])) ?>">
            <?= $page ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
</div>

