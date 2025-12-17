<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
use App\Support\AccessLevel;

$error = $error ?? null;
$success = $success ?? null;
$roles = $roles ?? [];
$resources = $resources ?? [];
$totalResources = count($resources);
$perPageInput = strtolower((string)($_GET['per_page'] ?? '20'));
$perPageOptions = ['20','50','100','150','200','all'];
if (!in_array($perPageInput, $perPageOptions, true)) {
    $perPageInput = '20';
}
$perPage = $perPageInput === 'all' ? $totalResources : (int)$perPageInput;
$perPage = max(1, $perPage ?: $totalResources);
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$totalPages = max(1, (int)ceil($totalResources / $perPage));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $perPage;
$pagedResources = array_slice($resources, $offset, $perPage);
$acl = $acl ?? [];
$accessOptions = $accessOptions ?? AccessLevel::options();
$restricted = static function (string $resource): bool {
    $normalized = ltrim(strtolower($resource), '/');
    return in_array($normalized, ['admin/developer_reset', 'admin/admin_log', 'admin/logs'], true);
};
?>
<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-1">ACL Manager</h2>
      <p class="text-muted mb-0">Effective access comes from the Menu Manager with per-role levels.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="/admin/acl?export=csv" class="btn btn-success btn-sm">
        <i class="bi bi-download"></i> Export CSV
      </a>
      <form method="POST" class="d-inline">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <button type="submit" name="rebuild_acl" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-repeat"></i> Rebuild ACL
        </button>
      </form>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <p class="text-muted small mb-3">
        Administrator access is locked to full access for every resource except <code>developer_reset</code> and <code>Admin Action Log</code>. Super-Admin is always full access.
      </p>
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <label class="form-label mb-0 small">Items per page</label>
          <form method="GET" class="d-flex align-items-center gap-2">
            <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
              <?php foreach ($perPageOptions as $opt): ?>
                <option value="<?= htmlspecialchars($opt) ?>" <?= $perPageInput === $opt ? 'selected' : '' ?>><?= strtoupper($opt) === 'ALL' ? 'All' : (int)$opt ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
        <?php if ($totalPages > 1): ?>
          <nav aria-label="ACL pagination top">
            <ul class="pagination mb-0">
              <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= max(1, $currentPage - 1) ?>&per_page=<?= urlencode($perPageInput) ?>" aria-label="Previous">&laquo;</a>
              </li>
              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                  <a class="page-link" href="?page=<?= $p ?>&per_page=<?= urlencode($perPageInput) ?>"><?= $p ?></a>
                </li>
              <?php endfor; ?>
              <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= min($totalPages, $currentPage + 1) ?>&per_page=<?= urlencode($perPageInput) ?>" aria-label="Next">&raquo;</a>
              </li>
            </ul>
          </nav>
        <?php endif; ?>
      </div>
      <form method="POST" id="aclMatrixForm">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="table-responsive acl-table-wrapper">
          <table class="table table-bordered align-middle mb-0" id="aclTable" style="table-layout: auto; border-collapse: separate; border-spacing: 0;">
            <thead class="table-light">
              <tr>
                <th style="min-width: 240px; white-space: normal;" data-col="0">Resource</th>
                <?php foreach ($roles as $idx => $role): ?>
                  <?php $slug = strtolower($role['slug'] ?? ''); ?>
                  <th class="text-center" data-col="<?= $idx + 1 ?>" style="white-space: normal;">
                    <?= htmlspecialchars($role['name']) ?>
                    <?php if (in_array($slug, ['administrator', 'super-admin'], true)): ?>
                      <span class="badge bg-info text-dark ms-1">Locked</span>
                    <?php endif; ?>
                  </th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pagedResources as $resource): ?>
                <?php $resourceKey = trim((string)$resource); ?>
                <tr>
                  <td class="text-wrap" data-col="0"><code><?= htmlspecialchars($resourceKey) ?></code></td>
                  <?php foreach ($roles as $idx => $role):
                    $slug = strtolower($role['slug'] ?? '');
                    $isAdminRole = in_array($slug, ['administrator', 'super-admin'], true);
                    $isRestrictedAdmin = $slug === 'administrator' && $restricted($resourceKey);
                    $current = (int)($acl[$resourceKey][$role['id']] ?? AccessLevel::NONE);
                    if ($slug === 'super-admin') {
                        $current = AccessLevel::FULL;
                    } elseif ($slug === 'administrator') {
                        $current = $isRestrictedAdmin ? AccessLevel::NONE : AccessLevel::FULL;
                    }
                  ?>
                    <td class="text-center" data-col="<?= $idx + 1 ?>">
                      <div class="d-flex flex-column gap-1 align-items-start" data-access-row>
                        <div class="form-check">
                          <input class="form-check-input access-none"
                                 type="checkbox"
                                 value="0"
                                 id="acl_<?= md5($resourceKey . $role['id']) ?>_none"
                                 name="access_levels[<?= htmlspecialchars($resourceKey, ENT_QUOTES) ?>][<?= (int)$role['id'] ?>][]"
                                 <?= $current === AccessLevel::NONE ? 'checked' : '' ?>
                                 <?= $isAdminRole ? 'disabled' : '' ?>>
                          <label class="form-check-label small" for="acl_<?= md5($resourceKey . $role['id']) ?>_none">No Access</label>
                        </div>
                        <?php foreach (AccessLevel::flags() as $flag => $label): ?>
                          <div class="form-check">
                            <input class="form-check-input access-flag"
                                   type="checkbox"
                                   value="<?= (int)$flag ?>"
                                   id="acl_<?= md5($resourceKey . $role['id'] . $flag) ?>"
                                   name="access_levels[<?= htmlspecialchars($resourceKey, ENT_QUOTES) ?>][<?= (int)$role['id'] ?>][]"
                                   <?= ($current & $flag) ? 'checked' : '' ?>
                                   <?= $isAdminRole ? 'disabled' : '' ?>>
                            <label class="form-check-label small" for="acl_<?= md5($resourceKey . $role['id'] . $flag) ?>">
                              <?= htmlspecialchars($label) ?>
                            </label>
                          </div>
                        <?php endforeach; ?>
                      </div>
                      <?php if ($isAdminRole): ?>
                        <input type="hidden"
                               name="access_levels[<?= htmlspecialchars($resourceKey, ENT_QUOTES) ?>][<?= (int)$role['id'] ?>][]"
                               value="<?= (int)$current ?>">
                      <?php endif; ?>
                    </td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-3">
          <button type="submit" name="save_acl" class="btn btn-primary">
            <i class="bi bi-save"></i> Save Access Levels
          </button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($totalPages > 1): ?>
    <nav aria-label="ACL pagination">
      <ul class="pagination justify-content-end">
        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= max(1, $currentPage - 1) ?>&per_page=<?= urlencode($perPageInput) ?>" aria-label="Previous">&laquo;</a>
        </li>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $p ?>&per_page=<?= urlencode($perPageInput) ?>"><?= $p ?></a>
          </li>
        <?php endfor; ?>
        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= min($totalPages, $currentPage + 1) ?>&per_page=<?= urlencode($perPageInput) ?>" aria-label="Next">&raquo;</a>
        </li>
      </ul>
    </nav>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const style = document.createElement('style');
  style.textContent = `
    .acl-table-wrapper {
      overflow-x: auto;
      overflow-y: auto;
      max-height: 800px;
      position: relative;
    }
    #aclTable thead {
      position: sticky;
      top: 0;
      z-index: 7;
      background: #f8f9fa;
    }
    #aclTable thead th {
      position: sticky;
      top: 0;
      z-index: 5;
      background: #f8f9fa;
    }
    #aclTable th[data-col="0"],
    #aclTable td[data-col="0"] {
      position: sticky;
      left: 0;
      z-index: 4;
      background: #fff;
    }
    #aclTable thead th[data-col="0"] {
      z-index: 6;
    }
    .col-resizer {
      position: absolute;
      right: 0;
      top: 0;
      width: 8px;
      height: 100%;
      cursor: col-resize;
      user-select: none;
    }
    .col-resizer:hover { background: rgba(0,0,0,0.05); }
  `;
  document.head.appendChild(style);

  document.querySelectorAll('[data-access-row]').forEach(row => {
    const noneBox = row.querySelector('.access-none');
    const flagBoxes = row.querySelectorAll('.access-flag');
    if (noneBox) {
      noneBox.addEventListener('change', () => {
        if (noneBox.checked) {
          flagBoxes.forEach(box => { box.checked = false; });
        }
      });
    }
    flagBoxes.forEach(box => {
      box.addEventListener('change', () => {
        if (box.checked && noneBox) {
          noneBox.checked = false;
        }
      });
    });
  });

  // Column resizing (not persisted across sessions)
  const table = document.getElementById('aclTable');
  if (table) {
    const headers = table.querySelectorAll('thead th[data-col]');
    headers.forEach(th => {
      th.style.position = 'relative';
      const handle = document.createElement('span');
      handle.className = 'col-resizer';
      handle.title = 'Drag to resize';
      th.appendChild(handle);

      let startX = 0;
      let startWidth = 0;
      const colIndex = th.getAttribute('data-col');

      const onMouseMove = (e) => {
        const delta = e.pageX - startX;
        const newWidth = Math.max(120, startWidth + delta);
        th.style.width = `${newWidth}px`;
        table.querySelectorAll(`tbody td[data-col="${colIndex}"]`).forEach(td => {
          td.style.width = `${newWidth}px`;
        });
      };

      const onMouseUp = () => {
        document.removeEventListener('mousemove', onMouseMove);
        document.removeEventListener('mouseup', onMouseUp);
      };

      handle.addEventListener('mousedown', (e) => {
        startX = e.pageX;
        startWidth = th.offsetWidth;
        document.addEventListener('mousemove', onMouseMove);
        document.addEventListener('mouseup', onMouseUp);
      });
    });
  }
});
</script>
