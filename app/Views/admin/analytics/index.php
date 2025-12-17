<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$formatBytes = function (?int $bytes): string {
  if ($bytes === null || $bytes <= 0) {
    return 'N/A';
  }
  $units = ['B', 'KB', 'MB', 'GB', 'TB'];
  $power = (int)min(count($units) - 1, floor(($bytes > 0 ? log($bytes) : 0) / log(1024)));
  return round($bytes / (1024 ** $power), 1) . ' ' . $units[$power];
};

$system = $system ?? [];
$access = $access ?? [];
$peak = $peak ?? [];
$recentErrors = $system['recent_errors'] ?? [];
$peakData = $peak['buckets'] ?? [];
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="h3 mb-1">Analytics Overview</h1>
      <p class="text-muted mb-0">Server health, traffic trends, and activity hot-spots.</p>
    </div>
    <a href="/admin" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left"></i> Back to Admin
    </a>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between mb-2">
            <h5 class="card-title mb-0">CPU Load</h5>
            <span class="text-muted small"><?= $system['cpu_load'] !== null ? number_format($system['cpu_load'], 2) : 'N/A' ?></span>
          </div>
          <div class="progress progress-thin mb-2">
            <div class="progress-bar bg-primary" style="width: <?= min(100, (float)($system['cpu_percent'] ?? 0)) ?>%">
              <?= $system['cpu_percent'] !== null ? $system['cpu_percent'] . '%' : '' ?>
            </div>
          </div>
          <p class="text-muted small mb-0">
            Host: <?= htmlspecialchars($system['server'] ?? 'Unknown') ?> Â· PHP <?= htmlspecialchars($system['php_version'] ?? 'N/A') ?>
          </p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between mb-2">
            <h5 class="card-title mb-0">Memory Usage</h5>
            <span class="text-muted small"><?= $formatBytes($system['memory_usage'] ?? null) ?> / <?= $formatBytes($system['memory_limit'] ?? null) ?></span>
          </div>
          <div class="progress progress-thin mb-2">
            <div class="progress-bar bg-warning" style="width: <?= min(100, (float)($system['memory_percent'] ?? 0)) ?>%">
              <?= $system['memory_percent'] !== null ? $system['memory_percent'] . '%' : '' ?>
            </div>
          </div>
          <p class="text-muted small mb-0">
            Uptime: <?= htmlspecialchars($system['uptime'] ?? 'N/A') ?>
          </p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between mb-2">
            <h5 class="card-title mb-0">Disk Utilization</h5>
            <span class="text-muted small">
              <?= $formatBytes(($system['disk_total'] ?? null) - ($system['disk_free'] ?? 0)) ?>
              / <?= $formatBytes($system['disk_total'] ?? null) ?>
            </span>
          </div>
          <div class="progress progress-thin mb-2">
            <div class="progress-bar bg-success" style="width: <?= min(100, (float)($system['disk_used_percent'] ?? 0)) ?>%">
              <?= $system['disk_used_percent'] !== null ? $system['disk_used_percent'] . '%' : '' ?>
            </div>
          </div>
          <p class="text-muted small mb-0">
            Free: <?= $formatBytes($system['disk_free'] ?? null) ?>
          </p>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
              <h5 class="card-title mb-0">User Access (last <?= (int)($access['window_days'] ?? 30) ?> days)</h5>
              <p class="text-muted small mb-0">Requests flowing through the public site.</p>
            </div>
            <span class="badge bg-primary"><?= number_format((int)($access['total_requests'] ?? 0)) ?> hits</span>
          </div>
          <div class="row text-center mt-3">
            <div class="col-4">
              <div class="h4 mb-0"><?= number_format((int)($access['unique_visitors'] ?? 0)) ?></div>
              <small class="text-muted">Unique users</small>
            </div>
            <div class="col-4">
              <div class="h4 mb-0"><?= number_format((int)($access['guest_requests'] ?? 0)) ?></div>
              <small class="text-muted">Guest hits</small>
            </div>
            <div class="col-4">
              <div class="h4 mb-0"><?= number_format((int)(($access['total_requests'] ?? 0) - ($access['guest_requests'] ?? 0))) ?></div>
              <small class="text-muted">Authenticated</small>
            </div>
          </div>
          <hr>
          <div class="row">
            <div class="col-sm-6">
              <h6 class="text-uppercase text-muted small">Top Users</h6>
              <ul class="list-unstyled mb-0">
                <?php foreach (($access['top_users'] ?? []) as $user): ?>
                  <li class="d-flex justify-content-between">
                    <span><?= htmlspecialchars($user['label'] ?? 'Unknown') ?></span>
                    <span class="text-muted"><?= number_format((int)$user['hits']) ?></span>
                  </li>
                <?php endforeach; ?>
                <?php if (empty($access['top_users'])): ?>
                  <li class="text-muted small">No data</li>
                <?php endif; ?>
              </ul>
            </div>
            <div class="col-sm-6">
              <h6 class="text-uppercase text-muted small">Top Paths</h6>
              <ul class="list-unstyled mb-0">
                <?php foreach (($access['top_paths'] ?? []) as $path): ?>
                  <li class="d-flex justify-content-between">
                    <span class="text-truncate" style="max-width: 140px;"><?= htmlspecialchars($path['path'] ?? '/') ?></span>
                    <span class="text-muted"><?= number_format((int)$path['hits']) ?></span>
                  </li>
                <?php endforeach; ?>
                <?php if (empty($access['top_paths'])): ?>
                  <li class="text-muted small">No data</li>
                <?php endif; ?>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
              <h5 class="card-title mb-0">Peak Load (last <?= (int)($peak['hours'] ?? 168) ?> hrs)</h5>
              <p class="text-muted small mb-0">Hourly request buckets from audit logs.</p>
            </div>
            <?php if (!empty($peak['peak'])): ?>
              <span class="badge bg-danger">Peak: <?= number_format((int)$peak['peak']['hits']) ?> hits</span>
            <?php endif; ?>
          </div>
          <?php if (!empty($peakData)): ?>
            <div class="table-responsive">
              <table class="table table-sm mb-0">
                <thead>
                <tr>
                  <th>Window</th>
                  <th class="text-end">Requests</th>
                  <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($peakData, 0, 8) as $bucket): ?>
                  <?php $ratio = (int)$peak['peak']['hits'] > 0 ? ((int)$bucket['hits'] / (int)$peak['peak']['hits']) * 100 : 0; ?>
                  <tr>
                    <td><?= htmlspecialchars($bucket['bucket']) ?></td>
                    <td class="text-end"><?= number_format((int)$bucket['hits']) ?></td>
                    <td style="width: 130px;">
                      <div class="progress progress-thin">
                        <div class="progress-bar bg-info" style="width: <?= min(100, round($ratio)) ?>%"></div>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No audit log data captured yet.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="card-title mb-0">Error Activity (7 days)</h5>
            <a href="/admin/error-logs" class="badge bg-secondary text-decoration-none">
              <?= count($recentErrors) ?> categories Â· View log
            </a>
          </div>
          <?php if (!empty($recentErrors)): ?>
            <ul class="list-group list-group-flush">
              <?php foreach ($recentErrors as $error): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <span class="text-uppercase small text-muted"><?= htmlspecialchars($error['level'] ?? 'unknown') ?></span>
                  <span class="badge bg-danger"><?= number_format((int)$error['total']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="text-muted mb-0">No errors recorded in the last 7 days. ðŸŽ‰</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">Notes</h5>
          <p class="text-muted">
            Data sources include <strong>audit_logs</strong> (request telemetry) and <strong>error_logs</strong> (system
            health). Peak windows highlight the busiest hours so you can align maintenance windows or capacity planning.
          </p>
          <ul class="list-unstyled text-muted small mb-0">
            <li><i class="bi bi-check-circle text-success me-1"></i> Access limited to Administrator &amp; Pastor roles.</li>
            <li><i class="bi bi-cloud-arrow-down me-1"></i> Metrics refresh on page load. Add scheduled jobs for archival reporting.</li>
            <li><i class="bi bi-graph-up-arrow me-1"></i> Extend with external APM (New Relic, Datadog) if deeper tracing is needed.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

