<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$activeTab = $activeTab ?? 'ministries';
  $visibleEvents = $visibleEvents ?? [];
  $hiddenEvents = $hiddenEvents ?? [];
  $eventEditing = $eventEditing ?? null;
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="mb-1">Ministries Admin</h2>
    <p class="text-muted mb-0">Manage both the ministry list and each ministry's public events.</p>
  </div>
  <a href="/ministries" class="btn btn-outline-secondary" target="_blank" rel="noopener">
    View Public Page
  </a>
</div>

<script src="/assets/tinymce/tinymce.min.js?v=<?= filemtime(base_path('public/assets/tinymce/tinymce.min.js')) ?>"></script>
<script>
  (function () {
    if (typeof tinymce === 'undefined') {
      console.error('TinyMCE failed to load.');
      return;
    }
    tinymce.init({
      selector: 'textarea[data-rich-text="1"]',
      base_url: '/assets/tinymce',
      suffix: '.min',
      menubar: 'file edit view insert format tools table help',
      plugins: 'link lists table code',
      toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link table | removeformat | code',
      height: 220,
      branding: false
    });
    const form = document.querySelector('[data-ministry-form]');
    if (form) {
      form.addEventListener('submit', function () {
        if (window.tinymce) {
          tinymce.triggerSave();
        }
      });
    }
  })();
</script>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('ministrySortBody');
    if (!tbody) return;
    let dragEl = null;

    const rows = () => Array.from(tbody.querySelectorAll('tr[data-id]'));

    const handleDragStart = (e) => {
      dragEl = e.currentTarget;
      dragEl.classList.add('dragging');
      e.dataTransfer.effectAllowed = 'move';
    };

    const handleDragOver = (e) => {
      e.preventDefault();
      const target = e.target.closest('tr[data-id]');
      if (!target || target === dragEl) return;
      rows().forEach(r => r.classList.remove('drop-target'));
      target.classList.add('drop-target');
    };

    const handleDrop = (e) => {
      e.preventDefault();
      const target = e.target.closest('tr[data-id]');
      if (!dragEl || !target || dragEl === target) return;
      const rect = target.getBoundingClientRect();
      const after = (e.clientY - rect.top) > rect.height / 2;
      if (after) {
        target.after(dragEl);
      } else {
        target.before(dragEl);
      }
      rows().forEach(r => r.classList.remove('drop-target'));
    };

    const handleDragEnd = () => {
      if (!dragEl) return;
      dragEl.classList.remove('dragging');
      rows().forEach(r => r.classList.remove('drop-target'));
      dragEl = null;
      saveOrder();
    };

    rows().forEach(row => {
      row.addEventListener('dragstart', handleDragStart);
      row.addEventListener('dragover', handleDragOver);
      row.addEventListener('drop', handleDrop);
      row.addEventListener('dragend', handleDragEnd);
    });

    function saveOrder() {
      const order = rows().map(r => r.getAttribute('data-id')).filter(Boolean);
      if (!order.length) return;
      const params = new URLSearchParams();
      params.append('_token', '<?= htmlspecialchars($csrfToken) ?>');
      order.forEach(id => params.append('order[]', id));
      fetch('/admin/ministries/reorder', {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: params
      }).catch(() => {
        // If it fails silently, at least console log for debugging
        console.warn('Unable to save ministry order right now.');
      });
    }
  });
</script>

<?php if (!empty($success)): ?>
  <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<style>
  /* Inactive tabs */
  .nav-tabs .nav-link:not(.active) {
    background-color: #e0e0e0;
    color: #333;
  }
  #ministrySortBody tr.dragging {
    opacity: 0.6;
  }
  #ministrySortBody tr.drop-target {
    outline: 2px dashed #0d6efd;
  }
</style>

