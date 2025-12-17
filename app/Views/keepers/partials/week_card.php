<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for week_card.
 */
/** @var array $week */
?>
<div class="card shadow-sm mb-3">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
      <div>
        <h5 class="mb-1 text-primary fw-bold" style="font-size: 1.25rem;">
          <?= date('M j', strtotime($week['week_start_date'])) ?> - <?= date('M j, Y', strtotime($week['week_end_date'])) ?>
        </h5>
        <?php
          $teamLabel = $week['team'] ?? '';
          if ($teamLabel === '') {
              $teamLabel = 'Team 1';
          }
        ?>
        <div class="badge bg-secondary mb-1"><?= htmlspecialchars($teamLabel) ?></div>
        <?php if (!empty($week['notes'])): ?>
          <p class="text-muted mb-1"><?= htmlspecialchars($week['notes']) ?></p>
        <?php endif; ?>
      </div>
      <?php if (!empty($canManage)): ?>
        <div class="btn-group">
          <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#edit-week-<?= $week['id'] ?>">Edit</button>
          <form method="POST" action="/keepers/weeks/<?= (int)$week['id'] ?>/delete" onsubmit="return confirm('Delete this week and all assignments?');">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <button class="btn btn-sm btn-outline-danger">Delete</button>
          </form>
          <?php if (!empty($isHistorical)): ?>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#duplicateWeekModal" data-week-id="<?= (int)$week['id'] ?>">Duplicate</button>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($canManage)): ?>
      <div id="edit-week-<?= $week['id'] ?>" class="collapse mt-3">
        <form method="POST" action="/keepers/weeks/<?= (int)$week['id'] ?>/update" class="row g-3">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <div class="col-md-3">
            <label class="form-label">Week Start</label>
            <input type="date" name="week_start_date" class="form-control" value="<?= htmlspecialchars($week['week_start_date']) ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Week End</label>
            <input type="date" name="week_end_date" class="form-control" value="<?= htmlspecialchars($week['week_end_date']) ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Team</label>
            <select name="team" class="form-select" required>
              <option value="">Select a team</option>
              <?php foreach (($teamOptions ?? ['Team 1','Team 2','Team 3','Team 4','Team 5','Special']) as $opt): ?>
                <option value="<?= htmlspecialchars($opt) ?>" <?= ($week['team'] ?? 'Team 1') === $opt ? 'selected' : '' ?>>
                  <?= htmlspecialchars($opt) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Notes</label>
            <input type="text" name="notes" class="form-control" value="<?= htmlspecialchars($week['notes'] ?? '') ?>">
          </div>
          <div class="col-12 text-end">
            <button class="btn btn-sm btn-primary">Update Week</button>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <div class="mt-3">
      <?php if (!empty($week['assignments'])): ?>
        <div class="list-group">
          <?php foreach ($week['assignments'] as $assignment): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div>
                <strong><?= htmlspecialchars($assignment['position_title']) ?>:</strong>
                <span class="text-primary fw-semibold"><?= htmlspecialchars($assignment['person_name']) ?></span>
              </div>
              <?php if (!empty($canManage)): ?>
                <div class="btn-group">
                  <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#edit-assignment-<?= $assignment['id'] ?>">Edit</button>
                  <form method="POST" action="/keepers/assignments/<?= (int)$assignment['id'] ?>/delete" onsubmit="return confirm('Delete this assignment?');">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
            <?php if (!empty($canManage)): ?>
              <div id="edit-assignment-<?= $assignment['id'] ?>" class="collapse">
                <form method="POST" action="/keepers/assignments/<?= (int)$assignment['id'] ?>/update" class="row g-2 mt-2">
                  <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                  <input type="hidden" name="week_id" value="<?= (int)$week['id'] ?>">
                  <div class="col-md-5">
                    <input type="text" name="position_title" class="form-control form-control-sm" value="<?= htmlspecialchars($assignment['position_title']) ?>" required>
                  </div>
                  <div class="col-md-5">
                    <input type="text" name="person_name" class="form-control form-control-sm" value="<?= htmlspecialchars($assignment['person_name']) ?>" required>
                  </div>
                  <div class="col-md-2 text-end">
                    <button class="btn btn-sm btn-primary w-100">Save</button>
                  </div>
                </form>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="text-muted mb-0">No positions assigned.</p>
      <?php endif; ?>
    </div>

    <?php if (!empty($canManage)): ?>
      <div class="mt-3">
        <h6>Add Assignment</h6>
        <form method="POST" action="/keepers/assignments">
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <input type="hidden" name="week_id" value="<?= (int)$week['id'] ?>">
          <div class="row g-2">
            <div class="col-md-5">
              <input type="text" name="position_title" class="form-control form-control-sm" placeholder="Position" required>
            </div>
            <div class="col-md-5">
              <input type="text" name="person_name" class="form-control form-control-sm" placeholder="Person" required>
            </div>
            <div class="col-md-2">
              <button class="btn btn-sm btn-outline-primary w-100">Add</button>
            </div>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>
