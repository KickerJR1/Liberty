<?php
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h4 class="mb-1">Missionaries</h4>
            <p class="text-muted mb-0">Active missionaries currently supported.</p>
          </div>
          <a href="/missionaries" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">
            View Public Page
          </a>
        </div>

        <?php if (!empty($_GET['error'])): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>
        <?php if (!empty($_GET['success'])): ?>
          <div class="alert alert-success">Changes saved.</div>
        <?php endif; ?>

        <?php if (empty($missionaries)): ?>
          <div class="alert alert-info mb-0">No missionaries found. Use the form on the right to add one.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
              <tr>
                <th>Name</th>
                <th>Country</th>
                <th>First Supported</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
              </thead>
              <tbody>
              <?php foreach ($missionaries as $missionary): ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($missionary['name']) ?></td>
                  <td><?= htmlspecialchars($missionary['country']) ?></td>
                  <td>
                    <?php if (!empty($missionary['first_supported_at'])): ?>
                      <?= htmlspecialchars((new \DateTimeImmutable($missionary['first_supported_at']))->format('Y')) ?>
                    <?php else: ?>
                      <span class="text-muted">N/A</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ((int)$missionary['is_active'] === 1): ?>
                      <span class="badge bg-success">Active</span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Hidden</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-2 flex-wrap justify-content-end align-items-center">
                      <a href="/admin/missionaries/<?= (int)$missionary['id'] ?>/edit" class="btn btn-sm btn-outline-primary">Edit</a>
                      <form method="POST" action="/admin/missionaries/<?= (int)$missionary['id'] ?>/delete" class="m-0" onsubmit="return confirm('Delete this missionary?');">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                      </form>
                    </div>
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

  <div class="col-lg-5" id="missionary-form">
    <div class="card shadow-sm">
      <div class="card-body">
        <?php if (!empty($editing)): ?>
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
              <h4 class="mb-1">Edit Missionary</h4>
              <p class="text-muted mb-0">Update the public listing.</p>
            </div>
            <div class="d-flex gap-2">
              <button type="button" id="newMissionaryBtn" class="btn btn-outline-primary btn-sm">New</button>
              <a href="/admin/missionaries" class="btn btn-outline-secondary btn-sm">Cancel</a>
            </div>
          </div>
          <?php $actionUrl = '/admin/missionaries/' . (int)$editing['id'] . '/update'; ?>
        <?php else: ?>
          <h4 class="mb-3">Add Missionary</h4>
          <div class="mb-2">
            <button type="button" id="newMissionaryBtn" class="btn btn-outline-primary btn-sm">New</button>
          </div>
          <?php $actionUrl = '/admin/missionaries'; ?>
        <?php endif; ?>

          <form id="missionaryForm" method="POST" action="<?= htmlspecialchars($actionUrl) ?>">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <div class="mb-3">
            <label class="form-label">Missionary Name</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editing['name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Family</label>
            <input type="text" name="family" class="form-control" value="<?= htmlspecialchars($editing['family'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editing['email'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($editing['phone'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Country / Mission Field</label>
            <input type="text" class="form-control mb-2" id="countryFilterInput" placeholder="Type to filter countries...">
            <?php
              $selectedCountry = $editing['country'] ?? '';
              $countryOptions = array_map(static fn($c) => $c['country'], $countries ?? []);
              $grouped = [];
              foreach (($countries ?? []) as $c) {
                  $grouped[$c['continent'] ?? 'Other'][] = $c;
              }
            ?>
            <select name="country" id="missionaryCountrySelect" class="form-select" required>
              <option value="">Select a country</option>
              <?php foreach ($grouped as $continent => $items): ?>
                <optgroup label="<?= htmlspecialchars($continent) ?>">
                  <?php foreach ($items as $country): ?>
                    <option value="<?= htmlspecialchars($country['country']) ?>"
                            <?= $selectedCountry === $country['country'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($country['country']) ?> â€” <?= htmlspecialchars($country['continent'] ?? '') ?>
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
              <?php if ($selectedCountry && !in_array($selectedCountry, $countryOptions, true)): ?>
                <option value="<?= htmlspecialchars($selectedCountry) ?>" selected>Custom: <?= htmlspecialchars($selectedCountry) ?></option>
              <?php endif; ?>
            </select>
            <style>
              #missionaryCountrySelect optgroup { font-weight: 400; font-style: normal; }
              #missionaryCountrySelect option { font-weight: 700; }
            </style>
            <script>
              (function() {
                const filterInput = document.getElementById('countryFilterInput');
                const select = document.getElementById('missionaryCountrySelect');
                if (!filterInput || !select) return;

                filterInput.addEventListener('input', function() {
                  const query = this.value.toLowerCase().trim();
                  const optgroups = Array.from(select.querySelectorAll('optgroup'));
                  optgroups.forEach(group => {
                    let hasVisible = false;
                    const label = group.getAttribute('label') || '';
                    Array.from(group.children).forEach(option => {
                      const text = option.textContent.toLowerCase();
                      const match = text.includes(query) || label.toLowerCase().includes(query);
                      option.style.display = match ? '' : 'none';
                      if (match) {
                        hasVisible = true;
                      }
                    });
                    group.style.display = hasVisible ? '' : 'none';
                  });
                });
              })();
            </script>
            <?php if (!empty($editing['country_continent']) || !empty($editing['country_image'])): ?>
              <div class="small text-muted mt-1 d-flex align-items-center gap-2">
                <?php if (!empty($editing['country_image'])): ?>
                  <img src="/<?= ltrim(htmlspecialchars($editing['country_image']), '/') ?>" alt="" style="height:20px;width:auto;">
                <?php endif; ?>
                <?php if (!empty($editing['country_continent'])): ?>
                  <span class="fw-normal"><?= htmlspecialchars($editing['country_continent']) ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="mb-3">
            <label class="form-label">Specific Field / Region</label>
            <input type="text" name="field" class="form-control" value="<?= htmlspecialchars($editing['field'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Sending Church</label>
            <input type="text" name="sending_church" class="form-control" value="<?= htmlspecialchars($editing['sending_church'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">First Supported (Year)</label>
            <input type="number" name="first_supported_at" min="1900" max="<?= date('Y') ?>" class="form-control"
                   value="<?= !empty($editing['first_supported_at']) ? htmlspecialchars(date('Y', strtotime($editing['first_supported_at']))) : '' ?>"
                   placeholder="e.g. <?= date('Y') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Missionary Blurb</label>
            <textarea name="bio" rows="5" class="form-control"><?= htmlspecialchars($editing['bio'] ?? '') ?></textarea>
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="missionaryActiveToggle" name="is_active" value="1" <?= (!empty($editing) ? ((int)$editing['is_active'] === 1 ? 'checked' : '') : 'checked') ?>>
            <label class="form-check-label" for="missionaryActiveToggle">Visible on public site</label>
          </div>
          <div class="text-end">
            <button class="btn btn-primary">
              <?= !empty($editing) ? 'Update Missionary' : 'Add Missionary' ?>
            </button>
          </div>
        </form>

        <?php if (!empty($editing)): ?>
          <hr class="my-4">
          <h5 class="mb-2" id="letters">Missionary Letters</h5>
          <p class="text-muted mb-3">Upload PDF or image letters. Files are stored in <code>assets/missionary_letters</code> and renamed automatically.</p>

          <form method="POST" action="/admin/missionaries/<?= (int)$editing['id'] ?>/letters" enctype="multipart/form-data" class="border rounded p-3 mb-3 bg-light">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="row g-3 align-items-end">
              <div class="col-md-4">
                <label class="form-label">Display Title (optional)</label>
                <input type="text" name="letter_title" class="form-control" placeholder="e.g. December Update">
              </div>
              <div class="col-md-5">
                <label class="form-label">File</label>
                <input type="file" name="letter" class="form-control" accept=".pdf,image/*" required>
              </div>
              <div class="col-md-3 text-md-end">
                <button class="btn btn-primary w-100">Upload Letter</button>
              </div>
            </div>
          </form>

          <?php if (empty($letters)): ?>
            <div class="alert alert-info mb-0">No letters uploaded yet.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table align-middle mb-0" id="letterTable" data-missionary-id="<?= (int)$editing['id'] ?>" data-csrf="<?= htmlspecialchars($csrfToken) ?>">
                <thead>
                  <tr>
                    <th style="width:40px;"></th>
                    <th>Title</th>
                    <th>Original</th>
                    <th>Uploaded</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                <?php foreach ($letters as $letter): ?>
                  <tr data-letter-id="<?= (int)$letter['id'] ?>">
                    <td class="text-muted text-center" style="cursor:grab;">
                      <i class="bi bi-list"></i>
                    </td>
                    <td class="w-25">
                      <form method="POST" action="/admin/missionaries/<?= (int)$editing['id'] ?>/letters/<?= (int)$letter['id'] ?>/update" class="d-flex gap-2">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="text" name="letter_title" class="form-control form-control-sm" value="<?= htmlspecialchars($letter['title'] ?? '') ?>" placeholder="Untitled">
                        <button class="btn btn-outline-primary btn-sm">Save</button>
                      </form>
                    </td>
                    <td>
                      <a href="/assets/missionary_letters/<?= rawurlencode((string)$letter['stored_filename']) ?>" target="_blank" rel="noopener">
                        <?= htmlspecialchars($letter['original_filename'] ?? $letter['stored_filename']) ?>
                      </a>
                    </td>
                    <td>
                      <?= htmlspecialchars(!empty($letter['uploaded_at']) ? date('M j, Y', strtotime($letter['uploaded_at'])) : 'â€”') ?>
                    </td>
                    <td class="text-end">
                      <form method="POST" action="/admin/missionaries/<?= (int)$editing['id'] ?>/letters/<?= (int)$letter['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this letter?');">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <button class="btn btn-outline-danger btn-sm">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($editing) && !empty($letters)): ?>
<script>
  (function() {
    const table = document.getElementById('letterTable');
    if (!table) return;
    const tbody = table.querySelector('tbody');
    const csrf = table.dataset.csrf;
    const mid = table.dataset.missionaryId;

    let dragSrc = null;

    function handleDragStart(e) {
      dragSrc = this;
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/html', this.outerHTML);
      this.classList.add('table-active');
    }

    function handleDragOver(e) {
      if (e.preventDefault) e.preventDefault();
      e.dataTransfer.dropEffect = 'move';
      return false;
    }

    function handleDragEnter() {
      this.classList.add('table-secondary');
    }

    function handleDragLeave() {
      this.classList.remove('table-secondary');
    }

    function handleDrop(e) {
      if (e.stopPropagation) e.stopPropagation();
      if (dragSrc !== this) {
        this.parentNode.removeChild(dragSrc);
        const dropHTML = e.dataTransfer.getData('text/html');
        this.insertAdjacentHTML('beforebegin', dropHTML);
        const dropped = this.previousSibling;
        addDnDHandlers(dropped);
        syncOrder();
      }
      return false;
    }

    function handleDragEnd() {
      this.classList.remove('table-active');
      this.classList.remove('table-secondary');
    }

    function addDnDHandlers(row) {
      row.setAttribute('draggable', 'true');
      row.addEventListener('dragstart', handleDragStart, false);
      row.addEventListener('dragenter', handleDragEnter, false);
      row.addEventListener('dragover', handleDragOver, false);
      row.addEventListener('dragleave', handleDragLeave, false);
      row.addEventListener('drop', handleDrop, false);
      row.addEventListener('dragend', handleDragEnd, false);
    }

    [].forEach.call(tbody.querySelectorAll('tr'), addDnDHandlers);

    function syncOrder() {
      const ids = Array.from(tbody.querySelectorAll('tr')).map(tr => parseInt(tr.dataset.letterId, 10)).filter(Number.isFinite);
      fetch(`/admin/missionaries/${mid}/letters/reorder`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({order: ids, _token: csrf})
      }).then(() => {
        // refresh to show new order and any other updates
        window.location.reload();
      }).catch(() => {
        // best-effort: still reload to resync UI
        window.location.reload();
      });
    }
  })();
</script>
<?php endif; ?>

<script>
  (function() {
    const form = document.getElementById('missionaryForm');
    const newBtn = document.getElementById('newMissionaryBtn');
    if (!form || !newBtn) return;

    const snapshot = () => {
      const data = {};
      const elements = form.querySelectorAll('input, select, textarea');
      elements.forEach(el => {
        if (!el.name) return;
        if (el.type === 'checkbox' || el.type === 'radio') {
          data[el.name] = el.checked ? '1' : '0';
        } else {
          data[el.name] = el.value ?? '';
        }
      });
      return JSON.stringify(data);
    };

    const initial = snapshot();

    newBtn.addEventListener('click', function() {
      const current = snapshot();
      if (current !== initial) {
        const proceed = confirm('You have unsaved changes. Click OK to discard and start a new record, or Cancel to return and save.');
        if (!proceed) {
          return;
        }
      }
      window.location.href = '/admin/missionaries';
    });
  })();
</script>