<ul class="nav nav-tabs mb-4" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $activeTab === 'ministries' ? 'active' : '' ?>"
            data-bs-toggle="tab"
            data-bs-target="#tab-ministries"
            type="button"
            role="tab">
      Ministries
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $activeTab === 'events' ? 'active' : '' ?>"
            data-bs-toggle="tab"
            data-bs-target="#tab-events"
            type="button"
            role="tab">
      Ministry Events
    </button>
  </li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade <?= $activeTab === 'ministries' ? 'show active' : '' ?>" id="tab-ministries" role="tabpanel">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h4 class="mb-1">Published Ministries</h4>
                <p class="text-muted mb-0">This list powers the public-facing ministries page.</p>
              </div>
            </div>

            <?php if (empty($ministries)): ?>
              <div class="alert alert-info">
                No ministries have been added yet. Use the form on the right to create the first entry.
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table align-middle" id="ministryTable">
                  <thead>
                  <tr>
                    <th style="width:35%">Ministry</th>
                    <th>Leader</th>
                    <th class="text-center">Order</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                  </tr>
                  </thead>
                  <tbody id="ministrySortBody">
                  <?php foreach ($ministries as $ministry): ?>
                    <tr data-id="<?= (int)$ministry['id'] ?>" draggable="true" class="ministry-row">
                      <td>
                        <div class="text-muted small d-flex align-items-center mb-1">
                          <span class="me-2 bi bi-grip-vertical" aria-hidden="true"></span>Drag to reorder
                        </div>
                        <div class="fw-semibold"><?= htmlspecialchars($ministry['name']) ?></div>
                        <small class="text-muted d-block text-truncate" style="max-width: 360px;">
                          <?= htmlspecialchars(mb_strimwidth($ministry['description'], 0, 120, '...')) ?>
                        </small>
                      </td>
                      <td><?= htmlspecialchars($ministry['leader_name']) ?></td>
                      <td class="text-center"><?= (int)$ministry['sort_order'] ?></td>
                      <td class="text-center">
                        <?php if ((int)$ministry['is_active'] === 1): ?>
                          <span class="badge bg-success">Visible</span>
                        <?php else: ?>
                          <span class="badge bg-secondary">Hidden</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-end">
                        <a href="/admin/ministries/<?= (int)$ministry['id'] ?>/edit" class="btn btn-sm btn-outline-primary me-2">
                          Edit
                        </a>
                        <form method="POST"
                              action="/admin/ministries/<?= (int)$ministry['id'] ?>/delete"
                              class="d-inline"
                              onsubmit="return confirm('Delete this ministry?');">
                          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                          <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card shadow-sm">
          <div class="card-body">
            <?php if (!empty($editing)): ?>
              <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                  <h4 class="mb-1">Edit Ministry</h4>
                  <p class="text-muted mb-0">Update the content displayed on the public page.</p>
                </div>
                <a href="/admin/ministries" class="btn btn-outline-secondary btn-sm">Cancel</a>
              </div>
              <?php $formAction = '/admin/ministries/' . (int)$editing['id'] . '/update'; ?>
            <?php else: ?>
              <h4 class="mb-3">Add Ministry</h4>
              <?php $formAction = '/admin/ministries'; ?>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars($formAction) ?>" enctype="multipart/form-data" data-ministry-form>
              <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
              <div class="mb-3">
                <label class="form-label">Ministry Name</label>
                <input type="text"
                       name="name"
                       class="form-control"
                       required
                       value="<?= htmlspecialchars($editing['name'] ?? '') ?>">
              </div>
              <div class="mb-3">
                <label class="form-label">Leader Name</label>
                <input type="text"
                       name="leader_name"
                       class="form-control"
                       required
                       value="<?= htmlspecialchars($editing['leader_name'] ?? '') ?>">
              </div>
              <div class="mb-3">
                <label class="form-label">Description / Blurb</label>
                <textarea name="description"
                          rows="5"
                          class="form-control"
                          data-rich-text="1"
                          required><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>
                <small class="text-muted">Aim for 2-3 sentences that summarize purpose and opportunities.</small>
              </div>
              <div class="mb-3">
                <label class="form-label">Logo (optional)</label>
                <?php if (!empty($editing['logo_path'])): ?>
                  <div class="mb-2">
                    <img src="<?= htmlspecialchars($editing['logo_path']) ?>" alt="Logo preview" class="img-fluid rounded border" style="max-height: 120px;">
                  </div>
                <?php endif; ?>
                <input type="file" name="logo" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp">
                <small class="text-muted">Upload a square image for best results.</small>
                <?php if (!empty($editing['logo_path'])): ?>
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="removeLogo" name="remove_logo" value="1">
                    <label class="form-check-label" for="removeLogo">Remove current logo</label>
                  </div>
                <?php endif; ?>
              </div>
              <div class="row g-3">
                <div class="col-sm-6">
                  <label class="form-label">Display Order</label>
                  <input type="number"
                         name="sort_order"
                         class="form-control"
                         min="0"
                         value="<?= htmlspecialchars((string)($editing['sort_order'] ?? 0)) ?>">
                  <small class="text-muted">Lower numbers appear first.</small>
                </div>
                <div class="col-sm-6 d-flex flex-column justify-content-end">
                  <div class="form-check mb-0">
                    <input class="form-check-input"
                           type="checkbox"
                           id="ministry-active-toggle"
                           name="is_active"
                           value="1"
                      <?= (!empty($editing) ? ((int)$editing['is_active'] === 1 ? 'checked' : '') : 'checked') ?>>
                    <label class="form-check-label" for="ministry-active-toggle">
                      Visible on public site
                    </label>
                  </div>
                </div>
              </div>
              <div class="text-end mt-4">
                <button class="btn btn-primary">
                  <?= !empty($editing) ? 'Update Ministry' : 'Add Ministry' ?>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade <?= $activeTab === 'events' ? 'show active' : '' ?>" id="tab-events" role="tabpanel">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h4 class="mb-1">Upcoming / Visible Events</h4>
                <p class="text-muted mb-0">Events automatically hide after their date, but you can hide/unhide manually anytime.</p>
              </div>
            </div>

            <?php if (empty($visibleEvents)): ?>
              <div class="alert alert-info">
                There are no visible events. Add one using the form on the right.
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table align-middle">
                  <thead>
                  <tr>
                    <th style="width:30%">Event</th>
                    <th>Ministry</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                  </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($visibleEvents as $event): ?>
                    <tr>
                      <td>
                        <div class="fw-semibold"><?= htmlspecialchars($event['event_title']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars(mb_strimwidth($event['event_details'], 0, 60, '...')) ?></small>
                      </td>
                      <td><?= htmlspecialchars($event['ministry_name']) ?></td>
                      <td><?= htmlspecialchars((new \DateTimeImmutable($event['event_date']))->format('M j, Y g:ia')) ?></td>
                      <td class="text-end">
                        <a href="/admin/ministries/events/<?= (int)$event['id'] ?>/edit" class="btn btn-sm btn-outline-primary me-2">Edit</a>
                        <form method="POST"
                              action="/admin/ministries/events/<?= (int)$event['id'] ?>/toggle"
                              class="d-inline">
                          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                          <input type="hidden" name="hide" value="1">
                          <button class="btn btn-sm btn-outline-warning">Hide</button>
                        </form>
                        <form method="POST"
                              action="/admin/ministries/events/<?= (int)$event['id'] ?>/delete"
                              class="d-inline ms-1"
                              onsubmit="return confirm('Delete this event?');">
                          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                          <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>

            <hr class="my-4">

            <h5 class="mb-3">Hidden / Archived Events</h5>
            <?php if (empty($hiddenEvents)): ?>
              <div class="alert alert-secondary">No events are currently hidden.</div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-sm align-middle">
                  <thead>
                  <tr>
                    <th>Event</th>
                    <th>Ministry</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                  </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($hiddenEvents as $event): ?>
                    <tr>
                      <td><?= htmlspecialchars($event['event_title']) ?></td>
                      <td><?= htmlspecialchars($event['ministry_name']) ?></td>
                      <td><?= htmlspecialchars((new \DateTimeImmutable($event['event_date']))->format('M j, Y g:ia')) ?></td>
                      <td class="text-end">
                        <form method="POST"
                              action="/admin/ministries/events/<?= (int)$event['id'] ?>/toggle"
                              class="d-inline">
                          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                          <input type="hidden" name="hide" value="0">
                          <button class="btn btn-sm btn-outline-success">Make Visible</button>
                        </form>
                        <a href="/admin/ministries/events/<?= (int)$event['id'] ?>/edit" class="btn btn-sm btn-outline-primary ms-1">Edit</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card shadow-sm">
          <div class="card-body">
            <?php if (!empty($eventEditing)): ?>
              <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                  <h4 class="mb-1">Edit Event</h4>
                  <p class="text-muted mb-0">Update the details shown under the public ministries list.</p>
                </div>
                <a href="/admin/ministries?tab=events" class="btn btn-outline-secondary btn-sm">Cancel</a>
              </div>
              <?php
                $eventAction = '/admin/ministries/events/' . (int)$eventEditing['id'] . '/update';
                $eventHidden = (int)$eventEditing['is_hidden'] === 1;
                $eventDateValue = (new \DateTimeImmutable($eventEditing['event_date']))->format('Y-m-d\TH:i');
              ?>
            <?php else: ?>
              <h4 class="mb-3">Add Event</h4>
              <?php
                $eventAction = '/admin/ministries/events';
                $eventHidden = false;
                $eventDateValue = '';
              ?>
            <?php endif; ?>

            <form method="POST"
                  action="<?= htmlspecialchars($eventAction) ?>"
                  enctype="multipart/form-data">
              <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
              <div class="mb-3">
                <label class="form-label">Ministry</label>
                <select name="ministry_id" class="form-select" required>
                  <option value="">Select a ministry</option>
                  <?php foreach ($ministries as $ministry): ?>
                    <option value="<?= (int)$ministry['id'] ?>"
                      <?= (!empty($eventEditing) && (int)$eventEditing['ministry_id'] === (int)$ministry['id']) ? 'selected' : '' ?>>
                      <?= htmlspecialchars($ministry['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Event Title</label>
                <input type="text"
                       name="event_title"
                       class="form-control"
                       required
                       value="<?= htmlspecialchars($eventEditing['event_title'] ?? '') ?>">
              </div>
              <div class="mb-3">
                <label class="form-label">Event Date &amp; Time</label>
                <input type="datetime-local"
                       name="event_date"
                       class="form-control"
                       required
                       value="<?= htmlspecialchars($eventDateValue) ?>">
              </div>
              <div class="mb-3">
                <label class="form-label">Event Details</label>
                <textarea name="event_details"
                          rows="4"
                          class="form-control"
                          required><?= htmlspecialchars($eventEditing['event_details'] ?? '') ?></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label">Photo (optional)</label>
                <input type="file" name="event_image" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp">
                <?php if (!empty($eventEditing['image_path'])): ?>
                  <img src="<?= htmlspecialchars($eventEditing['image_path']) ?>" alt="Event image" class="img-fluid rounded mt-2">
                <?php endif; ?>
              </div>
              <div class="form-check mb-3">
                <input class="form-check-input"
                       type="checkbox"
                       id="event-hide-toggle"
                       name="is_hidden"
                       value="1"
                  <?= $eventHidden ? 'checked' : '' ?>>
                <label class="form-check-label" for="event-hide-toggle">
                  Hide this event from the public listing
                </label>
              </div>
              <div class="text-end">
                <button class="btn btn-primary">
                  <?= !empty($eventEditing) ? 'Update Event' : 'Add Event' ?>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
