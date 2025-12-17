<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$range = $filters['range'] ?? '7d';
$action = $filters['action'] ?? 'all';
$summaryCards = [
    'view_chapter' => ['label' => 'Chapter Views', 'icon' => 'bi-book-half', 'bg' => 'primary'],
    'search' => ['label' => 'Searches', 'icon' => 'bi-search', 'bg' => 'info'],
    'add_note' => ['label' => 'Notes Added', 'icon' => 'bi-journal-plus', 'bg' => 'success'],
    'add_bookmark' => ['label' => 'Bookmarks', 'icon' => 'bi-bookmark-star', 'bg' => 'warning'],
    'mark_progress' => ['label' => 'Progress Updates', 'icon' => 'bi-flag', 'bg' => 'secondary'],
    'ai_search' => ['label' => 'AI Searches', 'icon' => 'bi-stars', 'bg' => 'dark'],
];
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div>
      <h1 class="h3 mb-1">Bible Analytics</h1>
      <p class="text-muted mb-0">Aggregated engagement for Bible reader activity. Data is anonymous and timeframe aware.</p>
    </div>
  </div>

  <form method="GET" class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label">Date Range</label>
          <select name="range" id="analytics-range" class="form-select">
            <?php foreach ($rangeOptions as $value => $label): ?>
              <option value="<?= htmlspecialchars($value) ?>" <?= $range === $value ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3" data-range-custom>
          <label class="form-label">Start Date</label>
          <input type="date" name="start" class="form-control" value="<?= htmlspecialchars($filters['start'] ?? '') ?>">
        </div>
        <div class="col-md-3" data-range-custom>
          <label class="form-label">End Date</label>
          <input type="date" name="end" class="form-control" value="<?= htmlspecialchars($filters['end'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Focus</label>
          <select name="action" class="form-select">
            <?php foreach ($actionOptions as $value => $label): ?>
              <option value="<?= htmlspecialchars($value) ?>" <?= $action === $value ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i>Refresh Analytics</button>
        </div>
      </div>
    </div>
  </form>

  <div class="row g-3 mb-4">
    <?php foreach ($summaryCards as $key => $meta):
      $value = (int)($summary[$key] ?? 0);
    ?>
      <div class="col-6 col-md-4 col-lg-2">
        <div class="card shadow-sm border-0">
          <div class="card-body text-center">
            <div class="text-<?= $meta['bg'] ?>">
              <i class="bi <?= htmlspecialchars($meta['icon']) ?> fs-4"></i>
            </div>
            <p class="text-muted text-uppercase small mb-1"><?= htmlspecialchars($meta['label']) ?></p>
            <div class="fs-4 fw-bold"><?= number_format($value) ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title mb-0">Most Visited Books</h5>
            <span class="badge text-bg-light"><?= htmlspecialchars($actionOptions[$action] ?? 'All Activity') ?></span>
          </div>
          <?php if (!empty($topBooks)): ?>
            <div class="list-group list-group-flush">
              <?php foreach ($topBooks as $rank => $row): ?>
                <div class="list-group-item d-flex justify-content-between">
                  <div>
                    <span class="fw-semibold"><?= $rank + 1 ?>.</span>
                    <?= htmlspecialchars($row['book_name']) ?>
                  </div>
                  <span class="badge text-bg-primary"><?= number_format((int)$row['total']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No book activity recorded for this window.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title mb-0">Top Chapters</h5>
            <span class="badge text-bg-light"><?= htmlspecialchars($actionOptions[$action] ?? 'All Activity') ?></span>
          </div>
          <?php if (!empty($topChapters)): ?>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead>
                  <tr>
                    <th>Book</th>
                    <th>Chapter</th>
                    <th class="text-end">Mentions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($topChapters as $chapter): ?>
                    <tr>
                      <td><?= htmlspecialchars($chapter['book_name']) ?></td>
                      <td><?= (int)$chapter['chapter'] ?></td>
                      <td class="text-end"><?= number_format((int)$chapter['total']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No chapter-level engagement available.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mt-1">
    <div class="col-lg-7">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title mb-0">Activity Timeline</h5>
            <small class="text-muted">Grouped daily</small>
          </div>
          <?php if (!empty($timeline)): ?>
            <div class="table-responsive">
              <table class="table table-striped align-middle table-sm mb-0">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th class="text-end">Count</th>
                    <th style="width:55%"></th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $maxTotal = max(array_map(fn($row) => (int)$row['total'], $timeline));
                  foreach ($timeline as $row):
                    $day = htmlspecialchars(date('M j, Y', strtotime($row['day'])));
                    $value = (int)$row['total'];
                    $width = $maxTotal > 0 ? (int)round(($value / $maxTotal) * 100) : 0;
                  ?>
                    <tr>
                      <td><?= $day ?></td>
                      <td class="text-end fw-semibold"><?= number_format($value) ?></td>
                      <td>
                        <div class="progress" style="height: 8px;">
                          <div class="progress-bar bg-primary" style="width: <?= $width ?>%;"></div>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No activity logged for the selected filters.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title mb-3">Popular Searches</h5>
          <?php if (!empty($searches)): ?>
            <div class="list-group list-group-flush">
              <?php foreach ($searches as $row): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                  <span><?= htmlspecialchars($row['search_term']) ?></span>
                  <span class="badge text-bg-secondary"><?= number_format((int)$row['total']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No searches recorded during this period.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mt-1">
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title mb-0">Intelligent Search Activity</h5>
            <small class="text-muted">Most recent queries</small>
          </div>
          <?php if (!empty($aiSearches)): ?>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead>
                  <tr>
                    <th style="width:45%">Question</th>
                    <th>Keywords</th>
                    <th class="text-end">Requested</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($aiSearches as $search): ?>
                    <tr>
                      <td><?= htmlspecialchars($search['search_term'] ?? '') ?></td>
                      <td>
                        <?php if (!empty($search['keywords'])): ?>
                          <?php foreach ($search['keywords'] as $keyword): ?>
                            <span class="badge text-bg-light border me-1 mb-1"><?= htmlspecialchars($keyword) ?></span>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <span class="text-muted small">No matches recorded</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-end text-muted"><?= htmlspecialchars(date('M j, g:i A', strtotime($search['occurred_at']))) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No AI searches recorded for this timeframe.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  const rangeField = document.getElementById('analytics-range');
  if (!rangeField) {
    return;
  }
  const customFields = document.querySelectorAll('[data-range-custom]');
  const toggleCustomFields = () => {
    const show = rangeField.value === 'custom';
    customFields.forEach((el) => {
      el.style.display = show ? '' : 'none';
    });
  };
  rangeField.addEventListener('change', toggleCustomFields);
  toggleCustomFields();
})();
</script>

