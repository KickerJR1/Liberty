<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for submissions_list.
 */
$form = $form ?? [];
$submissions = $submissions ?? [];
?>
<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-1">Submissions: <?= htmlspecialchars($form['name'] ?? '') ?></h2>
      <p class="text-muted mb-0">Review latest responses.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="/admin/forms/<?= (int)($form['id'] ?? 0) ?>/export" class="btn btn-outline-success btn-sm" title="Export CSV">
        <i class="bi bi-file-earmark-arrow-down"></i>
      </a>
      <a href="/admin/forms/<?= (int)($form['id'] ?? 0) ?>/export-excel" class="btn btn-outline-success btn-sm" title="Export Excel">
        <i class="bi bi-file-earmark-spreadsheet"></i>
      </a>
      <a href="/admin/forms" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Forms
      </a>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <?php if (empty($submissions)): ?>
        <p class="text-muted mb-0">No submissions yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead class="table-light">
              <tr>
                <th>Submitted</th>
                <th>By</th>
                <th>Name</th>
                <th>IP</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($submissions as $submission): ?>
                <tr>
                <td><?= htmlspecialchars($submission['submitted_at'] ?? '') ?></td>
                  <td><?= htmlspecialchars($submission['submitted_by_display'] ?? ($submission['submitted_by'] ? 'User #' . $submission['submitted_by'] : 'Unauthenticated')) ?></td>
                  <?php
                    $first = $submission['f_name'] ?? '';
                    $last = $submission['l_name'] ?? '';
                    $fullName = trim($first . ' ' . $last);
                    $fullName = $fullName ? ucwords(strtolower($fullName)) : 'N/A';
                  ?>
                  <td><?= htmlspecialchars($fullName) ?></td>
                  <td><?= htmlspecialchars($submission['ip_address'] ?? '') ?></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="/admin/forms/submissions/<?= (int)$submission['id'] ?>">View</a>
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

