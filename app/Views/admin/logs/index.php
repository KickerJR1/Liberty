<?php
?>
<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Admin Action Log</h2>
    <div>
      <span class="text-muted me-3 small">Auto-refresh in <span id="refreshCountdown">10</span>s</span>
      <a href="/admin/logs?export=csv" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
      </a>
    </div>
  </div>

  <form id="filterForm" class="row g-3 mb-4 bg-light p-3 rounded shadow-sm">
    <div class="col-md-3">
      <label class="form-label">Username</label>
      <input type="text" name="username" class="form-control">
    </div>
    <div class="col-md-3">
      <label class="form-label">Action Contains</label>
      <input type="text" name="action" class="form-control">
    </div>
    <div class="col-md-2">
      <label class="form-label">Start Date</label>
      <input type="date" name="start" class="form-control">
    </div>
    <div class="col-md-2">
      <label class="form-label">End Date</label>
      <input type="date" name="end" class="form-control">
    </div>
    <div class="col-md-2 d-flex align-items-end">
      <button class="btn btn-primary w-100" type="submit">
        <i class="bi bi-search"></i> Filter
      </button>
    </div>
  </form>

  <div id="logContainer" class="card shadow-sm">
    <div class="card-body">
      <div id="spinner" class="text-center my-4 d-none">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loadingâ€¦</span>
        </div>
      </div>
      <table class="table table-striped align-middle mb-0" id="logTable">
        <thead><tr><th>User</th><th>Action</th><th>IP</th><th>Date / Time</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<script>
const form = document.getElementById('filterForm');
const tbody = document.querySelector('#logTable tbody');
const spinner = document.getElementById('spinner');
const countdownEl = document.getElementById('refreshCountdown');

let refreshSeconds = 10;
let countdownTimer;

function actionBadge(action) {
  const lower = action.toLowerCase();
  if (lower.includes('reset')) return `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2">Reset</span>`;
  if (lower.includes('login')) return `<span class="badge bg-success-subtle text-success border border-success-subtle px-2">Login</span>`;
  if (lower.includes('delete')) return `<span class="badge bg-danger text-light px-2">Delete</span>`;
  if (lower.includes('update') || lower.includes('edit')) return `<span class="badge bg-warning text-dark px-2">Edit</span>`;
  if (lower.includes('create') || lower.includes('add')) return `<span class="badge bg-info text-dark px-2">Create</span>`;
  if (lower.includes('access')) return `<span class="badge bg-secondary text-light px-2">Access</span>`;
  return `<span class="badge bg-light text-dark border px-2">Other</span>`;
}

function escapeHtml(str) {
  return str
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

async function loadLogs(params='') {
  spinner.classList.remove('d-none');
  tbody.innerHTML = '';
  try {
    const res = await fetch(`/admin/logs?ajax=1&${params}`);
    const data = await res.json();
    if (data.length === 0) {
      tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-3">No entries found.</td></tr>`;
    } else {
      data.forEach(r => {
        const username = escapeHtml(r.username ?? '');
        const action = escapeHtml(r.action ?? '');
        const ip = escapeHtml(r.ip_address ?? '');
        const created = escapeHtml(r.created_at ?? '');
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td><i class="bi bi-person-circle text-primary"></i> ${username}</td>
          <td>${action} ${actionBadge(r.action)}</td>
          <td class="text-muted small">${ip}</td>
          <td>${created}</td>
        `;
        tbody.appendChild(tr);
      });
    }
  } catch (e) {
    tbody.innerHTML = `<tr><td colspan="4" class="text-danger text-center">Error loading data</td></tr>`;
  } finally {
    spinner.classList.add('d-none');
  }
}

function startAutoRefresh() {
  clearInterval(countdownTimer);
  let seconds = refreshSeconds;
  countdownEl.textContent = seconds;
  countdownTimer = setInterval(() => {
    seconds--;
    countdownEl.textContent = seconds;
    if (seconds <= 0) {
      const params = new URLSearchParams(new FormData(form)).toString();
      loadLogs(params);
      seconds = refreshSeconds;
    }
  }, 1000);
}

loadLogs();
startAutoRefresh();

form.addEventListener('submit', e => {
  e.preventDefault();
  const params = new URLSearchParams(new FormData(form)).toString();
  loadLogs(params);
  startAutoRefresh();
});
</script>


