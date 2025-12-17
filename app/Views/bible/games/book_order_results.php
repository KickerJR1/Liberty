<?php
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Book Order - Results & Leaderboard</h3>
    <div class="d-flex gap-2">
      <a href="/bible/adventures/book-order/admin" class="btn btn-outline-secondary btn-sm">Configs</a>
      <a href="/bible/adventures" class="btn btn-outline-secondary btn-sm">Back to Bible Adventures</a>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-md-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="text-muted small">Total Plays</div>
          <div class="h4 mb-0"><?= (int)($summary['plays'] ?? 0) ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="text-muted small">Avg Score</div>
          <div class="h4 mb-0"><?= number_format((float)($summary['avg_score'] ?? 0), 1) ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="text-muted small">Avg Accuracy</div>
          <div class="h4 mb-0"><?= number_format(((float)($summary['avg_accuracy'] ?? 0)) * 100, 1) ?>%</div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="text-muted small">Avg Time (s)</div>
          <div class="h4 mb-0"><?= number_format((float)($summary['avg_time'] ?? 0), 1) ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Top Scores</h5>
        <span class="text-muted small">Ordered by score, then best time</span>
      </div>
      <?php if (empty($topScores)): ?>
        <p class="text-muted mb-0">No results yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>User</th>
                <th>Config</th>
                <th>Score</th>
                <th>Correct</th>
                <th>Time (s)</th>
                <th>Hints</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($topScores as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['username'] ?? 'Guest') ?></td>
                  <td><?= htmlspecialchars($r['config_name'] ?? ('#' . $r['config_id'])) ?></td>
                  <td class="fw-semibold"><?= (int)$r['score'] ?></td>
                  <td><?= (int)$r['correct_positions'] ?>/<?= (int)$r['total_books'] ?></td>
                  <td><?= (int)$r['time_taken_seconds'] ?></td>
                  <td><?= (int)$r['hints_used'] ?></td>
                  <td><?= htmlspecialchars($r['played_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Per-Config Performance</h5>
        <span class="text-muted small">Plays, accuracy, best time</span>
      </div>
      <?php if (empty($configStats)): ?>
        <p class="text-muted mb-0">No data yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>Config</th>
                <th>Scope</th>
                <th>Group</th>
                <th>Plays</th>
                <th>Avg Score</th>
                <th>Avg Accuracy</th>
                <th>Best Time (s)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($configStats as $c): ?>
                <tr>
                  <td><?= htmlspecialchars($c['name']) ?></td>
                  <td><?= htmlspecialchars($c['testament_scope']) ?></td>
                  <td><?= htmlspecialchars($c['allowed_group']) ?></td>
                  <td><?= (int)$c['plays'] ?></td>
                  <td><?= number_format((float)$c['avg_score'], 1) ?></td>
                  <td><?= number_format(((float)$c['avg_accuracy']) * 100, 1) ?>%</td>
                  <td><?= $c['best_time'] !== null ? (int)$c['best_time'] : 'â€”' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Recent Results</h5>
        <span class="text-muted small">Latest 50 plays</span>
      </div>
      <?php if (empty($recent)): ?>
        <p class="text-muted mb-0">No results recorded yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>User</th>
                <th>Config</th>
                <th>Score</th>
                <th>Correct</th>
                <th>Time (s)</th>
                <th>Hints</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recent as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['username'] ?? 'Guest') ?></td>
                  <td><?= htmlspecialchars($r['config_name'] ?? ('#' . $r['config_id'])) ?></td>
                  <td><?= (int)$r['score'] ?></td>
                  <td><?= (int)$r['correct_positions'] ?>/<?= (int)$r['total_books'] ?></td>
                  <td><?= (int)$r['time_taken_seconds'] ?></td>
                  <td><?= (int)$r['hints_used'] ?></td>
                  <td><?= htmlspecialchars($r['played_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>


