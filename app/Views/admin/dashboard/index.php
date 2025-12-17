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
 * @var array $stats
 * @var array $recentLogins
 * @var array $healthData
 */
?>

<div class="container py-5" data-dashboard>
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-1">Admin Dashboard</h2>
      <p class="text-muted mb-0">Quick insights, recent activity, and system health.</p>
    </div>
    <span class="badge bg-light text-secondary">Auto-refresh every 60 seconds</span>
  </div>

  <div class="row g-3 mb-4" data-dashboard-stats>
    <div class="col-md-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <p class="text-muted text-uppercase small mb-1">Total Users</p>
          <h3 class="fw-bold mb-0" data-stat="totalUsers"><?= number_format($stats['totalUsers']) ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <p class="text-muted text-uppercase small mb-1">Pending Approvals</p>
          <h3 class="fw-bold mb-0 text-warning" data-stat="pendingRequests"><?= number_format($stats['pendingRequests']) ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <p class="text-muted text-uppercase small mb-1">Active Sessions</p>
          <h3 class="fw-bold mb-0 text-success" data-stat="activeSessions"><?= number_format($stats['activeSessions']) ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <p class="text-muted text-uppercase small mb-1">Failed Logins (24h)</p>
          <h3 class="fw-bold mb-0 text-danger" data-stat="failedLogins24h"><?= number_format($stats['failedLogins24h']) ?></h3>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h5 class="card-title mb-0">System Health</h5>
        <span class="text-muted" data-health-summary><?= htmlspecialchars($healthData['summary']) ?></span>
      </div>
      <div class="chart-fade chart-visible" data-chart-wrapper>
        <canvas id="systemHealthChart"
                data-labels='<?= json_encode($healthData['labels']) ?>'
                data-success='<?= json_encode($healthData['success']) ?>'
                data-failed='<?= json_encode($healthData['failed']) ?>'>
        </canvas>
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Recent Login Activity</h5>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-refresh-now>
          <i class="bi bi-arrow-repeat"></i> Refresh
        </button>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead class="table-light">
          <tr>
            <th>User</th>
            <th>Event</th>
            <th>IP</th>
            <th>When</th>
          </tr>
          </thead>
          <tbody data-recent-logins>
          <?php foreach ($recentLogins as $entry): ?>
            <tr>
              <td><?= htmlspecialchars($entry['username'] ?? 'Guest') ?></td>
              <td>
                <?php if ($entry['event_type'] === 'login'): ?>
                  <span class="badge bg-success">Login</span>
                <?php elseif ($entry['event_type'] === 'logout'): ?>
                  <span class="badge bg-secondary">Logout</span>
                <?php else: ?>
                  <span class="badge bg-danger">Failed</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($entry['ip_address'] ?? '-') ?></td>
              <td><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($entry['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($recentLogins)): ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-4">No recent activity.</td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<style>
  .chart-fade {
    opacity: 0;
    transition: opacity 0.4s ease;
  }
  .chart-visible {
    opacity: 1;
  }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  (function () {
    const dashboard = document.querySelector('[data-dashboard]');
    if (!dashboard) {
      return;
    }

    const chartWrapper = dashboard.querySelector('[data-chart-wrapper]');
    const canvas = document.getElementById('systemHealthChart');
    const refreshBtn = dashboard.querySelector('[data-refresh-now]');
    const recentTbody = dashboard.querySelector('[data-recent-logins]');
    const statNodes = dashboard.querySelectorAll('[data-stat]');
    const summaryNode = dashboard.querySelector('[data-health-summary]');

    const ctx = canvas.getContext('2d');
    let chart;

    function makeChart(labels, successData, failedData) {
      if (chart) {
        chart.destroy();
      }
      chart = new Chart(ctx, {
        type: 'bar',
        data: {
          labels,
          datasets: [
            {
              label: 'Successful Logins',
              data: successData,
              backgroundColor: 'rgba(25, 135, 84, 0.7)',
              borderColor: 'rgba(25, 135, 84, 1)',
              borderWidth: 1,
            },
            {
              label: 'Failed Logins',
              data: failedData,
              backgroundColor: 'rgba(220, 53, 69, 0.7)',
              borderColor: 'rgba(220, 53, 69, 1)',
              borderWidth: 1,
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
              ticks: { precision: 0 }
            }
          }
        }
      });
    }

    (function initChartFromDataset() {
      const labels = JSON.parse(canvas.dataset.labels || '[]');
      const success = JSON.parse(canvas.dataset.success || '[]');
      const failed = JSON.parse(canvas.dataset.failed || '[]');
      makeChart(labels, success, failed);
    })();

    function updateStats(stats) {
      statNodes.forEach(node => {
        const key = node.getAttribute('data-stat');
        if (key && stats.hasOwnProperty(key)) {
          node.textContent = Number(stats[key]).toLocaleString();
        }
      });
    }

    const escapeHtml = (value) => {
      if (value === null || value === undefined) return '';
      return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    };

    function updateRecentLogins(entries) {
      if (!recentTbody) return;
      if (!entries.length) {
        recentTbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">No recent activity.</td></tr>';
        return;
      }
      recentTbody.innerHTML = entries.map(entry => {
        const badgeClass = entry.event_type === 'login'
          ? 'bg-success'
          : (entry.event_type === 'logout' ? 'bg-secondary' : 'bg-danger');
        const badgeText = entry.event_type === 'login'
          ? 'Login'
          : (entry.event_type === 'logout' ? 'Logout' : 'Failed');
        return `
          <tr>
            <td>${escapeHtml(entry.username ? entry.username : 'Guest')}</td>
            <td><span class="badge ${badgeClass}">${badgeText}</span></td>
            <td>${escapeHtml(entry.ip_address ?? '-')}</td>
            <td>${escapeHtml(entry.created_at)}</td>
          </tr>
        `;
      }).join('');
    }

    function fadeChart() {
      if (!chartWrapper) return;
      chartWrapper.classList.remove('chart-visible');
      void chartWrapper.offsetWidth;
      chartWrapper.classList.add('chart-visible');
    }

    function refreshDashboard() {
      fetch('/admin/dashboard/data', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(res => res.ok ? res.json() : Promise.reject())
        .then(payload => {
          if (payload.stats) {
            updateStats(payload.stats);
          }
          if (payload.recentLogins) {
            updateRecentLogins(payload.recentLogins);
          }
          if (payload.health) {
            makeChart(payload.health.labels, payload.health.success, payload.health.failed);
            if (summaryNode && payload.health.summary) {
              summaryNode.textContent = payload.health.summary;
            }
            fadeChart();
          }
        })
        .catch(() => {
          console.warn('Unable to refresh dashboard data right now.');
        });
    }

    if (refreshBtn) {
      refreshBtn.addEventListener('click', refreshDashboard);
    }

    setInterval(refreshDashboard, 60000);
  })();
</script>

