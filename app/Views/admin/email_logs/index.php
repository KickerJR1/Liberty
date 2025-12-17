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
<div class="container-fluid py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-0">Email History</h2>
      <p class="text-muted mb-0">Review messages sent through the platform.</p>
    </div>
    <span class="badge bg-light text-secondary">Total: <?= number_format($meta['total']) ?></span>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <form class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label">Search</label>
          <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($filters['q'] ?? '') ?>" placeholder="Subject, body, recipients">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date from</label>
          <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date to</label>
          <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Per page</label>
          <select name="per_page" class="form-select">
            <?php foreach ($perPageOptions as $option): ?>
              <option value="<?= $option ?>" <?= $filters['per_page'] == $option ? 'selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i> Filter</button>
          <a href="/admin/email-log" class="btn btn-outline-secondary flex-fill">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead class="table-light">
          <tr>
            <th>Sent</th>
            <th>Sender</th>
            <th>Recipients</th>
            <th>Subject</th>
            <th class="text-end">Actions</th>
          </tr>
          </thead>
          <tbody>
          <?php if (empty($logs)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No emails found.</td></tr>
          <?php else: ?>
            <?php foreach ($logs as $log): ?>
              <tr>
                <td><?= htmlspecialchars($log['sent_at']) ?></td>
                <td><?= htmlspecialchars($log['sender_name'] ?? 'System') ?></td>
                <td class="text-break small"><?= htmlspecialchars($log['recipients']) ?></td>
                <td>
                  <div class="fw-semibold"><?= htmlspecialchars($log['subject']) ?></div>
                  <div class="text-muted small"><?= htmlspecialchars(mb_strimwidth(strip_tags($log['body']), 0, 120, 'â€¦')) ?></div>
                </td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-secondary" type="button"
                          data-bs-toggle="collapse"
                          data-bs-target="#log-details-<?= $log['id'] ?>">
                    Details
                  </button>
                  <form method="POST" class="d-inline" onsubmit="return confirm('Delete this log entry?');">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <button class="btn btn-sm btn-outline-danger" name="delete_log" value="<?= $log['id'] ?>">
                      Delete
                    </button>
                  </form>
                </td>
              </tr>
              <tr class="collapse" id="log-details-<?= $log['id'] ?>">
                <td colspan="5">
                  <div class="p-3 bg-light rounded">
                    <h6 class="text-muted">Message Preview</h6>
                    <div class="border rounded p-3 bg-white">
                      <?php if ($log['is_html']): ?>
                        <div class="text-muted small mb-2">
                          HTML content preview (displayed as sanitized text to prevent embedded scripts).
                        </div>
                      <?php endif; ?>
                      <pre class="mb-0 text-wrap"><?= htmlspecialchars($log['body']) ?></pre>
                    </div>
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

