<?php
use App\Support\AccessLevel;

$jsonOptions = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT;
$parentsJson = json_encode($parentOptions, $jsonOptions);
$rolesJson = json_encode($roles, $jsonOptions);
$menusJson = json_encode($menus, $jsonOptions);
?>

<div class="container-fluid py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <h2 class="fw-bold mb-1">Menu Manager</h2>
      <p class="text-muted mb-0">Build and secure navigation items with inline ACL updates.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <button class="btn btn-outline-secondary d-flex align-items-center gap-2" id="syncAclBtn">
        <i class="bi bi-shield-check"></i><span>Sync ACL</span>
      </button>
      <button class="btn btn-primary d-flex align-items-center gap-2" id="newMenuBtn">
        <i class="bi bi-plus-lg"></i><span>New Menu</span>
      </button>
    </div>
  </div>

  <div id="menuAlerts"></div>
  <div id="menuStatus" class="text-muted small mb-3" role="status" aria-live="polite"></div>

  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <div class="row g-3 align-items-start mb-2">
        <div class="col-12 col-lg-6">
          <label for="parentFilter" class="form-label fw-semibold mb-0">Parent Menu</label>
        </div>
        <div class="col-12 col-lg-6 text-lg-end">
          <div style="font-size:18px; line-height:1.3; white-space:normal; background:#fff9d6; padding:6px 8px; border-radius:4px;">
            <strong>After making a change to the menu, you must select the "Sync ACL" button for the changes to be applied before leaving the page.</strong>
          </div>
        </div>
      </div>
      <div class="row g-3 align-items-end">
        <div class="col-12 col-md-6 col-lg-4">
          <select class="form-select" id="parentFilter">
            <option value="all">All Menu Items</option>
            <?php foreach ($parentOptions as $parent): ?>
              <option value="<?= (int)$parent['id'] ?>"><?= htmlspecialchars($parent['title']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Parent is listed first when filtered.</div>
        </div>
        <div class="col-12 col-md-6 col-lg-8 text-md-end">
          <div class="small text-muted">Drag rows to reorder. Changes save automatically.</div>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table align-middle" id="menuTable">
          <thead class="table-light">
            <tr>
              <th data-sort-key="title" class="sortable">Title <i class="bi bi-arrow-down-up sort-icon"></i></th>
              <th data-sort-key="link" class="sortable">Link <i class="bi bi-arrow-down-up sort-icon"></i></th>
              <th data-sort-key="parent" class="sortable">Parent <i class="bi bi-arrow-down-up sort-icon"></i></th>
              <th data-sort-key="order" class="text-center sortable" style="width:90px;">Order <i class="bi bi-arrow-down-up sort-icon"></i></th>
              <th data-sort-key="visible" class="text-center sortable" style="width:90px;">Visible <i class="bi bi-arrow-down-up sort-icon"></i></th>
              <th style="min-width:220px;">Roles</th>
              <th class="text-end" style="width:140px;">Actions</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="menuModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form id="menuForm">
        <div class="modal-header">
          <h5 class="modal-title" id="menuModalTitle">New Menu Item</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <input type="hidden" name="menu_id" id="menuId">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Menu ID</label>
              <input type="text" class="form-control" id="menuIdDisplay" value="(new)" readonly>
            </div>
            <div class="col-md-8">
              <label for="menuTitle" class="form-label">Title</label>
              <input type="text" class="form-control" name="title" id="menuTitle" required>
            </div>
            <div class="col-md-6">
              <label for="menuLink" class="form-label">Link</label>
              <input type="text" class="form-control" name="link" id="menuLink" required placeholder="e.g. admin/change_menu">
            </div>
            <div class="col-md-6">
              <label for="menuParent" class="form-label">Parent Menu</label>
              <select class="form-select" name="parent_id" id="menuParent">
                <option value="">None</option>
                <?php foreach ($parentOptions as $parent): ?>
                  <option value="<?= (int)$parent['id'] ?>"><?= htmlspecialchars($parent['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label for="menuOrder" class="form-label">Order</label>
              <input type="number" min="0" class="form-control" name="sort_order" id="menuOrder" value="0" inputmode="numeric">
            </div>
            <div class="col-md-8">
              <label class="form-label d-block">Visible</label>
              <div class="d-flex gap-3">
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="visible" id="visibleYes" value="yes" checked>
                  <label class="form-check-label" for="visibleYes">Yes</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="visible" id="visibleNo" value="no">
                  <label class="form-check-label" for="visibleNo">No</label>
                </div>
              </div>
            </div>
          </div>

          <div class="mt-4">
            <h6 class="fw-semibold mb-2">Roles &amp; Permissions</h6>
            <div class="role-legend small mb-2">
              <span class="badge perm-badge perm-submit">S</span> Submit
              <span class="badge perm-badge perm-read ms-2">R</span> Read
              <span class="badge perm-badge perm-modify ms-2">M</span> Modify
              <span class="badge perm-badge perm-delete ms-2">D</span> Delete
            </div>
            <div class="role-scroll">
              <?php foreach ($roles as $role): ?>
                <div class="role-row" data-role-id="<?= (int)$role['id'] ?>">
                  <div class="fw-semibold mb-1"><?= htmlspecialchars($role['name']) ?></div>
                  <div class="d-flex flex-wrap gap-3">
                    <label class="form-check form-check-inline m-0">
                      <input class="form-check-input role-none" type="checkbox" value="none" name="roles[<?= (int)$role['id'] ?>][]" id="role<?= (int)$role['id'] ?>None">
                      <span class="form-check-label">No Access</span>
                    </label>
                    <label class="form-check form-check-inline m-0">
                      <input class="form-check-input role-flag" type="checkbox" value="submit" name="roles[<?= (int)$role['id'] ?>][]" id="role<?= (int)$role['id'] ?>Submit">
                      <span class="form-check-label">Submit Requests</span>
                    </label>
                    <label class="form-check form-check-inline m-0">
                      <input class="form-check-input role-flag" type="checkbox" value="read" name="roles[<?= (int)$role['id'] ?>][]" id="role<?= (int)$role['id'] ?>Read">
                      <span class="form-check-label">Read Only</span>
                    </label>
                    <label class="form-check form-check-inline m-0">
                      <input class="form-check-input role-flag" type="checkbox" value="modify" name="roles[<?= (int)$role['id'] ?>][]" id="role<?= (int)$role['id'] ?>Modify">
                      <span class="form-check-label">Modify</span>
                    </label>
                    <label class="form-check form-check-inline m-0">
                      <input class="form-check-input role-flag" type="checkbox" value="delete" name="roles[<?= (int)$role['id'] ?>][]" id="role<?= (int)$role['id'] ?>Delete">
                      <span class="form-check-label">Delete</span>
                    </label>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="modal-footer sticky-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="menuSaveBtn">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
  .badge-visible { background: #d1e7dd; color: #0f5132; }
  .badge-hidden { background: #f8d7da; color: #842029; }
  .role-badge { font-weight: 700; border-radius: 8px; padding: 0.2rem 0.45rem; }
  .role-s { background: #000; color: #fff; }
  .role-r { background: #0d6efd; color: #fff; }
  .role-m { background: #198754; color: #fff; }
  .role-d { background: #dc3545; color: #fff; }
  .perm-badge { border-radius: 6px; padding: 0.25rem 0.5rem; font-weight: 700; }
  .perm-submit { background: #000; color: #fff; }
  .perm-read { background: #0d6efd; color: #fff; }
  .perm-modify { background: #198754; color: #fff; }
  .perm-delete { background: #dc3545; color: #fff; }
  #menuTable tbody tr { cursor: grab; }
  .role-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.25rem 0.75rem; align-items: center; }
  .role-grid-row { display: contents; }
  .sticky-footer { position: sticky; bottom: 0; background: #fff; z-index: 1; }
  .role-scroll { max-height: 320px; overflow-y: auto; border: 1px solid #e9ecef; border-radius: 8px; padding: 0.25rem 0.5rem; }
  .role-row { padding: 0.35rem 0; border-bottom: 1px solid #e9ecef; }
  .role-row:last-child { border-bottom: none; }
  th.sortable { cursor: pointer; user-select: none; }
  .sort-icon { opacity: 0.5; transition: opacity 0.2s ease; }
  th.sortable.active .sort-icon { opacity: 1; }
  th.sortable .sort-icon.bi-arrow-down,
  th.sortable .sort-icon.bi-arrow-up { opacity: 1; }
  @media (max-width: 576px) {
    .sticky-footer { position: static; }
    .role-scroll { max-height: 400px; }
  }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const state = {
    csrf: <?= json_encode($csrfToken, $jsonOptions) ?>,
    parents: <?= $parentsJson ?>,
    roles: <?= $rolesJson ?>,
    items: <?= $menusJson ?>,
    master: <?= $menusJson ?>,
    filter: 'all',
    sortKey: 'parent',
    sortDir: 'asc',
  };

  const alerts = document.getElementById('menuAlerts');
  const statusEl = document.getElementById('menuStatus');
  const tableBody = document.querySelector('#menuTable tbody');
  const tableHead = document.querySelector('#menuTable thead');
  const parentFilter = document.getElementById('parentFilter');
  const modalEl = document.getElementById('menuModal');
  const modal = new bootstrap.Modal(modalEl);
  const form = document.getElementById('menuForm');
  const titleEl = document.getElementById('menuModalTitle');
  const idInput = document.getElementById('menuId');
  const idDisplay = document.getElementById('menuIdDisplay');
  const newBtn = document.getElementById('newMenuBtn');
  const syncBtn = document.getElementById('syncAclBtn');
  let currentMode = 'create';
  let activeLoads = 0;
  state.sortKey = 'parent';
  state.sortDir = 'asc';

  function setStatus(message = '') {
    if (!statusEl) return;
    statusEl.textContent = message;
  }

  function beginLoad(message) {
    activeLoads += 1;
    setStatus(message);
  }

  function endLoad(message = '') {
    activeLoads = Math.max(0, activeLoads - 1);
    if (activeLoads === 0) {
      setStatus(message);
    }
  }

  async function parseJsonResponse(res, actionLabel = 'Request') {
    const text = await res.text();
    let data = null;
    try {
      const sanitized = text ? text.replace(/^\uFEFF+/, '').trim() : '';
      data = sanitized ? JSON.parse(sanitized) : null;
    } catch (e) {
      // leave data null
    }
    if (!res.ok || !data) {
      const snippet = text ? text.slice(0, 300) : '(empty)';
      const status = res.status || 'unknown';
      throw new Error(`${actionLabel} failed (${status}): ${snippet}`);
    }
    return data;
  }

  function showAlert(type, message) {
    if (!alerts) return;
    alerts.innerHTML = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    `;
  }

  function badgeVisible(flag) {
    return flag
      ? '<span class="badge badge-visible">Yes</span>'
      : '<span class="badge badge-hidden">No</span>';
  }

  function applySort(items = []) {
    const dir = state.sortDir === 'desc' ? -1 : 1;
    const key = state.sortKey;
    return [...items].sort((a, b) => {
      const parentA = (a.parent_title || '').toLowerCase();
      const parentB = (b.parent_title || '').toLowerCase();
      const titleA = (a.title || '').toLowerCase();
      const titleB = (b.title || '').toLowerCase();
      const linkA = (a.link || '').toLowerCase();
      const linkB = (b.link || '').toLowerCase();
      const orderA = Number(a.sort_order ?? 0);
      const orderB = Number(b.sort_order ?? 0);
      const visibleA = a.visible ? 1 : 0;
      const visibleB = b.visible ? 1 : 0;

      if (key === 'title') return dir * (titleA.localeCompare(titleB) || orderA - orderB);
      if (key === 'link') return dir * (linkA.localeCompare(linkB) || orderA - orderB);
      if (key === 'parent') return dir * (parentA.localeCompare(parentB) || orderA - orderB || titleA.localeCompare(titleB));
      if (key === 'order') return dir * (orderA - orderB || parentA.localeCompare(parentB));
      if (key === 'visible') return dir * (visibleA - visibleB || parentA.localeCompare(parentB) || orderA - orderB);
      return dir * (parentA.localeCompare(parentB) || orderA - orderB || titleA.localeCompare(titleB));
    });
  }

  function updateSortIndicators() {
    document.querySelectorAll('#menuTable thead th.sortable').forEach((th) => {
      const icon = th.querySelector('.sort-icon');
      th.classList.remove('active');
      if (icon) {
        icon.classList.remove('bi-arrow-down-up', 'bi-arrow-down', 'bi-arrow-up');
        icon.classList.add('bi-arrow-down-up');
      }
      const key = th.dataset.sortKey;
      if (key && key === state.sortKey) {
        th.classList.add('active');
        if (icon) {
          icon.classList.remove('bi-arrow-down-up');
          icon.classList.add(state.sortDir === 'desc' ? 'bi-arrow-down' : 'bi-arrow-up');
        }
      }
    });
  }

  function formatRoles(roleList) {
    if (!roleList || !roleList.length) {
      return '<span class="text-muted small">No roles assigned</span>';
    }
    return `
      <div class="role-grid">
        ${roleList.map((role) => {
          const parts = [];
          const mask = Number(role.access || 0);
          if (mask & <?= AccessLevel::SUBMIT ?>) parts.push('<span class="role-badge role-s" title="Submit &amp; submit data">S</span>');
          if (mask & <?= AccessLevel::READ ?>) parts.push('<span class="role-badge role-r" title="Read">R</span>');
          if (mask & <?= AccessLevel::MODIFY ?>) parts.push('<span class="role-badge role-m" title="Modify">M</span>');
          if (mask & <?= AccessLevel::DELETE ?>) parts.push('<span class="role-badge role-d" title="Delete">D</span>');
          const labels = parts.length ? parts.join(' ') : '<span class="text-muted">No Access</span>';
          return `
            <div class="role-grid-row">
              <span class="fw-semibold small text-nowrap">${role.name}</span>
              <span class="d-flex gap-1 flex-wrap">${labels}</span>
            </div>
          `;
        }).join('')}
      </div>
    `;
  }

  function applySort(items = []) {
    const dir = state.sortDir === 'desc' ? -1 : 1;
    const key = state.sortKey;
    const sorted = [...items].sort((a, b) => {
      const parentA = (a.parent_title || '').toLowerCase();
      const parentB = (b.parent_title || '').toLowerCase();
      const titleA = (a.title || '').toLowerCase();
      const titleB = (b.title || '').toLowerCase();
      const linkA = (a.link || '').toLowerCase();
      const linkB = (b.link || '').toLowerCase();
      const orderA = Number(a.sort_order ?? 0);
      const orderB = Number(b.sort_order ?? 0);
      const visibleA = a.visible ? 1 : 0;
      const visibleB = b.visible ? 1 : 0;

      if (key === 'title') return dir * (titleA.localeCompare(titleB) || orderA - orderB);
      if (key === 'link') return dir * (linkA.localeCompare(linkB) || orderA - orderB);
      if (key === 'parent') return dir * (parentA.localeCompare(parentB) || orderA - orderB || titleA.localeCompare(titleB));
      if (key === 'order') return dir * (orderA - orderB || parentA.localeCompare(parentB));
      if (key === 'visible') return dir * (visibleA - visibleB || parentA.localeCompare(parentB) || orderA - orderB);
      return dir * (parentA.localeCompare(parentB) || orderA - orderB || titleA.localeCompare(titleB));
    });
    return sorted;
  }

  function updateSortIndicators() {
    document.querySelectorAll('#menuTable thead th.sortable').forEach((th) => {
      const icon = th.querySelector('.sort-icon');
      th.classList.remove('active');
      if (icon) {
        icon.classList.remove('bi-arrow-down-up', 'bi-arrow-down', 'bi-arrow-up');
        icon.classList.add('bi-arrow-down-up');
      }
      const key = th.dataset.sortKey;
      if (key && key === state.sortKey) {
        th.classList.add('active');
        if (icon) {
          icon.classList.remove('bi-arrow-down-up');
          icon.classList.add(state.sortDir === 'desc' ? 'bi-arrow-down' : 'bi-arrow-up');
        }
      }
    });
  }

  function renderTable(items = state.items) {
    if (!tableBody) return;
    const sorted = applySort(items);
    updateSortIndicators();
    tableBody.innerHTML = '';
    sorted.forEach((item) => {
      const row = document.createElement('tr');
      row.setAttribute('draggable', 'true');
      row.dataset.id = item.id;
      row.dataset.parentId = item.parent_id ?? '';
      row.innerHTML = `
        <td>
          <div class="fw-semibold">${escapeHtml(item.title)}</div>
          <div class="small text-muted">#${item.id}</div>
        </td>
        <td><code class="text-dark">${escapeHtml(item.link)}</code></td>
        <td>${escapeHtml(item.parent_title || '') || '<span class="text-muted">None</span>'}</td>
        <td class="text-center">${item.sort_order}</td>
        <td class="text-center">${badgeVisible(item.visible)}</td>
        <td>${formatRoles(item.roles)}</td>
        <td class="text-end">
          <div class="d-flex justify-content-end gap-2">
            <button class="btn btn-sm btn-outline-primary" data-action="edit" data-id="${item.id}">Edit</button>
            <button class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${item.id}">Delete</button>
          </div>
        </td>
      `;
      tableBody.appendChild(row);
    });
  }

  function escapeHtml(str) {
    return (str ?? '').toString()
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function loadData(parentId, restoreScroll = false) {
    state.filter = parentId;
    state.scrollY = window.scrollY;
    beginLoad('Loading menu items…');
    const pid = (parentId === 'all' || parentId === null || parentId === '') ? null : Number(parentId);
    const immediate = pid === null
      ? state.master
      : state.master.filter((item) => Number(item.parent_id) === pid || Number(item.id) === pid);
    renderTable(immediate);
    const url = `/admin/change_menu/list?parent_id=${encodeURIComponent(parentId)}`;
    fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then((res) => parseJsonResponse(res, 'Load menus'))
      .then((payload) => {
        state.items = payload.items || [];
        if (parentId === 'all' || parentId === null || parentId === '') {
          state.master = state.items;
        }
        renderTable(state.items);
        if (restoreScroll) {
          setTimeout(() => window.scrollTo(0, state.scrollY), 0);
        }
        endLoad('');
      })
      .catch((err) => {
        showAlert('danger', err.message || 'Unable to load menu items.');
        if (restoreScroll) {
          setTimeout(() => window.scrollTo(0, state.scrollY), 0);
        }
        endLoad('');
      });
  }

  function upsertItem(item) {
    const idx = state.items.findIndex((row) => Number(row.id) === Number(item.id));
    if (idx >= 0) {
      state.items[idx] = item;
    } else {
      state.items.push(item);
    }
    const masterIdx = state.master.findIndex((row) => Number(row.id) === Number(item.id));
    if (masterIdx >= 0) {
      state.master[masterIdx] = item;
    } else {
      state.master.push(item);
    }
    renderTable(state.items);
  }

  function openModal(mode, item) {
    currentMode = mode;
    form.reset();
    clearRoleChecks(true);
    idInput.value = mode === 'edit' ? item.id : '';
    idDisplay.value = mode === 'edit' ? item.id : '(new)';
    document.getElementById('menuTitle').value = mode === 'edit' ? item.title : '';
    document.getElementById('menuLink').value = mode === 'edit' ? item.link : '';
    document.getElementById('menuParent').value = item && item.parent_id ? item.parent_id : '';
    document.getElementById('menuOrder').value = mode === 'edit' ? item.sort_order : 0;
    if (item && !item.visible) {
      document.getElementById('visibleNo').checked = true;
    } else {
      document.getElementById('visibleYes').checked = true;
    }
    if (mode === 'edit') {
      titleEl.textContent = 'Edit Menu Item';
      applyRoleChecks(item.roles || []);
    } else {
      titleEl.textContent = 'New Menu Item';
    }
    modal.show();
  }

  function clearRoleChecks(setDefaultNone = false) {
    document.querySelectorAll('#menuForm .role-row').forEach((row) => {
      row.querySelectorAll('input').forEach((el) => { el.checked = false; });
      if (setDefaultNone) {
        const noneBox = row.querySelector('.role-none');
        if (noneBox) {
          noneBox.checked = true;
        }
      }
    });
  }

  function applyRoleChecks(roleList) {
    const maskByRole = {};
    roleList.forEach((entry) => {
      maskByRole[entry.id] = Number(entry.access || 0);
    });
    document.querySelectorAll('#menuForm .role-row').forEach((group) => {
      const roleId = Number(group.dataset.roleId);
      const mask = maskByRole[roleId] || 0;
      if (mask === 0) {
        group.querySelector('.role-none').checked = true;
      } else {
        group.querySelectorAll('.role-flag').forEach((cb) => {
          const val = cb.value;
          if (val === 'submit' && (mask & <?= AccessLevel::SUBMIT ?>)) cb.checked = true;
          if (val === 'read' && (mask & <?= AccessLevel::READ ?>)) cb.checked = true;
          if (val === 'modify' && (mask & <?= AccessLevel::MODIFY ?>)) cb.checked = true;
          if (val === 'delete' && (mask & <?= AccessLevel::DELETE ?>)) cb.checked = true;
        });
        enforceRoleRow(group);
      }
    });
  }

  function enforceRoleRow(group) {
    const flags = Array.from(group.querySelectorAll('.role-flag'));
    const noneBox = group.querySelector('.role-none');
    const anyFlag = flags.some((cb) => cb.checked);
    if (anyFlag && noneBox) {
      noneBox.checked = false;
    }
    if (!anyFlag && noneBox) {
      noneBox.checked = true;
    }
  }

  function serializeForm() {
    const payload = {
      _token: state.csrf,
      title: document.getElementById('menuTitle').value || '',
      link: document.getElementById('menuLink').value || '',
      parent_id: document.getElementById('menuParent').value,
      sort_order: document.getElementById('menuOrder').value || 0,
      visible: document.querySelector('input[name="visible"]:checked')?.value || 'yes',
      roles: {},
    };
    document.querySelectorAll('#menuForm .role-row').forEach((group) => {
      const roleId = group.dataset.roleId;
      const selected = [];
      group.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
        if (cb.checked) selected.push(cb.value);
      });
      if (selected.length) {
        payload.roles[roleId] = selected;
      }
    });
    return payload;
  }

  form.addEventListener('change', (e) => {
    const target = e.target;
    if (target && target.classList.contains('role-none')) {
      const group = target.closest('.role-row');
      if (group) {
        if (target.checked) {
          group.querySelectorAll('.role-flag').forEach((cb) => cb.checked = false);
        } else {
          enforceRoleRow(group);
        }
      }
    }
    if (target && target.classList.contains('role-flag')) {
      const group = target.closest('.role-row');
      if (group) {
        if (target.checked) {
          const noneBox = group.querySelector('.role-none');
          if (noneBox) noneBox.checked = false;
        } else {
          enforceRoleRow(group);
        }
        enforceRoleRow(group);
      }
    }
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const payload = serializeForm();
    const id = idInput.value;
    const url = currentMode === 'edit' ? `/admin/change_menu/${id}/update` : '/admin/change_menu/create';
    beginLoad('Saving menu item…');
    fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(payload),
    })
      .then((res) => parseJsonResponse(res, 'Save menu'))
      .then((data) => {
        if (!data.success) {
          showAlert('danger', data.message || 'Unable to save menu item.');
          return;
        }
        if (modal && typeof modal.hide === 'function') {
          modal.hide();
        } else {
          modalEl.classList.remove('show');
          modalEl.style.display = 'none';
          document.body.classList.remove('modal-open');
          document.querySelector('.modal-backdrop')?.remove();
        }
        showAlert('success', 'Menu item saved and ACL updated.');
        if (data.item) {
          upsertItem(data.item);
        }
        loadData(state.filter, true);
        endLoad('');
      })
      .catch((err) => {
        showAlert('danger', err.message || 'Unable to save menu item.');
        endLoad('');
      });
  });

  function handleDelete(id) {
    const item = state.items.find((row) => Number(row.id) === Number(id));
    const title = item ? item.title : 'this';
    if (!window.confirm(`Are you sure you want to delete ${title} menu item.`)) {
      return;
    }
    beginLoad('Deleting menu item…');
    fetch(`/admin/change_menu/${id}/delete`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ _token: state.csrf }),
    })
      .then((res) => parseJsonResponse(res, 'Delete menu'))
      .then((data) => {
        if (!data.success) {
          showAlert('danger', data.message || 'Unable to delete menu item.');
          return;
        }
        state.items = state.items.filter((row) => Number(row.id) !== Number(id));
        state.master = state.master.filter((row) => Number(row.id) !== Number(id));
        renderTable(state.items);
        showAlert('success', 'Menu item deleted and ACL updated.');
        loadData(state.filter, true);
        endLoad('');
      })
      .catch((err) => {
        showAlert('danger', err.message || 'Unable to delete menu item.');
        endLoad('');
      });
  }

  function syncAcl() {
    fetch('/admin/change_menu/sync-acl', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ _token: state.csrf }),
    })
      .then((res) => res.json())
      .then((data) => {
        if (!data.success) {
          showAlert('danger', data.message || 'ACL sync failed.');
          return;
        }
        showAlert('success', 'ACL synced to current menu items.');
      })
      .catch(() => showAlert('danger', 'ACL sync failed.'));
  }

  function persistOrder() {
    const items = [];
    const rows = Array.from(document.querySelectorAll('#menuTable tbody tr'));
    rows.forEach((row, index) => {
      items.push({
        id: Number(row.dataset.id),
        parent_id: row.dataset.parentId ? Number(row.dataset.parentId) : null,
        sort_order: index + 1,
      });
    });

    // Optimistically update local state so the order change is immediate.
    const sortMap = new Map(items.map((item) => [item.id, item.sort_order]));
    state.items = state.items
      .map((item) => ({ ...item, sort_order: sortMap.get(Number(item.id)) || item.sort_order }))
      .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));
    state.master = state.master
      .map((item) => ({ ...item, sort_order: sortMap.get(Number(item.id)) || item.sort_order }))
      .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));
    renderTable(state.items);

    fetch('/admin/change_menu/reorder', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ _token: state.csrf, items }),
    }).then((res) => res.json())
      .then((data) => {
        if (!data.success) {
          showAlert('danger', data.message || 'Unable to save order.');
          return;
        }
        showAlert('success', 'Menu order updated.');
      })
      .catch(() => showAlert('danger', 'Unable to save order.'));
  }

  function wireTableActions() {
    tableBody.addEventListener('click', (e) => {
      const target = e.target.closest('button[data-action]');
      if (!target) return;
      const action = target.dataset.action;
      const id = target.dataset.id;
      const item = state.items.find((row) => Number(row.id) === Number(id));
      if (action === 'edit' && item) {
        openModal('edit', item);
      }
      if (action === 'delete') {
        handleDelete(id);
      }
    });
  }

  tableHead?.addEventListener('click', (e) => {
    const th = e.target.closest('th.sortable');
    if (!th) return;
    const key = th.dataset.sortKey;
    if (!key) return;
    if (state.sortKey === key) {
      state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
    } else {
      state.sortKey = key;
      state.sortDir = 'asc';
    }
    renderTable(state.items);
  });

  function enableDrag() {
    let draggingRow = null;
    tableBody.addEventListener('dragstart', (e) => {
      draggingRow = e.target.closest('tr');
      if (draggingRow) {
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', draggingRow.dataset.id);
      }
    });
    tableBody.addEventListener('dragover', (e) => {
      e.preventDefault();
      const targetRow = e.target.closest('tr');
      if (!draggingRow || !targetRow || draggingRow === targetRow) return;
      const rect = targetRow.getBoundingClientRect();
      const offset = e.clientY - rect.top;
      if (offset < rect.height / 2) {
        targetRow.before(draggingRow);
      } else {
        targetRow.after(draggingRow);
      }
    });
    tableBody.addEventListener('drop', (e) => {
      e.preventDefault();
      draggingRow = null;
      persistOrder();
    });
  }

  if (parentFilter) {
    parentFilter.addEventListener('change', (e) => {
      loadData(e.target.value);
    });
  }

  if (newBtn) {
    newBtn.addEventListener('click', () => openModal('create'));
  }

  if (syncBtn) {
    syncBtn.addEventListener('click', () => {
      beginLoad('Syncing ACL…');
      syncAcl();
    });
  }

  renderTable();
  wireTableActions();
  enableDrag();
});
</script>
