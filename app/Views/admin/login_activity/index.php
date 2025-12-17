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
 * @var array $filters
 * @var int $page
 * @var int $perPage
 * @var array $perPageOptions
 * @var int $total
 * @var int $totalPages
 */

$eventOptions = [
    '' => 'Any',
    'login' => 'Login',
    'logout' => 'Logout',
    'session_expired' => 'Session Expired',
];
?>

<div class="container-fluid py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-0">Login Activity</h2>
      <p class="text-muted mb-0">Track when users log in, log out, or time out.</p>
    </div>
    <span class="badge bg-secondary">Total entries: <?= number_format($total) ?></span>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <form class="row gy-3 gx-3 align-items-end" method="GET">
        <div class="col-md-4">
          <label class="form-label">User</label>
          <input type="text" name="user" class="form-control" value="<?= htmlspecialchars($filters['user'] ?? '') ?>" placeholder="Username">
        </div>
        <div class="col-md-3">
          <label class="form-label">Event</label>
          <select name="event" class="form-select">
            <?php foreach ($eventOptions as $value => $label): ?>
              <option value="<?= $value ?>" <?= ($filters['event'] ?? '') === $value ? 'selected' : '' ?>>
                <?= $label ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Date from</label>
          <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date to</label>
          <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
        </div>
        <div class="col-md-1">
          <label class="form-label">Per page</label>
          <select name="per_page" class="form-select">
            <?php foreach ($perPageOptions as $option): ?>
              <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-filter me-1"></i> Apply filters
          </button>
          <a href="/admin/login-activity" class="btn btn-outline-secondary">Reset</a>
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
            <th style="width: 120px;">Time</th>
            <th>User</th>
            <th>Event</th>
            <th>IP Address</th>
            <th>User Agent</th>
          </tr>
          </thead>
          <tbody>
          <?php foreach ($logs as $log): ?>
            <tr>
              <td class="text-nowrap"><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($log['created_at']))) ?></td>
              <td><?= htmlspecialchars($log['username'] ?? 'Unknown') ?></td>
              <td>
                <span class="badge bg-<?= $log['event_type'] === 'login' ? 'success' : ($log['event_type'] === 'logout' ? 'secondary' : 'warning text-dark') ?>">
                  <?= ucwords(str_replace('_', ' ', $log['event_type'])) ?>
                </span>
              </td>
              <td><?= htmlspecialchars($log['ip_address'] ?? '-') ?></td>
              <td class="text-break small"><?= htmlspecialchars($log['user_agent'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?>
            <tr>
              <td colspan="5" class="text-center text-muted py-5">No activity matches your filters.</td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <nav aria-label="Login activity pagination" class="mt-3">
    <ul class="pagination justify-content-center">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($filters, ['page' => $i, 'per_page' => $perPage])) ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
</div>

